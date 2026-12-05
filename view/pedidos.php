<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedidos - Gestión y Despacho - PRIME FITNESS</title>
    <!-- Bootstrap 5 CSS e Iconos -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <!-- Estilos Dashboard PRIME FITNESS -->
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>

<div class="wrapper">
    <!-- Overlay oscuro para cerrar menú en móvil -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- BARRA LATERAL (SIDEBAR) -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-logo">
                <i class="bi bi-speedometer2"></i>
            </div>
            <div>
                <h6 class="mb-0 fw-bold text-white tracking-wide">PRIME FITNESS</h6>
                <small class="text-white-50" style="font-size: 0.72rem;">SISTEMA PRO</small>
            </div>
            <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Cerrar menú">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="user-profile">
            <div class="user-avatar">
                <i class="bi bi-person-fill"></i>
            </div>
            <div class="text-truncate">
                <div class="text-white fw-semibold small text-truncate">
                    <?= htmlspecialchars($_SESSION['user']['name'] ?? 'Usuario') ?>
                </div>
                <div class="text-white-50 small" style="font-size: 0.75rem;">Encargado / Admin</div>
            </div>
        </div>

        <ul class="sidebar-nav">
            <li class="nav-item">
                <a class="nav-link" href="index.php?action=inicio">
                    <i class="bi bi-grid-fill"></i>
                    <span>Inicio</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="index.php?action=admin">
                    <i class="bi bi-shield-lock-fill"></i>
                    <span>Admin</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="index.php?action=clientes">
                    <i class="bi bi-people-fill"></i>
                    <span>Clientes</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="index.php?action=productos">
                    <i class="bi bi-box-seam-fill"></i>
                    <span>Productos</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="index.php?action=pedidos">
                    <i class="bi bi-bag-check-fill"></i>
                    <span>Pedidos</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="index.php?action=pagos">
                    <i class="bi bi-cash-coin"></i>
                    <span>Pagos</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="index.php?action=estado_cuenta">
                    <i class="bi bi-wallet2"></i>
                    <span>Estado de Cuenta</span>
                </a>
            </li>
        </ul>

        <div class="p-3 border-top border-secondary border-opacity-25">
            <a href="index.php?action=logout" class="btn btn-outline-danger w-100 btn-sm rounded-3 d-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-box-arrow-right"></i>
                <span>Cerrar Sesión</span>
            </a>
        </div>
    </aside>

    <!-- PANEL PRINCIPAL DE CONTENIDO -->
    <main class="main-panel">
        <header class="top-navbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="hamburger-btn" id="sidebarToggleBtn" aria-label="Abrir menú">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="page-title">Gestión de Pedidos, Pagos y Despacho</h5>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-primary-custom btn-sm rounded-3 shadow-sm" id="btnNuevoPedidoAdmin">
                    <i class="bi bi-plus-circle me-1"></i> Nuevo Pedido
                </button>
                <button class="btn btn-outline-secondary btn-sm rounded-3" id="refreshOrdersBtn" title="Actualizar lista">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
            </div>
        </header>

        <div class="content-body">
            <!-- TARJETAS RESUMEN -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-xl-3">
                    <div class="card h-100 mb-0">
                        <div class="stat-card">
                            <div class="icon-big icon-info">
                                <i class="bi bi-bag-check-fill"></i>
                            </div>
                            <div class="stat-info">
                                <h6>Total Pedidos</h6>
                                <h3 id="statTotalPedidos">0</h3>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="card h-100 mb-0">
                        <div class="stat-card">
                            <div class="icon-big icon-warning">
                                <i class="bi bi-hourglass-split"></i>
                            </div>
                            <div class="stat-info">
                                <h6>Por Revisar</h6>
                                <h3 id="statPendientes">0</h3>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="card h-100 mb-0">
                        <div class="stat-card">
                            <div class="icon-big icon-danger">
                                <i class="bi bi-exclamation-circle"></i>
                            </div>
                            <div class="stat-info">
                                <h6>Saldo por Cobrar</h6>
                                <h3 id="statPorCobrar">$0.00</h3>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="card h-100 mb-0">
                        <div class="stat-card">
                            <div class="icon-big icon-success">
                                <i class="bi bi-cash-coin"></i>
                            </div>
                            <div class="stat-info">
                                <h6>Ingresos Cobrados</h6>
                                <h3 id="statCobrados">$0.00</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TABLA DE PEDIDOS Y FILTROS -->
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bi bi-list-check me-2 text-success"></i>Solicitudes y Pedidos
                        </h6>
                        <small class="text-muted">Revisa, confirma, registra pagos/abonos y despacha pedidos</small>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <input type="text" id="filterSearch" class="form-control form-control-sm" style="width: 190px;" placeholder="Buscar código o cliente...">
                        <select id="filterEstado" class="form-select form-select-sm" style="width: 155px;">
                            <option value="">Todos los estados</option>
                            <option value="Pendiente">Pendiente</option>
                            <option value="Confirmado">Confirmado</option>
                            <option value="En Camino">En Camino</option>
                            <option value="Entregado">Entregado</option>
                            <option value="Cancelado">Cancelado</option>
                        </select>
                        <select id="filterEstadoPago" class="form-select form-select-sm" style="width: 155px;">
                            <option value="">Todos los pagos</option>
                            <option value="Pendiente">Pago Pendiente</option>
                            <option value="Abonado">Abonado</option>
                            <option value="Saldada">Saldada</option>
                        </select>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col" class="ps-4">CÓDIGO</th>
                                    <th scope="col">CLIENTE</th>
                                    <th scope="col">PRODUCTOS</th>
                                    <th scope="col">TOTAL / SALDO</th>
                                    <th scope="col">ESTADO PEDIDO</th>
                                    <th scope="col">ESTADO PAGO</th>
                                    <th scope="col">DESPACHO / ENTREGA</th>
                                    <th scope="col" class="text-end pe-4">GESTIONAR</th>
                                </tr>
                            </thead>
                            <tbody id="adminOrdersTableBody">
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <div class="spinner-border spinner-border-sm text-success me-2" role="status"></div>
                                        Cargando pedidos...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- =========================================================================
     SIDE MODAL 1: GESTIÓN COMPLETA DE PEDIDO (Revisión, Pagos, Despacho)
     ========================================================================= -->
<div class="offcanvas offcanvas-end side-drawer" tabindex="-1" id="orderAdminDrawer" aria-labelledby="drawerOrderCode">
    <div class="drawer-dark-header">
        <button type="button" class="drawer-close-btn" data-bs-dismiss="offcanvas" aria-label="Cerrar">
            <i class="bi bi-x-lg"></i>
        </button>

        <div class="d-flex align-items-center gap-3 mb-3">
            <div class="drawer-avatar">
                <i class="bi bi-receipt-cutoff"></i>
            </div>
            <div>
                <h5 class="fw-bold mb-1 text-white" id="drawerOrderCode">PF-...</h5>
                <div class="text-white-50 small mb-2" id="drawerOrderClient">Cliente</div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="drawer-badge-active" id="drawerOrderStatusBadge">Pendiente</span>
                    <span class="drawer-badge-role" id="drawerOrderPayBadge">Pago: Pendiente</span>
                </div>
            </div>
        </div>

        <div class="drawer-tabs">
            <span class="drawer-tab-item active" data-order-tab="resumen" style="cursor: pointer;">Resumen</span>
            <span class="drawer-tab-item" data-order-tab="pagos" style="cursor: pointer;">Pagos / Saldo</span>
            <span class="drawer-tab-item" data-order-tab="despacho" style="cursor: pointer;">Revisión y Despacho</span>
        </div>
    </div>

    <div class="drawer-body-content">
        <!-- TAB 1: RESUMEN -->
        <div id="tabPanelResumen">
            <div class="drawer-section-title">Datos del Pedido y Entrega</div>
            <div class="info-grid mb-4">
                <div class="info-box">
                    <span class="info-label">Cliente</span>
                    <span class="info-value" id="detCliente">--</span>
                </div>
                <div class="info-box">
                    <span class="info-label">Teléfono</span>
                    <span class="info-value" id="detTelefono">--</span>
                </div>
                <div class="info-box">
                    <span class="info-label">Zona / Entrega</span>
                    <span class="info-value" id="detZona">--</span>
                </div>
                <div class="info-box">
                    <span class="info-label">Método Preferido</span>
                    <span class="info-value" id="detMetodo">--</span>
                </div>
                <div class="info-box full-width">
                    <span class="info-label">Dirección / Referencia</span>
                    <span class="info-value" id="detDireccion">--</span>
                </div>
                <div class="info-box">
                    <span class="info-label">Fecha Despacho</span>
                    <span class="info-value" id="detFechaDespacho">Sin despachar</span>
                </div>
                <div class="info-box">
                    <span class="info-label">Fecha Entrega</span>
                    <span class="info-value" id="detFechaEntrega">Sin entregar</span>
                </div>
            </div>

            <div class="drawer-section-title">Productos Solicitados</div>
            <div class="list-group mb-3" id="detItemsList"></div>

            <div class="d-flex justify-content-between align-items-center p-3 rounded-3 bg-light border">
                <span class="fw-semibold text-secondary">Total del Pedido</span>
                <h5 class="mb-0 fw-bold text-dark" id="detTotal">$0.00</h5>
            </div>
        </div>

        <!-- TAB 2: PAGOS / ABONOS Y SALDO -->
        <div id="tabPanelPagos" class="d-none">
            <div class="drawer-section-title">Estado de Cuenta del Pedido</div>
            <div class="info-grid mb-4">
                <div class="info-box">
                    <span class="info-label">Total Facturado</span>
                    <span class="info-value" id="payTotal">$0.00</span>
                </div>
                <div class="info-box">
                    <span class="info-label">Total Abonado</span>
                    <span class="info-value text-success" id="payAbonado">$0.00</span>
                </div>
                <div class="info-box">
                    <span class="info-label">Saldo Pendiente</span>
                    <span class="info-value text-danger" id="paySaldo">$0.00</span>
                </div>
                <div class="info-box">
                    <span class="info-label">Estado de Pago</span>
                    <span class="info-value" id="payEstadoBadge">Pendiente</span>
                </div>
            </div>

            <!-- Formulario para registrar pago / abono -->
            <div id="paymentFormWrapper" class="p-3 rounded-3 border bg-light mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold small text-dark text-uppercase">Registrar Pago / Abono</span>
                    <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" id="btnSaldarTodo">
                        Saldar todo
                    </button>
                </div>
                <form id="paymentForm" novalidate>
                    <input type="hidden" id="payOrderId">
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold mb-1">Monto ($) *</label>
                            <input type="number" step="0.01" min="0.01" class="form-control form-control-sm" id="payMonto" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold mb-1">Método *</label>
                            <select class="form-select form-select-sm" id="payMetodo" required>
                                <option value="Pago Móvil">Pago Móvil</option>
                                <option value="Zelle">Zelle</option>
                                <option value="Binance Pay">Binance Pay</option>
                                <option value="Efectivo USD">Efectivo USD</option>
                                <option value="Efectivo Bs">Efectivo Bs</option>
                                <option value="Transferencia">Transferencia</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Nro. Referencia (Opcional)</label>
                        <input type="text" class="form-control form-control-sm" id="payReferencia" placeholder="Ej: 004512">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold mb-1">Observación (Opcional)</label>
                        <input type="text" class="form-control form-control-sm" id="payObservacion" placeholder="Ej: Abono inicial del 50%">
                    </div>
                    <button type="submit" class="btn btn-primary-custom btn-sm w-100" id="btnSubmitPayment">
                        <i class="bi bi-cash-stack me-1"></i> Registrar Pago
                    </button>
                </form>
            </div>

            <div class="drawer-section-title">Historial de Pagos Recibidos</div>
            <div id="payHistoryList" class="list-group"></div>
        </div>

        <!-- TAB 3: REVISIÓN, CONFIRMACIÓN, DESPACHO Y ENTREGA -->
        <div id="tabPanelDespacho" class="d-none">
            <div class="drawer-section-title">Flujo de Revisión y Logística</div>
            <div id="workflowActionsContainer"></div>
        </div>
    </div>
</div>

<!-- =========================================================================
     SIDE MODAL 2: REGISTRAR NUEVO PEDIDO PARA UN CLIENTE (ADMIN)
     ========================================================================= -->
<div class="offcanvas offcanvas-end side-drawer" tabindex="-1" id="newOrderAdminDrawer" aria-labelledby="newOrderDrawerTitle">
    <div class="drawer-dark-header">
        <button type="button" class="drawer-close-btn" data-bs-dismiss="offcanvas" aria-label="Cerrar">
            <i class="bi bi-x-lg"></i>
        </button>

        <div class="d-flex align-items-center gap-3 pb-3">
            <div class="drawer-avatar">
                <i class="bi bi-cart-plus-fill"></i>
            </div>
            <div>
                <h5 class="fw-bold mb-1 text-white" id="newOrderDrawerTitle">Registrar Pedido (Admin)</h5>
                <div class="text-white-50 small">Crea un pedido asignado a un cliente</div>
            </div>
        </div>
    </div>

    <div class="drawer-body-content">
        <form id="adminNewOrderForm" novalidate>
            <div class="drawer-section-title">1. Seleccionar Cliente y Entrega</div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Cliente *</label>
                <select class="form-select" id="newOrderCliente" required>
                    <option value="">Cargando clientes...</option>
                </select>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label small fw-semibold">Teléfono *</label>
                    <input type="tel" class="form-control" id="newOrderTelefono" placeholder="0412-1234567" required>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">Estado Inicial</label>
                    <select class="form-select" id="newOrderEstado">
                        <option value="Confirmado">Confirmado</option>
                        <option value="Pendiente">Pendiente</option>
                    </select>
                </div>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label small fw-semibold">Zona / Entrega *</label>
                    <select class="form-select" id="newOrderZona" required>
                        <option value="Retiro en Sede">Retiro en Sede</option>
                        <option value="Barquisimeto Este">Barquisimeto Este</option>
                        <option value="Barquisimeto Centro">Barquisimeto Centro</option>
                        <option value="Barquisimeto Oeste">Barquisimeto Oeste</option>
                        <option value="Cabudare">Cabudare</option>
                        <option value="Envío Nacional">Envío Nacional</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">Método de Pago *</label>
                    <select class="form-select" id="newOrderPago" required>
                        <option value="Pago Móvil">Pago Móvil</option>
                        <option value="Zelle">Zelle</option>
                        <option value="Binance Pay">Binance Pay</option>
                        <option value="Efectivo USD">Efectivo USD</option>
                        <option value="Efectivo Bs">Efectivo Bs</option>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Dirección (Opcional)</label>
                <input type="text" class="form-control" id="newOrderDireccion" placeholder="Dirección de entrega o retiro">
            </div>

            <div class="drawer-section-title mt-4">2. Agregar Productos al Pedido</div>

            <div class="input-group mb-3">
                <select class="form-select" id="newOrderProductSelect">
                    <option value="">Selecciona un producto...</option>
                </select>
                <input type="number" id="newOrderProductQty" class="form-control" style="max-width: 75px;" min="1" value="1">
                <button type="button" class="btn btn-dark" id="btnAddProductLine">
                    <i class="bi bi-plus-lg"></i>
                </button>
            </div>

            <div id="newOrderItemsContainer" class="list-group mb-3">
                <div class="text-center text-muted small py-3 border rounded-3 bg-light">
                    No has agregado productos al pedido aún.
                </div>
            </div>
        </form>
    </div>

    <div class="drawer-footer-bar">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="text-muted small fw-semibold text-uppercase">Total del Pedido</span>
            <h5 class="mb-0 fw-bold text-dark" id="newOrderTotalText">$0.00</h5>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-secondary w-50 rounded-3 py-2" data-bs-dismiss="offcanvas">Cancelar</button>
            <button type="button" class="btn btn-primary-custom w-50 rounded-3 py-2" id="btnSubmitNewOrderAdmin">
                <i class="bi bi-check2-circle me-1"></i> Registrar Pedido
            </button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/sidebar.js"></script>
<script src="assets/js/pedidos.js"></script>
</body>
</html>
