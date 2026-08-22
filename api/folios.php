<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/request.php';
require __DIR__ . '/src/database.php';

allow_cors();

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        json_error('Metodo no permitido', 405);
    }

    $ticketId = int_param('id_ticket');
    $clientId = int_param('id_cliente');
    $database = db();

    if ($ticketId) {
        $stmt = $database->prepare(
            'SELECT id, folio, id_ticket, id_cliente, nombre_ticket, fecha, monto_nota, modificada, eliminada, created, updated
             FROM folios
             WHERE id_ticket = ?
             ORDER BY folio DESC'
        );
        $stmt->execute([$ticketId]);
    } elseif ($clientId) {
        $stmt = $database->prepare(
            'SELECT id, folio, id_ticket, id_cliente, nombre_ticket, fecha, monto_nota, modificada, eliminada, created, updated
             FROM folios
             WHERE id_cliente = ?
             ORDER BY folio DESC'
        );
        $stmt->execute([$clientId]);
    } else {
        $stmt = $database->query(
            'SELECT id, folio, id_ticket, id_cliente, nombre_ticket, fecha, monto_nota, modificada, eliminada, created, updated
             FROM folios
             ORDER BY folio DESC'
        );
    }

    json_response([
        'ok' => true,
        'data' => $stmt->fetchAll(),
    ]);
} catch (Throwable $exception) {
    json_error($exception->getMessage(), 500);
}
