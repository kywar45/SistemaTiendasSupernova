<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/request.php';
require __DIR__ . '/src/database.php';

allow_cors();

function tienda_configurada(PDO $database): bool
{
    $stmt = $database->query('SELECT COUNT(*) FROM configuracion_tienda');

    return (int) $stmt->fetchColumn() > 0;
}

function tienda_actual(PDO $database): ?array
{
    $stmt = $database->query(
        'SELECT
            id,
            code_tienda,
            identificador,
            nombre_tienda,
            direccion_tienda,
            contact_tienda,
            phone_tienda,
            rfc_tienda,
            responsable,
            usuario
         FROM configuracion_tienda
         ORDER BY id ASC
         LIMIT 1'
    );
    $store = $stmt->fetch();

    return $store ?: null;
}

function tiendas_remotas(): array
{
    $config = require __DIR__ . '/src/config.php';
    $url = $config['sync']['tiendas_url'] ?? '';

    if ($url === '') {
        throw new RuntimeException('URL de tiendas no configurada');
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 15,
            'header' => "Accept: application/json\r\n",
        ],
    ]);
    $raw = file_get_contents($url, false, $context);

    if ($raw === false) {
        throw new RuntimeException('No se pudieron consultar las tiendas');
    }

    $response = json_decode($raw, true);

    if (!is_array($response) || empty($response['ok']) || !is_array($response['data'] ?? null)) {
        throw new RuntimeException('Respuesta de tiendas invalida');
    }

    return array_map(
        fn (array $store): array => [
            'id' => $store['id'] ?? null,
            'code_tienda' => trim((string) ($store['code'] ?? '')) ?: trim((string) ($store['identificador'] ?? '')),
            'identificador' => trim((string) ($store['identificador'] ?? '')),
            'nombre_tienda' => trim((string) ($store['nombre'] ?? '')),
            'direccion_tienda' => trim((string) ($store['direccion'] ?? '')),
            'contact_tienda' => trim((string) ($store['contact_name'] ?? '')),
            'phone_tienda' => trim((string) ($store['phone'] ?? '')),
            'rfc_tienda' => trim((string) ($store['rfc'] ?? '')),
            'estatus' => (int) ($store['estatus'] ?? 0),
        ],
        $response['data']
    );
}

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $database = db();

    if ($method === 'GET') {
        if (($_GET['action'] ?? '') === 'tiendas') {
            json_response([
                'ok' => true,
                'data' => tiendas_remotas(),
            ]);
        }

        json_response([
            'ok' => true,
            'configured' => tienda_configurada($database),
            'data' => tienda_actual($database),
        ]);
    }

    if ($method === 'POST') {
        if (tienda_configurada($database)) {
            json_error('La tienda ya esta configurada', 409);
        }

        $payload = json_input();
        $required = ['code_tienda', 'nombre_tienda', 'usuario', 'password'];

        foreach ($required as $field) {
            if (trim((string) ($payload[$field] ?? '')) === '') {
                json_error('Completa los campos requeridos', 422);
            }
        }

        $insert = $database->prepare(
            'INSERT INTO configuracion_tienda (
                code_tienda,
                identificador,
                nombre_tienda,
                direccion_tienda,
                contact_tienda,
                phone_tienda,
                rfc_tienda,
                responsable,
                usuario,
                password
             ) VALUES (
                :code_tienda,
                :identificador,
                :nombre_tienda,
                :direccion_tienda,
                :contact_tienda,
                :phone_tienda,
                :rfc_tienda,
                :responsable,
                :usuario,
                :password
             )'
        );
        $insert->execute([
            ':code_tienda' => trim((string) $payload['code_tienda']),
            ':identificador' => trim((string) ($payload['identificador'] ?? '')) ?: null,
            ':nombre_tienda' => trim((string) $payload['nombre_tienda']),
            ':direccion_tienda' => trim((string) ($payload['direccion_tienda'] ?? '')) ?: null,
            ':contact_tienda' => trim((string) ($payload['contact_tienda'] ?? '')) ?: null,
            ':phone_tienda' => trim((string) ($payload['phone_tienda'] ?? '')) ?: null,
            ':rfc_tienda' => trim((string) ($payload['rfc_tienda'] ?? '')) ?: null,
            ':responsable' => trim((string) ($payload['responsable'] ?? '')) ?: null,
            ':usuario' => trim((string) $payload['usuario']),
            ':password' => password_hash((string) $payload['password'], PASSWORD_DEFAULT),
        ]);

        json_response([
            'ok' => true,
            'configured' => true,
        ], 201);
    }

    json_error('Metodo no permitido', 405);
} catch (Throwable $exception) {
    json_error($exception->getMessage(), 500);
}
