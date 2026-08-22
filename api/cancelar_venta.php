<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/request.php';
require __DIR__ . '/src/database.php';

allow_cors();

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_error('Metodo no permitido', 405);
    }

    $input = json_input();
    $folio = (int) ($input['folio'] ?? 0);
    $token = trim((string) ($input['token'] ?? ''));

    if ($folio < 1) {
        json_error('Folio invalido', 422);
    }

    if ($token === '') {
        json_error('Ingresa el token de cancelacion', 422);
    }

    $config = require __DIR__ . '/src/config.php';
    $expectedToken = (string) ($config['security']['cancel_sale_token'] ?? '');

    if ($expectedToken === '' || !hash_equals($expectedToken, $token)) {
        json_error('Token de cancelacion incorrecto', 403);
    }

    $database = db();
    $stmt = $database->prepare(
        'UPDATE folios
         SET eliminada = 1, modificada = 1
         WHERE folio = ? AND eliminada = 0'
    );
    $stmt->execute([$folio]);

    if ($stmt->rowCount() < 1) {
        json_error('Folio no encontrado o ya cancelado', 404);
    }

    json_response([
        'ok' => true,
        'message' => 'Nota cancelada',
        'data' => [
            'folio' => $folio,
        ],
    ]);
} catch (Throwable $exception) {
    json_error($exception->getMessage(), 500);
}
