<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estado de Cuenta - Encargado - PRIME FITNESS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>

<div class="wrapper">
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- BARRA LATERAL -->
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
                <a class="nav-link" href="index.php?action=pedidos">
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
                <a class="nav-link active" href="index.php?action=estado_cuenta">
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

    <!-- PANEL PRINCIPAL -->
    <main class="main-panel">
        <header class="top-navbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="hamburger-btn" id="sidebarToggleBtn" aria-label="Abrir menú">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="page-title">Consulta de Estado de Cuenta (Encargado)</h5>
            </div>
            <div class="d-flex align-items-center gap-2">
                <select id="selectClienteCuenta" class="form-select form-select-sm" style="min-width: 240px;">
                    <?php if (empty($clientesList)): ?>
                        <option value="">No hay clientes registrados</option>
                    <?php else: ?>
                        <?php foreach ($clientesList as $cli): ?>
                            <option value="<?= (int)$cli['id'] ?>" <?= ((int)$cli['id'] === (int)($selectedClientId ?? 0)) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cli['name']) ?> (<?= htmlspecialchars($cli['email']) ?>)
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
                <button class="btn btn-outline-secondary btn-sm rounded-3" id="btnRefreshStatement" title="Actualizar">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
            </div>
        </header>

        <div class="content-body">
            <!-- TARJETAS RESUMEN FINANCIERO -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-xl-3">
                    <div class="card h-100 mb-0">
                        <div class="stat-card">
                            <div class="icon-big icon-info">
                                <i class="bi bi-receipt"></i>
                            </div>
                            <div class="stat-info">
                                <h6>Total Facturado</h6>
                                <h3 id="ecTotalFacturado">$0.00</h3>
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
                                <h3 id="ecTotalPagado">$0.00</h3>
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
                                <h3 id="ecSaldoPendiente">$0.00</h3>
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
                                <h3 id="ecConteoSaldados">0 / 0</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TABLA 1: PEDIDOS DEL CLIENTE Y SALDOS -->
            <div class="card shadow-sm border-0 rounded-4 mb-4">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bi bi-bag-check me-2 text-primary"></i>Pedidos y Saldos del Cliente
                        </h6>
                        <small class="text-muted" id="ecClientSubtitle">Detalle por pedido</small>
                    </div>
                    <a href="index.php?action=pedidos" class="btn btn-sm btn-primary-custom">
                        <i class="bi bi-cash-stack me-1"></i> Ir a Cobros / Pedidos
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-4">CÓDIGO</th>
                                    <th>FECHA</th>
                                    <th>RESUMEN</th>
                                    <th>TOTAL</th>
                                    <th>ABONADO</th>
                                    <th>SALDO</th>
                                    <th>ESTADO PAGO</th>
                                    <th class="text-end pe-4">ESTADO PEDIDO</th>
                                </tr>
                            </thead>
                            <tbody id="ecPedidosBody">
                                <tr><td colspan="8" class="text-center py-4 text-muted">Cargando...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TABLA 2: HISTORIAL DE PAGOS RECIBIDOS -->
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="bi bi-clock-history me-2 text-success"></i>Pagos reportados y recibidos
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
                                    <th>REGISTRADO POR</th>
                                    <th>ESTADO</th>
                                    <th class="text-end pe-4">MONTO</th>
                                </tr>
                            </thead>
                            <tbody id="ecPagosBody">
                                <tr><td colspan="8" class="text-center py-4 text-muted">Cargando...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/sidebar.js"></script>
<script src="assets/js/estado_cuenta.js"></script>
</body>
</html>
