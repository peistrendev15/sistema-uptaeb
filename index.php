<?php
/**
 * Enrutador Principal (Front Controller) - PRIME FITNESS
 * 
 * 1. Carga el Autoload de Composer (que carga las clases de config/ y model/).
 * 2. Redirige la petición al archivo controlador correspondiente (donde se instancian los modelos).
 */

require_once __DIR__ . '/vendor/autoload.php';

// Acción solicitada por GET o POST
$action = $_GET['action'] ?? $_POST['action'] ?? 'login';

// Rutas que pertenecen al Controlador de Clientes
$clientActions = [
    'clientes',
    'cliente_login',
    'cliente_login_auth',
    'cliente_dashboard',
    'cliente_tienda',
    'cliente_productos',
    'cliente_crear_pedido',
    'cliente_pedidos',
    'cliente_pedido_detalle',
    'cliente_estado_cuenta',
    'cliente_pago_reportar',
    'cliente_listar',
    'cliente_obtener',
    'cliente_registrar',
    'cliente_actualizar',
    'cliente_eliminar',
    'cliente_logout'
];

$productActions = [
    'productos',
    'producto_store',
    'producto_update',
    'producto_destroy'
];

$orderActions = [
    'pedidos',
    'pagos',
    'estado_cuenta',
    'admin_pedidos_listar',
    'admin_pagos_pendientes',
    'admin_pedido_detalle',
    'admin_pedido_catalogos',
    'admin_pedido_crear',
    'admin_pedido_estado',
    'admin_pago_registrar',
    'admin_pago_revisar',
    'admin_estado_cuenta'
];

if (in_array($action, $clientActions, true)) {
    require_once __DIR__ . '/controller/ClientController.php';
} elseif (in_array($action, $productActions, true)) {
    require_once __DIR__ . '/controller/productoController.php';
} elseif (in_array($action, $orderActions, true)) {
    require_once __DIR__ . '/controller/OrderController.php';
} else {
    require_once __DIR__ . '/controller/UserController.php';
}
