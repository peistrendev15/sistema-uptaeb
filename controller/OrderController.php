<?php
/**
 * Controlador Administrativo de Pedidos, Pagos, Despacho y Estado de Cuenta (PRIME FITNESS)
 *
 * En este archivo NO se declara ninguna clase.
 * Únicamente se instancian las clases del Modelo, se reciben las peticiones
 * y se llaman a los métodos de los objetos instanciados para cargar las vistas o responder a AJAX.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. IMPORTACIÓN DE LA BASE DE DATOS Y LOS MODELOS
require_once __DIR__ . '/../config/dataBase.php';
require_once __DIR__ . '/../model/orderModel.php';
require_once __DIR__ . '/../model/clientModel.php';
require_once __DIR__ . '/../model/productModel.php';

// 2. INSTANCIACIÓN DE LAS CLASES DEL MODELO
$db = Database::getConnection();
$orderModel = new OrderModel($db);
$clientModel = new ClientModel($db);
$productModel = new ProductModel($db);

// Lectura de datos enviados por AJAX (JSON) o formularios ($_POST)
$rawInput = file_get_contents('php://input');
$jsonInput = json_decode($rawInput, true);
$data = is_array($jsonInput) ? $jsonInput : $_POST;

$action = $_GET['action'] ?? $_POST['action'] ?? 'pedidos';

// Todas las rutas de OrderController requieren sesión de Encargado / Administrador
if (!isset($_SESSION['user'])) {
    $isAjax = str_starts_with($action, 'admin_');
    if ($isAjax) {
        header('Content-Type: application/json; charset=UTF-8');
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Sesión de administrador expirada.']);
        exit;
    }
    header('Location: index.php?action=login');
    exit;
}

$adminName = $_SESSION['user']['name'] ?? 'Administrador';

switch ($action) {

    // ==========================================
    // VISTAS ADMINISTRATIVAS (HTML)
    // ==========================================
    case 'pedidos':
        require_once __DIR__ . '/../view/pedidos.php';
        break;

    case 'pagos':
        require_once __DIR__ . '/../view/pagos.php';
        break;

    case 'estado_cuenta':
        $clientesList = $clientModel->getClients();
        $selectedClientId = isset($_GET['cliente_id']) ? (int)$_GET['cliente_id'] : 0;
        if ($selectedClientId <= 0 && !empty($clientesList)) {
            $selectedClientId = (int)$clientesList[0]['id'];
        }
        require_once __DIR__ . '/../view/estado_cuenta.php';
        break;

    // ==========================================
    // ENDPOINTS AJAX DE PEDIDOS, PAGOS Y DESPACHO
    // ==========================================
    case 'admin_pedidos_listar':
        header('Content-Type: application/json; charset=UTF-8');
        try {
            $estado = isset($_GET['estado']) && $_GET['estado'] !== '' ? trim($_GET['estado']) : null;
            $estadoPago = isset($_GET['estado_pago']) && $_GET['estado_pago'] !== '' ? trim($_GET['estado_pago']) : null;

            $pedidos = $orderModel->getAllOrders($estado, $estadoPago);
            $stats = $orderModel->getGlobalStats();

            http_response_code(200);
            echo json_encode([
                'success' => true,
                'pedidos' => $pedidos,
                'stats'   => $stats,
            ]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al listar pedidos: ' . $e->getMessage()]);
        }
        exit;

    case 'admin_pedido_detalle':
        header('Content-Type: application/json; charset=UTF-8');
        $orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($orderId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID de pedido inválido.']);
            exit;
        }
        try {
            $pedido = $orderModel->getOrderDetailAdmin($orderId);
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

    case 'admin_pedido_catalogos':
        header('Content-Type: application/json; charset=UTF-8');
        try {
            $clientes = $clientModel->getClients();
            $productos = $productModel->getActiveProducts();
            http_response_code(200);
            echo json_encode([
                'success'   => true,
                'clientes'  => $clientes,
                'productos' => $productos,
            ]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al cargar catálogos: ' . $e->getMessage()]);
        }
        exit;

    case 'admin_pedido_crear':
        header('Content-Type: application/json; charset=UTF-8');
        $clientId = (int)($data['cliente_id'] ?? 0);
        $telefono = trim($data['telefono'] ?? '');
        $zona = trim($data['zona'] ?? '');
        $metodoPago = trim($data['metodo_pago'] ?? '');
        $direccion = trim($data['direccion'] ?? '');
        $notas = trim($data['notas'] ?? '');
        $estado = trim($data['estado'] ?? 'Confirmado');
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];

        if ($clientId <= 0) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Debes seleccionar un cliente válido.']);
            exit;
        }

        $cliente = $clientModel->getClientById($clientId);
        if (!$cliente) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'El cliente seleccionado no existe.']);
            exit;
        }

        if (empty($telefono) || empty($zona) || empty($metodoPago)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Completa teléfono, zona de entrega y método de pago.']);
            exit;
        }

        if (empty($items)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Agrega al menos un producto al pedido.']);
            exit;
        }

        try {
            $pedido = $orderModel->createOrder($clientId, [
                'cliente_nombre' => $cliente['name'],
                'telefono'       => $telefono,
                'zona'           => $zona,
                'metodo_pago'    => $metodoPago,
                'direccion'      => $direccion,
                'notas'          => $notas,
                'estado'         => in_array($estado, ['Pendiente', 'Confirmado'], true) ? $estado : 'Confirmado',
            ], $items);

            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => '¡Pedido ' . $pedido['codigo'] . ' registrado para ' . $cliente['name'] . '!',
                'pedido'  => $pedido,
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

    case 'admin_pedido_estado':
        header('Content-Type: application/json; charset=UTF-8');
        $orderId = (int)($data['id'] ?? 0);
        $nuevoEstado = trim($data['estado'] ?? '');
        $fecha = trim($data['fecha'] ?? '');
        $nota = trim($data['nota'] ?? '');

        if ($orderId <= 0 || empty($nuevoEstado)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'ID de pedido y nuevo estado son obligatorios.']);
            exit;
        }

        try {
            $resultado = $orderModel->updateOrderStatus(
                $orderId,
                $nuevoEstado,
                $fecha !== '' ? $fecha : null,
                $nota !== '' ? $nota : null
            );

            $mensajes = [
                'Confirmado' => 'Pedido confirmado correctamente.',
                'En Camino'  => 'Despacho registrado. El pedido está En Camino.',
                'Entregado'  => 'Entrega registrada con éxito.',
                'Cancelado'  => 'Pedido rechazado/cancelado y stock restaurado.',
            ];

            http_response_code(200);
            echo json_encode([
                'success' => true,
                'message' => $mensajes[$nuevoEstado] ?? 'Estado actualizado.',
                'pedido'  => $resultado,
            ]);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        } catch (RuntimeException $e) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al actualizar estado: ' . $e->getMessage()]);
        }
        exit;

    case 'admin_pago_registrar':
        header('Content-Type: application/json; charset=UTF-8');
        $orderId = (int)($data['pedido_id'] ?? 0);
        $monto = (float)($data['monto'] ?? 0);
        $metodoPago = trim($data['metodo_pago'] ?? '');
        $referencia = trim($data['referencia'] ?? '');
        $observacion = trim($data['observacion'] ?? '');

        if ($orderId <= 0 || $monto <= 0 || empty($metodoPago)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Completa el monto válido y el método de pago.']);
            exit;
        }

        try {
            $pago = $orderModel->registerPayment(
                $orderId,
                $monto,
                $metodoPago,
                $referencia,
                $observacion,
                $adminName
            );

            $textoEstado = $pago['estado_pago'] === 'Saldada'
                ? '¡Pago registrado! El pedido ha quedado SALDADO.'
                : '¡Abono registrado! Saldo pendiente: $' . number_format($pago['saldo_pendiente'], 2);

            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => $textoEstado,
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
            echo json_encode(['success' => false, 'message' => 'Error al registrar el pago: ' . $e->getMessage()]);
        }
        exit;

    case 'admin_pagos_pendientes':
        header('Content-Type: application/json; charset=UTF-8');
        try {
            $pagos = $orderModel->getPendingClientPayments();
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'pagos'   => $pagos,
                'total'   => count($pagos),
            ]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al listar reportes de pago: ' . $e->getMessage()]);
        }
        exit;

    case 'admin_pago_revisar':
        header('Content-Type: application/json; charset=UTF-8');
        $paymentId = is_numeric($data['pago_id'] ?? null) ? (int)$data['pago_id'] : 0;
        $decision = is_string($data['decision'] ?? null) ? trim($data['decision']) : '';
        $motivoRechazo = is_string($data['motivo_rechazo'] ?? null) ? trim($data['motivo_rechazo']) : '';

        if ($paymentId <= 0 || !in_array($decision, ['Aprobado', 'Rechazado'], true)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Selecciona un reporte y una decisión válida.']);
            exit;
        }

        try {
            $pago = $orderModel->reviewClientPayment(
                $paymentId,
                $decision,
                $adminName,
                $motivoRechazo
            );

            http_response_code(200);
            echo json_encode([
                'success' => true,
                'message' => $decision === 'Aprobado'
                    ? 'Pago aprobado y aplicado al saldo del pedido.'
                    : 'Reporte de pago rechazado.',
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
            echo json_encode(['success' => false, 'message' => 'Error al revisar el pago: ' . $e->getMessage()]);
        }
        exit;

    case 'admin_estado_cuenta':
        header('Content-Type: application/json; charset=UTF-8');
        $clientId = isset($_GET['cliente_id']) ? (int)$_GET['cliente_id'] : 0;
        if ($clientId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Selecciona un cliente válido.']);
            exit;
        }

        try {
            $cliente = $clientModel->getClientById($clientId);
            if (!$cliente) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Cliente no encontrado.']);
                exit;
            }
            $estadoCuenta = $orderModel->getAccountStatement($clientId);

            http_response_code(200);
            echo json_encode([
                'success'       => true,
                'cliente'       => $cliente,
                'estado_cuenta' => $estadoCuenta,
            ]);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al consultar estado de cuenta: ' . $e->getMessage()]);
        }
        exit;

    default:
        require_once __DIR__ . '/../view/pedidos.php';
        break;
}
