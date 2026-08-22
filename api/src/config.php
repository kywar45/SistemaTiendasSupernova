<?php

return [
    'timezone' => 'America/Mexico_City',
    'db' => [
        'host' => '127.0.0.1',
        'port' => '3306',
        'database' => 'supernova_ventas',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],
    'sync' => [
        'productos_url' => 'https://www.importadorasupernova.com/ApiConnect/Controllers/productos_export.php',
        'productos_pedidos_url' => 'https://www.importadorasupernova.com/ApiConnect/Controllers/productos_pedidos_export.php',
        'tiendas_url' => 'https://www.importadorasupernova.com/ApiConnect/Controllers/admin_tiendas_export.php',
    ],
    'security' => [
        'cancel_sale_token' => '1234',
    ],
];
