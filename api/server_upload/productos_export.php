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
        'error' => 'Metodo no permitido'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function decimal_expr(string $field): string
{
    return "MAX(CAST(NULLIF(REPLACE($field, ',', ''), '') AS DECIMAL(12,2)))";
}

try {

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $con->set_charset('utf8mb4');

    $sql = sprintf(
        "SELECT
            codigo,
            COALESCE(
                NULLIF(MAX(TRIM(des_tiendas)), ''),
                NULLIF(MAX(TRIM(nombre)), ''),
                codigo
            ) AS des_tiendas,

            COALESCE(%s, 0) AS preciou,
            COALESCE(%s, 0) AS preciom,
            COALESCE(%s, 0) AS precioc,

            COALESCE(MAX(topem), 0) AS topem,
            COALESCE(MAX(topec), 0) AS topec,

            COALESCE(%s, 0) AS precio_costo,

            COALESCE(MAX(descuento_general), 0) AS descuento_general,
            COALESCE(MAX(descuento_especial), 0) AS descuento_especial,

            CASE
                WHEN MAX(
                    CASE
                        WHEN LOWER(TRIM(descuento)) IN ('si','sí','1','yes')
                        THEN 1
                        ELSE 0
                    END
                ) = 1
                THEN 'si'
                ELSE 'no'
            END AS descuento,

            COUNT(*) AS variantes

        FROM productos

        WHERE codigo IS NOT NULL
            AND TRIM(codigo) <> ''
            

        GROUP BY codigo

        ORDER BY codigo ASC",

        decimal_expr('preciou'),
        decimal_expr('preciom'),
        decimal_expr('precioc'),
        decimal_expr('precio_costo')
    );

    $result = $con->query($sql);

    $productos = [];

    while ($row = $result->fetch_assoc()) {

        $productos[] = [
            'codigo' => $row['codigo'],
            'des_tiendas' => $row['des_tiendas'],
            'preciou' => (float)$row['preciou'],
            'preciom' => (float)$row['preciom'],
            'precioc' => (float)$row['precioc'],
            'topem' => (int)$row['topem'],
            'topec' => (int)$row['topec'],
            'precio_costo' => (float)$row['precio_costo'],
            'descuento_general' => (float)$row['descuento_general'],
            'descuento_especial' => (float)$row['descuento_especial'],
            'descuento' => $row['descuento'],
            'variantes' => (int)$row['variantes']
        ];
    }

    echo json_encode([
        'ok' => true,
        'total' => count($productos),
        'data' => $productos
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $exception) {

    http_response_code(500);

    echo json_encode([
        'ok' => false,
        'error' => $exception->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
