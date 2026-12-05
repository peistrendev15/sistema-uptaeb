/**
 * Lógica AJAX del Catálogo de Tienda, Carrito Lateral y Pedidos (Portal de Clientes)
 */

const CLIENT_API_URL = 'index.php';
const CLIENT_ID = window.CLIENT_SESSION?.id || 0;
const CART_STORAGE_KEY = `prime_fitness_cart_${CLIENT_ID}`;

let catalogProducts = [];
let catalogCategories = [];
let cartItems = cargarCarritoStorage();
let activeCategory = 'all';
let searchTerm = '';
let cartDrawerInstance = null;
let orderDetailDrawerInstance = null;
let reportPaymentModalInstance = null;

// Referencias DOM - Secciones y Navegación
const sectionTienda = document.getElementById('sectionTienda');
const sectionPedidos = document.getElementById('sectionPedidos');
const sectionEstadoCuenta = document.getElementById('sectionEstadoCuenta');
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
const reportPaymentModalEl = document.getElementById('reportPaymentModal');
const reportPaymentForm = document.getElementById('reportPaymentForm');
const btnSubmitPaymentReport = document.getElementById('btnSubmitPaymentReport');

document.addEventListener('DOMContentLoaded', () => {
    if (cartDrawerEl) {
        cartDrawerInstance = new bootstrap.Offcanvas(cartDrawerEl);
    }
    if (orderDetailDrawerEl) {
        orderDetailDrawerInstance = new bootstrap.Offcanvas(orderDetailDrawerEl);
    }
    if (reportPaymentModalEl) {
        reportPaymentModalInstance = new bootstrap.Modal(reportPaymentModalEl);
    }

    initNavigation();
    initCatalogEvents();
    initCartEvents();
    initOrdersEvents();

    cargarCatalogo();
    if (!sectionEstadoCuenta?.classList.contains('d-none')) {
        cargarEstadoCuentaCliente();
    }
    document.getElementById('btnRefreshAccount')?.addEventListener('click', cargarEstadoCuentaCliente);
});

/* ==========================================
   NAVEGACIÓN ENTRE TIENDA, MIS PEDIDOS Y ESTADO DE CUENTA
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
    const esEstadoCuenta = tab === 'estado_cuenta';
    const esTienda = !esPedidos && !esEstadoCuenta;

    sectionTienda?.classList.toggle('d-none', !esTienda);
    sectionPedidos?.classList.toggle('d-none', !esPedidos);
    sectionEstadoCuenta?.classList.toggle('d-none', !esEstadoCuenta);

    navTabs.forEach((link) => {
        link.classList.toggle('active', link.getAttribute('data-client-tab') === tab);
    });

    if (clientPageTitle) {
        if (esPedidos) {
            clientPageTitle.textContent = 'Mi Historial de Pedidos';
        } else if (esEstadoCuenta) {
            clientPageTitle.textContent = 'Mi Estado de Cuenta';
            cargarEstadoCuentaCliente();
        } else {
            clientPageTitle.textContent = 'Catálogo y Toma de Pedidos';
        }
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

        catalogCategories = (data.categorias || []).map((c) => ({
            ...c,
            id_categoria: parseInt(c.id_categoria, 10),
        }));

        catalogProducts = (data.productos || []).map((p) => ({
            ...p,
            id: parseInt(p.id_producto ?? p.id, 10),
            id_producto: parseInt(p.id_producto ?? p.id, 10),
            id_categoria: parseInt(p.id_categoria, 10),
            precio: parseFloat(p.precio_venta ?? p.precio),
            stock: parseInt(p.stock, 10),
            stock_minimo: parseInt(p.stock_minimo ?? 5, 10),
            icono: iconoPorCategoria(p.categoria_nombre || ''),
        }));

        renderizarFiltrosCategorias();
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

function iconoPorCategoria(nombreCat) {
    const n = (nombreCat || '').toLowerCase();
    if (n.includes('suplement')) return 'bi-lightning-charge-fill';
    if (n.includes('ropa')) return 'bi-person-arms-up';
    if (n.includes('material') || n.includes('equipo')) return 'bi-shield-check';
    return 'bi-box-seam-fill';
}

function renderizarFiltrosCategorias() {
    if (!categoryFilters) return;
    const buttons = [
        `<button type="button" class="filter-pill ${activeCategory === 'all' ? 'active' : ''}" data-category="all">
            <i class="bi bi-grid-fill me-1"></i> Todo
        </button>`,
        ...catalogCategories.map((cat) => `
            <button type="button" class="filter-pill ${String(activeCategory) === String(cat.id_categoria) ? 'active' : ''}" data-category="${cat.id_categoria}">
                <i class="bi ${iconoPorCategoria(cat.nombre)} me-1"></i> ${escapeHtml(cat.nombre)}
            </button>
        `),
    ];
    categoryFilters.innerHTML = buttons.join('');
}

function renderizarCatalogo() {
    if (!productGrid) return;

    const filtrados = catalogProducts.filter((p) => {
        const matchCat = activeCategory === 'all' || String(p.id_categoria) === String(activeCategory);
        const matchQuery = !searchTerm
            || (p.nombre || '').toLowerCase().includes(searchTerm)
            || (p.marca || '').toLowerCase().includes(searchTerm)
            || (p.codigo || '').toLowerCase().includes(searchTerm)
            || (p.categoria_nombre || '').toLowerCase().includes(searchTerm)
            || (p.descripcion || '').toLowerCase().includes(searchTerm);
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
        const pocoStock = !agotado && p.stock <= p.stock_minimo;
        const badgeHtml = agotado
            ? '<span class="product-tag-badge out">Agotado</span>'
            : pocoStock
                ? '<span class="product-tag-badge">Últimas und.</span>'
                : `<span class="product-tag-badge">${escapeHtml(p.codigo || p.categoria_nombre)}</span>`;

        const visualHtml = p.imagen
            ? `<img src="assets/img/productos/${encodeURIComponent(p.imagen)}" alt="${escapeHtml(p.nombre)}" class="product-card-photo">`
            : `<div class="product-icon-wrap"><i class="bi ${escapeHtml(p.icono)}"></i></div>`;

        const attrs = [
            p.presentacion ? p.presentacion : null,
            p.sabor ? `Sabor: ${p.sabor}` : null,
            p.talla ? `Talla: ${p.talla}` : null,
            p.color ? `Color: ${p.color}` : null,
        ].filter(Boolean);

        const attrsHtml = attrs.length
            ? `<div class="product-attr-chips">${attrs.map((a) => `<span class="product-attr-chip">${escapeHtml(a)}</span>`).join('')}</div>`
            : '';

        const descText = p.descripcion
            ? p.descripcion
            : `${p.categoria_nombre || 'Producto'} disponible en PRIME FITNESS.`;

        return `
            <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <article class="product-card ${agotado ? 'out-of-stock' : ''}">
                    <div class="product-card-visual ${p.imagen ? 'p-0' : ''}">
                        ${badgeHtml}
                        <span class="product-stock-badge">Stock: ${p.stock}</span>
                        ${visualHtml}
                    </div>
                    <div class="product-card-body">
                        <div class="product-brand">${escapeHtml(p.marca || p.categoria_nombre)}</div>
                        <h6 class="product-title">${escapeHtml(p.nombre)}</h6>
                        ${attrsHtml}
                        <p class="product-desc">${escapeHtml(descText)}</p>
                        <div class="product-price-row">
                            <div>
                                <span class="product-price">$${p.precio.toFixed(2)}</span>
                            </div>
                            <small class="text-muted">${escapeHtml(p.categoria_nombre || '')}</small>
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
                ${item.imagen
                    ? `<img src="assets/img/productos/${encodeURIComponent(item.imagen)}" alt="${escapeHtml(item.nombre)}" class="cart-item-thumb">`
                    : `<div class="cart-item-icon"><i class="bi ${escapeHtml(item.icono || 'bi-box-seam-fill')}"></i></div>`
                }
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
            const paymentButton = e.target.closest('[data-report-payment]');
            if (paymentButton) {
                e.preventDefault();
                e.stopPropagation();
                abrirModalReportePago(parseInt(paymentButton.getAttribute('data-report-payment'), 10));
                return;
            }

            const row = e.target.closest('[data-order-id]');
            if (!row) return;
            const orderId = parseInt(row.getAttribute('data-order-id'), 10);
            verDetallePedido(orderId);
        });
    }

    reportPaymentForm?.addEventListener('submit', enviarReportePagoCliente);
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
                <td colspan="7" class="text-center py-5 text-muted">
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
            <td class="fw-bold text-dark">
                <div>$${parseFloat(ped.total || 0).toFixed(2)}</div>
                <small class="${parseFloat(ped.saldo_pendiente || 0) > 0 ? 'text-danger' : 'text-success'}">
                    ${escapeHtml(ped.estado_pago || 'Pendiente')}
                </small>
            </td>
            <td class="text-end pe-4">
                <span class="badge rounded-pill bg-success bg-opacity-10 text-success px-3 py-2">
                    ${escapeHtml(ped.estado)}
                </span>
            </td>
            <td class="text-end pe-4 text-nowrap">
                ${renderAccionReportePago(ped)}
            </td>
        </tr>
    `).join('');
}

function renderAccionReportePago(pedido) {
    const saldo = Number(pedido.saldo_pendiente || 0);
    const enRevision = Number(pedido.monto_pendiente_revision || 0);
    const disponible = Math.max(0, saldo - enRevision);

    if (pedido.estado === 'Cancelado' || disponible <= 0) {
        return enRevision > 0
            ? '<span class="badge text-bg-warning">Pago en revisión</span>'
            : '<span class="text-muted small">Sin saldo</span>';
    }

    return `
        <button type="button" class="btn btn-sm btn-outline-primary rounded-3" data-report-payment="${Number(pedido.id)}">
            <i class="bi bi-cash-coin me-1"></i> Reportar pago
        </button>
        ${enRevision > 0 ? `<small class="d-block text-warning-emphasis mt-1">En revisión: $${enRevision.toFixed(2)}</small>` : ''}
    `;
}

async function abrirModalReportePago(orderId) {
    if (!reportPaymentModalInstance || !reportPaymentForm || !btnSubmitPaymentReport) return;

    reportPaymentForm.reset();
    btnSubmitPaymentReport.disabled = true;
    document.getElementById('reportPaymentOrderId').value = orderId;
    document.getElementById('reportPaymentOrderCode').textContent = 'Cargando pedido...';
    document.getElementById('reportPaymentAvailable').textContent = '$0.00';
    reportPaymentModalInstance.show();

    try {
        const res = await fetch(`${CLIENT_API_URL}?action=cliente_pedido_detalle&id=${orderId}`);
        const data = await res.json();
        if (!res.ok || !data.success || !data.pedido) {
            throw new Error(data.message || 'No se pudo consultar el pedido.');
        }

        const pedido = data.pedido;
        const enRevision = Number(pedido.monto_pendiente_revision || 0);
        const disponible = Math.max(0, Number(pedido.saldo_pendiente || 0) - enRevision);
        if (pedido.estado === 'Cancelado' || disponible <= 0) {
            reportPaymentModalInstance.hide();
            await Swal.fire({
                icon: 'info',
                title: 'No hay saldo disponible',
                text: enRevision > 0
                    ? 'El saldo pendiente está cubierto por reportes que esperan aprobación.'
                    : 'Este pedido no tiene saldo pendiente para reportar.',
                confirmButtonColor: '#6bd098',
            });
            await cargarPedidosCliente();
            return;
        }

        document.getElementById('reportPaymentOrderCode').textContent = `Pedido ${pedido.codigo}`;
        document.getElementById('reportPaymentAvailable').textContent = `$${disponible.toFixed(2)}`;
        const amountInput = document.getElementById('reportPaymentAmount');
        amountInput.max = disponible.toFixed(2);
        amountInput.value = disponible.toFixed(2);

        const methodSelect = document.getElementById('reportPaymentMethod');
        if ([...methodSelect.options].some(option => option.value === pedido.metodo_pago)) {
            methodSelect.value = pedido.metodo_pago;
        }
        btnSubmitPaymentReport.disabled = false;
    } catch (error) {
        reportPaymentModalInstance.hide();
        Swal.fire({
            icon: 'error',
            title: 'No se pudo cargar el pedido',
            text: error.message || 'Ocurrió un error al consultar el pedido.',
            confirmButtonColor: '#ef4444',
        });
    }
}

async function enviarReportePagoCliente(event) {
    event.preventDefault();
    if (!reportPaymentForm?.reportValidity() || !btnSubmitPaymentReport) return;

    const submitLabel = btnSubmitPaymentReport.innerHTML;
    btnSubmitPaymentReport.disabled = true;
    btnSubmitPaymentReport.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Enviando...';

    try {
        const res = await fetch(`${CLIENT_API_URL}?action=cliente_pago_reportar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                pedido_id: parseInt(document.getElementById('reportPaymentOrderId').value, 10),
                monto: Number(document.getElementById('reportPaymentAmount').value),
                metodo_pago: document.getElementById('reportPaymentMethod').value,
                referencia: document.getElementById('reportPaymentReference').value.trim(),
                observacion: document.getElementById('reportPaymentObservation').value.trim(),
            }),
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'No se pudo enviar el reporte de pago.');
        }

        reportPaymentModalInstance?.hide();
        await cargarPedidosCliente();
        if (!sectionEstadoCuenta?.classList.contains('d-none')) {
            await cargarEstadoCuentaCliente();
        }
        await Swal.fire({
            icon: 'success',
            title: 'Reporte enviado',
            text: data.message,
            confirmButtonColor: '#6bd098',
        });
    } catch (error) {
        Swal.fire({
            icon: 'error',
            title: 'No se pudo reportar el pago',
            text: error.message || 'Ocurrió un error al enviar el reporte.',
            confirmButtonColor: '#ef4444',
        });
    } finally {
        btnSubmitPaymentReport.disabled = false;
        btnSubmitPaymentReport.innerHTML = submitLabel;
    }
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

        const pagosHtml = (p.pagos || []).length > 0
            ? (p.pagos || []).map(pg => {
                const estadoPago = pg.estado || 'Aprobado';
                const montoClass = estadoPago === 'Aprobado' ? 'text-success' : (estadoPago === 'Rechazado' ? 'text-danger' : 'text-warning-emphasis');
                const prefijo = estadoPago === 'Aprobado' ? '+' : '';
                return `
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <div>
                            <div class="fw-semibold ${montoClass} small">${prefijo}$${parseFloat(pg.monto).toFixed(2)} · ${escapeHtml(pg.metodo_pago)}</div>
                            <small class="text-muted">${formatearFecha(pg.fecha_pago)}${pg.referencia ? ` · Ref: ${escapeHtml(pg.referencia)}` : ''}</small>
                            <small class="d-block text-muted">Estado: ${escapeHtml(estadoPago)}${pg.motivo_rechazo ? ` · Motivo: ${escapeHtml(pg.motivo_rechazo)}` : ''}</small>
                        </div>
                    </div>
                `;
            }).join('')
            : '<div class="small text-muted py-2">No se han registrado abonos para este pedido aún.</div>';

        orderDetailBody.innerHTML = `
            <div class="drawer-section-title">Datos de Entrega y Logística</div>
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
                <div class="info-box">
                    <span class="info-label">Fecha Despacho</span>
                    <span class="info-value">${p.fecha_despacho ? formatearFecha(p.fecha_despacho) : 'Pendiente'}</span>
                </div>
                <div class="info-box">
                    <span class="info-label">Fecha Entrega</span>
                    <span class="info-value">${p.fecha_entrega ? formatearFecha(p.fecha_entrega) : 'Pendiente'}</span>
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

            <div class="drawer-section-title">Resumen Financiero</div>
            <div class="info-grid mb-4">
                <div class="info-box">
                    <span class="info-label">Total</span>
                    <span class="info-value">$${parseFloat(p.total || 0).toFixed(2)}</span>
                </div>
                <div class="info-box">
                    <span class="info-label">Abonado</span>
                    <span class="info-value text-success">$${parseFloat(p.monto_pagado || 0).toFixed(2)}</span>
                </div>
                <div class="info-box">
                    <span class="info-label">Saldo Pendiente</span>
                    <span class="info-value ${parseFloat(p.saldo_pendiente || 0) > 0 ? 'text-danger' : 'text-success'}">$${parseFloat(p.saldo_pendiente || 0).toFixed(2)}</span>
                </div>
                <div class="info-box">
                    <span class="info-label">Estado Pago</span>
                    <span class="info-value">${escapeHtml(p.estado_pago || 'Pendiente')}</span>
                </div>
            </div>

            <div class="drawer-section-title">Productos Solicitados</div>
            <div class="mb-4">${itemsHtml}</div>

            <div class="drawer-section-title">Pagos reportados / aprobados</div>
            <div class="mb-3">${pagosHtml}</div>
        `;
    } catch (e) {
        orderDetailBody.innerHTML = '<div class="alert alert-danger">Error de conexión al consultar el detalle.</div>';
    }
}

async function cargarEstadoCuentaCliente() {
    try {
        const res = await fetch(`${CLIENT_API_URL}?action=cliente_estado_cuenta`);
        const data = await res.json();
        if (!data.success || !data.estado_cuenta) return;

        const ec = data.estado_cuenta;
        const r = ec.resumen || {};

        const elFact = document.getElementById('cliEcFacturado');
        const elPag = document.getElementById('cliEcPagado');
        const elSal = document.getElementById('cliEcSaldo');
        const elSald = document.getElementById('cliEcSaldados');

        if (elFact) elFact.textContent = `$${parseFloat(r.total_facturado || 0).toFixed(2)}`;
        if (elPag) elPag.textContent = `$${parseFloat(r.total_pagado || 0).toFixed(2)}`;
        if (elSal) elSal.textContent = `$${parseFloat(r.saldo_pendiente || 0).toFixed(2)}`;
        if (elSald) elSald.textContent = `${r.pedidos_saldados || 0} / ${r.pedidos_pendientes_pago || 0}`;

        const pedBody = document.getElementById('cliEcPedidosBody');
        if (pedBody) {
            const peds = ec.pedidos || [];
            if (peds.length === 0) {
                pedBody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No tienes pedidos registrados.</td></tr>';
            } else {
                pedBody.innerHTML = peds.map(p => {
                    const cls = p.estado_pago === 'Saldada'
                        ? 'bg-success bg-opacity-15 text-success'
                        : (p.estado_pago === 'Abonado' ? 'bg-warning bg-opacity-25 text-dark' : 'bg-danger bg-opacity-15 text-danger');
                    return `
                        <tr>
                            <td class="ps-4 fw-bold"><code>${escapeHtml(p.codigo)}</code></td>
                            <td class="small text-muted">${formatearFecha(p.created_at)}</td>
                            <td class="fw-semibold">$${parseFloat(p.total || 0).toFixed(2)}</td>
                            <td class="text-success fw-semibold">$${parseFloat(p.monto_pagado || 0).toFixed(2)}</td>
                            <td class="${parseFloat(p.saldo_pendiente || 0) > 0 ? 'text-danger fw-bold' : 'text-muted'}">$${parseFloat(p.saldo_pendiente || 0).toFixed(2)}</td>
                            <td><span class="badge rounded-pill ${cls} px-2 py-1">${escapeHtml(p.estado_pago)}</span></td>
                            <td class="text-end pe-4"><span class="badge rounded-pill bg-light text-dark border px-2 py-1">${escapeHtml(p.estado)}</span></td>
                        </tr>
                    `;
                }).join('');
            }
        }

        const pagBody = document.getElementById('cliEcPagosBody');
        if (pagBody) {
            const pgs = ec.pagos || [];
            if (pgs.length === 0) {
                pagBody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No tienes pagos reportados aún.</td></tr>';
            } else {
                pagBody.innerHTML = pgs.map(pg => {
                    const estadoPago = pg.estado || 'Aprobado';
                    const montoClass = estadoPago === 'Aprobado' ? 'text-success' : (estadoPago === 'Rechazado' ? 'text-danger' : 'text-warning-emphasis');
                    const prefijo = estadoPago === 'Aprobado' ? '+' : '';
                    return `
                        <tr>
                            <td class="ps-4 small text-muted">${formatearFecha(pg.fecha_pago)}</td>
                            <td><code>${escapeHtml(pg.pedido_codigo)}</code></td>
                            <td class="small">${escapeHtml(pg.metodo_pago)}</td>
                            <td class="small">${pg.referencia ? `<code>${escapeHtml(pg.referencia)}</code>` : '--'}</td>
                            <td class="small text-muted">${escapeHtml(pg.observacion || '--')}</td>
                            <td><span class="badge ${estadoPago === 'Aprobado' ? 'text-bg-success' : (estadoPago === 'Rechazado' ? 'text-bg-danger' : 'text-bg-warning')}">${escapeHtml(estadoPago)}</span>${pg.motivo_rechazo ? `<small class="d-block text-danger">${escapeHtml(pg.motivo_rechazo)}</small>` : ''}</td>
                            <td class="text-end pe-4 fw-bold ${montoClass}">${prefijo}$${parseFloat(pg.monto || 0).toFixed(2)}</td>
                        </tr>
                    `;
                }).join('');
            }
        }
    } catch (e) {
        // Silencioso si hay error puntual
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
