<?php
/**
 * Controlador de Clientes (PRIME FITNESS)
 * 
 * En este archivo NO se declara ninguna clase.
 * Únicamente se instancia la clase del Modelo (ClientModel), se reciben las peticiones
 * y se llaman a los métodos del objeto instanciado para cargar las vistas o responder a AJAX.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. IMPORTACIÓN DE LA BASE DE DATOS Y EL MODELO
require_once __DIR__ . '/../config/dataBase.php';
require_once __DIR__ . '/../model/clientModel.php';
require_once __DIR__ . '/../model/productModel.php';
require_once __DIR__ . '/../model/orderModel.php';

// 2. INSTANCIACIÓN DE LAS CLASES DEL MODELO
$db = Database::getConnection();
$clientModel = new ClientModel($db);
$productModel = new ProductModel($db);
$orderModel = new OrderModel($db);

// Lectura de datos enviados por AJAX (JSON) o formularios ($_POST)
$rawInput = file_get_contents('php://input');
$jsonInput = json_decode($rawInput, true);
$data = is_array($jsonInput) ? $jsonInput : $_POST;

// Acción solicitada
$action = $_GET['action'] ?? $_POST['action'] ?? 'cliente_login';

// 2. PROCESAMIENTO DE LA ACCIÓN USANDO LA INSTANCIA ($clientModel)
switch ($action) {

    // ==========================================
    // VISTAS DE CLIENTES
    // ==========================================
    case 'cliente_login':
        if (isset($_SESSION['client'])) {
            header('Location: index.php?action=cliente_dashboard');
            exit;
        }
        require_once __DIR__ . '/../view/cliente_login.php';
        break;

    case 'cliente_dashboard':
    case 'cliente_tienda':
        if (!isset($_SESSION['client'])) {
            header('Location: index.php?action=cliente_login');
            exit;
        }
        $clientId = (int)$_SESSION['client']['id'];
        $vistaActiva = ($action === 'cliente_tienda') ? 'tienda' : ($_GET['tab'] ?? 'tienda');
        if (!in_array($vistaActiva, ['tienda', 'pedidos', 'estado_cuenta'], true)) {
            $vistaActiva = 'tienda';
        }
        $pedidosSolicitados = 0;
        $historialPedidos = [];
        $estadoCuenta = [
            'resumen' => [
                'total_pedidos'           => 0,
                'total_facturado'         => 0.0,
                'total_pagado'            => 0.0,
                'saldo_pendiente'         => 0.0,
                'pedidos_saldados'        => 0,
                'pedidos_pendientes_pago' => 0,
            ],
            'pedidos' => [],
            'pagos'   => [],
        ];
        try {
            $pedidosSolicitados = $orderModel->countOrdersByClientId($clientId);
            $historialPedidos = $orderModel->getOrdersByClientId($clientId);
            $estadoCuenta = $orderModel->getAccountStatement($clientId);
        } catch (Throwable $e) {
            // Mantiene el portal operativo si aún falta ejecutar la migración SQL
        }
        require_once __DIR__ . '/../view/cliente_dashboard.php';
        break;

    case 'clientes':
        if (!isset($_SESSION['user'])) {
            header('Location: index.php?action=login');
            exit;
        }
        require_once __DIR__ . '/../view/clientes.php';
        break;

    // ==========================================
    // AUTENTICACIÓN DEL CLIENTE
    // ==========================================
    case 'cliente_login_auth':
        header('Content-Type: application/json; charset=UTF-8');
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';

        if (empty($email) || empty($password)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Debes ingresar tu correo y contraseña.']);
            exit;
        }

        $client = $clientModel->getClientByEmail($email);
        if (!$client || !password_verify($password, $client['password'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Correo o contraseña de cliente incorrectos.']);
            exit;
        }

        $_SESSION['client'] = [
            'id'         => $client['id'],
            'name'       => $client['name'],
            'email'      => $client['email'],
            'created_at' => $client['created_at']
        ];

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => '¡Bienvenido a PRIME FITNESS!',
            'client'  => $_SESSION['client']
        ]);
        exit;

    case 'cliente_logout':
        unset($_SESSION['client']);
        header('Location: index.php?action=cliente_login');
        exit;

    // ==========================================
    // TIENDA Y PEDIDOS DEL PORTAL CLIENTE (AJAX)
    // ==========================================
    case 'cliente_productos':
        header('Content-Type: application/json; charset=UTF-8');
        if (!isset($_SESSION['client'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Sesión de cliente expirada.']);
            exit;
        }
        try {
            $productos = $productModel->getActiveProducts();
            $categorias = $productModel->getActiveCategories();
            http_response_code(200);
            echo json_encode([
                'success'    => true,
                'categorias' => $categorias,
                'productos'  => $productos
            ]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudo cargar el catálogo: ' . $e->getMessage()]);
        }
        exit;

    case 'cliente_pedidos':
        header('Content-Type: application/json; charset=UTF-8');
        if (!isset($_SESSION['client'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Sesión de cliente expirada.']);
            exit;
        }
        try {
            $clientId = (int)$_SESSION['client']['id'];
            $pedidos = $orderModel->getOrdersByClientId($clientId);
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'total'   => count($pedidos),
                'pedidos' => $pedidos
            ]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudo obtener el historial: ' . $e->getMessage()]);
        }
        exit;

    case 'cliente_pedido_detalle':
        header('Content-Type: application/json; charset=UTF-8');
        if (!isset($_SESSION['client'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Sesión de cliente expirada.']);
            exit;
        }
        $orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($orderId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID de pedido inválido.']);
            exit;
        }
        try {
            $pedido = $orderModel->getOrderDetail($orderId, (int)$_SESSION['client']['id']);
            if (!$pedido) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Pedido no encontrado.']);
                exit;
            }
            http_response_code(200);
            echo json_encode(['success' => true, 'pedido' => $pedido]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al consultar el pedido: ' . $e->getMessage()]);
        }
        exit;

    case 'cliente_estado_cuenta':
        header('Content-Type: application/json; charset=UTF-8');
        if (!isset($_SESSION['client'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Sesión de cliente expirada.']);
            exit;
        }
        try {
            $estadoCuenta = $orderModel->getAccountStatement((int)$_SESSION['client']['id']);
            http_response_code(200);
            echo json_encode([
                'success'       => true,
                'estado_cuenta' => $estadoCuenta,
            ]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al consultar estado de cuenta: ' . $e->getMessage()]);
        }
        exit;

    case 'cliente_pago_reportar':
        header('Content-Type: application/json; charset=UTF-8');
        if (!isset($_SESSION['client'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Sesión de cliente expirada.']);
            exit;
        }

        $orderId = is_numeric($data['pedido_id'] ?? null) ? (int)$data['pedido_id'] : 0;
        $monto = is_numeric($data['monto'] ?? null) ? (float)$data['monto'] : 0.0;
        $metodoPago = is_string($data['metodo_pago'] ?? null) ? trim($data['metodo_pago']) : '';
        $referencia = is_string($data['referencia'] ?? null) ? trim($data['referencia']) : '';
        $observacion = is_string($data['observacion'] ?? null) ? trim($data['observacion']) : '';

        if ($orderId <= 0 || $monto <= 0 || $metodoPago === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Indica el pedido, un monto válido y el método de pago.']);
            exit;
        }

        try {
            $pago = $orderModel->reportClientPayment(
                $orderId,
                (int)$_SESSION['client']['id'],
                $monto,
                $metodoPago,
                $referencia,
                $observacion,
                $_SESSION['client']['name'] ?? 'Cliente'
            );

            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => 'Reporte enviado. El saldo se actualizará cuando el administrador apruebe el pago.',
                'pago'    => $pago,
            ]);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        } catch (RuntimeException $e) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudo reportar el pago: ' . $e->getMessage()]);
        }
        exit;

    case 'cliente_crear_pedido':
        header('Content-Type: application/json; charset=UTF-8');
        if (!isset($_SESSION['client'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Sesión de cliente expirada.']);
            exit;
        }

        $clientId = (int)$_SESSION['client']['id'];
        $clienteNombre = trim($data['cliente_nombre'] ?? ($_SESSION['client']['name'] ?? ''));
        $telefono = trim($data['telefono'] ?? '');
        $zona = trim($data['zona'] ?? '');
        $metodoPago = trim($data['metodo_pago'] ?? '');
        $direccion = trim($data['direccion'] ?? '');
        $notas = trim($data['notas'] ?? '');
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];

        if (empty($clienteNombre) || empty($telefono) || empty($zona) || empty($metodoPago)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Completa nombre, teléfono, zona y método de pago.']);
            exit;
        }

        if (empty($items)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Agrega al menos un producto al carrito antes de enviar el pedido.']);
            exit;
        }

        try {
            $pedido = $orderModel->createOrder($clientId, [
                'cliente_nombre' => $clienteNombre,
                'telefono'       => $telefono,
                'zona'           => $zona,
                'metodo_pago'    => $metodoPago,
                'direccion'      => $direccion,
                'notas'          => $notas,
            ], $items);

            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => '¡Pedido ' . $pedido['codigo'] . ' registrado con éxito!',
                'pedido'  => $pedido
            ]);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        } catch (RuntimeException $e) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudo registrar el pedido: ' . $e->getMessage()]);
        }
        exit;

    // ==========================================
    // CRUD ADMINISTRATIVO DE CLIENTES (AJAX)
    // ==========================================
    case 'cliente_listar':
        header('Content-Type: application/json; charset=UTF-8');
        try {
            $clientes = $clientModel->getClients();
            http_response_code(200);
            echo json_encode([
                'success'  => true,
                'message'  => 'Lista de clientes obtenida',
                'clientes' => $clientes
            ]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al listar clientes: ' . $e->getMessage()]);
        }
        exit;

    case 'cliente_obtener':
        header('Content-Type: application/json; charset=UTF-8');
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID de cliente inválido.']);
            exit;
        }

        $cliente = $clientModel->getClientById($id);
        if (!$cliente) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Cliente no encontrado.']);
            exit;
        }

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Cliente obtenido',
            'cliente' => $cliente
        ]);
        exit;

    case 'cliente_registrar':
        header('Content-Type: application/json; charset=UTF-8');
        $name = trim($data['name'] ?? '');
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';

        if (empty($name) || empty($email) || empty($password)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Nombre, correo y contraseña son obligatorios.']);
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'El correo electrónico no es válido.']);
            exit;
        }

        if (strlen($password) < 6) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'La contraseña debe tener mínimo 6 caracteres.']);
            exit;
        }

        if ($clientModel->existeCorreo($email)) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Este correo ya está registrado como cliente.']);
            exit;
        }

        $ok = $clientModel->crear($name, $email, $password);
        if ($ok) {
            http_response_code(201);
            echo json_encode(['success' => true, 'message' => '¡Cliente registrado exitosamente!']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudo registrar el cliente.']);
        }
        exit;

    case 'cliente_actualizar':
        header('Content-Type: application/json; charset=UTF-8');
        $id = isset($data['id']) ? (int)$data['id'] : 0;
        $name = trim($data['name'] ?? '');
        $email = trim($data['email'] ?? '');
        $password = !empty($data['password']) ? $data['password'] : null;

        if ($id <= 0 || empty($name) || empty($email)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Datos insuficientes para actualizar el cliente.']);
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'El correo electrónico no es válido.']);
            exit;
        }

        if ($clientModel->existeCorreo($email, $id)) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'El correo ya pertenece a otro cliente.']);
            exit;
        }

        $actualizado = $clientModel->actualizar($id, $name, $email, $password);
        if ($actualizado) {
            http_response_code(200);
            echo json_encode(['success' => true, 'message' => '¡Cliente actualizado exitosamente!']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudo actualizar el cliente.']);
        }
        exit;

    case 'cliente_eliminar':
        header('Content-Type: application/json; charset=UTF-8');
        $id = isset($data['id']) ? (int)$data['id'] : 0;

        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID inválido para eliminar.']);
            exit;
        }

        $eliminado = $clientModel->eliminar($id);
        if ($eliminado) {
            http_response_code(200);
            echo json_encode(['success' => true, 'message' => '¡Cliente eliminado exitosamente!']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudo eliminar el cliente.']);
        }
        exit;
}
