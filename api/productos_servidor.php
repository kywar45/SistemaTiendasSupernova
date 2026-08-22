<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/database.php';

allow_cors();

function fetch_remote_products(string $url): array
{
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 45,
            'header' => "Accept: application/json\r\n",
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
        ],
    ]);

    $raw = file_get_contents($url, false, $context);

    if ($raw === false) {
        throw new RuntimeException('No se pudo consultar el servidor de productos');
    }

    $payload = json_decode($raw, true);

    if (!is_array($payload)) {
        throw new RuntimeException('Respuesta invalida del servidor de productos');
    }

    if (($payload['ok'] ?? false) !== true || !is_array($payload['data'] ?? null)) {
        throw new RuntimeException($payload['error'] ?? 'Respuesta invalida del servidor de productos');
    }

    return $payload['data'];
}

function normalize_text(string $value): string
{
    $text = trim($value);
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

    return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        json_error('Metodo no permitido', 405);
    }

    $search = normalize_text((string) ($_GET['q'] ?? ''));
    $config = require __DIR__ . '/src/config.php';
    $productsUrl = $config['sync']['productos_pedidos_url'] ?? null;

    if (!$productsUrl) {
        throw new RuntimeException('No esta configurado el endpoint de productos para pedidos');
    }

    $products = fetch_remote_products($productsUrl);
    $filtered = [];
    $seen = [];

    foreach ($products as $product) {
        $code = trim((string) ($product['codigo'] ?? ''));
        $name = trim((string) ($product['nombre'] ?? $code));
        $description = trim((string) ($product['descripcion'] ?? ''));

        if ($code === '') {
            continue;
        }

        if ($search !== '') {
            $haystack = normalize_text($code . ' ' . $name . ' ' . $description);

            if (!str_contains($haystack, $search)) {
                continue;
            }
        }

        $dedupeKey = normalize_text($code . '|' . $name . '|' . $description);

        if (isset($seen[$dedupeKey])) {
            continue;
        }

        $seen[$dedupeKey] = true;

        $filtered[] = [
            'id_producto' => null,
            'id_producto_servidor' => $product['id'] ?? null,
            'codigo' => $code,
            'nombre' => $name !== '' ? $name : $code,
            'descripcion' => $description,
        ];

    }

    if ($filtered) {
        $codes = array_column($filtered, 'codigo');
        $placeholders = implode(',', array_fill(0, count($codes), '?'));
        $stmt = db()->prepare("SELECT id, codigo FROM productos WHERE codigo IN ($placeholders)");
        $stmt->execute($codes);
        $localIds = [];

        foreach ($stmt->fetchAll() as $row) {
            $localIds[$row['codigo']] = (int) $row['id'];
        }

        foreach ($filtered as &$product) {
            $product['id_producto'] = $localIds[$product['codigo']] ?? null;
        }
        unset($product);
    }

    json_response([
        'ok' => true,
        'data' => $filtered,
    ]);
} catch (Throwable $exception) {
    json_error($exception->getMessage(), 500);
}
