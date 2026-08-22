<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/request.php';
require __DIR__ . '/src/database.php';

allow_cors();

function has_column(PDO $database, string $table, string $column): bool
{
    $stmt = $database->prepare(
        'SELECT COUNT(*)
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = ?
           AND COLUMN_NAME = ?'
    );
    $stmt->execute([$table, $column]);

    return (int) $stmt->fetchColumn() > 0;
}

function payment_rows(PDO $database, int $ticketId): array
{
    $hasBillingColumns = has_column($database, 'ticket_pagos', 'facturacion_porcentaje')
        && has_column($database, 'ticket_pagos', 'facturacion_impuesto');
    $billingSelect = $hasBillingColumns
        ? 'tp.facturacion_porcentaje, tp.facturacion_impuesto,'
        : 'NULL AS facturacion_porcentaje, 0 AS facturacion_impuesto,';

    $stmt = $database->prepare(
        "SELECT
            tp.id,
            tp.id_ticket,
            tp.id_folio,
            tp.folio,
            tp.tipo_pago,
            tp.id_banco,
            b.banco AS banco_nombre,
            tp.id_cuenta,
            c.cuenta AS cuenta_nombre,
            tp.descripcion,
            tp.monto,
            {$billingSelect}
            tp.created,
            tp.updated
         FROM ticket_pagos tp
         LEFT JOIN bancos b ON b.id = tp.id_banco
         LEFT JOIN cuentas c ON c.id = tp.id_cuenta
         WHERE tp.id_ticket = ? AND tp.id_folio IS NULL
            AND EXISTS (
                SELECT 1
                FROM pedido_temporal pt_exists
                WHERE pt_exists.id_ticket = tp.id_ticket
            )
            AND tp.updated >= (
                SELECT MIN(pt_current.created)
                FROM pedido_temporal pt_current
                WHERE pt_current.id_ticket = tp.id_ticket
            )
         ORDER BY tp.id ASC"
    );
    $stmt->execute([$ticketId]);

    return $stmt->fetchAll();
}

function next_folio_number(PDO $database): int
{
    $stmt = $database->prepare(
        'SELECT ultimo_folio
         FROM folios_consecutivo
         WHERE id = 1
         FOR UPDATE'
    );
    $stmt->execute();
    $current = $stmt->fetchColumn();

    if ($current === false) {
        $current = (int) $database->query(
            'SELECT GREATEST(
                COALESCE((SELECT MAX(folio) FROM folios), 0),
                COALESCE((SELECT MAX(folio) FROM registro_pedidos), 0),
                COALESCE((SELECT MAX(folio) FROM ticket_pagos), 0),
                COALESCE((
                    SELECT AUTO_INCREMENT - 1
                    FROM information_schema.TABLES
                    WHERE TABLE_SCHEMA = DATABASE()
                      AND TABLE_NAME = "folios"
                ), 0)
             )'
        )->fetchColumn();

        $insert = $database->prepare(
            'INSERT INTO folios_consecutivo (id, ultimo_folio) VALUES (1, ?)'
        );
        $insert->execute([$current]);
    }

    $next = ((int) $current) + 1;
    $update = $database->prepare('UPDATE folios_consecutivo SET ultimo_folio = ? WHERE id = 1');
    $update->execute([$next]);

    return $next;
}

function process_ticket_folio(PDO $database, int $ticketId, float $amount): array
{
    $ticketStmt = $database->prepare('SELECT id_cliente, nombre FROM tickets WHERE id = ?');
    $ticketStmt->execute([$ticketId]);
    $ticket = $ticketStmt->fetch();

    if (!$ticket) {
        throw new RuntimeException('Ticket no encontrado');
    }

    $clientId = $ticket['id_cliente'] !== null ? (int) $ticket['id_cliente'] : null;
    $ticketReference = $clientId ? null : $ticketId;
    $ticketName = trim((string) ($ticket['nombre'] ?? ''));
    $nextFolio = next_folio_number($database);
    $insert = $database->prepare(
        'INSERT INTO folios (folio, id_ticket, id_cliente, nombre_ticket, fecha, monto_nota, modificada, eliminada)
         VALUES (:folio, :id_ticket, :id_cliente, :nombre_ticket, NOW(), :monto_nota, 0, 0)'
    );
    $insert->execute([
        ':folio' => $nextFolio,
        ':id_ticket' => $ticketReference,
        ':id_cliente' => $clientId,
        ':nombre_ticket' => $ticketName !== '' ? $ticketName : null,
        ':monto_nota' => $amount,
    ]);

    $stmt = $database->prepare(
        'SELECT id, folio, id_ticket, id_cliente, nombre_ticket, fecha, monto_nota, modificada, eliminada, created, updated
         FROM folios
         WHERE id = ?'
    );
    $stmt->execute([(int) $database->lastInsertId()]);

    return $stmt->fetch();
}

function sync_order_registry(PDO $database, int $ticketId, array $folio): void
{
    $items = $database->prepare(
        'SELECT codigo, descripcion, cantidad, precio, tipo_precio
         FROM pedido_temporal
         WHERE id_ticket = ?
         ORDER BY id ASC'
    );
    $items->execute([$ticketId]);
    $rows = $items->fetchAll();

    if (count($rows) === 0) {
        throw new RuntimeException('No hay productos para procesar la nota');
    }

    $delete = $database->prepare('DELETE FROM registro_pedidos WHERE id_folio = ?');
    $delete->execute([(int) $folio['id']]);

    $insert = $database->prepare(
        'INSERT INTO registro_pedidos (
            id_folio,
            folio,
            id_ticket,
            fecha,
            codigo,
            producto,
            cantidad,
            costo_venta,
            tipo_precio,
            importe
         ) VALUES (
            :id_folio,
            :folio,
            :id_ticket,
            :fecha,
            :codigo,
            :producto,
            :cantidad,
            :costo_venta,
            :tipo_precio,
            :importe
         )'
    );

    foreach ($rows as $row) {
        $quantity = (int) $row['cantidad'];
        $saleCost = round((float) $row['precio'], 2);

        $insert->execute([
            ':id_folio' => (int) $folio['id'],
            ':folio' => (int) $folio['folio'],
            ':id_ticket' => null,
            ':fecha' => $folio['fecha'],
            ':codigo' => $row['codigo'],
            ':producto' => $row['descripcion'],
            ':cantidad' => $quantity,
            ':costo_venta' => $saleCost,
            ':tipo_precio' => $row['tipo_precio'],
            ':importe' => round($quantity * $saleCost, 2),
        ]);
    }
}

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $database = db();

    if ($method === 'GET') {
        $ticketId = int_param('id_ticket');

        if (!$ticketId) {
            json_error('Ticket requerido', 422);
        }

        json_response([
            'ok' => true,
            'data' => payment_rows($database, $ticketId),
        ]);
    }

    if ($method === 'PUT' || $method === 'POST') {
        $payload = json_input();
        $ticketId = isset($payload['id_ticket']) ? (int) $payload['id_ticket'] : 0;
        $payments = $payload['pagos'] ?? [];
        $noteAmount = round((float) ($payload['monto_nota'] ?? 0), 2);

        if (!$ticketId) {
            json_error('Ticket requerido', 422);
        }

        if ($noteAmount <= 0) {
            json_error('Monto de nota requerido', 422);
        }

        if (!is_array($payments)) {
            json_error('Pagos invalidos', 422);
        }

        $exists = $database->prepare('SELECT id FROM tickets WHERE id = ?');
        $exists->execute([$ticketId]);

        if (!$exists->fetch()) {
            json_error('Ticket no encontrado', 404);
        }

        $cleanPayments = [];
        foreach ($payments as $payment) {
            if (!is_array($payment)) {
                continue;
            }

            $type = trim((string) ($payment['tipo_pago'] ?? $payment['tipo'] ?? ''));
            $amount = round((float) ($payment['monto'] ?? 0), 2);
            $billingRate = isset($payment['facturacion_porcentaje'])
                && $payment['facturacion_porcentaje'] !== ''
                ? round((float) $payment['facturacion_porcentaje'], 2)
                : null;
            $billingTax = round((float) ($payment['facturacion_impuesto'] ?? 0), 2);

            if ($type === '' || $amount <= 0) {
                continue;
            }

            if ($billingRate !== null && !in_array((float) $billingRate, [3.0, 5.0, 16.0], true)) {
                json_error('Porcentaje de facturacion invalido', 422);
            }

            if ($billingRate === null) {
                $billingTax = 0.0;
            }

            $typeStmt = $database->prepare(
                'SELECT requiere_cuenta, requiere_descripcion FROM tipos_pago WHERE nombre = ? AND active = 1'
            );
            $typeStmt->execute([$type]);
            $typeConfig = $typeStmt->fetch() ?: [
                'requiere_cuenta' => 0,
                'requiere_descripcion' => 0,
            ];
            $needsBankAccount = (int) $typeConfig['requiere_cuenta'] === 1;
            $needsDescription = (int) $typeConfig['requiere_descripcion'] === 1;
            $bankId = isset($payment['id_banco']) && $payment['id_banco'] !== ''
                ? (int) $payment['id_banco']
                : null;
            $accountId = isset($payment['id_cuenta']) && $payment['id_cuenta'] !== ''
                ? (int) $payment['id_cuenta']
                : null;
            $description = trim((string) ($payment['descripcion'] ?? ''));

            if ($needsBankAccount && (!$bankId || !$accountId)) {
                json_error('Selecciona banco y cuenta para ' . $type, 422);
            }

            if ($needsDescription && $description === '') {
                json_error('Describe la cuenta de ' . $type, 422);
            }

            $cleanPayments[] = [
                'tipo_pago' => $type,
                'id_banco' => $needsBankAccount ? $bankId : null,
                'id_cuenta' => $needsBankAccount ? $accountId : null,
                'descripcion' => $description !== '' ? $description : null,
                'monto' => $amount,
                'facturacion_porcentaje' => $billingRate,
                'facturacion_impuesto' => $billingTax,
            ];
        }

        $database->beginTransaction();

        if (count($cleanPayments) === 0) {
            throw new RuntimeException('Agrega al menos un pago');
        }

        $folio = process_ticket_folio($database, $ticketId, $noteAmount);
        sync_order_registry($database, $ticketId, $folio);

        $delete = $database->prepare('DELETE FROM ticket_pagos WHERE id_ticket = ? AND id_folio IS NULL');
        $delete->execute([$ticketId]);

        $hasBillingColumns = has_column($database, 'ticket_pagos', 'facturacion_porcentaje')
            && has_column($database, 'ticket_pagos', 'facturacion_impuesto');
        $insert = $database->prepare(
            $hasBillingColumns
                ? 'INSERT INTO ticket_pagos (
                    id_ticket,
                    id_folio,
                    folio,
                    tipo_pago,
                    id_banco,
                    id_cuenta,
                    descripcion,
                    monto,
                    facturacion_porcentaje,
                    facturacion_impuesto
                  ) VALUES (
                    :id_ticket,
                    :id_folio,
                    :folio,
                    :tipo_pago,
                    :id_banco,
                    :id_cuenta,
                    :descripcion,
                    :monto,
                    :facturacion_porcentaje,
                    :facturacion_impuesto
                  )'
                : 'INSERT INTO ticket_pagos (id_ticket, id_folio, folio, tipo_pago, id_banco, id_cuenta, descripcion, monto)
                  VALUES (:id_ticket, :id_folio, :folio, :tipo_pago, :id_banco, :id_cuenta, :descripcion, :monto)'
        );

        foreach ($cleanPayments as $payment) {
            $insertPayload = [
                ':id_ticket' => null,
                ':id_folio' => (int) $folio['id'],
                ':folio' => (int) $folio['folio'],
                ':tipo_pago' => $payment['tipo_pago'],
                ':id_banco' => $payment['id_banco'],
                ':id_cuenta' => $payment['id_cuenta'],
                ':descripcion' => $payment['descripcion'],
                ':monto' => $payment['monto'],
            ];

            if ($hasBillingColumns) {
                $insertPayload[':facturacion_porcentaje'] = $payment['facturacion_porcentaje'];
                $insertPayload[':facturacion_impuesto'] = $payment['facturacion_impuesto'];
            }

            $insert->execute($insertPayload);
        }

        $clearItems = $database->prepare('DELETE FROM pedido_temporal WHERE id_ticket = ?');
        $clearItems->execute([$ticketId]);

        $clearTicket = $database->prepare('UPDATE tickets SET observaciones = NULL WHERE id = ?');
        $clearTicket->execute([$ticketId]);

        $database->commit();

        json_response([
            'ok' => true,
            'data' => payment_rows($database, $ticketId),
            'folio' => $folio,
        ]);
    }

    json_error('Metodo no permitido', 405);
} catch (Throwable $exception) {
    if (isset($database) && $database instanceof PDO && $database->inTransaction()) {
        $database->rollBack();
    }

    json_error($exception->getMessage(), 500);
}
