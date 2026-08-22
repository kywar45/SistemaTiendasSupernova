<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/database.php';

allow_cors();

function fetch_remote_json(string $url): array
{
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 60,
            'header' => "Accept: application/json\r\n",
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
        ],
    ]);

    $raw = file_get_contents($url, false, $context);

    if ($raw === false) {
        throw new RuntimeException('No se pudo descargar el endpoint de productos');
    }

    $payload = json_decode($raw, true);

    if (!is_array($payload)) {
        throw new RuntimeException('El endpoint de productos no devolvio JSON valido');
    }

    if (($payload['ok'] ?? false) !== true || !isset($payload['data']) || !is_array($payload['data'])) {
        throw new RuntimeException($payload['error'] ?? 'Respuesta invalida del endpoint de productos');
    }

    return $payload['data'];
}

function money_value(mixed $value): float
{
    if ($value === null || $value === '') {
        return 0;
    }

    return (float) str_replace(',', '', (string) $value);
}

function int_value(mixed $value): int
{
    if ($value === null || $value === '') {
        return 0;
    }

    return max(0, (int) $value);
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_error('Metodo no permitido', 405);
    }

    $config = require __DIR__ . '/src/config.php';
    $productos = fetch_remote_json($config['sync']['productos_url']);

    $database = db();
    $database->beginTransaction();

    $upsert = $database->prepare(
        'INSERT INTO productos (
            codigo,
            des_tiendas,
            preciou,
            preciom,
            precioc,
            topem,
            topec,
            precio_costo,
            descuento_general,
            descuento_especial,
            descuento,
            variantes,
            synced_at,
            active
        ) VALUES (
            :codigo,
            :des_tiendas,
            :preciou,
            :preciom,
            :precioc,
            :topem,
            :topec,
            :precio_costo,
            :descuento_general,
            :descuento_especial,
            :descuento,
            :variantes,
            NOW(),
            1
        )
        ON DUPLICATE KEY UPDATE
            des_tiendas = VALUES(des_tiendas),
            preciou = VALUES(preciou),
            preciom = VALUES(preciom),
            precioc = VALUES(precioc),
            topem = VALUES(topem),
            topec = VALUES(topec),
            precio_costo = VALUES(precio_costo),
            descuento_general = VALUES(descuento_general),
            descuento_especial = VALUES(descuento_especial),
            descuento = VALUES(descuento),
            variantes = VALUES(variantes),
            synced_at = VALUES(synced_at),
            active = 1'
    );
    $ensureStock = $database->prepare(
        'INSERT IGNORE INTO almacen (codigo, existencia)
         VALUES (:codigo, 0)'
    );

    $syncedCodes = [];
    $count = 0;
    $createdStockRows = 0;

    foreach ($productos as $producto) {
        $codigo = trim((string) ($producto['codigo'] ?? ''));

        if ($codigo === '') {
            continue;
        }

        $desTiendas = trim((string) ($producto['des_tiendas'] ?? $codigo));
        $descuentoValue = strtolower(trim((string) ($producto['descuento'] ?? 'no')));
        $descuento = in_array($descuentoValue, ['si', 'sí', '1', 'yes'], true) ? 'si' : 'no';

        $upsert->execute([
            ':codigo' => $codigo,
            ':des_tiendas' => $desTiendas !== '' ? $desTiendas : $codigo,
            ':preciou' => money_value($producto['preciou'] ?? 0),
            ':preciom' => money_value($producto['preciom'] ?? 0),
            ':precioc' => money_value($producto['precioc'] ?? 0),
            ':topem' => int_value($producto['topem'] ?? 0),
            ':topec' => int_value($producto['topec'] ?? 0),
            ':precio_costo' => money_value($producto['precio_costo'] ?? 0),
            ':descuento_general' => money_value($producto['descuento_general'] ?? 0),
            ':descuento_especial' => money_value($producto['descuento_especial'] ?? 0),
            ':descuento' => $descuento,
            ':variantes' => max(1, int_value($producto['variantes'] ?? 1)),
        ]);
        $ensureStock->execute([':codigo' => $codigo]);

        $syncedCodes[] = $codigo;
        $count++;
        $createdStockRows += $ensureStock->rowCount();
    }

    if (count($syncedCodes) > 0) {
        $placeholders = implode(',', array_fill(0, count($syncedCodes), '?'));
        $deactivate = $database->prepare("UPDATE productos SET active = 0 WHERE codigo NOT IN ($placeholders)");
        $deactivate->execute($syncedCodes);
    }

    $database->commit();

    json_response([
        'ok' => true,
        'message' => 'Productos sincronizados',
        'total' => $count,
        'almacen_creado' => $createdStockRows,
    ]);
} catch (Throwable $exception) {
    if (isset($database) && $database instanceof PDO && $database->inTransaction()) {
        $database->rollBack();
    }

    json_error($exception->getMessage(), 500);
}
