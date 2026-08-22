<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/request.php';
require __DIR__ . '/src/database.php';

allow_cors();

function sale_return_detail(PDO $database, int $registryId): array
{
    $stmt = $database->prepare(
        'SELECT
            rp.id,
            rp.id_folio,
            rp.folio,
            rp.codigo,
            rp.producto,
            rp.cantidad,
            rp.costo_venta,
            COALESCE(SUM(dv.cantidad), 0) AS cantidad_devuelta
         FROM registro_pedidos rp
         LEFT JOIN devoluciones_ventas dv ON dv.id_registro_pedido = rp.id
         WHERE rp.id = ?
         GROUP BY rp.id
         LIMIT 1'
    );
    $stmt->execute([$registryId]);
    $row = $stmt->fetch();

    if (!$row) {
        json_error('Producto vendido no encontrado', 404);
    }

    return $row;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_error('Metodo no permitido', 405);
    }

    $input = json_input();
    $registryId = (int) ($input['id_registro_pedido'] ?? 0);
    $quantity = (int) ($input['cantidad'] ?? 0);
    $reason = trim((string) ($input['motivo'] ?? ''));

    if ($registryId < 1) {
        json_error('Selecciona un producto valido', 422);
    }

    if ($quantity < 1) {
        json_error('La cantidad a devolver debe ser mayor a cero', 422);
    }

    $database = db();
    $database->beginTransaction();

    $item = sale_return_detail($database, $registryId);
    $available = (int) $item['cantidad'] - (int) $item['cantidad_devuelta'];

    if ($quantity > $available) {
        $database->rollBack();
        json_error('No puedes devolver mas piezas de las disponibles', 422);
    }

    $price = (float) $item['costo_venta'];
    $amount = round($price * $quantity, 2);

    $insert = $database->prepare(
        'INSERT INTO devoluciones_ventas (
            id_folio,
            folio,
            id_registro_pedido,
            codigo,
            producto,
            cantidad,
            precio_venta,
            monto_devolver,
            motivo
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insert->execute([
        (int) $item['id_folio'],
        (int) $item['folio'],
        (int) $item['id'],
        $item['codigo'],
        $item['producto'],
        $quantity,
        $price,
        $amount,
        $reason !== '' ? $reason : null,
    ]);

    $database
        ->prepare('UPDATE folios SET modificada = 1 WHERE id = ?')
        ->execute([(int) $item['id_folio']]);

    $returnId = (int) $database->lastInsertId();

    $database->commit();

    json_response([
        'ok' => true,
        'data' => [
            'id' => $returnId,
            'folio' => (int) $item['folio'],
            'cantidad' => $quantity,
            'monto_devolver' => $amount,
        ],
    ], 201);
} catch (Throwable $exception) {
    if (isset($database) && $database instanceof PDO && $database->inTransaction()) {
        $database->rollBack();
    }

    json_error($exception->getMessage(), 500);
}
