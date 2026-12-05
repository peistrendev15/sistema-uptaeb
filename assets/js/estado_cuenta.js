/**
 * Lógica AJAX para Consulta de Estado de Cuenta (Encargado / Admin)
 */

const API_URL = 'index.php';

const selectClienteCuenta = document.getElementById('selectClienteCuenta');
const btnRefreshStatement = document.getElementById('btnRefreshStatement');

document.addEventListener('DOMContentLoaded', () => {
    if (selectClienteCuenta && selectClienteCuenta.value) {
        cargarEstadoCuenta(selectClienteCuenta.value);
    }

    selectClienteCuenta?.addEventListener('change', () => {
        if (selectClienteCuenta.value) {
            cargarEstadoCuenta(selectClienteCuenta.value);
        }
    });

    btnRefreshStatement?.addEventListener('click', () => {
        if (selectClienteCuenta?.value) {
            cargarEstadoCuenta(selectClienteCuenta.value);
        }
    });
});

async function cargarEstadoCuenta(clienteId) {
    try {
        const res = await fetch(`${API_URL}?action=admin_estado_cuenta&cliente_id=${clienteId}`);
        const data = await res.json();

        if (!data.success) {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message });
            return;
        }

        const ec = data.estado_cuenta;
        const cli = data.cliente;
        const r = ec.resumen;

        document.getElementById('ecClientSubtitle').textContent = `${cli.name} · ${cli.email}`;
        document.getElementById('ecTotalFacturado').textContent = '$' + Number(r.total_facturado).toFixed(2);
        document.getElementById('ecTotalPagado').textContent = '$' + Number(r.total_pagado).toFixed(2);
        document.getElementById('ecSaldoPendiente').textContent = '$' + Number(r.saldo_pendiente).toFixed(2);
        document.getElementById('ecConteoSaldados').textContent = `${r.pedidos_saldados} / ${r.pedidos_pendientes_pago}`;

        renderPedidos(ec.pedidos || []);
        renderPagos(ec.pagos || []);
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'Error de red', text: 'No se pudo consultar el estado de cuenta.' });
    }
}

function renderPedidos(pedidos) {
    const tbody = document.getElementById('ecPedidosBody');
    if (pedidos.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">Este cliente aún no tiene pedidos registrados.</td></tr>`;
        return;
    }

    tbody.innerHTML = pedidos.map(p => {
        const payCls = p.estado_pago === 'Saldada'
            ? 'bg-success bg-opacity-15 text-success'
            : (p.estado_pago === 'Abonado' ? 'bg-warning bg-opacity-25 text-dark' : 'bg-danger bg-opacity-15 text-danger');

        return `
            <tr>
                <td class="ps-4 fw-bold"><code>${escaparHTML(p.codigo)}</code></td>
                <td class="small text-muted">${new Date(p.created_at.replace(' ', 'T')).toLocaleDateString()}</td>
                <td class="small text-truncate" style="max-width: 240px;">${escaparHTML(p.resumen || 'Productos')}</td>
                <td class="fw-semibold">$${Number(p.total).toFixed(2)}</td>
                <td class="text-success fw-semibold">$${Number(p.monto_pagado).toFixed(2)}</td>
                <td class="${Number(p.saldo_pendiente) > 0 ? 'text-danger fw-bold' : 'text-muted'}">$${Number(p.saldo_pendiente).toFixed(2)}</td>
                <td><span class="badge rounded-pill ${payCls} px-2 py-1">${escaparHTML(p.estado_pago)}</span></td>
                <td class="text-end pe-4"><span class="badge rounded-pill bg-light text-dark border px-2 py-1">${escaparHTML(p.estado)}</span></td>
            </tr>
        `;
    }).join('');
}

function renderPagos(pagos) {
    const tbody = document.getElementById('ecPagosBody');
    if (pagos.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">No se han registrado pagos para este cliente.</td></tr>`;
        return;
    }

    tbody.innerHTML = pagos.map(pg => {
        const estadoPago = pg.estado || 'Aprobado';
        const montoClass = estadoPago === 'Aprobado' ? 'text-success' : (estadoPago === 'Rechazado' ? 'text-danger' : 'text-warning-emphasis');
        const prefijo = estadoPago === 'Aprobado' ? '+' : '';
        return `
            <tr>
                <td class="ps-4 small text-muted">${new Date(pg.fecha_pago.replace(' ', 'T')).toLocaleString()}</td>
                <td><code>${escaparHTML(pg.pedido_codigo)}</code></td>
                <td class="small">${escaparHTML(pg.metodo_pago)}</td>
                <td class="small">${pg.referencia ? `<code>${escaparHTML(pg.referencia)}</code>` : '--'}</td>
                <td class="small text-muted">${escaparHTML(pg.observacion || '--')}${pg.motivo_rechazo ? `<small class="d-block text-danger">${escaparHTML(pg.motivo_rechazo)}</small>` : ''}</td>
                <td class="small text-muted">${escaparHTML(pg.registrado_por || 'Admin')}</td>
                <td><span class="badge ${estadoPago === 'Aprobado' ? 'text-bg-success' : (estadoPago === 'Rechazado' ? 'text-bg-danger' : 'text-bg-warning')}">${escaparHTML(estadoPago)}</span></td>
                <td class="text-end pe-4 fw-bold ${montoClass}">${prefijo}$${Number(pg.monto).toFixed(2)}</td>
            </tr>
        `;
    }).join('');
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
