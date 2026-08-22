<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/request.php';
require __DIR__ . '/src/database.php';

allow_cors();

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        json_error('Metodo no permitido', 405);
    }

    $folio = int_param('folio');
    $ticketId = int_param('id_ticket');
    $database = db();

    if ($folio) {
        $stmt = $database->prepare(
            'SELECT rp.id, rp.id_folio, rp.folio, rp.id_ticket, f.id_cliente, f.nombre_ticket,
                rp.fecha, rp.codigo, rp.producto, rp.cantidad,
                rp.costo_venta, rp.tipo_precio, rp.importe, rp.created, rp.updated
             FROM registro_pedidos rp
             INNER JOIN folios f ON f.id = rp.id_folio
             WHERE rp.folio = ?
             ORDER BY rp.id ASC'
        );
        $stmt->execute([$folio]);
    } elseif ($ticketId) {
        $stmt = $database->prepare(
            'SELECT rp.id, rp.id_folio, rp.folio, rp.id_ticket, f.id_cliente, f.nombre_ticket,
                rp.fecha, rp.codigo, rp.producto, rp.cantidad,
                costo_venta, tipo_precio, importe, created, updated
             FROM registro_pedidos rp
             INNER JOIN folios f ON f.id = rp.id_folio
             WHERE rp.id_ticket = ?
             ORDER BY rp.folio DESC, rp.id ASC'
        );
        $stmt->execute([$ticketId]);
    } else {
        $lastFolio = $database->query(
            'SELECT folio
             FROM folios
             WHERE eliminada = 0
             ORDER BY folio DESC
             LIMIT 1'
        )->fetchColumn();

        if (!$lastFolio) {
            json_response([
                'ok' => true,
                'data' => [],
            ]);
        }

        $stmt = $database->prepare(
            'SELECT rp.id, rp.id_folio, rp.folio, rp.id_ticket, f.id_cliente, f.nombre_ticket,
                rp.fecha, rp.codigo, rp.producto, rp.cantidad,
                rp.costo_venta, rp.tipo_precio, rp.importe, rp.created, rp.updated
             FROM registro_pedidos rp
             INNER JOIN folios f ON f.id = rp.id_folio
             WHERE rp.folio = ?
             ORDER BY rp.id ASC'
        );
        $stmt->execute([$lastFolio]);
    }

    json_response([
        'ok' => true,
        'data' => $stmt->fetchAll(),
    ]);
} catch (Throwable $exception) {
    json_error($exception->getMessage(), 500);
}
