<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/database.php';

allow_cors();

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        json_error('Metodo no permitido', 405);
    }

    $search = trim((string) ($_GET['q'] ?? ''));

    if ($search !== '') {
        $stmt = db()->prepare(
            'SELECT p.*, COALESCE(a.existencia, 0) AS almacen
             FROM productos p
             LEFT JOIN almacen a ON a.codigo = p.codigo
             WHERE p.active = 1
                AND (p.codigo LIKE :codigo OR p.des_tiendas LIKE :descripcion)
             ORDER BY
                CASE
                    WHEN p.codigo = :exacto THEN 0
                    WHEN p.codigo LIKE :prefijo THEN 1
                    ELSE 2
                END,
                p.codigo ASC
             LIMIT 50'
        );
        $stmt->execute([
            ':codigo' => "%$search%",
            ':descripcion' => "%$search%",
            ':exacto' => $search,
            ':prefijo' => "$search%",
        ]);
    } else {
        $stmt = db()->query(
            'SELECT p.*, COALESCE(a.existencia, 0) AS almacen
             FROM productos p
             LEFT JOIN almacen a ON a.codigo = p.codigo
             WHERE p.active = 1
             ORDER BY p.codigo ASC
             LIMIT 100'
        );
    }

    json_response([
        'ok' => true,
        'data' => $stmt->fetchAll(),
    ]);
} catch (Throwable $exception) {
    json_error($exception->getMessage(), 500);
}
