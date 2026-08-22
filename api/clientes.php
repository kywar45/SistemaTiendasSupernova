<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/request.php';
require __DIR__ . '/src/database.php';

allow_cors();

function clean_text(?string $value): ?string
{
    $text = trim((string) $value);

    return $text !== '' ? $text : null;
}

function client_detail(PDO $database, int $clientId): array
{
    $clientStmt = $database->prepare(
        'SELECT id, nombre, rfc, telefono, active, created, updated
         FROM clientes
         WHERE id = ?
         LIMIT 1'
    );
    $clientStmt->execute([$clientId]);
    $client = $clientStmt->fetch();

    if (!$client) {
        json_error('Cliente no encontrado', 404);
    }

    $salesStmt = $database->prepare(
        "SELECT
            f.id,
            f.folio,
            f.fecha,
            f.monto_nota,
            f.monto_nota - COALESCE(dv.total_devuelto, 0) AS monto_neto,
            COALESCE(dv.total_devuelto, 0) AS total_devuelto,
            COALESCE(tp.pago_principal, 'Sin pago') AS pago_principal,
            f.modificada,
            f.eliminada
         FROM folios f
         LEFT JOIN (
            SELECT id_folio, SUM(monto_devolver) AS total_devuelto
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
         WHERE f.id_cliente = ? AND f.eliminada = 0
         ORDER BY f.folio DESC
         LIMIT 100"
    );
    $salesStmt->execute([$clientId]);
    $sales = $salesStmt->fetchAll();

    $topStmt = $database->prepare(
        "SELECT
            rp.codigo,
            rp.producto,
            SUM(rp.cantidad - COALESCE(dv.cantidad_devuelta, 0)) AS cantidad_total,
            SUM((rp.cantidad - COALESCE(dv.cantidad_devuelta, 0)) * rp.costo_venta) AS importe_total,
            COUNT(DISTINCT rp.id_folio) AS notas
         FROM registro_pedidos rp
         INNER JOIN folios f ON f.id = rp.id_folio
         LEFT JOIN (
            SELECT id_registro_pedido, SUM(cantidad) AS cantidad_devuelta
            FROM devoluciones_ventas
            GROUP BY id_registro_pedido
         ) dv ON dv.id_registro_pedido = rp.id
         WHERE f.id_cliente = ? AND f.eliminada = 0
         GROUP BY rp.codigo, rp.producto
         HAVING cantidad_total > 0
         ORDER BY cantidad_total DESC, importe_total DESC
         LIMIT 10"
    );
    $topStmt->execute([$clientId]);
    $topProducts = $topStmt->fetchAll();

    $summaryStmt = $database->prepare(
        "SELECT
            COUNT(*) AS compras,
            COALESCE(SUM(f.monto_nota - COALESCE(dv.total_devuelto, 0)), 0) AS total_compras,
            COALESCE(SUM(COALESCE(dv.total_devuelto, 0)), 0) AS total_devuelto,
            MAX(f.fecha) AS ultima_compra
         FROM folios f
         LEFT JOIN (
            SELECT id_folio, SUM(monto_devolver) AS total_devuelto
            FROM devoluciones_ventas
            GROUP BY id_folio
         ) dv ON dv.id_folio = f.id
         WHERE f.id_cliente = ? AND f.eliminada = 0"
    );
    $summaryStmt->execute([$clientId]);

    return [
        'cliente' => $client,
        'resumen' => $summaryStmt->fetch(),
        'compras' => $sales,
        'top_productos' => $topProducts,
    ];
}

try {
    $database = db();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $id = int_param('id');

        if ($id) {
            json_response([
                'ok' => true,
                'data' => client_detail($database, $id),
            ]);
        }

        $search = trim((string) ($_GET['q'] ?? ''));
        $params = [];
        $where = 'WHERE c.active = 1';

        if ($search !== '') {
            $where .= ' AND (c.nombre LIKE :q OR c.rfc LIKE :q OR c.telefono LIKE :q)';
            $params[':q'] = '%' . $search . '%';
        }

        $stmt = $database->prepare(
            "SELECT
                c.id,
                c.nombre,
                c.rfc,
                c.telefono,
                c.created,
                c.updated,
                COUNT(f.id) AS compras,
                COALESCE(SUM(f.monto_nota - COALESCE(dv.total_devuelto, 0)), 0) AS total_compras,
                MAX(f.fecha) AS ultima_compra
             FROM clientes c
             LEFT JOIN folios f ON f.id_cliente = c.id AND f.eliminada = 0
             LEFT JOIN (
                SELECT id_folio, SUM(monto_devolver) AS total_devuelto
                FROM devoluciones_ventas
                GROUP BY id_folio
             ) dv ON dv.id_folio = f.id
             $where
             GROUP BY c.id
             ORDER BY c.nombre ASC"
        );
        $stmt->execute($params);

        json_response([
            'ok' => true,
            'data' => $stmt->fetchAll(),
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_input();
        $name = clean_text($input['nombre'] ?? null);

        if (!$name) {
            json_error('El nombre del cliente es obligatorio', 422);
        }

        $stmt = $database->prepare(
            'INSERT INTO clientes (nombre, rfc, telefono)
             VALUES (?, ?, ?)'
        );
        $stmt->execute([
            $name,
            clean_text($input['rfc'] ?? null),
            clean_text($input['telefono'] ?? null),
        ]);

        json_response([
            'ok' => true,
            'data' => [
                'id' => (int) $database->lastInsertId(),
            ],
        ], 201);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        $input = json_input();
        $id = (int) ($input['id'] ?? 0);
        $name = clean_text($input['nombre'] ?? null);

        if ($id < 1) {
            json_error('Cliente invalido', 422);
        }

        if (!$name) {
            json_error('El nombre del cliente es obligatorio', 422);
        }

        $stmt = $database->prepare(
            'UPDATE clientes
             SET nombre = ?, rfc = ?, telefono = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $name,
            clean_text($input['rfc'] ?? null),
            clean_text($input['telefono'] ?? null),
            $id,
        ]);

        json_response([
            'ok' => true,
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        $id = int_param('id');

        if (!$id) {
            json_error('Cliente invalido', 422);
        }

        $stmt = $database->prepare('UPDATE clientes SET active = 0 WHERE id = ?');
        $stmt->execute([$id]);

        json_response([
            'ok' => true,
        ]);
    }

    json_error('Metodo no permitido', 405);
} catch (Throwable $exception) {
    json_error($exception->getMessage(), 500);
}
