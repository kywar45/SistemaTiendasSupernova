<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/request.php';
require __DIR__ . '/src/database.php';

allow_cors();

function ensure_pedido(PDO $database, int $pedidoId): void
{
    $stmt = $database->prepare('SELECT id FROM pedidos WHERE id = ? LIMIT 1');
    $stmt->execute([$pedidoId]);

    if (!$stmt->fetchColumn()) {
        json_error('Pedido no encontrado', 404);
    }
}

function list_pedido_productos(PDO $database, int $pedidoId): array
{
    $stmt = $database->prepare(
        'SELECT id, id_pedido, id_producto, codigo, nombre, cantidad, notas, created, updated
         FROM pedido_productos
         WHERE id_pedido = ?
         ORDER BY id ASC'
    );
    $stmt->execute([$pedidoId]);

    return $stmt->fetchAll();
}

try {
    $database = db();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $pedidoId = int_param('id_pedido');

        if (!$pedidoId) {
            json_error('Pedido invalido', 422);
        }

        ensure_pedido($database, $pedidoId);

        json_response([
            'ok' => true,
            'data' => list_pedido_productos($database, $pedidoId),
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_input();
        $pedidoId = (int) ($input['id_pedido'] ?? 0);
        $code = trim((string) ($input['codigo'] ?? ''));
        $name = trim((string) ($input['nombre'] ?? ''));
        $quantity = (int) ($input['cantidad'] ?? 1);
        $notes = trim((string) ($input['notas'] ?? ''));

        if ($pedidoId < 1) {
            json_error('Pedido invalido', 422);
        }

        if ($code === '') {
            json_error('Codigo de producto invalido', 422);
        }

        if ($quantity < 1) {
            json_error('La cantidad debe ser mayor a cero', 422);
        }

        ensure_pedido($database, $pedidoId);

        $productStmt = $database->prepare(
            'SELECT id, des_tiendas
             FROM productos
             WHERE codigo = ?
             LIMIT 1'
        );
        $productStmt->execute([$code]);
        $localProduct = $productStmt->fetch();

        $productId = $localProduct ? (int) $localProduct['id'] : null;
        $productName = $name !== '' ? $name : ($localProduct['des_tiendas'] ?? $code);

        $stmt = $database->prepare(
            'INSERT INTO pedido_productos (id_pedido, id_producto, codigo, nombre, cantidad, notas)
             VALUES (:id_pedido, :id_producto, :codigo, :nombre, :cantidad, :notas)
             ON DUPLICATE KEY UPDATE
                id_producto = COALESCE(VALUES(id_producto), id_producto),
                nombre = VALUES(nombre),
                cantidad = cantidad + VALUES(cantidad),
                notas = VALUES(notas)'
        );
        $stmt->execute([
            ':id_pedido' => $pedidoId,
            ':id_producto' => $productId,
            ':codigo' => $code,
            ':nombre' => $productName,
            ':cantidad' => $quantity,
            ':notas' => $notes !== '' ? $notes : null,
        ]);

        json_response([
            'ok' => true,
            'data' => list_pedido_productos($database, $pedidoId),
        ], 201);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        $input = json_input();
        $id = (int) ($input['id'] ?? 0);
        $quantity = (int) ($input['cantidad'] ?? 0);
        $notes = trim((string) ($input['notas'] ?? ''));

        if ($id < 1) {
            json_error('Producto invalido', 422);
        }

        if ($quantity < 1) {
            json_error('La cantidad debe ser mayor a cero', 422);
        }

        $stmt = $database->prepare(
            'UPDATE pedido_productos
             SET cantidad = ?, notas = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $quantity,
            $notes !== '' ? $notes : null,
            $id,
        ]);

        json_response([
            'ok' => true,
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        $id = int_param('id');

        if (!$id) {
            json_error('Producto invalido', 422);
        }

        $stmt = $database->prepare('DELETE FROM pedido_productos WHERE id = ?');
        $stmt->execute([$id]);

        json_response([
            'ok' => true,
        ]);
    }

    json_error('Metodo no permitido', 405);
} catch (Throwable $exception) {
    json_error($exception->getMessage(), 500);
}
