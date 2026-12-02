<?php
$editando = !empty($productoEditar);
$catSeleccionadaId = $editando ? (int) $productoEditar['id_categoria'] : (int) ($_POST['id_categoria'] ?? 0);
$abrirPanelInicial = $editando || (!empty($alerta) && ($alerta['tipo'] ?? '') === 'danger');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Productos — PRIME FITNESS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --pf-sidebar: #171918;
            --pf-sidebar-card: #222523;
            --pf-bg: #f1f3f5;
            --pf-card: #ffffff;
            --pf-border: #e5e7eb;
            --pf-text: #1f2937;
            --pf-muted: #6b7280;
            --pf-accent: #27b463;
            --pf-accent-hover: #219a54;
            --pf-accent-soft: #e8f8ef;
            --pf-code: #2589bd;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background-color: var(--pf-bg);
            color: var(--pf-text);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            font-size: 0.92rem;
        }

        .pf-layout {
            display: flex;
            min-height: 100vh;
        }

        .pf-sidebar {
            width: 225px;
            background-color: var(--pf-sidebar);
            color: #f3f4f6;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 18px 14px;
            flex-shrink: 0;
        }

        .pf-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 4px 6px 16px;
        }

        .pf-brand-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: rgba(39, 180, 99, 0.16);
            color: var(--pf-accent);
            display: grid;
            place-items: center;
            font-size: 1.1rem;
        }

        .pf-brand-title {
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.4px;
            line-height: 1.15;
        }

        .pf-brand-sub {
            font-size: 0.65rem;
            color: #9ca3af;
            letter-spacing: 0.6px;
            text-transform: uppercase;
        }

        .pf-user-box {
            background-color: var(--pf-sidebar-card);
            border-radius: 10px;
            padding: 10px 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
        }

        .pf-user-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background-color: #374151;
            color: #e5e7eb;
            display: grid;
            place-items: center;
            font-size: 0.85rem;
            flex-shrink: 0;
        }

        .pf-nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            border-radius: 8px;
            color: #cbd5e1;
            text-decoration: none;
            font-size: 0.86rem;
            margin-bottom: 4px;
            transition: background-color 0.15s, color 0.15s;
        }

        .pf-nav-link:hover {
            background-color: rgba(255, 255, 255, 0.06);
            color: #ffffff;
        }

        .pf-nav-link.active {
            background-color: var(--pf-accent);
            color: #ffffff;
            font-weight: 600;
        }

        .pf-logout {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #f87171;
            text-decoration: none;
            font-size: 0.8rem;
            background: rgba(239, 68, 68, 0.06);
        }

        .pf-logout:hover {
            background: rgba(239, 68, 68, 0.15);
            color: #fca5a5;
        }

        .pf-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .pf-topbar {
            background-color: var(--pf-card);
            border-bottom: 1px solid var(--pf-border);
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .pf-page-title {
            margin: 0;
            font-size: 1.15rem;
            font-weight: 700;
            color: #111827;
        }

        .btn-pf-primary {
            background-color: var(--pf-accent);
            border-color: var(--pf-accent);
            color: #fff;
            font-weight: 600;
            font-size: 0.82rem;
            padding: 7px 14px;
            border-radius: 7px;
        }

        .btn-pf-primary:hover {
            background-color: var(--pf-accent-hover);
            border-color: var(--pf-accent-hover);
            color: #fff;
        }

        .pf-content {
            padding: 24px 28px;
        }

        .pf-card {
            background-color: var(--pf-card);
            border: 1px solid var(--pf-border);
            border-radius: 10px;
            padding: 20px 22px;
        }

        .pf-section-title {
            font-size: 0.95rem;
            font-weight: 700;
            margin: 0 0 2px;
            display: flex;
            align-items: center;
            gap: 8px;
            color: #111827;
        }

        .pf-section-sub {
            font-size: 0.78rem;
            color: var(--pf-muted);
            margin-bottom: 16px;
        }

        .pf-table thead th {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: var(--pf-muted);
            font-weight: 600;
            border-top: 1px solid var(--pf-border);
            border-bottom: 1px solid var(--pf-border);
            padding: 11px 12px;
            white-space: nowrap;
        }

        .pf-table tbody td {
            padding: 12px;
            vertical-align: middle;
            border-bottom: 1px solid #f0f2f5;
            font-size: 0.84rem;
        }

        .pf-table tbody tr:hover {
            background-color: #fafbfc;
        }

        .pf-code {
            color: var(--pf-code);
            font-weight: 600;
            font-size: 0.8rem;
        }

        .pf-avatar {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background-color: var(--pf-accent-soft);
            color: var(--pf-accent-hover);
            font-weight: 700;
            font-size: 0.72rem;
            display: inline-grid;
            place-items: center;
            flex-shrink: 0;
        }

        .pf-badge-cat {
            background-color: #f3f4f6;
            color: #374151;
            border: 1px solid #e5e7eb;
            font-weight: 500;
            font-size: 0.74rem;
            padding: 4px 9px;
            border-radius: 999px;
        }

        .pf-badge-ok {
            background-color: var(--pf-accent-soft);
            color: var(--pf-accent-hover);
            font-weight: 600;
            font-size: 0.74rem;
            padding: 3px 9px;
            border-radius: 999px;
        }

        .pf-badge-low {
            background-color: #fef2f2;
            color: #dc2626;
            font-weight: 600;
            font-size: 0.74rem;
            padding: 3px 9px;
            border-radius: 999px;
        }

        .pf-action-btn {
            width: 28px;
            height: 28px;
            padding: 0;
            display: inline-grid;
            place-items: center;
            border-radius: 6px;
            font-size: 0.78rem;
        }

        .pf-drawer-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.35);
            z-index: 1040;
            display: none;
        }

        .pf-drawer-backdrop.show {
            display: block;
        }

        .pf-drawer {
            position: fixed;
            top: 0;
            right: -460px;
            width: 100%;
            max-width: 450px;
            height: 100vh;
            background: var(--pf-card);
            z-index: 1050;
            box-shadow: -8px 0 24px rgba(0, 0, 0, 0.12);
            transition: right 0.22s ease;
            display: flex;
            flex-direction: column;
        }

        .pf-drawer.show {
            right: 0;
        }

        .pf-drawer-header {
            padding: 16px 20px;
            border-bottom: 1px solid var(--pf-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .pf-drawer-body {
            padding: 18px 20px;
            overflow-y: auto;
            flex: 1;
        }

        .pf-drawer-footer {
            padding: 14px 20px;
            border-top: 1px solid var(--pf-border);
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            background: #fafafa;
        }

        @media (max-width: 768px) {
            .pf-layout { flex-direction: column; }
            .pf-sidebar { width: 100%; }
            .pf-topbar, .pf-content { padding: 14px 16px; }
        }
    </style>
</head>
<body>
<div class="pf-layout">
    <aside class="pf-sidebar">
        <div>
            <div class="pf-brand">
                <div class="pf-brand-icon"><i class="bi bi-activity"></i></div>
                <div>
                    <div class="pf-brand-title">PRIME FITNESS</div>
                    <div class="pf-brand-sub">Sistema Pro</div>
                </div>
            </div>

            <div class="pf-user-box">
                <div class="pf-user-avatar"><i class="bi bi-person-fill"></i></div>
                <div>
                    <div style="font-size: 0.8rem; font-weight: 600;">Administrador</div>
                    <div style="font-size: 0.7rem; color: #9ca3af;">Administrador</div>
                </div>
            </div>

            <nav>
                <a href="index.php?action=dashboard" class="pf-nav-link">
                    <i class="bi bi-grid-1x2-fill"></i> Inicio
                </a>
                <a href="index.php?action=usuarios" class="pf-nav-link">
                    <i class="bi bi-shield-lock"></i> Admin
                </a>
                <a href="index.php?action=clientes" class="pf-nav-link">
                    <i class="bi bi-people"></i> Clientes
                </a>
                <a href="index.php?action=productos" class="pf-nav-link active">
                    <i class="bi bi-box-seam"></i> Productos
                </a>
                <a href="index.php?action=pedidos" class="pf-nav-link">
                    <i class="bi bi-bag-check"></i> Pedidos
                </a>
                <a href="index.php?action=estado_cuenta" class="pf-nav-link">
                    <i class="bi bi-wallet2"></i> Estado de Cuenta
                </a>
            </nav>
        </div>

        <a href="index.php?action=logout" class="pf-logout">
            <i class="bi bi-box-arrow-right"></i> Cerrar Sesión
        </a>
    </aside>

    <div class="pf-main">
        <header class="pf-topbar">
            <h1 class="pf-page-title">Gestión de Productos</h1>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-pf-primary" id="btnAbrirNuevo">
                    <i class="bi bi-plus-lg"></i> Nuevo Producto
                </button>
                <a href="index.php?action=productos" class="btn btn-outline-secondary btn-sm" title="Actualizar">
                    <i class="bi bi-arrow-clockwise"></i>
                </a>
            </div>
        </header>

        <main class="pf-content">
            <?php if (!empty($alerta)): ?>
                <div class="alert alert-<?= htmlspecialchars($alerta['tipo']) ?> alert-dismissible fade show py-2 px-3 mb-3" role="alert">
                    <ul class="mb-0 small">
                        <?php foreach ($alerta['mensajes'] as $msg): ?>
                            <li><?= htmlspecialchars($msg) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="pf-card">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <h2 class="pf-section-title">
                            <i class="bi bi-table text-muted"></i> Productos Registrados
                        </h2>
                        <div class="pf-section-sub mb-2">
                            Filtra por categoría o haz clic en editar para modificar un producto en el panel lateral
                        </div>
                    </div>

                    <form method="GET" action="index.php" class="d-flex flex-wrap gap-2">
                        <input type="hidden" name="action" value="productos">
                        <select name="categoria" class="form-select form-select-sm" style="width: 195px;" onchange="this.form.submit()">
                            <option value="">Todas las categorías</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?= (int) $cat['id_categoria'] ?>"
                                    <?= (isset($_GET['categoria']) && (int) $_GET['categoria'] === (int) $cat['id_categoria']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="buscar" class="form-control form-control-sm" style="width: 185px;"
                               placeholder="Buscar código o nombre..."
                               value="<?= htmlspecialchars($_GET['buscar'] ?? '') ?>">
                        <button type="submit" class="btn btn-sm btn-dark">Buscar</button>
                        <?php if (!empty($_GET['categoria']) || !empty($_GET['buscar'])): ?>
                            <a href="index.php?action=productos" class="btn btn-sm btn-outline-secondary">Limpiar</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table pf-table mb-0">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Producto</th>
                                <th>Categoría</th>
                                <th>Atributos</th>
                                <th>Precio</th>
                                <th>Stock</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($productos)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        No hay productos registrados en esta categoría.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($productos as $prod): ?>
                                    <?php
                                    $palabras = preg_split('/\s+/', trim($prod['nombre']));
                                    $iniciales = strtoupper(
                                        substr($palabras[0] ?? 'P', 0, 1) .
                                        substr($palabras[1] ?? ($palabras[0] ?? 'R'), 0, 1)
                                    );
                                    $atributos = array_filter([
                                        $prod['sabor'] ? 'Sabor: ' . $prod['sabor'] : null,
                                        $prod['talla'] ? 'Talla: ' . $prod['talla'] : null,
                                        $prod['color'] ? 'Color: ' . $prod['color'] : null,
                                        $prod['presentacion'] ? $prod['presentacion'] : null,
                                    ]);
                                    $bajoStock = (int) $prod['stock'] <= (int) $prod['stock_minimo'];
                                    ?>
                                    <tr>
                                        <td><span class="pf-code"><?= htmlspecialchars($prod['codigo']) ?></span></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="pf-avatar"><?= htmlspecialchars($iniciales) ?></span>
                                                <div>
                                                    <div class="fw-semibold"><?= htmlspecialchars($prod['nombre']) ?></div>
                                                    <?php if (!empty($prod['marca'])): ?>
                                                        <div class="text-muted" style="font-size: 0.73rem;">
                                                            <?= htmlspecialchars($prod['marca']) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="pf-badge-cat"><?= htmlspecialchars($prod['categoria_nombre']) ?></span>
                                        </td>
                                        <td class="text-muted" style="font-size: 0.78rem;">
                                            <?= htmlspecialchars(implode(' · ', $atributos) ?: '—') ?>
                                        </td>
                                        <td class="fw-semibold">
                                            $<?= number_format((float) $prod['precio_venta'], 2) ?>
                                        </td>
                                        <td>
                                            <span class="<?= $bajoStock ? 'pf-badge-low' : 'pf-badge-ok' ?>">
                                                <?= (int) $prod['stock'] ?> und.
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex gap-1">
                                                <a href="index.php?action=productos&editar=<?= (int) $prod['id_producto'] ?>"
                                                   class="btn btn-outline-primary pf-action-btn" title="Editar">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <form method="POST"
                                                      action="index.php?action=producto_destroy&id=<?= (int) $prod['id_producto'] ?>"
                                                      onsubmit="return confirm('¿Eliminar el producto <?= htmlspecialchars(addslashes($prod['nombre'])) ?>?');">
                                                    <button type="submit" class="btn btn-outline-danger pf-action-btn" title="Eliminar">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<div class="pf-drawer-backdrop <?= $abrirPanelInicial ? 'show' : '' ?>" id="drawerBackdrop"></div>
<aside class="pf-drawer <?= $abrirPanelInicial ? 'show' : '' ?>" id="productoDrawer">
    <div class="pf-drawer-header">
        <div>
            <h5 class="mb-0 fw-bold" style="font-size: 0.98rem;">
                <?= $editando ? 'Editar Producto' : 'Nuevo Producto' ?>
            </h5>
            <small class="text-muted">Vincula el producto a su categoría</small>
        </div>
        <button type="button" class="btn-close" id="btnCerrarDrawer"></button>
    </div>

    <form method="POST" enctype="multipart/form-data" class="d-flex flex-column" style="height: calc(100vh - 63px);"
          action="index.php?action=<?= $editando ? 'producto_update&id=' . (int) $productoEditar['id_producto'] : 'producto_store' ?>">
        <div class="pf-drawer-body">
            <div class="mb-3">
                <label class="form-label small fw-semibold">Categoría *</label>
                <select name="id_categoria" id="selectCategoria" class="form-select form-select-sm" required>
                    <option value="">Selecciona una categoría...</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= (int) $cat['id_categoria'] ?>"
                                data-nombre="<?= htmlspecialchars(strtolower($cat['nombre'])) ?>"
                                <?= $catSeleccionadaId === (int) $cat['id_categoria'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-5">
                    <label class="form-label small fw-semibold">Código / SKU *</label>
                    <input type="text" name="codigo" class="form-control form-control-sm" required
                           placeholder="PR-001"
                           value="<?= htmlspecialchars($productoEditar['codigo'] ?? ($_POST['codigo'] ?? '')) ?>">
                </div>
                <div class="col-7">
                    <label class="form-label small fw-semibold">Marca</label>
                    <input type="text" name="marca" class="form-control form-control-sm"
                           placeholder="Optimum / Nike / Gym..."
                           value="<?= htmlspecialchars($productoEditar['marca'] ?? ($_POST['marca'] ?? '')) ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Nombre del Producto *</label>
                <input type="text" name="nombre" class="form-control form-control-sm" required
                       placeholder="Ej: Whey Protein / Short Dry-Fit / Mancuerna"
                       value="<?= htmlspecialchars($productoEditar['nombre'] ?? ($_POST['nombre'] ?? '')) ?>">
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Presentación / Peso / Medida</label>
                <input type="text" name="presentacion" class="form-control form-control-sm"
                       placeholder="Ej: 5 lb, 300 g, 15 kg, Par"
                       value="<?= htmlspecialchars($productoEditar['presentacion'] ?? ($_POST['presentacion'] ?? '')) ?>">
            </div>

            <div class="mb-3 campo-suplemento d-none">
                <label class="form-label small fw-semibold">Sabor</label>
                <input type="text" name="sabor" class="form-control form-control-sm"
                       placeholder="Chocolate, Vainilla, Fresa, Sin sabor"
                       value="<?= htmlspecialchars($productoEditar['sabor'] ?? ($_POST['sabor'] ?? '')) ?>">
            </div>

            <div class="row g-2 mb-3 campo-ropa-material d-none">
                <div class="col-6">
                    <label class="form-label small fw-semibold">Talla</label>
                    <input type="text" name="talla" class="form-control form-control-sm"
                           placeholder="S, M, L, XL"
                           value="<?= htmlspecialchars($productoEditar['talla'] ?? ($_POST['talla'] ?? '')) ?>">
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">Color</label>
                    <input type="text" name="color" class="form-control form-control-sm"
                           placeholder="Negro, Verde, Gris"
                           value="<?= htmlspecialchars($productoEditar['color'] ?? ($_POST['color'] ?? '')) ?>">
                </div>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label small fw-semibold">Precio Compra</label>
                    <input type="number" step="0.01" min="0" name="precio_compra" class="form-control form-control-sm"
                           value="<?= htmlspecialchars($productoEditar['precio_compra'] ?? ($_POST['precio_compra'] ?? '0.00')) ?>">
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">Precio Venta *</label>
                    <input type="number" step="0.01" min="0.01" name="precio_venta" class="form-control form-control-sm" required
                           value="<?= htmlspecialchars($productoEditar['precio_venta'] ?? ($_POST['precio_venta'] ?? '')) ?>">
                </div>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label small fw-semibold">Stock *</label>
                    <input type="number" min="0" name="stock" class="form-control form-control-sm" required
                           value="<?= htmlspecialchars($productoEditar['stock'] ?? ($_POST['stock'] ?? '0')) ?>">
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">Stock Mínimo</label>
                    <input type="number" min="0" name="stock_minimo" class="form-control form-control-sm"
                           value="<?= htmlspecialchars($productoEditar['stock_minimo'] ?? ($_POST['stock_minimo'] ?? '5')) ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Imagen del Producto</label>
                <input type="file" name="imagen" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp">
            </div>

            <div class="mb-2">
                <label class="form-label small fw-semibold">Descripción</label>
                <textarea name="descripcion" rows="2" class="form-control form-control-sm"
                          placeholder="Detalles adicionales del producto..."><?= htmlspecialchars($productoEditar['descripcion'] ?? ($_POST['descripcion'] ?? '')) ?></textarea>
            </div>
        </div>

        <div class="pf-drawer-footer">
            <?php if ($editando): ?>
                <a href="index.php?action=productos" class="btn btn-sm btn-outline-secondary">Cancelar</a>
            <?php else: ?>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnCancelarDrawer">Cancelar</button>
            <?php endif; ?>
            <button type="submit" class="btn btn-sm btn-pf-primary">
                <?= $editando ? 'Guardar Cambios' : 'Guardar Producto' ?>
            </button>
        </div>
    </form>
</aside>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const drawer = document.getElementById('productoDrawer');
const backdrop = document.getElementById('drawerBackdrop');
const btnAbrir = document.getElementById('btnAbrirNuevo');
const btnCerrar = document.getElementById('btnCerrarDrawer');
const btnCancelar = document.getElementById('btnCancelarDrawer');
const selectCat = document.getElementById('selectCategoria');
const camposSuplemento = document.querySelectorAll('.campo-suplemento');
const camposRopaMaterial = document.querySelectorAll('.campo-ropa-material');

function abrirDrawer() {
    drawer.classList.add('show');
    backdrop.classList.add('show');
    actualizarCamposCategoria();
}

function cerrarDrawer() {
    drawer.classList.remove('show');
    backdrop.classList.remove('show');
}

function actualizarCamposCategoria() {
    const opcion = selectCat.options[selectCat.selectedIndex];
    const nombreCat = opcion ? (opcion.dataset.nombre || '') : '';
    const esSuplemento = nombreCat.includes('suplement');
    const esRopaOMaterial = nombreCat.includes('ropa') || nombreCat.includes('material') || nombreCat.includes('equipo');

    camposSuplemento.forEach(el => el.classList.toggle('d-none', !esSuplemento));
    camposRopaMaterial.forEach(el => el.classList.toggle('d-none', !esRopaOMaterial));
}

btnAbrir?.addEventListener('click', abrirDrawer);
btnCerrar?.addEventListener('click', cerrarDrawer);
btnCancelar?.addEventListener('click', cerrarDrawer);
backdrop?.addEventListener('click', cerrarDrawer);
selectCat?.addEventListener('change', actualizarCamposCategoria);
document.addEventListener('DOMContentLoaded', actualizarCamposCategoria);
</script>
</body>
</html>