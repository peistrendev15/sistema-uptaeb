<?php
$editando = !empty($productoEditar);
$catSeleccionadaId = $editando ? (int) $productoEditar['id_categoria'] : (int) ($_POST['id_categoria'] ?? 0);
$abrirPanelInicial = $editando || (!empty($alerta) && ($alerta['tipo'] ?? '') === 'danger');
$imagenEditarNombre = $editando && !empty($productoEditar['imagen'])
    ? basename((string) $productoEditar['imagen'])
    : '';
$imagenEditarRuta = __DIR__ . '/../assets/img/productos/' . $imagenEditarNombre;
$imagenEditarUrl = $imagenEditarNombre !== '' && is_file($imagenEditarRuta)
    ? 'assets/img/productos/' . rawurlencode($imagenEditarNombre)
    : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos - Gestión de Productos - PRIME FITNESS</title>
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
        <!-- Logo de Marca -->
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

        <!-- Perfil del Usuario Activo -->
        <div class="user-profile">
            <div class="user-avatar">
                <i class="bi bi-person-fill"></i>
            </div>
            <div class="text-truncate">
                <div class="text-white fw-semibold small text-truncate">
                    <?= htmlspecialchars($_SESSION['user']['name'] ?? 'Usuario') ?>
                </div>
                <div class="text-white-50 small" style="font-size: 0.75rem;">Administrador</div>
            </div>
        </div>

        <!-- Módulos de Navegación Lateral -->
        <ul class="sidebar-nav">
            <!-- MÓDULO 1: INICIO -->
            <li class="nav-item">
                <a class="nav-link" href="index.php?action=inicio">
                    <i class="bi bi-grid-fill"></i>
                    <span>Inicio</span>
                </a>
            </li>

            <!-- MÓDULO 2: ADMIN (GESTIÓN DE USUARIOS ADMIN) -->
            <li class="nav-item">
                <a class="nav-link" href="index.php?action=admin">
                    <i class="bi bi-shield-lock-fill"></i>
                    <span>Admin</span>
                </a>
            </li>

            <!-- MÓDULO 3: CLIENTES (GESTIÓN DE CLIENTES) -->
            <li class="nav-item">
                <a class="nav-link" href="index.php?action=clientes">
                    <i class="bi bi-people-fill"></i>
                    <span>Clientes</span>
                </a>
            </li>

            <!-- MÓDULO 4: PRODUCTOS (CATÁLOGO ADMIN) -->
            <li class="nav-item">
                <a class="nav-link active" href="index.php?action=productos">
                    <i class="bi bi-box-seam-fill"></i>
                    <span>Productos</span>
                </a>
            </li>

            <!-- MÓDULO 5: PEDIDOS -->
            <li class="nav-item">
                <a class="nav-link" href="index.php?action=pedidos">
                    <i class="bi bi-bag-check-fill"></i>
                    <span>Pedidos</span>
                </a>
            </li>

            <!-- MÓDULO 6: ESTADO DE CUENTA -->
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

        <!-- Botón Salir al pie del Sidebar -->
        <div class="p-3 border-top border-secondary border-opacity-25">
            <a href="index.php?action=logout" class="btn btn-outline-danger w-100 btn-sm rounded-3 d-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-box-arrow-right"></i>
                <span>Cerrar Sesión</span>
            </a>
        </div>
    </aside>

    <!-- PANEL PRINCIPAL DE CONTENIDO -->
    <main class="main-panel">
        <!-- Barra Superior (Navbar) -->
        <header class="top-navbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="hamburger-btn" id="sidebarToggleBtn" aria-label="Abrir menú">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="page-title">Gestión de Productos</h5>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-primary-custom btn-sm rounded-3 shadow-sm" id="btnAbrirNuevo">
                    <i class="bi bi-plus-circle me-1"></i> Nuevo Producto
                </button>
                <a href="index.php?action=productos" class="btn btn-outline-secondary btn-sm rounded-3" title="Actualizar lista">
                    <i class="bi bi-arrow-clockwise"></i>
                </a>
            </div>
        </header>

        <!-- Cuerpo del Dashboard -->
        <div class="content-body">
            <?php if (!empty($alerta)): ?>
                <div class="alert alert-<?= htmlspecialchars($alerta['tipo']) ?> alert-dismissible fade show py-2 px-3 mb-3 rounded-3 shadow-sm" role="alert">
                    <ul class="mb-0 small">
                        <?php foreach ($alerta['mensajes'] as $msg): ?>
                            <li><?= htmlspecialchars($msg) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endif; ?>

            <!-- Tabla de Productos -->
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bi bi-box-seam-fill me-2 text-success"></i>Productos Registrados
                        </h6>
                        <small class="text-muted">Filtra por categoría o haz clic en editar para modificar un producto en el panel lateral</small>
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
                        <button type="submit" class="btn btn-sm btn-dark rounded-3">
                            <i class="bi bi-search me-1"></i> Buscar
                        </button>
                        <?php if (!empty($_GET['categoria']) || !empty($_GET['buscar'])): ?>
                            <a href="index.php?action=productos" class="btn btn-sm btn-outline-secondary rounded-3">Limpiar</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col" class="ps-4">Código</th>
                                    <th scope="col">Producto</th>
                                    <th scope="col">Categoría</th>
                                    <th scope="col">Atributos</th>
                                    <th scope="col">Precio</th>
                                    <th scope="col">Stock</th>
                                    <th scope="col" class="text-end pe-4">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($productos)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-5">
                                            <i class="bi bi-box-seam fs-1 d-block mb-2 opacity-50"></i>
                                            <div class="fw-semibold text-dark">No hay productos registrados en esta categoría</div>
                                            <small>Haz clic en "Nuevo Producto" para registrar uno en el catálogo.</small>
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
                                        $imagenNombre = basename((string) ($prod['imagen'] ?? ''));
                                        $tieneImagen = $imagenNombre !== ''
                                            && is_file(__DIR__ . '/../assets/img/productos/' . $imagenNombre);
                                        ?>
                                        <tr>
                                            <td class="ps-4">
                                                <code><?= htmlspecialchars($prod['codigo']) ?></code>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?php if ($tieneImagen): ?>
                                                        <img
                                                            src="assets/img/productos/<?= htmlspecialchars(rawurlencode($imagenNombre), ENT_QUOTES, 'UTF-8') ?>"
                                                            alt="<?= htmlspecialchars($prod['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                                            class="product-list-thumbnail"
                                                            loading="lazy">
                                                    <?php else: ?>
                                                        <span class="table-user-avatar"><?= htmlspecialchars($iniciales) ?></span>
                                                    <?php endif; ?>
                                                    <div>
                                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($prod['nombre']) ?></div>
                                                        <?php if (!empty($prod['marca'])): ?>
                                                            <small class="text-muted"><?= htmlspecialchars($prod['marca']) ?></small>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border fw-semibold">
                                                    <?= htmlspecialchars($prod['categoria_nombre']) ?>
                                                </span>
                                            </td>
                                            <td class="text-muted small">
                                                <?= htmlspecialchars(implode(' · ', $atributos) ?: '—') ?>
                                            </td>
                                            <td class="fw-bold text-dark">
                                                $<?= number_format((float) $prod['precio_venta'], 2) ?>
                                            </td>
                                            <td>
                                                <span class="badge rounded-pill <?= $bajoStock ? 'bg-danger bg-opacity-10 text-danger' : 'bg-success bg-opacity-10 text-success' ?> px-3 py-1">
                                                    <?= (int) $prod['stock'] ?> und.
                                                </span>
                                            </td>
                                            <td class="text-end pe-4">
                                                <div class="d-inline-flex gap-1">
                                                    <a href="index.php?action=productos&editar=<?= (int) $prod['id_producto'] ?>"
                                                       class="btn btn-sm btn-outline-dark rounded-3" title="Editar producto">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <form method="POST"
                                                          action="index.php?action=producto_destroy&id=<?= (int) $prod['id_producto'] ?>"
                                                          onsubmit="return confirm('¿Eliminar el producto <?= htmlspecialchars(addslashes($prod['nombre'])) ?>?');">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Eliminar producto">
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
            </div>

        </div>
    </main>
</div>

<!-- =========================================================================
     SIDE MODAL / DRAWER LATERAL DERECHO (Registrar / Editar Producto)
     ========================================================================= -->
<div class="offcanvas offcanvas-end side-drawer" tabindex="-1" id="productoDrawer" aria-labelledby="drawerProductTitle"
     data-open-initial="<?= $abrirPanelInicial ? 'true' : 'false' ?>">
    <!-- CABECERA OSCURA DEL SIDE MODAL -->
    <div class="drawer-dark-header">
        <?php if ($editando): ?>
            <a href="index.php?action=productos" class="drawer-close-btn text-decoration-none" aria-label="Cerrar">
                <i class="bi bi-x-lg"></i>
            </a>
        <?php else: ?>
            <button type="button" class="drawer-close-btn" data-bs-dismiss="offcanvas" aria-label="Cerrar">
                <i class="bi bi-x-lg"></i>
            </button>
        <?php endif; ?>

        <div class="d-flex align-items-center gap-3">
            <div class="drawer-avatar">
                <i class="bi bi-box-seam-fill"></i>
            </div>
            <div>
                <h5 class="fw-bold mb-1 text-white" id="drawerProductTitle">
                    <?= $editando ? 'Editar Producto' : 'Nuevo Producto' ?>
                </h5>
                <div class="text-white-50 small mb-2">
                    <?= $editando ? htmlspecialchars($productoEditar['codigo'] . ' · ' . $productoEditar['nombre']) : 'Catálogo de productos PRIME FITNESS' ?>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="drawer-badge-active"><?= $editando ? 'Edición' : 'Registro' ?></span>
                    <span class="drawer-badge-role">Inventario</span>
                </div>
            </div>
        </div>
    </div>

    <!-- FORMULARIO DENTRO DEL DRAWER -->
    <form method="POST" enctype="multipart/form-data" class="d-flex flex-column flex-grow-1 overflow-hidden"
          action="index.php?action=<?= $editando ? 'producto_update&id=' . (int) $productoEditar['id_producto'] : 'producto_store' ?>">
        <div class="drawer-body-content">
            <div class="drawer-section-title">Datos del Producto</div>

            <div class="mb-3">
                <label for="selectCategoria" class="form-label fw-semibold text-secondary small">CATEGORÍA *</label>
                <select name="id_categoria" id="selectCategoria" class="form-select" required>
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
                    <label class="form-label fw-semibold text-secondary small">CÓDIGO / SKU *</label>
                    <input type="text" name="codigo" class="form-control" required
                           placeholder="PR-001"
                           value="<?= htmlspecialchars($productoEditar['codigo'] ?? ($_POST['codigo'] ?? '')) ?>">
                </div>
                <div class="col-7">
                    <label class="form-label fw-semibold text-secondary small">MARCA</label>
                    <input type="text" name="marca" class="form-control"
                           placeholder="Optimum / Prime..."
                           value="<?= htmlspecialchars($productoEditar['marca'] ?? ($_POST['marca'] ?? '')) ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold text-secondary small">NOMBRE DEL PRODUCTO *</label>
                <input type="text" name="nombre" class="form-control" required
                       placeholder="Ej: Whey Protein / Short Dry-Fit / Mancuerna"
                       value="<?= htmlspecialchars($productoEditar['nombre'] ?? ($_POST['nombre'] ?? '')) ?>">
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold text-secondary small">PRESENTACIÓN / PESO / MEDIDA</label>
                <input type="text" name="presentacion" class="form-control"
                       placeholder="Ej: 5 lb, 300 g, 15 kg, Par"
                       value="<?= htmlspecialchars($productoEditar['presentacion'] ?? ($_POST['presentacion'] ?? '')) ?>">
            </div>

            <div class="mb-3 campo-suplemento d-none">
                <label class="form-label fw-semibold text-secondary small">SABOR</label>
                <input type="text" name="sabor" class="form-control"
                       placeholder="Chocolate, Vainilla, Fresa, Sin sabor"
                       value="<?= htmlspecialchars($productoEditar['sabor'] ?? ($_POST['sabor'] ?? '')) ?>">
            </div>

            <div class="row g-2 mb-3 campo-ropa-material d-none">
                <div class="col-6">
                    <label class="form-label fw-semibold text-secondary small">TALLA</label>
                    <input type="text" name="talla" class="form-control"
                           placeholder="S, M, L, XL"
                           value="<?= htmlspecialchars($productoEditar['talla'] ?? ($_POST['talla'] ?? '')) ?>">
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold text-secondary small">COLOR</label>
                    <input type="text" name="color" class="form-control"
                           placeholder="Negro, Verde, Gris"
                           value="<?= htmlspecialchars($productoEditar['color'] ?? ($_POST['color'] ?? '')) ?>">
                </div>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label fw-semibold text-secondary small">PRECIO COMPRA</label>
                    <input type="number" step="0.01" min="0" name="precio_compra" class="form-control"
                           value="<?= htmlspecialchars($productoEditar['precio_compra'] ?? ($_POST['precio_compra'] ?? '0.00')) ?>">
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold text-secondary small">PRECIO VENTA *</label>
                    <input type="number" step="0.01" min="0.01" name="precio_venta" class="form-control" required
                           value="<?= htmlspecialchars($productoEditar['precio_venta'] ?? ($_POST['precio_venta'] ?? '')) ?>">
                </div>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label fw-semibold text-secondary small">STOCK *</label>
                    <input type="number" min="0" name="stock" class="form-control" required
                           value="<?= htmlspecialchars($productoEditar['stock'] ?? ($_POST['stock'] ?? '0')) ?>">
                </div>
                <div class="col-6">
                    <label class="form-label fw-semibold text-secondary small">STOCK MÍNIMO</label>
                    <input type="number" min="0" name="stock_minimo" class="form-control"
                           value="<?= htmlspecialchars($productoEditar['stock_minimo'] ?? ($_POST['stock_minimo'] ?? '5')) ?>">
                </div>
            </div>

            <div class="mb-3">
                <label for="productImageInput" class="form-label fw-semibold text-secondary small">IMAGEN DEL PRODUCTO</label>
                <div id="productImageDropzone" class="product-image-dropzone" tabindex="0" role="button"
                     aria-label="Arrastra una imagen o pulsa para seleccionarla"
                     data-image-url="<?= htmlspecialchars($imagenEditarUrl, ENT_QUOTES, 'UTF-8') ?>"
                     data-image-name="<?= htmlspecialchars($imagenEditarNombre, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="file" name="imagen" id="productImageInput" class="visually-hidden"
                           accept="image/jpeg,image/png,image/webp" aria-label="Seleccionar imagen del producto">
                    <div id="productImagePlaceholder" class="product-image-placeholder <?= $imagenEditarUrl !== '' ? 'd-none' : '' ?>">
                        <i class="bi bi-cloud-arrow-up fs-1 text-success"></i>
                        <div class="fw-semibold text-dark">Arrastra una imagen aquí</div>
                        <div class="small text-muted">o pulsa para seleccionar JPG, PNG o WEBP (máx. 2 MB)</div>
                    </div>
                    <img id="productImagePreview"
                         class="product-image-preview <?= $imagenEditarUrl !== '' ? '' : 'd-none' ?>"
                         src="<?= htmlspecialchars($imagenEditarUrl, ENT_QUOTES, 'UTF-8') ?>"
                         alt="Vista previa de la imagen del producto">
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2 gap-2">
                    <small id="productImageFilename" class="text-muted text-truncate">
                        <?= $imagenEditarUrl !== '' ? 'Imagen actual: ' . htmlspecialchars($imagenEditarNombre, ENT_QUOTES, 'UTF-8') : 'No se ha seleccionado una imagen.' ?>
                    </small>
                    <button type="button" id="btnResetProductImage" class="btn btn-link btn-sm p-0 text-nowrap d-none">
                        Descartar cambio
                    </button>
                </div>
            </div>

            <div class="mb-2">
                <label class="form-label fw-semibold text-secondary small">DESCRIPCIÓN</label>
                <textarea name="descripcion" rows="2" class="form-control"
                          placeholder="Detalles adicionales del producto..."><?= htmlspecialchars($productoEditar['descripcion'] ?? ($_POST['descripcion'] ?? '')) ?></textarea>
            </div>
        </div>

        <!-- PIE FIJO DEL DRAWER -->
        <div class="drawer-footer-bar">
            <div class="d-flex gap-2">
                <?php if ($editando): ?>
                    <a href="index.php?action=productos" class="btn btn-outline-secondary w-50 rounded-3 py-2 text-center text-decoration-none">
                        Cancelar
                    </a>
                <?php else: ?>
                    <button type="button" class="btn btn-outline-secondary w-50 rounded-3 py-2" data-bs-dismiss="offcanvas">
                        Cancelar
                    </button>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary-custom w-50 fw-semibold rounded-3 py-2">
                    <i class="bi bi-check-circle me-1"></i>
                    <?= $editando ? 'Guardar Cambios' : 'Guardar' ?>
                </button>
            </div>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/sidebar.js"></script>
<script src="assets/js/productos.js"></script>
</body>
</html>
