<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/database.php';

allow_cors();

try {
    $database = db();
    $name = $database->query('SELECT DATABASE() AS database_name')->fetch();

    json_response([
        'ok' => true,
        'message' => 'API conectada',
        'database' => $name['database_name'] ?? null,
    ]);
} catch (Throwable $exception) {
    json_error($exception->getMessage(), 500);
}
