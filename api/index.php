<?php

require __DIR__ . '/src/response.php';

allow_cors();

json_response([
    'ok' => true,
    'message' => 'API Supernova Ventas',
    'endpoints' => [
        'health' => '/api/health.php',
        'clientes' => '/api/clientes.php',
        'tickets' => '/api/tickets.php',
        'productos' => '/api/productos.php',
        'productos_servidor' => '/api/productos_servidor.php',
        'productos_sync' => '/api/productos_sync.php',
        'gastos' => '/api/gastos.php',
        'pedidos' => '/api/pedidos.php',
        'pedidos_productos' => '/api/pedidos_productos.php',
        'pedido_temporal' => '/api/pedido_temporal.php',
        'payment_options' => '/api/payment_options.php',
        'ticket_pagos' => '/api/ticket_pagos.php',
        'folios' => '/api/folios.php',
        'registro_pedidos' => '/api/registro_pedidos.php',
        'ventas_historial' => '/api/ventas_historial.php',
        'ventas_admin' => '/api/ventas_admin.php',
        'devoluciones_ventas' => '/api/devoluciones_ventas.php',
        'cancelar_venta' => '/api/cancelar_venta.php',
    ],
]);
