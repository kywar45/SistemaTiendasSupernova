<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/database.php';

allow_cors();

try {
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
        json_error('Metodo no permitido', 405);
    }

    $database = db();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $payload = json_decode(file_get_contents('php://input'), true) ?: [];
        $name = trim((string) ($payload['nombre'] ?? ''));
        $requiresAccount = !empty($payload['requiere_cuenta']) ? 1 : 0;
        $requiresDescription = !empty($payload['requiere_descripcion']) ? 1 : 0;

        if ($name === '') {
            json_error('Nombre requerido', 422);
        }

        $insert = $database->prepare(
            'INSERT INTO tipos_pago (nombre, icon, requiere_cuenta, requiere_descripcion)
             VALUES (:nombre, :icon, :requiere_cuenta, :requiere_descripcion)
             ON DUPLICATE KEY UPDATE
                active = 1,
                requiere_cuenta = VALUES(requiere_cuenta),
                requiere_descripcion = VALUES(requiere_descripcion)'
        );
        $insert->execute([
            ':nombre' => $name,
            ':icon' => $requiresDescription ? 'edit_note' : 'payments',
            ':requiere_cuenta' => $requiresAccount,
            ':requiere_descripcion' => $requiresDescription,
        ]);
    }

    $banks = $database
        ->query('SELECT id, banco AS nombre FROM bancos ORDER BY banco ASC')
        ->fetchAll();
    $accounts = $database
        ->query('SELECT id, cuenta AS nombre FROM cuentas ORDER BY cuenta ASC')
        ->fetchAll();
    $paymentTypes = $database
        ->query(
            'SELECT
                nombre,
                LOWER(REPLACE(nombre, " ", "_")) AS value,
                icon,
                requiere_cuenta,
                requiere_descripcion
             FROM tipos_pago
             WHERE active = 1
             ORDER BY CASE WHEN nombre = "Efectivo" THEN 0 ELSE 1 END, nombre ASC'
        )
        ->fetchAll();

    json_response([
        'ok' => true,
        'data' => [
            'bancos' => $banks,
            'cuentas' => $accounts,
            'tipos_pago' => $paymentTypes,
        ],
    ], $_SERVER['REQUEST_METHOD'] === 'POST' ? 201 : 200);
} catch (Throwable $exception) {
    json_error($exception->getMessage(), 500);
}
