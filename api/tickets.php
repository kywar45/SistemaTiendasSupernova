<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/request.php';
require __DIR__ . '/src/database.php';

allow_cors();

try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $stmt = db()->query(
            'SELECT
                t.id,
                t.nombre,
                t.id_cliente,
                c.nombre AS cliente_nombre,
                t.posicion,
                t.observaciones,
                t.created,
                t.updated
             FROM tickets t
             LEFT JOIN clientes c ON c.id = t.id_cliente
             ORDER BY t.posicion ASC, t.id ASC'
        );

        json_response([
            'ok' => true,
            'data' => $stmt->fetchAll(),
        ]);
    }

    if ($method === 'POST') {
        $payload = json_input();
        $idCliente = isset($payload['id_cliente']) && $payload['id_cliente'] !== ''
            ? (int) $payload['id_cliente']
            : null;
        $observaciones = trim((string) ($payload['observaciones'] ?? ''));

        $database = db();
        $database->beginTransaction();

        $clienteNombre = null;
        if ($idCliente !== null) {
            $clienteStmt = $database->prepare('SELECT nombre FROM clientes WHERE id = ? AND active = 1');
            $clienteStmt->execute([$idCliente]);
            $cliente = $clienteStmt->fetch();

            if (!$cliente) {
                $database->rollBack();
                json_error('Cliente no encontrado', 422);
            }

            $clienteNombre = $cliente['nombre'];
        }

        $nextPosition = (int) $database->query('SELECT COALESCE(MAX(posicion), 0) + 1 FROM tickets')->fetchColumn();
        $nombre = $clienteNombre ?: sprintf('Ticket %d', $nextPosition);

        $insert = $database->prepare(
            'INSERT INTO tickets (nombre, id_cliente, posicion, observaciones)
             VALUES (:nombre, :id_cliente, :posicion, :observaciones)'
        );
        $insert->execute([
            ':nombre' => $nombre,
            ':id_cliente' => $idCliente,
            ':posicion' => $nextPosition,
            ':observaciones' => $observaciones !== '' ? $observaciones : null,
        ]);

        $id = (int) $database->lastInsertId();
        $database->commit();

        json_response([
            'ok' => true,
            'data' => [
                'id' => $id,
                'nombre' => $nombre,
                'id_cliente' => $idCliente,
                'cliente_nombre' => $clienteNombre,
                'posicion' => $nextPosition,
                'observaciones' => $observaciones !== '' ? $observaciones : null,
            ],
        ], 201);
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $payload = json_input();

        if (($payload['action'] ?? null) === 'reorder') {
            $ids = $payload['ids'] ?? [];

            if (!is_array($ids) || count($ids) === 0) {
                json_error('Orden de tickets requerido', 422);
            }

            $ids = array_values(array_unique(array_map('intval', $ids)));

            if (in_array(0, $ids, true)) {
                json_error('Orden de tickets invalido', 422);
            }

            $database = db();
            $database->beginTransaction();

            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $countStmt = $database->prepare("SELECT COUNT(*) FROM tickets WHERE id IN ($placeholders)");
            $countStmt->execute($ids);

            if ((int) $countStmt->fetchColumn() !== count($ids)) {
                $database->rollBack();
                json_error('Uno o mas tickets no existen', 422);
            }

            $update = $database->prepare('UPDATE tickets SET posicion = ? WHERE id = ?');

            foreach ($ids as $index => $ticketId) {
                $update->execute([$index + 1, $ticketId]);
            }

            $database->commit();

            json_response([
                'ok' => true,
                'message' => 'Tickets reordenados',
            ]);
        }

        if (($payload['action'] ?? null) === 'update_notes') {
            $id = isset($payload['id']) ? (int) $payload['id'] : null;
            $observaciones = trim((string) ($payload['observaciones'] ?? ''));

            if (!$id) {
                json_error('ID requerido', 422);
            }

            $update = db()->prepare(
                'UPDATE tickets
                 SET observaciones = :observaciones
                 WHERE id = :id'
            );
            $update->execute([
                ':observaciones' => $observaciones !== '' ? $observaciones : null,
                ':id' => $id,
            ]);

            if ($update->rowCount() === 0) {
                $exists = db()->prepare('SELECT id FROM tickets WHERE id = ?');
                $exists->execute([$id]);

                if (!$exists->fetch()) {
                    json_error('Ticket no encontrado', 404);
                }
            }

            json_response([
                'ok' => true,
                'data' => [
                    'id' => $id,
                    'observaciones' => $observaciones !== '' ? $observaciones : null,
                ],
            ]);
        }

        $id = isset($payload['id']) ? (int) $payload['id'] : null;
        $idCliente = array_key_exists('id_cliente', $payload)
            && $payload['id_cliente'] !== null
            && $payload['id_cliente'] !== ''
            ? (int) $payload['id_cliente']
            : null;

        if (!$id) {
            json_error('ID requerido', 422);
        }

        $database = db();
        $database->beginTransaction();

        $exists = $database->prepare('SELECT id FROM tickets WHERE id = ?');
        $exists->execute([$id]);

        if (!$exists->fetch()) {
            $database->rollBack();
            json_error('Ticket no encontrado', 404);
        }

        $clienteNombre = null;
        if ($idCliente !== null) {
            $clienteStmt = $database->prepare('SELECT nombre FROM clientes WHERE id = ? AND active = 1');
            $clienteStmt->execute([$idCliente]);
            $cliente = $clienteStmt->fetch();

            if (!$cliente) {
                $database->rollBack();
                json_error('Cliente no encontrado', 422);
            }

            $clienteNombre = $cliente['nombre'];
        }

        $nombre = $clienteNombre ?: trim((string) ($payload['nombre'] ?? ''));

        if ($nombre === '') {
            $database->rollBack();
            json_error('Nombre requerido', 422);
        }

        $update = $database->prepare(
            'UPDATE tickets
             SET nombre = :nombre, id_cliente = :id_cliente
             WHERE id = :id'
        );
        $update->execute([
            ':nombre' => $nombre,
            ':id_cliente' => $idCliente,
            ':id' => $id,
        ]);

        $database->commit();

        json_response([
            'ok' => true,
            'data' => [
                'id' => $id,
                'nombre' => $nombre,
                'id_cliente' => $idCliente,
                'cliente_nombre' => $clienteNombre,
            ],
        ]);
    }

    if ($method === 'DELETE') {
        $id = int_param('id');

        if ($id === null) {
            json_error('ID requerido', 422);
        }

        $database = db();
        $database->beginTransaction();

        $delete = $database->prepare('DELETE FROM tickets WHERE id = ?');
        $delete->execute([$id]);

        if ($delete->rowCount() === 0) {
            $database->rollBack();
            json_error('Ticket no encontrado', 404);
        }

        $ids = $database->query('SELECT id FROM tickets ORDER BY posicion ASC, id ASC')->fetchAll();
        $update = $database->prepare('UPDATE tickets SET posicion = ? WHERE id = ?');

        foreach ($ids as $index => $ticket) {
            $update->execute([$index + 1, $ticket['id']]);
        }

        $database->commit();

        json_response([
            'ok' => true,
            'message' => 'Ticket eliminado',
        ]);
    }

    json_error('Metodo no permitido', 405);
} catch (Throwable $exception) {
    if (isset($database) && $database instanceof PDO && $database->inTransaction()) {
        $database->rollBack();
    }

    json_error($exception->getMessage(), 500);
}
