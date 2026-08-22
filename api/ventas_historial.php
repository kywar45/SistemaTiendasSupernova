<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/request.php';
require __DIR__ . '/src/database.php';

allow_cors();

function sale_detail(PDO $database, int $folio): array
{
    $folioStmt = $database->prepare(
        'SELECT id, folio, id_ticket, id_cliente, nombre_ticket, fecha, monto_nota, modificada, eliminada
         FROM folios
         WHERE folio = ?
         LIMIT 1'
    );
    $folioStmt->execute([$folio]);
    $sale = $folioStmt->fetch();

    if (!$sale) {
        json_error('Folio no encontrado', 404);
    }

    $itemsStmt = $database->prepare(
        'SELECT
            rp.id,
            rp.codigo,
            rp.producto,
            rp.cantidad,
            rp.costo_venta,
            rp.tipo_precio,
            rp.importe,
            COALESCE(SUM(dv.cantidad), 0) AS cantidad_devuelta,
            COALESCE(SUM(dv.monto_devolver), 0) AS monto_devuelto,
            rp.cantidad - COALESCE(SUM(dv.cantidad), 0) AS cantidad_disponible,
            rp.cantidad - COALESCE(SUM(dv.cantidad), 0) AS cantidad_neta,
            (rp.cantidad - COALESCE(SUM(dv.cantidad), 0)) * rp.costo_venta AS importe_neto
         FROM registro_pedidos rp
         LEFT JOIN devoluciones_ventas dv ON dv.id_registro_pedido = rp.id
         WHERE rp.id_folio = ?
         GROUP BY rp.id
         ORDER BY rp.id ASC'
    );
    $itemsStmt->execute([(int) $sale['id']]);
    $items = $itemsStmt->fetchAll();

    $billingColumns = 'NULL AS facturacion_porcentaje, 0 AS facturacion_impuesto';
    $columnCheck = $database->prepare(
        'SELECT COUNT(*)
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = "ticket_pagos"
           AND COLUMN_NAME IN ("facturacion_porcentaje", "facturacion_impuesto")'
    );
    $columnCheck->execute();

    if ((int) $columnCheck->fetchColumn() === 2) {
        $billingColumns = 'facturacion_porcentaje, facturacion_impuesto';
    }

    $paymentsStmt = $database->prepare(
        "SELECT tipo_pago, id_banco, id_cuenta, descripcion, monto, {$billingColumns}
         FROM ticket_pagos
         WHERE id_folio = ?
         ORDER BY id ASC"
    );
    $paymentsStmt->execute([(int) $sale['id']]);

    $returnsStmt = $database->prepare(
        'SELECT
            id,
            id_registro_pedido,
            codigo,
            producto,
            cantidad,
            precio_venta,
            monto_devolver,
            motivo,
            created
         FROM devoluciones_ventas
         WHERE id_folio = ?
         ORDER BY id ASC'
    );
    $returnsStmt->execute([(int) $sale['id']]);
    $returns = $returnsStmt->fetchAll();

    return [
        'folio' => array_merge($sale, [
            'monto_neto' => (float) $sale['monto_nota'] - array_reduce(
                $returns,
                fn ($sum, $row) => $sum + (float) $row['monto_devolver'],
                0
            ),
        ]),
        'productos' => $items,
        'pagos' => $paymentsStmt->fetchAll(),
        'devoluciones' => $returns,
        'total_devolver' => array_reduce(
            $returns,
            fn ($sum, $row) => $sum + (float) $row['monto_devolver'],
            0
        ),
    ];
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        json_error('Metodo no permitido', 405);
    }

    $database = db();
    $folio = int_param('folio');

    if ($folio) {
        json_response([
            'ok' => true,
            'data' => sale_detail($database, $folio),
        ]);
    }

    $date = $_GET['fecha'] ?? date('Y-m-d');
    $search = trim((string) ($_GET['q'] ?? ''));

    $params = [
        ':fecha' => $date,
    ];
    $where = 'WHERE DATE(f.fecha) = :fecha AND f.eliminada = 0';

    if ($search !== '') {
        $where .= ' AND CAST(f.folio AS CHAR) LIKE :q';
        $params[':q'] = '%' . $search . '%';
    }

    $stmt = $database->prepare(
        "SELECT
            f.id,
            f.folio,
            f.id_ticket,
            f.id_cliente,
            f.nombre_ticket,
            f.fecha,
            f.monto_nota,
            f.monto_nota - COALESCE(dv.total_devuelto, 0) AS monto_neto,
            f.modificada,
            f.eliminada,
            COALESCE(tp.monto_pagado, 0) AS monto_pagado,
            COALESCE(tp.pagos_texto, '') AS pagos_texto,
            COALESCE(tp.pago_principal, 'Sin pago') AS pago_principal,
            COALESCE(dv.total_devuelto, 0) AS total_devuelto
         FROM folios f
         LEFT JOIN (
            SELECT
                id_folio,
                SUM(monto) AS monto_pagado,
                GROUP_CONCAT(
                    CONCAT(tipo_pago, ' = $', FORMAT(monto, 2))
                    ORDER BY id ASC
                    SEPARATOR ' | '
                ) AS pagos_texto,
                SUBSTRING_INDEX(GROUP_CONCAT(tipo_pago ORDER BY monto DESC SEPARATOR ','), ',', 1) AS pago_principal
            FROM ticket_pagos
            GROUP BY id_folio
         ) tp ON tp.id_folio = f.id
         LEFT JOIN (
            SELECT id_folio, SUM(monto_devolver) AS total_devuelto
            FROM devoluciones_ventas
            GROUP BY id_folio
         ) dv ON dv.id_folio = f.id
         $where
         ORDER BY f.folio DESC"
    );
    $stmt->execute($params);

    json_response([
        'ok' => true,
        'data' => $stmt->fetchAll(),
    ]);
} catch (Throwable $exception) {
    json_error($exception->getMessage(), 500);
}
