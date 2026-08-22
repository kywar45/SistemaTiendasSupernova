<?php

define('ACCESS_ALLOWED', true);

require_once __DIR__ . '/../private/security.php';
require_once __DIR__ . '/../Bd/conexion.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'ok' => false,
        'error' => 'Metodo no permitido',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $con->set_charset('utf8mb4');

    $sql = "SELECT
            id,
            codigo,
            COALESCE(NULLIF(TRIM(nombre), ''), codigo) AS nombre,
            COALESCE(NULLIF(TRIM(des_tiendas), ''), NULLIF(TRIM(descripcion), ''), '') AS descripcion
        FROM productos
        WHERE codigo IS NOT NULL
            AND TRIM(codigo) <> ''
        ORDER BY codigo ASC, id ASC";

    $result = $con->query($sql);
    $productos = [];
    $vistos = [];

    while ($row = $result->fetch_assoc()) {
        $codigo = trim((string) $row['codigo']);
        $nombre = trim((string) ($row['nombre'] ?: $codigo));
        $descripcion = trim((string) ($row['descripcion'] ?: ''));
        $clave = strtolower(preg_replace('/\s+/', ' ', $codigo . '|' . $nombre . '|' . $descripcion));

        if (isset($vistos[$clave])) {
            continue;
        }

        $vistos[$clave] = true;

        $productos[] = [
            'id' => isset($row['id']) ? (int) $row['id'] : null,
            'codigo' => $codigo,
            'nombre' => $nombre,
            'descripcion' => $descripcion,
        ];
    }

    echo json_encode([
        'ok' => true,
        'total' => count($productos),
        'data' => $productos,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    http_response_code(500);

    echo json_encode([
        'ok' => false,
        'error' => $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
