/**
 * Lógica AJAX del Catálogo de Tienda, Carrito Lateral y Pedidos (Portal de Clientes)
 */

const CLIENT_API_URL = 'index.php';
const CLIENT_ID = window.CLIENT_SESSION?.id || 0;
const CART_STORAGE_KEY = `prime_fitness_cart_${CLIENT_ID}`;

let catalogProducts = [];
let cartItems = cargarCarritoStorage();
let activeCategory = 'all';
let searchTerm = '';
let cartDrawerInstance = null;
let orderDetailDrawerInstance = null;

// Referencias DOM - Secciones y Navegación
const sectionTienda = document.getElementById('sectionTienda');
const sectionPedidos = document.getElementById('sectionPedidos');
const clientPageTitle = document.getElementById('clientPageTitle');
const navTabs = document.querySelectorAll('[data-client-tab]');

// Referencias DOM - Catálogo
const productGrid = document.getElementById('productGrid');
const categoryFilters = document.getElementById('categoryFilters');
const catalogSearch = document.getElementById('catalogSearch');
const clearSearchBtn = document.getElementById('clearSearchBtn');
const catalogCounter = document.getElementById('catalogCounter');

// Referencias DOM - Carrito
const btnOpenCart = document.getElementById('btnOpenCart');
const cartBadge = document.getElementById('cartBadge');
const cartDrawerEl = document.getElementById('cartSideDrawer');
const cartDrawerCountBadge = document.getElementById('cartDrawerCountBadge');
const cartItemsContainer = document.getElementById('cartItemsContainer');
const cartTotalAmount = document.getElementById('cartTotalAmount');
const cartStepItems = document.getElementById('cartStepItems');
const cartStepCheckout = document.getElementById('cartStepCheckout');
const cartFooterStep1 = document.getElementById('cartFooterStep1');
const cartFooterStep2 = document.getElementById('cartFooterStep2');
const tabCartStep1 = document.getElementById('tabCartStep1');
const tabCartStep2 = document.getElementById('tabCartStep2');
const btnProceedCheckout = document.getElementById('btnProceedCheckout');
const btnBackToCart = document.getElementById('btnBackToCart');
const btnSubmitOrder = document.getElementById('btnSubmitOrder');
const checkoutForm = document.getElementById('checkoutForm');

// Referencias DOM - Historial de Pedidos y Detalle
const ordersTableBody = document.getElementById('ordersTableBody');
const statPedidosCount = document.getElementById('statPedidosCount');
const statTotalInvertido = document.getElementById('statTotalInvertido');
const statUltimoEstado = document.getElementById('statUltimoEstado');
const sidebarOrdersBadge = document.getElementById('sidebarOrdersBadge');
const btnRefreshOrders = document.getElementById('btnRefreshOrders');
const btnGoToStore = document.getElementById('btnGoToStore');
const orderDetailDrawerEl = document.getElementById('orderDetailDrawer');
const orderDetailLabel = document.getElementById('orderDetailLabel');
const detailEstadoBadge = document.getElementById('detailEstadoBadge');
const detailFechaBadge = document.getElementById('detailFechaBadge');
const orderDetailBody = document.getElementById('orderDetailBody');

document.addEventListener('DOMContentLoaded', () => {
    if (cartDrawerEl) {
        cartDrawerInstance = new bootstrap.Offcanvas(cartDrawerEl);
    }
    if (orderDetailDrawerEl) {
        orderDetailDrawerInstance = new bootstrap.Offcanvas(orderDetailDrawerEl);
    }

    initNavigation();
    initCatalogEvents();
    initCartEvents();
    initOrdersEvents();

    cargarCatalogo();
});

/* ==========================================
   NAVEGACIÓN ENTRE TIENDA Y MIS PEDIDOS
   ========================================== */
function initNavigation() {
    navTabs.forEach((link) => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const target = link.getAttribute('data-client-tab');
            cambiarSeccion(target);
        });
    });

    if (btnGoToStore) {
        btnGoToStore.addEventListener('click', () => cambiarSeccion('tienda'));
    }
}

function cambiarSeccion(tab) {
    const esPedidos = tab === 'pedidos';
    sectionTienda?.classList.toggle('d-none', esPedidos);
    sectionPedidos?.classList.toggle('d-none', !esPedidos);

    navTabs.forEach((link) => {
        link.classList.toggle('active', link.getAttribute('data-client-tab') === tab);
    });

    if (clientPageTitle) {
        clientPageTitle.textContent = esPedidos
            ? 'Mi Historial de Pedidos'
            : 'Catálogo y Toma de Pedidos';
    }

    // Cerrar sidebar móvil si está abierto
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (sidebar && sidebar.classList.contains('show')) {
        sidebar.classList.remove('show');
        overlay?.classList.remove('show');
    }
}

/* ==========================================
   CATÁLOGO DE PRODUCTOS (AJAX + FILTROS)
   ========================================== */
function initCatalogEvents() {
    if (categoryFilters) {
        categoryFilters.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-category]');
            if (!btn) return;
            categoryFilters.querySelectorAll('.filter-pill').forEach((p) => p.classList.remove('active'));
            btn.classList.add('active');
            activeCategory = btn.getAttribute('data-category');
            renderizarCatalogo();
        });
    }

    if (catalogSearch) {
        catalogSearch.addEventListener('input', () => {
            searchTerm = catalogSearch.value.trim().toLowerCase();
            clearSearchBtn?.classList.toggle('d-none', searchTerm.length === 0);
            renderizarCatalogo();
        });
    }

    if (clearSearchBtn && catalogSearch) {
        clearSearchBtn.addEventListener('click', () => {
            catalogSearch.value = '';
            searchTerm = '';
            clearSearchBtn.classList.add('d-none');
            renderizarCatalogo();
        });
    }

    if (productGrid) {
        productGrid.addEventListener('click', (e) => {
            const addBtn = e.target.closest('[data-add-product]');
            if (!addBtn) return;
            const productId = parseInt(addBtn.getAttribute('data-add-product'), 10);
            agregarAlCarrito(productId);
        });
    }
}

async function cargarCatalogo() {
    try {
        const res = await fetch(`${CLIENT_API_URL}?action=cliente_productos`);
        const data = await res.json();

        if (!data.success) {
            mostrarErrorCatalogo(data.message || 'No se pudieron cargar los productos.');
            return;
        }

        catalogProducts = (data.productos || []).map((p) => ({
            ...p,
            id: parseInt(p.id, 10),
            precio: parseFloat(p.precio),
            precio_anterior: p.precio_anterior !== null ? parseFloat(p.precio_anterior) : null,
            stock: parseInt(p.stock, 10),
        }));

        sincronizarCarritoConStock();
        renderizarCatalogo();
        renderizarCarrito();
    } catch (error) {
        mostrarErrorCatalogo('Error de conexión al cargar el catálogo.');
    }
}

function mostrarErrorCatalogo(mensaje) {
    if (productGrid) {
        productGrid.innerHTML = `
            <div class="col-12">
                <div class="card p-5 text-center">
                    <i class="bi bi-exclamation-triangle fs-1 text-warning mb-2"></i>
                    <h6 class="fw-bold text-dark">No se pudo mostrar el catálogo</h6>
                    <p class="text-muted small mb-0">${escapeHtml(mensaje)}</p>
                </div>
            </div>
        `;
    }
    if (catalogCounter) {
        catalogCounter.textContent = '0 productos';
    }
}

function renderizarCatalogo() {
    if (!productGrid) return;

    const filtrados = catalogProducts.filter((p) => {
        const matchCat = activeCategory === 'all' || p.categoria === activeCategory;
        const matchQuery = !searchTerm
            || p.nombre.toLowerCase().includes(searchTerm)
            || p.marca.toLowerCase().includes(searchTerm)
            || p.descripcion.toLowerCase().includes(searchTerm);
        return matchCat && matchQuery;
    });

    if (catalogCounter) {
        catalogCounter.textContent = `${filtrados.length} ${filtrados.length === 1 ? 'producto disponible' : 'productos disponibles'}`;
    }

    if (filtrados.length === 0) {
        productGrid.innerHTML = `
            <div class="col-12">
                <div class="card p-5 text-center">
                    <i class="bi bi-search fs-1 text-muted opacity-50 mb-2"></i>
                    <h6 class="fw-bold text-dark">No encontramos productos con ese filtro</h6>
                    <p class="text-muted small mb-0">Prueba otra categoría o limpia el texto de búsqueda.</p>
                </div>
            </div>
        `;
        return;
    }

    productGrid.innerHTML = filtrados.map((p) => {
        const agotado = p.stock <= 0;
        const badgeHtml = agotado
            ? '<span class="product-tag-badge out">Agotado</span>'
            : (p.tag ? `<span class="product-tag-badge">${escapeHtml(p.tag)}</span>` : '');
        const oldPriceHtml = (p.precio_anterior && p.precio_anterior > p.precio)
            ? `<span class="product-old-price">$${p.precio_anterior.toFixed(2)}</span>`
            : '';

        return `
            <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <article class="product-card ${agotado ? 'out-of-stock' : ''}">
                    <div class="product-card-visual">
                        ${badgeHtml}
                        <span class="product-stock-badge">Stock: ${p.stock}</span>
                        <div class="product-icon-wrap">
                            <i class="bi ${escapeHtml(p.icono || 'bi-bag-heart-fill')}"></i>
                        </div>
                    </div>
                    <div class="product-card-body">
                        <div class="product-brand">${escapeHtml(p.marca)}</div>
                        <h6 class="product-title">${escapeHtml(p.nombre)}</h6>
                        <p class="product-desc">${escapeHtml(p.descripcion)}</p>
                        <div class="product-price-row">
                            <div>
                                <span class="product-price">$${p.precio.toFixed(2)}</span>
                                ${oldPriceHtml}
                            </div>
                        </div>
                        <button type="button"
                                class="btn ${agotado ? 'btn-secondary' : 'btn-primary-custom'} w-100 btn-sm rounded-3"
                                data-add-product="${p.id}"
                                ${agotado ? 'disabled' : ''}>
                            <i class="bi ${agotado ? 'bi-x-circle' : 'bi-cart-plus'} me-1"></i>
                            ${agotado ? 'Sin stock' : 'Agregar al carrito'}
                        </button>
                    </div>
                </article>
            </div>
        `;
    }).join('');
}

/* ==========================================
   CARRITO DE COMPRAS (LOCALSTORAGE + DRAWER)
   ========================================== */
function initCartEvents() {
    if (btnOpenCart) {
        btnOpenCart.addEventListener('click', () => {
            mostrarPasoCarrito(1);
            renderizarCarrito();
            cartDrawerInstance?.show();
        });
    }

    if (cartItemsContainer) {
        cartItemsContainer.addEventListener('click', (e) => {
            const qtyBtn = e.target.closest('[data-cart-delta]');
            if (qtyBtn) {
                const id = parseInt(qtyBtn.getAttribute('data-product-id'), 10);
                const delta = parseInt(qtyBtn.getAttribute('data-cart-delta'), 10);
                actualizarCantidadCarrito(id, delta);
                return;
            }

            const removeBtn = e.target.closest('[data-remove-item]');
            if (removeBtn) {
                const id = parseInt(removeBtn.getAttribute('data-remove-item'), 10);
                delete cartItems[id];
                guardarCarritoStorage();
                renderizarCarrito();
                return;
            }

            const exploreBtn = e.target.closest('#btnExploreFromEmptyCart');
            if (exploreBtn) {
                cartDrawerInstance?.hide();
                cambiarSeccion('tienda');
            }
        });
    }

    if (btnProceedCheckout) {
        btnProceedCheckout.addEventListener('click', () => {
            if (obtenerLineasCarrito().length === 0) return;
            mostrarPasoCarrito(2);
            document.getElementById('orderTelefono')?.focus();
        });
    }

    if (btnBackToCart) {
        btnBackToCart.addEventListener('click', () => mostrarPasoCarrito(1));
    }

    if (btnSubmitOrder) {
        btnSubmitOrder.addEventListener('click', enviarPedido);
    }

    if (checkoutForm) {
        checkoutForm.addEventListener('submit', (e) => {
            e.preventDefault();
            enviarPedido();
        });
    }
}

function cargarCarritoStorage() {
    try {
        const raw = localStorage.getItem(CART_STORAGE_KEY);
        const parsed = raw ? JSON.parse(raw) : {};
        return (parsed && typeof parsed === 'object') ? parsed : {};
    } catch (e) {
        return {};
    }
}

function guardarCarritoStorage() {
    try {
        localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cartItems));
    } catch (e) {
        // Ignorar errores de almacenamiento privado
    }
}

function sincronizarCarritoConStock() {
    let changed = false;
    Object.keys(cartItems).forEach((key) => {
        const prod = catalogProducts.find((p) => p.id === parseInt(key, 10));
        if (!prod || prod.stock <= 0) {
            delete cartItems[key];
            changed = true;
        } else if (cartItems[key] > prod.stock) {
            cartItems[key] = prod.stock;
            changed = true;
        }
    });
    if (changed) {
        guardarCarritoStorage();
    }
}

function agregarAlCarrito(productId) {
    const product = catalogProducts.find((p) => p.id === productId);
    if (!product) return;

    const currentQty = cartItems[productId] || 0;
    if (currentQty >= product.stock) {
        notificarToast('warning', product.stock <= 0 ? 'Producto agotado' : `Solo quedan ${product.stock} unidades disponibles`);
        return;
    }

    cartItems[productId] = currentQty + 1;
    guardarCarritoStorage();
    renderizarCarrito();

    if (cartBadge) {
        cartBadge.classList.remove('badge-pop');
        void cartBadge.offsetWidth;
        cartBadge.classList.add('badge-pop');
    }

    notificarToast('success', `${product.nombre} agregado al carrito`);
}

function actualizarCantidadCarrito(productId, delta) {
    const product = catalogProducts.find((p) => p.id === productId);
    if (!product) return;

    const nextQty = (cartItems[productId] || 0) + delta;
    if (nextQty <= 0) {
        delete cartItems[productId];
    } else if (nextQty > product.stock) {
        notificarToast('warning', `Stock máximo disponible: ${product.stock}`);
        return;
    } else {
        cartItems[productId] = nextQty;
    }

    guardarCarritoStorage();
    renderizarCarrito();
}

function obtenerLineasCarrito() {
    return Object.keys(cartItems)
        .map((idStr) => {
            const id = parseInt(idStr, 10);
            const product = catalogProducts.find((p) => p.id === id);
            const qty = parseInt(cartItems[idStr], 10) || 0;
            if (!product || qty <= 0) return null;
            return {
                ...product,
                qty,
                subtotal: +(product.precio * qty).toFixed(2),
            };
        })
        .filter(Boolean);
}

function renderizarCarrito() {
    const lines = obtenerLineasCarrito();
    const totalUnits = lines.reduce((acc, item) => acc + item.qty, 0);
    const totalMoney = lines.reduce((acc, item) => acc + item.subtotal, 0);

    if (cartBadge) {
        cartBadge.textContent = totalUnits;
    }
    if (cartDrawerCountBadge) {
        cartDrawerCountBadge.textContent = `${totalUnits} ${totalUnits === 1 ? 'producto' : 'productos'}`;
    }
    if (cartTotalAmount) {
        cartTotalAmount.textContent = `$${totalMoney.toFixed(2)}`;
    }
    if (btnProceedCheckout) {
        btnProceedCheckout.disabled = lines.length === 0;
    }

    if (lines.length === 0) {
        mostrarPasoCarrito(1);
        if (cartItemsContainer) {
            cartItemsContainer.innerHTML = `
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-bag fs-1 d-block mb-2 opacity-50"></i>
                    <div class="fw-bold text-dark mb-1">Tu carrito está vacío</div>
                    <p class="small mb-3">Agrega suplementos, accesorios o planes desde el catálogo.</p>
                    <button type="button" class="btn btn-sm btn-primary-custom rounded-3" id="btnExploreFromEmptyCart">
                        <i class="bi bi-shop me-1"></i> Explorar Catálogo
                    </button>
                </div>
            `;
        }
        return;
    }

    if (cartItemsContainer) {
        cartItemsContainer.innerHTML = lines.map((item) => `
            <div class="cart-item-row">
                <div class="cart-item-icon">
                    <i class="bi ${escapeHtml(item.icono || 'bi-bag-heart-fill')}"></i>
                </div>
                <div class="flex-grow-1 min-width-0">
                    <div class="text-uppercase fw-bold" style="font-size: 0.68rem; color: #3da870;">
                        ${escapeHtml(item.marca)}
                    </div>
                    <div class="fw-semibold text-dark small text-truncate">${escapeHtml(item.nombre)}</div>
                    <div class="d-flex align-items-center gap-2 mt-1">
                        <div class="cart-qty-control">
                            <button type="button" data-product-id="${item.id}" data-cart-delta="-1" aria-label="Disminuir">−</button>
                            <span>${item.qty}</span>
                            <button type="button" data-product-id="${item.id}" data-cart-delta="1" aria-label="Aumentar">+</button>
                        </div>
                        <small class="text-muted">$${item.precio.toFixed(2)} c/u</small>
                    </div>
                </div>
                <div class="text-end">
                    <div class="fw-bold text-dark small">$${item.subtotal.toFixed(2)}</div>
                    <button type="button" class="btn btn-link btn-sm text-danger p-0 mt-1" data-remove-item="${item.id}" title="Quitar">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        `).join('');
    }
}

function mostrarPasoCarrito(step) {
    const esPaso2 = step === 2;
    cartStepItems?.classList.toggle('d-none', esPaso2);
    cartStepCheckout?.classList.toggle('d-none', !esPaso2);
    cartFooterStep1?.classList.toggle('d-none', esPaso2);
    cartFooterStep2?.classList.toggle('d-none', !esPaso2);
    tabCartStep1?.classList.toggle('active', !esPaso2);
    tabCartStep2?.classList.toggle('active', esPaso2);
}

/* ==========================================
   REGISTRO DEL PEDIDO (POST AJAX)
   ========================================== */
async function enviarPedido() {
    const lines = obtenerLineasCarrito();
    if (lines.length === 0) {
        notificarToast('warning', 'Tu carrito está vacío.');
        return;
    }

    const clienteNombre = document.getElementById('orderNombre')?.value.trim() || '';
    const telefono = document.getElementById('orderTelefono')?.value.trim() || '';
    const zona = document.getElementById('orderZona')?.value || '';
    const metodoPago = document.getElementById('orderPago')?.value || '';
    const direccion = document.getElementById('orderDireccion')?.value.trim() || '';
    const notas = document.getElementById('orderNotas')?.value.trim() || '';

    if (!clienteNombre || !telefono || !zona || !metodoPago) {
        Swal.fire({
            icon: 'warning',
            title: 'Campos obligatorios',
            text: 'Por favor completa tu nombre, teléfono, zona de entrega y método de pago.',
            confirmButtonColor: '#6bd098',
        });
        return;
    }

    btnSubmitOrder.disabled = true;
    btnSubmitOrder.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Registrando...';

    try {
        const res = await fetch(`${CLIENT_API_URL}?action=cliente_crear_pedido`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                cliente_nombre: clienteNombre,
                telefono,
                zona,
                metodo_pago: metodoPago,
                direccion,
                notas,
                items: lines.map((l) => ({ id: l.id, qty: l.qty })),
            }),
        });
        const data = await res.json();

        if (data.success) {
            cartItems = {};
            guardarCarritoStorage();
            checkoutForm?.reset();
            const nombreInput = document.getElementById('orderNombre');
            if (nombreInput) nombreInput.value = window.CLIENT_SESSION?.name || '';

            mostrarPasoCarrito(1);
            cartDrawerInstance?.hide();

            await Promise.all([cargarCatalogo(), cargarPedidosCliente()]);

            Swal.fire({
                icon: 'success',
                title: '¡Pedido Registrado!',
                html: `Código de solicitud: <strong>${escapeHtml(data.pedido?.codigo || '')}</strong><br>Total: <strong>$${Number(data.pedido?.total || 0).toFixed(2)}</strong>`,
                showCancelButton: true,
                confirmButtonText: 'Ver Mis Pedidos',
                cancelButtonText: 'Seguir Comprando',
                confirmButtonColor: '#6bd098',
                cancelButtonColor: '#212120',
            }).then((result) => {
                if (result.isConfirmed) {
                    cambiarSeccion('pedidos');
                }
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'No se pudo procesar',
                text: data.message || 'Ocurrió un problema al registrar tu pedido.',
                confirmButtonColor: '#ef4444',
            });
        }
    } catch (error) {
        Swal.fire({
            icon: 'error',
            title: 'Error de Red',
            text: 'No se pudo comunicar con el servidor para registrar el pedido.',
            confirmButtonColor: '#ef4444',
        });
    } finally {
        btnSubmitOrder.disabled = false;
        btnSubmitOrder.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Confirmar Pedido';
    }
}

/* ==========================================
   HISTORIAL Y DETALLE DE PEDIDOS (AJAX)
   ========================================== */
function initOrdersEvents() {
    if (btnRefreshOrders) {
        btnRefreshOrders.addEventListener('click', cargarPedidosCliente);
    }

    if (ordersTableBody) {
        ordersTableBody.addEventListener('click', (e) => {
            const row = e.target.closest('[data-order-id]');
            if (!row) return;
            const orderId = parseInt(row.getAttribute('data-order-id'), 10);
            verDetallePedido(orderId);
        });
    }
}

async function cargarPedidosCliente() {
    try {
        const res = await fetch(`${CLIENT_API_URL}?action=cliente_pedidos`);
        const data = await res.json();
        if (!data.success) return;

        const pedidos = data.pedidos || [];
        renderizarPedidos(pedidos);
    } catch (e) {
        // Silencioso si hay caída puntual
    }
}

function renderizarPedidos(pedidos) {
    const totalCount = pedidos.length;
    const totalInvertido = pedidos.reduce((sum, p) => (
        p.estado !== 'Cancelado' ? sum + parseFloat(p.total || 0) : sum
    ), 0);
    const ultimoEstado = totalCount > 0 ? pedidos[0].estado : 'Sin pedidos';

    if (statPedidosCount) statPedidosCount.textContent = totalCount;
    if (sidebarOrdersBadge) sidebarOrdersBadge.textContent = totalCount;
    if (statTotalInvertido) statTotalInvertido.textContent = `$${totalInvertido.toFixed(2)}`;
    if (statUltimoEstado) statUltimoEstado.textContent = ultimoEstado;

    if (!ordersTableBody) return;

    if (totalCount === 0) {
        ordersTableBody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center py-5 text-muted">
                    <i class="bi bi-bag-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                    <div class="fw-semibold text-dark">Aún no has solicitado ningún pedido (0 pedidos)</div>
                    <small>Explora la tienda y agrega productos a tu carrito para registrar tu primer pedido.</small>
                </td>
            </tr>
        `;
        return;
    }

    ordersTableBody.innerHTML = pedidos.map((ped) => `
        <tr class="order-row-clickable" data-order-id="${ped.id}" style="cursor: pointer;">
            <td class="ps-4 fw-bold text-dark">
                <code>${escapeHtml(ped.codigo)}</code>
            </td>
            <td>
                <div class="fw-semibold text-dark text-truncate" style="max-width: 280px;">
                    ${escapeHtml(ped.resumen || 'Pedido de productos')}
                </div>
                <small class="text-muted">${parseInt(ped.total_items || 0, 10)} unidad(es)</small>
            </td>
            <td>
                <div class="small fw-semibold">${escapeHtml(ped.zona)}</div>
                <small class="text-muted">${escapeHtml(ped.metodo_pago)}</small>
            </td>
            <td class="small text-muted">${formatearFecha(ped.created_at)}</td>
            <td class="fw-bold text-dark">$${parseFloat(ped.total || 0).toFixed(2)}</td>
            <td class="text-end pe-4">
                <span class="badge rounded-pill bg-success bg-opacity-10 text-success px-3 py-2">
                    ${escapeHtml(ped.estado)}
                </span>
            </td>
        </tr>
    `).join('');
}

async function verDetallePedido(orderId) {
    if (!orderDetailBody) return;
    orderDetailBody.innerHTML = '<div class="text-center py-5 text-muted"><div class="spinner-border text-success"></div></div>';
    orderDetailDrawerInstance?.show();

    try {
        const res = await fetch(`${CLIENT_API_URL}?action=cliente_pedido_detalle&id=${orderId}`);
        const data = await res.json();

        if (!data.success || !data.pedido) {
            orderDetailBody.innerHTML = `<div class="alert alert-danger">${escapeHtml(data.message || 'No se pudo cargar el detalle.')}</div>`;
            return;
        }

        const p = data.pedido;
        if (orderDetailLabel) orderDetailLabel.textContent = `Pedido ${p.codigo}`;
        if (detailEstadoBadge) detailEstadoBadge.textContent = p.estado;
        if (detailFechaBadge) detailFechaBadge.textContent = formatearFecha(p.created_at);

        const itemsHtml = (p.items || []).map((item) => `
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <div>
                    <div class="fw-semibold text-dark small">${escapeHtml(item.producto_nombre)}</div>
                    <small class="text-muted">${escapeHtml(item.marca)} · ${item.cantidad} x $${parseFloat(item.precio_unitario).toFixed(2)}</small>
                </div>
                <div class="fw-bold text-dark small">$${parseFloat(item.subtotal).toFixed(2)}</div>
            </div>
        `).join('');

        orderDetailBody.innerHTML = `
            <div class="drawer-section-title">Datos de Entrega</div>
            <div class="info-grid mb-4">
                <div class="info-box">
                    <span class="info-label">Cliente</span>
                    <span class="info-value">${escapeHtml(p.cliente_nombre)}</span>
                </div>
                <div class="info-box">
                    <span class="info-label">Teléfono</span>
                    <span class="info-value">${escapeHtml(p.telefono)}</span>
                </div>
                <div class="info-box">
                    <span class="info-label">Zona</span>
                    <span class="info-value">${escapeHtml(p.zona)}</span>
                </div>
                <div class="info-box">
                    <span class="info-label">Método de Pago</span>
                    <span class="info-value">${escapeHtml(p.metodo_pago)}</span>
                </div>
                ${p.direccion ? `
                <div class="info-box full-width">
                    <span class="info-label">Dirección</span>
                    <span class="info-value">${escapeHtml(p.direccion)}</span>
                </div>` : ''}
                ${p.notas ? `
                <div class="info-box full-width">
                    <span class="info-label">Notas</span>
                    <span class="info-value">${escapeHtml(p.notas)}</span>
                </div>` : ''}
            </div>

            <div class="drawer-section-title">Productos Solicitados</div>
            <div class="mb-3">${itemsHtml}</div>

            <div class="d-flex justify-content-between align-items-center pt-2">
                <span class="fw-bold text-muted">TOTAL DEL PEDIDO</span>
                <h4 class="mb-0 fw-bold text-dark">$${parseFloat(p.total).toFixed(2)}</h4>
            </div>
        `;
    } catch (e) {
        orderDetailBody.innerHTML = '<div class="alert alert-danger">Error de conexión al consultar el detalle.</div>';
    }
}

/* ==========================================
   UTILIDADES
   ========================================== */
function notificarToast(icon, title) {
    Swal.fire({
        toast: true,
        position: 'bottom-end',
        icon,
        title,
        showConfirmButton: false,
        timer: 2000,
        timerProgressBar: true,
    });
}

function formatearFecha(fechaStr) {
    if (!fechaStr) return '';
    const d = new Date(fechaStr.replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return fechaStr;
    return d.toLocaleDateString('es-VE', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
}
