<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/request.php';
require __DIR__ . '/src/database.php';

allow_cors();

const PEDIDO_TYPES = ['tienda', 'cliente'];
const PEDIDO_STATUSES = ['Preparando', 'procesado pero no subido', 'procesado y subido'];

function pedido_row(PDO $database, int $id): array
{
    $stmt = $database->prepare(
        'SELECT
            p.id,
            p.folio_pedido,
            p.tipo_pedido,
            p.id_cliente,
            p.nombre_cliente,
            c.rfc AS cliente_rfc,
            c.telefono AS cliente_telefono,
            p.observaciones,
            p.fecha_creacion,
            p.fecha_subida,
            p.estatus_proceso,
            p.created,
            p.updated
         FROM pedidos p
         LEFT JOIN clientes c ON c.id = p.id_cliente
         WHERE p.id = ?
         LIMIT 1'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row) {
        json_error('Pedido no encontrado', 404);
    }

    return $row;
}

try {
    $database = db();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $id = int_param('id');

        if ($id) {
            json_response([
                'ok' => true,
                'data' => [
                    'pedido' => pedido_row($database, $id),
                    'productos' => [],
                ],
            ]);
        }

        $search = trim((string) ($_GET['q'] ?? ''));

        $params = [
            ':estatus' => PEDIDO_STATUSES[0],
        ];
        $where = 'WHERE p.estatus_proceso = :estatus';

        if ($search !== '') {
            $where .= ' AND (CAST(p.folio_pedido AS CHAR) LIKE :q OR p.nombre_cliente LIKE :q OR p.observaciones LIKE :q OR p.tipo_pedido LIKE :q OR p.estatus_proceso LIKE :q OR c.rfc LIKE :q OR c.telefono LIKE :q)';
            $params[':q'] = '%' . $search . '%';
        }

        $stmt = $database->prepare(
            "SELECT
                p.id,
                p.folio_pedido,
                p.tipo_pedido,
                p.id_cliente,
                p.nombre_cliente,
                c.rfc AS cliente_rfc,
                c.telefono AS cliente_telefono,
                p.observaciones,
                p.fecha_creacion,
                p.fecha_subida,
                p.estatus_proceso,
                p.created,
                p.updated
             FROM pedidos p
             LEFT JOIN clientes c ON c.id = p.id_cliente
             $where
             ORDER BY p.folio_pedido DESC"
        );
        $stmt->execute($params);

        json_response([
            'ok' => true,
            'data' => $stmt->fetchAll(),
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_input();
        $type = trim((string) ($input['tipo_pedido'] ?? ''));
        $customerId = (int) ($input['id_cliente'] ?? 0);
        $notes = trim((string) ($input['observaciones'] ?? ''));

        if (!in_array($type, PEDIDO_TYPES, true)) {
            json_error('Tipo de pedido invalido', 422);
        }

        $customer = null;

        if ($type === 'cliente') {
            if ($customerId < 1) {
                json_error('Selecciona el cliente', 422);
            }

            $customerStmt = $database->prepare(
                'SELECT id, nombre
                 FROM clientes
                 WHERE id = ? AND active = 1
                 LIMIT 1'
            );
            $customerStmt->execute([$customerId]);
            $customer = $customerStmt->fetch();

            if (!$customer) {
                json_error('Cliente no encontrado o inactivo', 422);
            }
        }

        $database->beginTransaction();

        try {
            $stmt = $database->prepare(
                'INSERT INTO pedidos (
                    folio_pedido,
                    tipo_pedido,
                    id_cliente,
                    nombre_cliente,
                    observaciones,
                    fecha_creacion,
                    estatus_proceso
                ) VALUES (NULL, ?, ?, ?, ?, NOW(), ?)'
            );
            $stmt->execute([
                $type,
                $customer ? (int) $customer['id'] : null,
                $customer ? $customer['nombre'] : null,
                $notes !== '' ? $notes : null,
                PEDIDO_STATUSES[0],
            ]);
            $id = (int) $database->lastInsertId();

            $update = $database->prepare('UPDATE pedidos SET folio_pedido = ? WHERE id = ?');
            $update->execute([$id, $id]);

            $database->commit();
        } catch (Throwable $exception) {
            $database->rollBack();
            throw $exception;
        }

        json_response([
            'ok' => true,
            'data' => pedido_row($database, $id),
        ], 201);
    }

    json_error('Metodo no permitido', 405);
} catch (Throwable $exception) {
    json_error($exception->getMessage(), 500);
}
