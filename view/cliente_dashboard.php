<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Portal - PRIME FITNESS</title>
    <!-- Bootstrap 5 CSS e Iconos -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <!-- Estilos PRIME FITNESS -->
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>

<?php
$clientName = $_SESSION['client']['name'] ?? 'Cliente';
$clientEmail = $_SESSION['client']['email'] ?? '';
$vistaActiva = $vistaActiva ?? 'tienda';
$totalInvertido = 0.0;
$ultimoEstado = 'Sin pedidos';
if (!empty($historialPedidos)) {
    $ultimoEstado = $historialPedidos[0]['estado'] ?? 'Pendiente';
    foreach ($historialPedidos as $ped) {
        if (($ped['estado'] ?? '') !== 'Cancelado') {
            $totalInvertido += (float)($ped['total'] ?? 0);
        }
    }
}
?>

<div class="wrapper">
    <!-- Overlay oscuro para cerrar menú en móvil -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- BARRA LATERAL (SIDEBAR CLIENTE) -->
    <aside class="sidebar">
        <!-- Logo de Marca -->
        <div class="sidebar-brand">
            <div class="brand-logo">
                <i class="bi bi-lightning-charge-fill"></i>
            </div>
            <div>
                <h6 class="mb-0 fw-bold text-white tracking-wide">PRIME FITNESS</h6>
                <small class="text-white-50" style="font-size: 0.72rem;">PORTAL CLIENTES</small>
            </div>
            <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Cerrar menú">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <!-- Perfil del Cliente Activo -->
        <div class="user-profile">
            <div class="user-avatar">
                <i class="bi bi-person-check-fill"></i>
            </div>
            <div class="text-truncate">
                <div class="text-white fw-semibold small text-truncate">
                    <?= htmlspecialchars($clientName) ?>
                </div>
                <div class="text-white-50 small" style="font-size: 0.75rem;">Cliente Activo</div>
            </div>
        </div>

        <!-- Menú Lateral Cliente -->
        <ul class="sidebar-nav">
            <li class="nav-item">
                <a class="nav-link <?= $vistaActiva === 'tienda' ? 'active' : '' ?>" href="#tienda" data-client-tab="tienda">
                    <i class="bi bi-shop"></i>
                    <span>Tienda / Catálogo</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $vistaActiva === 'pedidos' ? 'active' : '' ?>" href="#pedidos" data-client-tab="pedidos">
                    <i class="bi bi-bag-check-fill"></i>
                    <span class="flex-grow-1">Mis Pedidos</span>
                    <span class="badge rounded-pill bg-light text-dark" id="sidebarOrdersBadge"><?= (int)($pedidosSolicitados ?? 0) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $vistaActiva === 'estado_cuenta' ? 'active' : '' ?>" href="#estado_cuenta" data-client-tab="estado_cuenta">
                    <i class="bi bi-wallet2"></i>
                    <span>Estado de Cuenta</span>
                </a>
            </li>
        </ul>

        <!-- Botón Salir -->
        <div class="p-3 border-top border-secondary border-opacity-25">
            <a href="index.php?action=cliente_logout" class="btn btn-outline-danger w-100 btn-sm rounded-3 d-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-box-arrow-right"></i>
                <span>Cerrar Sesión</span>
            </a>
        </div>
    </aside>

    <!-- PANEL PRINCIPAL DEL CLIENTE -->
    <main class="main-panel">
        <!-- Barra Superior -->
        <header class="top-navbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="hamburger-btn" id="sidebarToggleBtn" aria-label="Abrir menú">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="page-title" id="clientPageTitle">
                    <?= $vistaActiva === 'pedidos' ? 'Mi Historial de Pedidos' : ($vistaActiva === 'estado_cuenta' ? 'Mi Estado de Cuenta' : 'Catálogo y Toma de Pedidos') ?>
                </h5>
            </div>
            <div class="d-flex align-items-center gap-2 gap-sm-3">
                <span class="badge bg-light text-dark border px-3 py-2 fw-normal d-none d-md-inline-flex align-items-center">
                    <i class="bi bi-calendar3 me-1 text-muted"></i> <?= date('d/m/Y') ?>
                </span>
                <button type="button" class="btn btn-primary-custom btn-sm rounded-3 position-relative d-inline-flex align-items-center gap-2" id="btnOpenCart">
                    <i class="bi bi-cart3"></i>
                    <span class="d-none d-sm-inline">Carrito</span>
                    <span class="badge rounded-pill bg-dark text-white" id="cartBadge">0</span>
                </button>
                <a href="index.php?action=cliente_logout" class="btn btn-sm btn-outline-secondary rounded-3" title="Salir">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </header>

        <!-- Cuerpo del Portal de Cliente -->
        <div class="content-body">

            <!-- ==========================================
                 SECCIÓN 1: TIENDA / CATÁLOGO DE PRODUCTOS
                 ========================================== -->
            <section id="sectionTienda" class="<?= $vistaActiva === 'tienda' ? '' : 'd-none' ?>">
                <!-- Banner de Tienda con paleta PRIME FITNESS -->
                <div class="store-hero-banner mb-4">
                    <div class="row align-items-center g-3">
                        <div class="col-lg-7">
                            <span class="store-pill-tag mb-2">
                                <i class="bi bi-patch-check-fill me-1"></i> Catálogo Oficial PRIME FITNESS
                            </span>
                            <h3 class="fw-bold text-white mb-2">Equípate y solicita tu pedido en línea</h3>
                            <p class="text-white-50 mb-0 small">
                                Explora suplementos, accesorios, ropa deportiva y planes disponibles. Agrega tus productos al carrito y registra tu pedido al instante.
                            </p>
                        </div>
                        <div class="col-lg-5">
                            <div class="store-search-box">
                                <i class="bi bi-search text-white-50"></i>
                                <input type="text" id="catalogSearch" class="form-control" placeholder="Buscar producto o marca...">
                                <button type="button" class="btn btn-sm text-white-50 d-none" id="clearSearchBtn" title="Limpiar búsqueda">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filtros por Categoría y Resumen -->
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                    <div class="store-filters" id="categoryFilters">
                        <button type="button" class="filter-pill active" data-category="all">
                            <i class="bi bi-grid-fill me-1"></i> Todo
                        </button>
                    </div>
                    <div class="text-muted small fw-semibold" id="catalogCounter">
                        Cargando catálogo...
                    </div>
                </div>

                <!-- Grid de Productos -->
                <div class="row g-3 g-md-4" id="productGrid">
                    <div class="col-12 text-center py-5 text-muted">
                        <div class="spinner-border text-success mb-2" role="status"></div>
                        <div class="small">Cargando productos disponibles...</div>
                    </div>
                </div>
            </section>

            <!-- ==========================================
                 SECCIÓN 2: MIS PEDIDOS (HISTORIAL)
                 ========================================== -->
            <section id="sectionPedidos" class="<?= $vistaActiva === 'pedidos' ? '' : 'd-none' ?>">
                <!-- TARJETAS RESUMEN DEL CLIENTE -->
                <div class="row g-4 mb-4">
                    <div class="col-12 col-md-4">
                        <div class="card h-100 mb-0">
                            <div class="stat-card">
                                <div class="icon-big icon-success">
                                    <i class="bi bi-cart-check-fill"></i>
                                </div>
                                <div class="stat-info">
                                    <h6>Pedidos Solicitados</h6>
                                    <h3 id="statPedidosCount"><?= (int)($pedidosSolicitados ?? 0) ?></h3>
                                </div>
                            </div>
                            <div class="stat-card-footer">
                                <i class="bi bi-clock-history"></i> Total en tu historial
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-4">
                        <div class="card h-100 mb-0">
                            <div class="stat-card">
                                <div class="icon-big icon-info">
                                    <i class="bi bi-wallet2"></i>
                                </div>
                                <div class="stat-info">
                                    <h6>Total Solicitado</h6>
                                    <h3 id="statTotalInvertido">$<?= number_format($totalInvertido, 2) ?></h3>
                                </div>
                            </div>
                            <div class="stat-card-footer">
                                <i class="bi bi-currency-dollar"></i> Acumulado en pedidos activos
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-4">
                        <div class="card h-100 mb-0">
                            <div class="stat-card">
                                <div class="icon-big icon-warning">
                                    <i class="bi bi-truck"></i>
                                </div>
                                <div class="stat-info">
                                    <h6>Último Estado</h6>
                                    <h3 id="statUltimoEstado" style="font-size: 1.25rem;"><?= htmlspecialchars($ultimoEstado) ?></h3>
                                </div>
                            </div>
                            <div class="stat-card-footer">
                                <i class="bi bi-info-circle"></i> Seguimiento de tu solicitud más reciente
                            </div>
                        </div>
                    </div>
                </div>

                <!-- HISTORIAL DE PEDIDOS DEL CLIENTE -->
                <div class="row">
                    <div class="col-12">
                        <div class="card shadow-sm border-0 rounded-4">
                            <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <h6 class="mb-0 fw-bold text-dark">
                                        <i class="bi bi-clock-history me-2 text-success"></i>Historial de Solicitudes y Pedidos
                                    </h6>
                                    <small class="text-muted">Haz clic en cualquier pedido para ver su desglose de productos</small>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" id="btnRefreshOrders" title="Actualizar historial">
                                        <i class="bi bi-arrow-clockwise me-1"></i> Actualizar
                                    </button>
                                    <button type="button" class="btn btn-sm btn-primary-custom rounded-3" id="btnGoToStore">
                                        <i class="bi bi-plus-circle me-1"></i> Nuevo Pedido
                                    </button>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th scope="col" class="ps-4">#PEDIDO</th>
                                                <th scope="col">DESCRIPCIÓN</th>
                                                <th scope="col">ENTREGA / PAGO</th>
                                                <th scope="col">FECHA</th>
                                                <th scope="col">MONTO</th>
                                                <th scope="col" class="text-end pe-4">ESTADO</th>
                                                <th scope="col" class="text-end pe-4">PAGO</th>
                                            </tr>
                                        </thead>
                                        <tbody id="ordersTableBody">
                                            <?php if (empty($historialPedidos)): ?>
                                                <tr>
                                                    <td colspan="7" class="text-center py-5 text-muted">
                                                        <i class="bi bi-bag-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                                        <div class="fw-semibold text-dark">Aún no has solicitado ningún pedido (0 pedidos)</div>
                                                        <small>Explora la tienda y agrega productos a tu carrito para registrar tu primer pedido.</small>
                                                    </td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($historialPedidos as $ped): ?>
                                                    <?php
                                                        $pagoEnRevision = (float)($ped['monto_pendiente_revision'] ?? 0);
                                                        $saldoReportable = max(0, round((float)($ped['saldo_pendiente'] ?? 0) - $pagoEnRevision, 2));
                                                    ?>
                                                    <tr class="order-row-clickable" data-order-id="<?= (int)$ped['id'] ?>" style="cursor: pointer;">
                                                        <td class="ps-4 fw-bold text-dark">
                                                            <code><?= htmlspecialchars($ped['codigo']) ?></code>
                                                        </td>
                                                        <td>
                                                            <div class="fw-semibold text-dark text-truncate" style="max-width: 280px;">
                                                                <?= htmlspecialchars($ped['resumen'] ?: 'Pedido de productos') ?>
                                                            </div>
                                                            <small class="text-muted"><?= (int)$ped['total_items'] ?> unidad(es)</small>
                                                        </td>
                                                        <td>
                                                            <div class="small fw-semibold"><?= htmlspecialchars($ped['zona']) ?></div>
                                                            <small class="text-muted"><?= htmlspecialchars($ped['metodo_pago']) ?></small>
                                                        </td>
                                                        <td class="small text-muted">
                                                            <?= date('d/m/Y h:i A', strtotime($ped['created_at'])) ?>
                                                        </td>
                                                        <td class="fw-bold text-dark">
                                                            <div>$<?= number_format((float)$ped['total'], 2) ?></div>
                                                            <small class="<?= (float)($ped['saldo_pendiente'] ?? 0) > 0 ? 'text-danger' : 'text-success' ?>">
                                                                <?= htmlspecialchars($ped['estado_pago'] ?? 'Pendiente') ?>
                                                            </small>
                                                        </td>
                                                        <td class="text-end pe-4">
                                                            <span class="badge rounded-pill bg-success bg-opacity-10 text-success px-3 py-2">
                                                                <?= htmlspecialchars($ped['estado']) ?>
                                                            </span>
                                                        </td>
                                                        <td class="text-end pe-4 text-nowrap">
                                                            <?php if ($ped['estado'] !== 'Cancelado' && $saldoReportable > 0): ?>
                                                                <button type="button" class="btn btn-sm btn-outline-primary rounded-3" data-report-payment="<?= (int)$ped['id'] ?>">
                                                                    <i class="bi bi-cash-coin me-1"></i> Reportar pago
                                                                </button>
                                                                <?php if ($pagoEnRevision > 0): ?>
                                                                    <small class="d-block text-warning-emphasis mt-1">En revisión: $<?= number_format($pagoEnRevision, 2) ?></small>
                                                                <?php endif; ?>
                                                            <?php elseif ($pagoEnRevision > 0): ?>
                                                                <span class="badge text-bg-warning">Pago en revisión</span>
                                                            <?php else: ?>
                                                                <span class="text-muted small">Sin saldo</span>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ==========================================
                 SECCIÓN 3: ESTADO DE CUENTA DEL CLIENTE
                 ========================================== -->
            <section id="sectionEstadoCuenta" class="<?= $vistaActiva === 'estado_cuenta' ? '' : 'd-none' ?>">
                <?php $ecResumen = $estadoCuenta['resumen'] ?? []; ?>
                <div class="row g-3 mb-4">
                    <div class="col-6 col-xl-3">
                        <div class="card h-100 mb-0">
                            <div class="stat-card">
                                <div class="icon-big icon-info">
                                    <i class="bi bi-receipt"></i>
                                </div>
                                <div class="stat-info">
                                    <h6>Total Facturado</h6>
                                    <h3 id="cliEcFacturado">$<?= number_format((float)($ecResumen['total_facturado'] ?? 0), 2) ?></h3>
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
                                    <h6>Total Abonado</h6>
                                    <h3 id="cliEcPagado">$<?= number_format((float)($ecResumen['total_pagado'] ?? 0), 2) ?></h3>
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
                                    <h6>Saldo Pendiente</h6>
                                    <h3 id="cliEcSaldo">$<?= number_format((float)($ecResumen['saldo_pendiente'] ?? 0), 2) ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="card h-100 mb-0">
                            <div class="stat-card">
                                <div class="icon-big icon-warning">
                                    <i class="bi bi-patch-check-fill"></i>
                                </div>
                                <div class="stat-info">
                                    <h6>Saldados / Pend.</h6>
                                    <h3 id="cliEcSaldados"><?= (int)($ecResumen['pedidos_saldados'] ?? 0) ?> / <?= (int)($ecResumen['pedidos_pendientes_pago'] ?? 0) ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de Saldos por Pedido -->
                <div class="card shadow-sm border-0 rounded-4 mb-4">
                    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 fw-bold text-dark">
                                <i class="bi bi-wallet2 me-2 text-primary"></i>Resumen Financiero de Mis Pedidos
                            </h6>
                            <small class="text-muted">Consulta el total, monto abonado y saldo pendiente de cada pedido</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" id="btnRefreshAccount">
                            <i class="bi bi-arrow-clockwise me-1"></i> Actualizar
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-4">CÓDIGO</th>
                                        <th>FECHA</th>
                                        <th>TOTAL</th>
                                        <th>ABONADO</th>
                                        <th>SALDO</th>
                                        <th>ESTADO PAGO</th>
                                        <th class="text-end pe-4">ESTADO PEDIDO</th>
                                    </tr>
                                </thead>
                                <tbody id="cliEcPedidosBody">
                                    <tr><td colspan="7" class="text-center py-4 text-muted">Cargando estado de cuenta...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Tabla de Pagos Realizados -->
                <div class="card shadow-sm border-0 rounded-4">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bi bi-clock-history me-2 text-success"></i>Mis Reportes y Pagos
                        </h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-4">FECHA PAGO</th>
                                        <th>PEDIDO</th>
                                        <th>MÉTODO</th>
                                        <th>REFERENCIA</th>
                                        <th>OBSERVACIÓN</th>
                                        <th>ESTADO</th>
                                        <th class="text-end pe-4">MONTO</th>
                                    </tr>
                                </thead>
                                <tbody id="cliEcPagosBody">
                                    <tr><td colspan="7" class="text-center py-4 text-muted">Cargando historial de pagos...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

        </div>
    </main>
</div>

<!-- ==========================================
     SIDE MODAL: CARRITO PARA TOMA DE PEDIDOS
     ========================================== -->
<div class="offcanvas offcanvas-end side-drawer" tabindex="-1" id="cartSideDrawer" aria-labelledby="cartDrawerLabel">
    <div class="drawer-dark-header">
        <button type="button" class="drawer-close-btn" data-bs-dismiss="offcanvas" aria-label="Cerrar">
            <i class="bi bi-x-lg"></i>
        </button>

        <div class="d-flex align-items-center gap-3">
            <div class="drawer-avatar">
                <i class="bi bi-cart-check-fill"></i>
            </div>
            <div>
                <h5 class="mb-1 fw-bold" id="cartDrawerLabel">Tu Carrito de Pedido</h5>
                <div class="d-flex align-items-center gap-2">
                    <span class="drawer-badge-active" id="cartDrawerCountBadge">0 productos</span>
                    <span class="drawer-badge-role">PRIME FITNESS</span>
                </div>
            </div>
        </div>

        <div class="drawer-tabs mt-3">
            <span class="drawer-tab-item active" id="tabCartStep1">1. Bolsa</span>
            <span class="drawer-tab-item" id="tabCartStep2">2. Datos del Pedido</span>
        </div>
    </div>

    <div class="drawer-body-content">
        <!-- PASO 1: LISTA DE PRODUCTOS EN EL CARRITO -->
        <div id="cartStepItems">
            <div id="cartItemsContainer"></div>
        </div>

        <!-- PASO 2: FORMULARIO DE TOMA DE PEDIDO -->
        <div id="cartStepCheckout" class="d-none">
            <div class="drawer-section-title">Información de Entrega y Pago</div>
            <form id="checkoutForm" novalidate>
                <div class="mb-3">
                    <label for="orderNombre" class="form-label small fw-semibold">Nombre completo <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="orderNombre" value="<?= htmlspecialchars($clientName) ?>" required>
                </div>
                <div class="mb-3">
                    <label for="orderTelefono" class="form-label small fw-semibold">Teléfono / WhatsApp <span class="text-danger">*</span></label>
                    <input type="tel" class="form-control" id="orderTelefono" placeholder="Ej: 0412-1234567" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label for="orderZona" class="form-label small fw-semibold">Zona / Entrega <span class="text-danger">*</span></label>
                        <select class="form-select" id="orderZona" required>
                            <option value="">Seleccionar...</option>
                            <option value="Retiro en Sede">Retiro en Sede</option>
                            <option value="Barquisimeto Este">Barquisimeto Este</option>
                            <option value="Barquisimeto Centro">Barquisimeto Centro</option>
                            <option value="Barquisimeto Oeste">Barquisimeto Oeste</option>
                            <option value="Cabudare">Cabudare</option>
                            <option value="Santa Rosa">Santa Rosa</option>
                            <option value="Envío Nacional">Envío Nacional</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label for="orderPago" class="form-label small fw-semibold">Método de Pago <span class="text-danger">*</span></label>
                        <select class="form-select" id="orderPago" required>
                            <option value="">Seleccionar...</option>
                            <option value="Pago Móvil">Pago Móvil</option>
                            <option value="Zelle">Zelle</option>
                            <option value="Binance Pay">Binance Pay</option>
                            <option value="Efectivo USD">Efectivo USD</option>
                            <option value="Efectivo Bs">Efectivo Bs</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="orderDireccion" class="form-label small fw-semibold">Dirección o punto de referencia</label>
                    <input type="text" class="form-control" id="orderDireccion" placeholder="Ej: Av. Lara con calle 4, frente a...">
                </div>
                <div class="mb-2">
                    <label for="orderNotas" class="form-label small fw-semibold">Notas adicionales (opcional)</label>
                    <textarea class="form-control" id="orderNotas" rows="2" placeholder="Sabor preferido, talla o indicaciones de entrega..."></textarea>
                </div>
            </form>
        </div>
    </div>

    <div class="drawer-footer-bar">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="text-muted fw-semibold small text-uppercase">Total Estimado</span>
            <h4 class="mb-0 fw-bold text-dark" id="cartTotalAmount">$0.00</h4>
        </div>

        <div id="cartFooterStep1" class="d-grid gap-2">
            <button type="button" class="btn btn-primary-custom" id="btnProceedCheckout" disabled>
                <span>Continuar con mi pedido</span>
                <i class="bi bi-arrow-right ms-1"></i>
            </button>
        </div>

        <div id="cartFooterStep2" class="d-none d-flex gap-2">
            <button type="button" class="btn btn-outline-secondary rounded-3" id="btnBackToCart">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </button>
            <button type="button" class="btn btn-primary-custom flex-grow-1" id="btnSubmitOrder">
                <i class="bi bi-check2-circle me-1"></i> Confirmar Pedido
            </button>
        </div>
    </div>
</div>

<!-- MODAL CENTRAL: REPORTE DE PAGO ASOCIADO A UN PEDIDO -->
<div class="modal fade" id="reportPaymentModal" tabindex="-1" aria-labelledby="reportPaymentTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h5 class="modal-title fw-bold" id="reportPaymentTitle">Reportar pago</h5>
                    <div class="small text-muted" id="reportPaymentOrderCode">Pedido</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info small rounded-3">
                    El reporte quedará pendiente hasta que el administrador lo revise. No se descontará del saldo antes de su aprobación.
                    <div class="fw-semibold mt-1">Disponible para reportar: <span id="reportPaymentAvailable">$0.00</span></div>
                </div>
                <form id="reportPaymentForm">
                    <input type="hidden" id="reportPaymentOrderId">
                    <div class="mb-3">
                        <label for="reportPaymentAmount" class="form-label fw-semibold">Monto reportado</label>
                        <input type="number" class="form-control" id="reportPaymentAmount" min="0.01" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label for="reportPaymentMethod" class="form-label fw-semibold">Método de pago</label>
                        <select class="form-select" id="reportPaymentMethod" required>
                            <option value="">Seleccionar...</option>
                            <option value="Pago Móvil">Pago Móvil</option>
                            <option value="Zelle">Zelle</option>
                            <option value="Binance Pay">Binance Pay</option>
                            <option value="Efectivo USD">Efectivo USD</option>
                            <option value="Efectivo Bs">Efectivo Bs</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="reportPaymentReference" class="form-label fw-semibold">Referencia o número de operación</label>
                        <input type="text" class="form-control" id="reportPaymentReference" maxlength="100">
                    </div>
                    <div class="mb-0">
                        <label for="reportPaymentObservation" class="form-label fw-semibold">Observación (opcional)</label>
                        <textarea class="form-control" id="reportPaymentObservation" rows="2" maxlength="255"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" form="reportPaymentForm" class="btn btn-primary-custom rounded-3" id="btnSubmitPaymentReport" disabled>
                    <i class="bi bi-send me-1"></i> Enviar reporte
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ==========================================
     SIDE MODAL: DETALLE DE PEDIDO REALIZADO
     ========================================== -->
<div class="offcanvas offcanvas-end side-drawer" tabindex="-1" id="orderDetailDrawer" aria-labelledby="orderDetailLabel">
    <div class="drawer-dark-header">
        <button type="button" class="drawer-close-btn" data-bs-dismiss="offcanvas" aria-label="Cerrar">
            <i class="bi bi-x-lg"></i>
        </button>

        <div class="d-flex align-items-center gap-3">
            <div class="drawer-avatar">
                <i class="bi bi-receipt-cutoff"></i>
            </div>
            <div>
                <h5 class="mb-1 fw-bold" id="orderDetailLabel">Pedido #...</h5>
                <div class="d-flex align-items-center gap-2">
                    <span class="drawer-badge-active" id="detailEstadoBadge">Pendiente</span>
                    <span class="drawer-badge-role" id="detailFechaBadge">--/--/----</span>
                </div>
            </div>
        </div>
    </div>

    <div class="drawer-body-content" id="orderDetailBody">
        <div class="text-center py-5 text-muted">Cargando detalle...</div>
    </div>
</div>

<script>
    window.CLIENT_SESSION = {
        id: <?= (int)($_SESSION['client']['id'] ?? 0) ?>,
        name: <?= json_encode($clientName) ?>,
        email: <?= json_encode($clientEmail) ?>
    };
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/sidebar.js"></script>
<script src="assets/js/cliente_tienda.js"></script>
</body>
</html>
