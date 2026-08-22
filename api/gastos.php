<?php

require __DIR__ . '/src/response.php';
require __DIR__ . '/src/request.php';
require __DIR__ . '/src/database.php';

allow_cors();

const EXPENSE_TYPES = ['Alimentos', 'Nomina', 'Repuestos', 'CFE', 'Telmex', 'Renta', 'Otros'];

function expense_summary(array $rows): array
{
    $byType = array_fill_keys(EXPENSE_TYPES, 0.0);
    $total = 0.0;

    foreach ($rows as $row) {
        $amount = (float) $row['monto'];
        $total += $amount;

        if (isset($byType[$row['tipo']])) {
            $byType[$row['tipo']] += $amount;
        }
    }

    return [
        'total' => $total,
        'por_tipo' => $byType,
    ];
}

try {
    $database = db();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $date = $_GET['fecha'] ?? date('Y-m-d');

        $stmt = $database->prepare(
            'SELECT id, fecha, tipo, descripcion, monto, created, updated
             FROM gastos_tienda
             WHERE fecha = ?
             ORDER BY id DESC'
        );
        $stmt->execute([$date]);
        $rows = $stmt->fetchAll();

        json_response([
            'ok' => true,
            'tipos' => EXPENSE_TYPES,
            'data' => $rows,
            'resumen' => expense_summary($rows),
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_input();
        $date = trim((string) ($input['fecha'] ?? date('Y-m-d')));
        $type = trim((string) ($input['tipo'] ?? ''));
        $description = trim((string) ($input['descripcion'] ?? ''));
        $amount = (float) ($input['monto'] ?? 0);

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            json_error('Fecha invalida', 422);
        }

        if (!in_array($type, EXPENSE_TYPES, true)) {
            json_error('Tipo de gasto invalido', 422);
        }

        if ($amount <= 0) {
            json_error('El monto debe ser mayor a cero', 422);
        }

        $stmt = $database->prepare(
            'INSERT INTO gastos_tienda (fecha, tipo, descripcion, monto)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $date,
            $type,
            $description !== '' ? $description : null,
            $amount,
        ]);

        json_response([
            'ok' => true,
            'data' => [
                'id' => (int) $database->lastInsertId(),
                'fecha' => $date,
                'tipo' => $type,
                'descripcion' => $description,
                'monto' => $amount,
            ],
        ], 201);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        $id = int_param('id');

        if (!$id) {
            json_error('Gasto invalido', 422);
        }

        $stmt = $database->prepare('DELETE FROM gastos_tienda WHERE id = ?');
        $stmt->execute([$id]);

        json_response([
            'ok' => true,
        ]);
    }

    json_error('Metodo no permitido', 405);
} catch (Throwable $exception) {
    json_error($exception->getMessage(), 500);
}
