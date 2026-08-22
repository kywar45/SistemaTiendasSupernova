<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/request.php';
require __DIR__ . '/src/database.php';

allow_cors();

function validate_admin_token(string $token): void
{
    $config = require __DIR__ . '/src/config.php';
    $expectedToken = (string) ($config['security']['cancel_sale_token'] ?? '');

    if ($expectedToken === '' || !hash_equals($expectedToken, $token)) {
        json_error('Token de administrador incorrecto', 403);
    }
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_error('Metodo no permitido', 405);
    }

    $input = json_input();
    $token = trim((string) ($input['token'] ?? ''));
    $date = trim((string) ($input['fecha'] ?? date('Y-m-d')));
    $search = trim((string) ($input['q'] ?? ''));

    if ($token === '') {
        json_error('Ingresa el token de administrador', 422);
    }

    validate_admin_token($token);

    $params = [
        ':fecha' => $date,
    ];
    $where = 'WHERE DATE(f.fecha) = :fecha AND (f.modificada = 1 OR f.eliminada = 1)';

    if ($search !== '') {
        $where .= ' AND CAST(f.folio AS CHAR) LIKE :q';
        $params[':q'] = '%' . $search . '%';
    }

    $database = db();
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
            COALESCE(dv.total_devuelto, 0) AS total_devuelto,
            COALESCE(dv.piezas_devueltas, 0) AS piezas_devueltas,
            COALESCE(tp.pago_principal, 'Sin pago') AS pago_principal
         FROM folios f
         LEFT JOIN (
            SELECT
                id_folio,
                SUM(monto_devolver) AS total_devuelto,
                SUM(cantidad) AS piezas_devueltas
            FROM devoluciones_ventas
            GROUP BY id_folio
         ) dv ON dv.id_folio = f.id
         LEFT JOIN (
            SELECT
                id_folio,
                SUBSTRING_INDEX(GROUP_CONCAT(tipo_pago ORDER BY monto DESC SEPARATOR ','), ',', 1) AS pago_principal
            FROM ticket_pagos
            GROUP BY id_folio
         ) tp ON tp.id_folio = f.id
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
