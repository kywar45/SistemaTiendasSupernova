<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/request.php';
require __DIR__ . '/src/database.php';

allow_cors();

function product_price(array $product, int $quantity): array
{
    if (
        strtolower((string) ($product['descuento'] ?? 'no')) === 'si'
        && (float) ($product['descuento_general'] ?? 0) > 0
    ) {
        return ['precio' => (float) $product['descuento_general'], 'tipo_precio' => 'oferta'];
    }

    if ($quantity >= (int) $product['topec'] && (float) $product['precioc'] > 0) {
        return ['precio' => (float) $product['precioc'], 'tipo_precio' => 'caja'];
    }

    if ($quantity >= (int) $product['topem'] && (float) $product['preciom'] > 0) {
        return ['precio' => (float) $product['preciom'], 'tipo_precio' => 'mayoreo'];
    }

    return ['precio' => (float) $product['preciou'], 'tipo_precio' => 'unidad'];
}

function same_price(float $price, mixed $reference): bool
{
    $referencePrice = (float) $reference;

    return $referencePrice > 0 && abs($price - $referencePrice) < 0.01;
}

function classify_manual_price(array $product, float $price): string
{
    $references = [
        'preciou' => 'unidad',
        'preciom' => 'mayoreo',
        'precioc' => 'caja',
        'descuento_general' => 'oferta',
        'descuento_especial' => 'oferta_especial',
        'precio_costo' => 'costo',
    ];

    foreach ($references as $field => $type) {
        if (same_price($price, $product[$field] ?? 0)) {
            return $type;
        }
    }

    return 'costo';
}

function ticket_items(PDO $database, int $ticketId): array
{
    $stmt = $database->prepare(
        'SELECT
            pt.id,
            pt.id_ticket,
            pt.codigo,
            pt.descripcion AS nombre,
            pt.cantidad,
            pt.precio,
            pt.tipo_precio AS tipoPrecio,
            COALESCE(a.existencia, 0) AS almacen,
            COALESCE(p.preciou, 0) AS precioUnidad,
            COALESCE(p.preciom, 0) AS precioMayoreo,
            COALESCE(p.precioc, 0) AS precioCaja,
            COALESCE(p.topem, 0) AS topeMayoreo,
            COALESCE(p.topec, 0) AS topeCaja,
            COALESCE(p.descuento_general, 0) AS precioOfertaGeneral,
            COALESCE(p.descuento_especial, 0) AS precioOfertaEspecial,
            COALESCE(p.precio_costo, 0) AS precioCosto,
            (pt.cantidad * pt.precio) AS importe
         FROM pedido_temporal pt
         LEFT JOIN almacen a ON a.codigo = pt.codigo
         LEFT JOIN productos p ON p.codigo = pt.codigo
         WHERE pt.id_ticket = ?
         ORDER BY pt.id ASC'
    );
    $stmt->execute([$ticketId]);

    return $stmt->fetchAll();
}

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $database = db();

    if ($method === 'GET') {
        $ticketId = int_param('id_ticket');

        if ($ticketId === null) {
            json_error('Ticket requerido', 422);
        }

        json_response([
            'ok' => true,
            'data' => ticket_items($database, $ticketId),
        ]);
    }

    if ($method === 'POST') {
        $payload = json_input();
        $ticketId = isset($payload['id_ticket']) ? (int) $payload['id_ticket'] : null;
        $codigo = trim((string) ($payload['codigo'] ?? ''));

        if (!$ticketId || $codigo === '') {
            json_error('Ticket y codigo requeridos', 422);
        }

        $ticket = $database->prepare('SELECT id FROM tickets WHERE id = ?');
        $ticket->execute([$ticketId]);

        if (!$ticket->fetch()) {
            json_error('Ticket no encontrado', 404);
        }

        $productStmt = $database->prepare(
            'SELECT codigo, des_tiendas, preciou, preciom, precioc, topem, topec, descuento, descuento_general
             FROM productos
             WHERE active = 1 AND codigo = ?'
        );
        $productStmt->execute([$codigo]);
        $product = $productStmt->fetch();

        if (!$product) {
            json_error('Producto no encontrado', 404);
        }

        $database->beginTransaction();

        $existingStmt = $database->prepare(
            'SELECT id, cantidad, precio, tipo_precio
             FROM pedido_temporal
             WHERE id_ticket = ? AND codigo = ?
             FOR UPDATE'
        );
        $existingStmt->execute([$ticketId, $codigo]);
        $existing = $existingStmt->fetch();

        $quantity = $existing ? ((int) $existing['cantidad'] + 1) : 1;
        $price = $existing && $existing['tipo_precio'] === 'costo'
            ? ['precio' => (float) $existing['precio'], 'tipo_precio' => 'costo']
            : product_price($product, $quantity);

        if ($existing) {
            $update = $database->prepare(
                'UPDATE pedido_temporal
                 SET cantidad = :cantidad, precio = :precio, tipo_precio = :tipo_precio
                 WHERE id = :id'
            );
            $update->execute([
                ':cantidad' => $quantity,
                ':precio' => $price['precio'],
                ':tipo_precio' => $price['tipo_precio'],
                ':id' => $existing['id'],
            ]);
        } else {
            $insert = $database->prepare(
                'INSERT INTO pedido_temporal (id_ticket, codigo, descripcion, cantidad, precio, tipo_precio)
                 VALUES (:id_ticket, :codigo, :descripcion, :cantidad, :precio, :tipo_precio)'
            );
            $insert->execute([
                ':id_ticket' => $ticketId,
                ':codigo' => $product['codigo'],
                ':descripcion' => $product['des_tiendas'],
                ':cantidad' => $quantity,
                ':precio' => $price['precio'],
                ':tipo_precio' => $price['tipo_precio'],
            ]);
        }

        $database->commit();

        json_response([
            'ok' => true,
            'data' => ticket_items($database, $ticketId),
        ], 201);
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $payload = json_input();

        if (($payload['action'] ?? null) === 'manual_price') {
            $ticketId = isset($payload['id_ticket']) ? (int) $payload['id_ticket'] : null;
            $itemId = isset($payload['id']) ? (int) $payload['id'] : null;
            $price = isset($payload['precio']) ? (float) $payload['precio'] : null;

            if (!$ticketId || !$itemId || $price === null || $price < 0) {
                json_error('Ticket, producto y precio requeridos', 422);
            }

            $itemStmt = $database->prepare(
                'SELECT pt.id, pt.codigo, p.preciou, p.preciom, p.precioc,
                    p.descuento_general, p.descuento_especial, p.precio_costo
                 FROM pedido_temporal pt
                 INNER JOIN productos p ON p.codigo = pt.codigo
                 WHERE pt.id = ? AND pt.id_ticket = ? AND p.active = 1'
            );
            $itemStmt->execute([$itemId, $ticketId]);
            $item = $itemStmt->fetch();

            if (!$item) {
                json_error('Producto del ticket no encontrado', 404);
            }

            $priceType = classify_manual_price($item, $price);

            $update = $database->prepare(
                'UPDATE pedido_temporal
                 SET precio = :precio, tipo_precio = :tipo_precio
                 WHERE id = :id AND id_ticket = :id_ticket'
            );
            $update->execute([
                ':precio' => $price,
                ':tipo_precio' => $priceType,
                ':id' => $itemId,
                ':id_ticket' => $ticketId,
            ]);

            json_response([
                'ok' => true,
                'data' => ticket_items($database, $ticketId),
            ]);
        }

        if (($payload['action'] ?? null) === 'cycle_price') {
            $ticketId = isset($payload['id_ticket']) ? (int) $payload['id_ticket'] : null;
            $itemId = isset($payload['id']) ? (int) $payload['id'] : null;

            if (!$ticketId || !$itemId) {
                json_error('Ticket y producto requeridos', 422);
            }

            $database->beginTransaction();

            $itemStmt = $database->prepare(
                'SELECT id, codigo, tipo_precio
                 FROM pedido_temporal
                 WHERE id = ? AND id_ticket = ?
                 FOR UPDATE'
            );
            $itemStmt->execute([$itemId, $ticketId]);
            $item = $itemStmt->fetch();

            if (!$item) {
                $database->rollBack();
                json_error('Producto del ticket no encontrado', 404);
            }

            $productStmt = $database->prepare(
                'SELECT codigo, preciou, preciom, precioc, descuento, descuento_general
                 FROM productos
                 WHERE active = 1 AND codigo = ?'
            );
            $productStmt->execute([$item['codigo']]);
            $product = $productStmt->fetch();

            if (!$product) {
                $database->rollBack();
                json_error('Producto no encontrado', 404);
            }

            $isOffer = strtolower((string) ($product['descuento'] ?? 'no')) === 'si'
                && (float) ($product['descuento_general'] ?? 0) > 0;

            if (!$isOffer && $item['tipo_precio'] !== 'oferta') {
                $priceTypes = [
                    'unidad' => ['next' => 'mayoreo', 'field' => 'preciom'],
                    'mayoreo' => ['next' => 'caja', 'field' => 'precioc'],
                    'caja' => ['next' => 'unidad', 'field' => 'preciou'],
                ];
                $currentType = $item['tipo_precio'];
                $nextType = $priceTypes[$currentType]['next'] ?? 'unidad';
                $priceField = $priceTypes[$currentType]['field'] ?? 'preciou';

                $update = $database->prepare(
                    'UPDATE pedido_temporal
                     SET precio = :precio, tipo_precio = :tipo_precio
                     WHERE id = :id'
                );
                $update->execute([
                    ':precio' => (float) $product[$priceField],
                    ':tipo_precio' => $nextType,
                    ':id' => $itemId,
                ]);
            }

            $database->commit();

            json_response([
                'ok' => true,
                'data' => ticket_items($database, $ticketId),
            ]);
        }

        $ticketId = isset($payload['id_ticket']) ? (int) $payload['id_ticket'] : null;
        $itemId = isset($payload['id']) ? (int) $payload['id'] : null;
        $quantity = isset($payload['cantidad']) ? (int) $payload['cantidad'] : null;

        if (!$ticketId || !$itemId || !$quantity || $quantity < 1) {
            json_error('Ticket, producto y cantidad requeridos', 422);
        }

        $database->beginTransaction();

        $itemStmt = $database->prepare(
            'SELECT pt.id, pt.codigo, pt.precio, pt.tipo_precio
             FROM pedido_temporal pt
             WHERE pt.id = ? AND pt.id_ticket = ?
             FOR UPDATE'
        );
        $itemStmt->execute([$itemId, $ticketId]);
        $item = $itemStmt->fetch();

        if (!$item) {
            $database->rollBack();
            json_error('Producto del ticket no encontrado', 404);
        }

        $productStmt = $database->prepare(
            'SELECT codigo, preciou, preciom, precioc, topem, topec, descuento, descuento_general
             FROM productos
             WHERE active = 1 AND codigo = ?'
        );
        $productStmt->execute([$item['codigo']]);
        $product = $productStmt->fetch();

        if (!$product) {
            $database->rollBack();
            json_error('Producto no encontrado', 404);
        }

        $price = $item['tipo_precio'] === 'costo'
            ? ['precio' => (float) $item['precio'], 'tipo_precio' => 'costo']
            : product_price($product, $quantity);
        $update = $database->prepare(
            'UPDATE pedido_temporal
             SET cantidad = :cantidad, precio = :precio, tipo_precio = :tipo_precio
             WHERE id = :id'
        );
        $update->execute([
            ':cantidad' => $quantity,
            ':precio' => $price['precio'],
            ':tipo_precio' => $price['tipo_precio'],
            ':id' => $itemId,
        ]);

        $database->commit();

        json_response([
            'ok' => true,
            'data' => ticket_items($database, $ticketId),
        ]);
    }

    if ($method === 'DELETE') {
        $ticketId = int_param('id_ticket');
        $itemId = int_param('id');

        if ($ticketId === null || $itemId === null) {
            json_error('Ticket y producto requeridos', 422);
        }

        $delete = $database->prepare('DELETE FROM pedido_temporal WHERE id = ? AND id_ticket = ?');
        $delete->execute([$itemId, $ticketId]);

        if ($delete->rowCount() === 0) {
            json_error('Producto del ticket no encontrado', 404);
        }

        json_response([
            'ok' => true,
            'data' => ticket_items($database, $ticketId),
        ]);
    }

    json_error('Metodo no permitido', 405);
} catch (Throwable $exception) {
    if (isset($database) && $database instanceof PDO && $database->inTransaction()) {
        $database->rollBack();
    }

    json_error($exception->getMessage(), 500);
}
