/**
 * Lógica AJAX para Gestión Administrativa de Pedidos, Pagos, Despacho y Registro (PRIME FITNESS)
 */

const API_URL = 'index.php';

let allOrders = [];
let catalogClients = [];
let catalogProducts = [];
let newOrderItems = [];
let currentOrder = null;

let orderDrawer = null;
let newOrderDrawer = null;

const adminOrdersTableBody = document.getElementById('adminOrdersTableBody');
const filterEstado = document.getElementById('filterEstado');
const filterEstadoPago = document.getElementById('filterEstadoPago');
const filterSearch = document.getElementById('filterSearch');

document.addEventListener('DOMContentLoaded', () => {
    const orderDrawerEl = document.getElementById('orderAdminDrawer');
    if (orderDrawerEl) orderDrawer = new bootstrap.Offcanvas(orderDrawerEl);

    const newOrderDrawerEl = document.getElementById('newOrderAdminDrawer');
    if (newOrderDrawerEl) newOrderDrawer = new bootstrap.Offcanvas(newOrderDrawerEl);

    cargarPedidosAdmin();

    document.getElementById('refreshOrdersBtn')?.addEventListener('click', cargarPedidosAdmin);
    filterEstado?.addEventListener('change', cargarPedidosAdmin);
    filterEstadoPago?.addEventListener('change', cargarPedidosAdmin);
    filterSearch?.addEventListener('input', renderOrdersTable);

    // Tabs del Side Modal de Pedido
    document.querySelectorAll('[data-order-tab]').forEach(tab => {
        tab.addEventListener('click', () => switchOrderTab(tab.dataset.orderTab));
    });

    // Registrar pago
    document.getElementById('paymentForm')?.addEventListener('submit', submitPayment);
    document.getElementById('btnSaldarTodo')?.addEventListener('click', () => {
        if (currentOrder) {
            document.getElementById('payMonto').value = Number(currentOrder.saldo_pendiente).toFixed(2);
        }
    });

    // Nuevo pedido desde Admin
    document.getElementById('btnNuevoPedidoAdmin')?.addEventListener('click', openNewOrderDrawer);
    document.getElementById('btnAddProductLine')?.addEventListener('click', addProductLineToNewOrder);
    document.getElementById('btnSubmitNewOrderAdmin')?.addEventListener('click', submitNewOrderAdmin);
});

/**
 * 1. LISTAR PEDIDOS Y ESTADÍSTICAS
 */
async function cargarPedidosAdmin() {
    adminOrdersTableBody.innerHTML = `
        <tr>
            <td colspan="8" class="text-center py-5 text-muted">
                <div class="spinner-border spinner-border-sm text-success me-2" role="status"></div>
                Cargando pedidos...
            </td>
        </tr>
    `;

    const params = new URLSearchParams({ action: 'admin_pedidos_listar' });
    if (filterEstado?.value) params.set('estado', filterEstado.value);
    if (filterEstadoPago?.value) params.set('estado_pago', filterEstadoPago.value);

    try {
        const res = await fetch(`${API_URL}?${params.toString()}`);
        const data = await res.json();

        if (!data.success) {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message });
            return;
        }

        allOrders = data.pedidos || [];
        updateKPIs(data.stats || {});
        renderOrdersTable();
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Error de red', text: 'No se pudieron cargar los pedidos.' });
    }
}

function updateKPIs(stats) {
    document.getElementById('statTotalPedidos').textContent = stats.total_pedidos ?? 0;
    document.getElementById('statPendientes').textContent = stats.pedidos_pendientes ?? 0;
    document.getElementById('statPorCobrar').textContent = '$' + Number(stats.saldo_por_cobrar ?? 0).toFixed(2);
    document.getElementById('statCobrados').textContent = '$' + Number(stats.ingresos_totales ?? 0).toFixed(2);
}

function renderOrdersTable() {
    const query = (filterSearch?.value || '').trim().toLowerCase();
    const filtered = allOrders.filter(o => {
        if (!query) return true;
        return (o.codigo || '').toLowerCase().includes(query)
            || (o.cliente_nombre || '').toLowerCase().includes(query)
            || (o.cliente_email || '').toLowerCase().includes(query);
    });

    if (filtered.length === 0) {
        adminOrdersTableBody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center py-5 text-muted">
                    <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                    No se encontraron pedidos con los filtros actuales.
                </td>
            </tr>
        `;
        return;
    }

    adminOrdersTableBody.innerHTML = filtered.map(o => {
        const badgeEstado = getOrderStatusBadge(o.estado);
        const badgePago = getPaymentStatusBadge(o.estado_pago);
        const despachoTxt = o.fecha_despacho ? `Desp: ${formatDateShort(o.fecha_despacho)}` : 'Sin despachar';
        const entregaTxt = o.fecha_entrega ? `Ent: ${formatDateShort(o.fecha_entrega)}` : '';

        return `
            <tr style="cursor: pointer;" onclick="openOrderDetail(${o.id})">
                <td class="ps-4 fw-bold text-dark"><code>${escaparHTML(o.codigo)}</code></td>
                <td>
                    <div class="fw-semibold text-dark">${escaparHTML(o.cliente_nombre)}</div>
                    <small class="text-muted">${escaparHTML(o.telefono)}</small>
                </td>
                <td>
                    <div class="small text-dark text-truncate" style="max-width: 220px;" title="${escaparHTML(o.resumen || '')}">
                        ${escaparHTML(o.resumen || 'Productos')}
                    </div>
                    <small class="text-muted">${o.total_items} unidad(es)</small>
                </td>
                <td>
                    <div class="fw-bold text-dark">$${Number(o.total).toFixed(2)}</div>
                    <small class="${Number(o.saldo_pendiente) > 0 ? 'text-danger fw-semibold' : 'text-success'}">
                        Saldo: $${Number(o.saldo_pendiente).toFixed(2)}
                    </small>
                </td>
                <td>${badgeEstado}</td>
                <td>${badgePago}</td>
                <td>
                    <div class="small text-muted">${despachoTxt}</div>
                    ${entregaTxt ? `<div class="small text-success fw-semibold">${entregaTxt}</div>` : ''}
                </td>
                <td class="text-end pe-4" onclick="event.stopPropagation();">
                    <button class="btn btn-sm btn-outline-primary rounded-2" onclick="openOrderDetail(${o.id})" title="Revisar y gestionar">
                        <i class="bi bi-sliders me-1"></i> Gestionar
                    </button>
                </td>
            </tr>
        `;
    }).join('');
}

/**
 * 2. ABRIR SIDE MODAL DE GESTIÓN DE PEDIDO
 */
async function openOrderDetail(orderId, targetTab = 'resumen') {
    try {
        const res = await fetch(`${API_URL}?action=admin_pedido_detalle&id=${orderId}`);
        const data = await res.json();

        if (!data.success) {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message });
            return;
        }

        currentOrder = data.pedido;
        populateOrderDrawer(currentOrder);
        switchOrderTab(targetTab);

        if (orderDrawer) orderDrawer.show();
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Error de red', text: 'No se pudo cargar el detalle del pedido.' });
    }
}

function populateOrderDrawer(o) {
    document.getElementById('drawerOrderCode').textContent = o.codigo;
    document.getElementById('drawerOrderClient').textContent = `${o.cliente_nombre} · ${o.cliente_email || ''}`;
    document.getElementById('drawerOrderStatusBadge').textContent = o.estado;
    document.getElementById('drawerOrderPayBadge').textContent = `Pago: ${o.estado_pago}`;

    // Resumen
    document.getElementById('detCliente').textContent = o.cliente_nombre;
    document.getElementById('detTelefono').textContent = o.telefono;
    document.getElementById('detZona').textContent = o.zona;
    document.getElementById('detMetodo').textContent = o.metodo_pago;
    document.getElementById('detDireccion').textContent = o.direccion || 'No especificada';
    document.getElementById('detFechaDespacho').textContent = o.fecha_despacho ? formatDateTime(o.fecha_despacho) : 'Sin despachar';
    document.getElementById('detFechaEntrega').textContent = o.fecha_entrega ? formatDateTime(o.fecha_entrega) : 'Sin entregar';
    document.getElementById('detTotal').textContent = '$' + Number(o.total).toFixed(2);

    const itemsList = document.getElementById('detItemsList');
    itemsList.innerHTML = (o.items || []).map(it => `
        <div class="list-group-item d-flex justify-content-between align-items-center">
            <div>
                <div class="fw-semibold text-dark small">${escaparHTML(it.producto_nombre)}</div>
                <small class="text-muted">${escaparHTML(it.marca)} · ${it.cantidad} x $${Number(it.precio_unitario).toFixed(2)}</small>
            </div>
            <span class="fw-bold text-dark">$${Number(it.subtotal).toFixed(2)}</span>
        </div>
    `).join('');

    // Pagos y Saldos
    document.getElementById('payOrderId').value = o.id;
    document.getElementById('payTotal').textContent = '$' + Number(o.total).toFixed(2);
    document.getElementById('payAbonado').textContent = '$' + Number(o.monto_pagado).toFixed(2);
    document.getElementById('paySaldo').textContent = '$' + Number(o.saldo_pendiente).toFixed(2);
    document.getElementById('payEstadoBadge').innerHTML = getPaymentStatusBadge(o.estado_pago);

    const payFormWrap = document.getElementById('paymentFormWrapper');
    if (o.estado === 'Cancelado' || Number(o.saldo_pendiente) <= 0) {
        payFormWrap.classList.add('d-none');
    } else {
        payFormWrap.classList.remove('d-none');
        document.getElementById('payMonto').value = Number(o.saldo_pendiente).toFixed(2);
        document.getElementById('payMonto').max = Number(o.saldo_pendiente).toFixed(2);
        document.getElementById('payMetodo').value = o.metodo_pago || 'Pago Móvil';
        document.getElementById('payReferencia').value = '';
        document.getElementById('payObservacion').value = '';
    }

    const payHistory = document.getElementById('payHistoryList');
    if (!o.pagos || o.pagos.length === 0) {
        payHistory.innerHTML = `<div class="text-center text-muted small py-3 border rounded-3">No hay pagos registrados aún.</div>`;
    } else {
        payHistory.innerHTML = o.pagos.map(pg => {
            const estadoPago = pg.estado || 'Aprobado';
            const montoClass = estadoPago === 'Aprobado' ? 'text-success' : (estadoPago === 'Rechazado' ? 'text-danger' : 'text-warning-emphasis');
            const prefijo = estadoPago === 'Aprobado' ? '+' : '';
            return `
                <div class="list-group-item">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold ${montoClass}">${prefijo}$${Number(pg.monto).toFixed(2)}</span>
                        <small class="text-muted">${formatDateTime(pg.fecha_pago)}</small>
                    </div>
                    <div class="small text-dark">${escaparHTML(pg.metodo_pago)} ${pg.referencia ? `· Ref: <code>${escaparHTML(pg.referencia)}</code>` : ''}</div>
                    <span class="badge ${estadoPago === 'Aprobado' ? 'text-bg-success' : (estadoPago === 'Rechazado' ? 'text-bg-danger' : 'text-bg-warning')}">${escaparHTML(estadoPago)}</span>
                    ${pg.observacion ? `<small class="text-muted d-block">${escaparHTML(pg.observacion)}</small>` : ''}
                    ${pg.motivo_rechazo ? `<small class="text-danger d-block">${escaparHTML(pg.motivo_rechazo)}</small>` : ''}
                </div>
            `;
        }).join('');
    }

    // Flujo de Revisión, Despacho y Entrega
    renderWorkflowActions(o);
}

function renderWorkflowActions(o) {
    const container = document.getElementById('workflowActionsContainer');
    const nowLocal = getLocalDateTimeInput();

    if (o.estado === 'Pendiente') {
        container.innerHTML = `
            <div class="alert alert-warning small">
                <i class="bi bi-hourglass-split me-1"></i> Este pedido está <strong>Pendiente</strong> de revisión por el Encargado.
            </div>
            <div class="d-grid gap-2">
                <button type="button" class="btn btn-primary-custom" onclick="changeOrderStatus(${o.id}, 'Confirmado')">
                    <i class="bi bi-check-circle me-1"></i> Confirmar Pedido
                </button>
                <button type="button" class="btn btn-outline-danger" onclick="rejectOrder(${o.id})">
                    <i class="bi bi-x-circle me-1"></i> Rechazar / Cancelar (Restaura Stock)
                </button>
            </div>
        `;
    } else if (o.estado === 'Confirmado') {
        container.innerHTML = `
            <div class="alert alert-info small">
                <i class="bi bi-check-circle me-1"></i> Pedido <strong>Confirmado</strong>. Listo para despacho.
            </div>
            <div class="p-3 border rounded-3 bg-light mb-3">
                <label class="form-label small fw-semibold">Fecha y Hora de Despacho</label>
                <input type="datetime-local" class="form-control form-control-sm mb-2" id="inputFechaDespacho" value="${nowLocal}">
                <label class="form-label small fw-semibold">Nota de Despacho / Repartidor (Opcional)</label>
                <input type="text" class="form-control form-control-sm mb-3" id="inputNotaDespacho" placeholder="Ej: Despachado con motorizado">
                <button type="button" class="btn btn-primary w-100 btn-sm fw-semibold" onclick="dispatchOrder(${o.id})">
                    <i class="bi bi-truck me-1"></i> Marcar En Camino (Despachar)
                </button>
            </div>
            <div class="d-grid">
                <button type="button" class="btn btn-outline-danger btn-sm" onclick="rejectOrder(${o.id})">
                    <i class="bi bi-x-circle me-1"></i> Cancelar Pedido (Restaura Stock)
                </button>
            </div>
        `;
    } else if (o.estado === 'En Camino') {
        container.innerHTML = `
            <div class="alert alert-primary small">
                <i class="bi bi-truck me-1"></i> Despachado el <strong>${o.fecha_despacho ? formatDateTime(o.fecha_despacho) : '--'}</strong>.
                ${o.nota_despacho ? `<br><span class="text-muted">Nota: ${escaparHTML(o.nota_despacho)}</span>` : ''}
            </div>
            <div class="p-3 border rounded-3 bg-light">
                <label class="form-label small fw-semibold">Fecha y Hora de Entrega</label>
                <input type="datetime-local" class="form-control form-control-sm mb-3" id="inputFechaEntrega" value="${nowLocal}">
                <button type="button" class="btn btn-success w-100 fw-semibold" onclick="deliverOrder(${o.id})">
                    <i class="bi bi-box-seam me-1"></i> Registrar Entrega (Entregado)
                </button>
            </div>
        `;
    } else if (o.estado === 'Entregado') {
        container.innerHTML = `
            <div class="alert alert-success small mb-0">
                <i class="bi bi-patch-check-fill me-1"></i> <strong>Pedido Entregado</strong><br>
                Despacho: ${o.fecha_despacho ? formatDateTime(o.fecha_despacho) : '--'}<br>
                Entrega: ${o.fecha_entrega ? formatDateTime(o.fecha_entrega) : '--'}
            </div>
        `;
    } else {
        container.innerHTML = `
            <div class="alert alert-danger small mb-0">
                <i class="bi bi-x-octagon-fill me-1"></i> Pedido <strong>Cancelado</strong>. El stock fue restaurado al inventario.
            </div>
        `;
    }
}

function switchOrderTab(tab) {
    document.querySelectorAll('[data-order-tab]').forEach(el => {
        el.classList.toggle('active', el.dataset.orderTab === tab);
    });
    document.getElementById('tabPanelResumen').classList.toggle('d-none', tab !== 'resumen');
    document.getElementById('tabPanelPagos').classList.toggle('d-none', tab !== 'pagos');
    document.getElementById('tabPanelDespacho').classList.toggle('d-none', tab !== 'despacho');
}

/**
 * 3. ACCIONES DE ESTADO (CONFIRMAR, DESPACHAR, ENTREGAR, RECHAZAR)
 */
async function changeOrderStatus(orderId, estado, fecha = '', nota = '') {
    try {
        const res = await fetch(`${API_URL}?action=admin_pedido_estado`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: orderId, estado, fecha, nota })
        });
        const data = await res.json();

        if (data.success) {
            Swal.fire({ icon: 'success', title: '¡Listo!', text: data.message, timer: 1500, showConfirmButton: false });
            await cargarPedidosAdmin();
            await openOrderDetail(orderId, 'despacho');
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Error de red', text: 'No se pudo actualizar el estado.' });
    }
}

function dispatchOrder(orderId) {
    const fecha = document.getElementById('inputFechaDespacho')?.value || '';
    const nota = document.getElementById('inputNotaDespacho')?.value || '';
    changeOrderStatus(orderId, 'En Camino', fecha, nota);
}

function deliverOrder(orderId) {
    const fecha = document.getElementById('inputFechaEntrega')?.value || '';
    changeOrderStatus(orderId, 'Entregado', fecha);
}

function rejectOrder(orderId) {
    Swal.fire({
        title: '¿Rechazar / Cancelar pedido?',
        text: 'Se cancelará el pedido y se devolverán los productos al stock.',
        icon: 'warning',
        input: 'text',
        inputPlaceholder: 'Motivo de cancelación (opcional)',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Sí, cancelar pedido',
        cancelButtonText: 'Volver'
    }).then(result => {
        if (result.isConfirmed) {
            changeOrderStatus(orderId, 'Cancelado', '', result.value || '');
        }
    });
}

/**
 * 4. REGISTRAR PAGO / ABONO
 */
async function submitPayment(e) {
    e.preventDefault();
    const pedido_id = parseInt(document.getElementById('payOrderId').value, 10);
    const monto = parseFloat(document.getElementById('payMonto').value);
    const metodo_pago = document.getElementById('payMetodo').value;
    const referencia = document.getElementById('payReferencia').value.trim();
    const observacion = document.getElementById('payObservacion').value.trim();

    if (!pedido_id || isNaN(monto) || monto <= 0) {
        Swal.fire({ icon: 'warning', title: 'Monto inválido', text: 'Ingresa un monto mayor a 0.' });
        return;
    }

    const btn = document.getElementById('btnSubmitPayment');
    btn.disabled = true;

    try {
        const res = await fetch(`${API_URL}?action=admin_pago_registrar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ pedido_id, monto, metodo_pago, referencia, observacion })
        });
        const data = await res.json();

        if (data.success) {
            Swal.fire({ icon: 'success', title: 'Pago Registrado', text: data.message, timer: 1800, showConfirmButton: false });
            await cargarPedidosAdmin();
            await openOrderDetail(pedido_id, 'pagos');
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Error de red', text: 'No se pudo registrar el pago.' });
    } finally {
        btn.disabled = false;
    }
}

/**
 * 5. REGISTRAR NUEVO PEDIDO PARA UN CLIENTE DESDE ADMIN
 */
async function openNewOrderDrawer() {
    newOrderItems = [];
    document.getElementById('adminNewOrderForm')?.reset();
    renderNewOrderItems();

    try {
        const res = await fetch(`${API_URL}?action=admin_pedido_catalogos`);
        const data = await res.json();
        if (data.success) {
            catalogClients = data.clientes || [];
            catalogProducts = data.productos || [];

            const clientSel = document.getElementById('newOrderCliente');
            clientSel.innerHTML = `<option value="">-- Seleccionar cliente --</option>` +
                catalogClients.map(c => `<option value="${c.id}">${escaparHTML(c.name)} (${escaparHTML(c.email)})</option>`).join('');

            const prodSel = document.getElementById('newOrderProductSelect');
            prodSel.innerHTML = `<option value="">-- Seleccionar producto --</option>` +
                catalogProducts
                    .filter(p => Number(p.stock) > 0)
                    .map(p => `<option value="${p.id_producto}">${escaparHTML(p.nombre)} - $${Number(p.precio_venta).toFixed(2)} (Stock: ${p.stock})</option>`)
                    .join('');
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'No se pudieron cargar clientes y productos.' });
    }

    if (newOrderDrawer) newOrderDrawer.show();
}

function addProductLineToNewOrder() {
    const prodId = parseInt(document.getElementById('newOrderProductSelect').value, 10);
    const qty = parseInt(document.getElementById('newOrderProductQty').value, 10);

    if (!prodId || isNaN(qty) || qty <= 0) {
        Swal.fire({ icon: 'warning', title: 'Atención', text: 'Selecciona un producto y una cantidad válida.' });
        return;
    }

    const prod = catalogProducts.find(p => Number(p.id_producto) === prodId);
    if (!prod) return;

    const existing = newOrderItems.find(it => it.id === prodId);
    const totalQty = (existing ? existing.qty : 0) + qty;
    if (totalQty > Number(prod.stock)) {
        Swal.fire({ icon: 'warning', title: 'Stock insuficiente', text: `Solo hay ${prod.stock} unidades disponibles.` });
        return;
    }

    if (existing) {
        existing.qty = totalQty;
    } else {
        newOrderItems.push({
            id: prodId,
            nombre: prod.nombre,
            precio: Number(prod.precio_venta),
            qty: qty
        });
    }

    document.getElementById('newOrderProductQty').value = 1;
    renderNewOrderItems();
}

function removeNewOrderItem(prodId) {
    newOrderItems = newOrderItems.filter(it => it.id !== prodId);
    renderNewOrderItems();
}

function renderNewOrderItems() {
    const container = document.getElementById('newOrderItemsContainer');
    const totalEl = document.getElementById('newOrderTotalText');

    if (newOrderItems.length === 0) {
        container.innerHTML = `
            <div class="text-center text-muted small py-3 border rounded-3 bg-light">
                No has agregado productos al pedido aún.
            </div>
        `;
        totalEl.textContent = '$0.00';
        return;
    }

    let total = 0;
    container.innerHTML = newOrderItems.map(it => {
        const sub = it.precio * it.qty;
        total += sub;
        return `
            <div class="list-group-item d-flex justify-content-between align-items-center">
                <div>
                    <div class="fw-semibold small text-dark">${escaparHTML(it.nombre)}</div>
                    <small class="text-muted">${it.qty} x $${it.precio.toFixed(2)}</small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-bold text-dark">$${sub.toFixed(2)}</span>
                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeNewOrderItem(${it.id})">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        `;
    }).join('');

    totalEl.textContent = '$' + total.toFixed(2);
}

async function submitNewOrderAdmin() {
    const cliente_id = parseInt(document.getElementById('newOrderCliente').value, 10);
    const telefono = document.getElementById('newOrderTelefono').value.trim();
    const zona = document.getElementById('newOrderZona').value;
    const metodo_pago = document.getElementById('newOrderPago').value;
    const estado = document.getElementById('newOrderEstado').value;
    const direccion = document.getElementById('newOrderDireccion').value.trim();

    if (!cliente_id || !telefono || !zona || !metodo_pago) {
        Swal.fire({ icon: 'warning', title: 'Faltan datos', text: 'Selecciona cliente e ingresa teléfono, zona y método de pago.' });
        return;
    }

    if (newOrderItems.length === 0) {
        Swal.fire({ icon: 'warning', title: 'Pedido vacío', text: 'Agrega al menos un producto al pedido.' });
        return;
    }

    const btn = document.getElementById('btnSubmitNewOrderAdmin');
    btn.disabled = true;

    try {
        const res = await fetch(`${API_URL}?action=admin_pedido_crear`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                cliente_id,
                telefono,
                zona,
                metodo_pago,
                estado,
                direccion,
                items: newOrderItems.map(i => ({ id: i.id, qty: i.qty }))
            })
        });
        const data = await res.json();

        if (data.success) {
            if (newOrderDrawer) newOrderDrawer.hide();
            Swal.fire({ icon: 'success', title: '¡Pedido Registrado!', text: data.message, timer: 1800, showConfirmButton: false });
            cargarPedidosAdmin();
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message });
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Error de red', text: 'No se pudo registrar el pedido.' });
    } finally {
        btn.disabled = false;
    }
}

/**
 * Utilidades
 */
function getOrderStatusBadge(estado) {
    const map = {
        'Pendiente': 'bg-warning bg-opacity-25 text-dark',
        'Confirmado': 'bg-info bg-opacity-25 text-dark',
        'En Camino': 'bg-primary bg-opacity-15 text-primary',
        'Entregado': 'bg-success bg-opacity-15 text-success',
        'Cancelado': 'bg-danger bg-opacity-15 text-danger'
    };
    const cls = map[estado] || 'bg-secondary bg-opacity-15 text-secondary';
    return `<span class="badge rounded-pill ${cls} px-2 py-1 fw-semibold">${escaparHTML(estado)}</span>`;
}

function getPaymentStatusBadge(estadoPago) {
    const map = {
        'Pendiente': 'bg-danger bg-opacity-15 text-danger',
        'Abonado': 'bg-warning bg-opacity-25 text-dark',
        'Saldada': 'bg-success bg-opacity-15 text-success'
    };
    const cls = map[estadoPago] || 'bg-secondary bg-opacity-15 text-secondary';
    return `<span class="badge rounded-pill ${cls} px-2 py-1 fw-semibold">${escaparHTML(estadoPago)}</span>`;
}

function formatDateTime(str) {
    if (!str) return '--';
    return new Date(str.replace(' ', 'T')).toLocaleString();
}

function formatDateShort(str) {
    if (!str) return '--';
    return new Date(str.replace(' ', 'T')).toLocaleDateString();
}

function getLocalDateTimeInput() {
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    return now.toISOString().slice(0, 16);
}

function escaparHTML(texto) {
    if (!texto) return '';
    return String(texto)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
