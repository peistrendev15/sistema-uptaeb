const PAYMENTS_API_URL = 'index.php';
const pendingPaymentsBody = document.getElementById('pendingPaymentsBody');
const pendingPaymentsCount = document.getElementById('pendingPaymentsCount');

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('refreshPaymentsBtn')?.addEventListener('click', loadPendingPayments);
    pendingPaymentsBody?.addEventListener('click', handlePaymentReviewClick);
    loadPendingPayments();
});

async function loadPendingPayments() {
    if (!pendingPaymentsBody) return;
    pendingPaymentsBody.innerHTML = '<tr><td colspan="7" class="text-center py-5 text-muted"><span class="spinner-border spinner-border-sm text-success me-2"></span>Cargando reportes...</td></tr>';

    try {
        const response = await fetch(`${PAYMENTS_API_URL}?action=admin_pagos_pendientes`);
        const data = await response.json();
        if (!response.ok || !data.success) {
            throw new Error(data.message || 'No se pudieron cargar los reportes.');
        }

        const payments = data.pagos || [];
        pendingPaymentsCount.textContent = String(payments.length);
        if (payments.length === 0) {
            pendingPaymentsBody.innerHTML = '<tr><td colspan="7" class="text-center py-5 text-muted"><i class="bi bi-check-circle fs-2 d-block mb-2 text-success"></i>No hay reportes de pago pendientes.</td></tr>';
            return;
        }

        pendingPaymentsBody.innerHTML = payments.map(payment => `
            <tr>
                <td class="ps-4 small text-muted">${formatPaymentDate(payment.fecha_pago)}</td>
                <td class="fw-semibold"><code>${escapePaymentHtml(payment.pedido_codigo)}</code></td>
                <td>
                    <div class="fw-semibold">${escapePaymentHtml(payment.cliente_nombre)}</div>
                    <small class="text-muted">${escapePaymentHtml(payment.cliente_email || '')}</small>
                </td>
                <td>
                    <div>${escapePaymentHtml(payment.metodo_pago)}</div>
                    <small class="text-muted">${payment.referencia ? `Ref: ${escapePaymentHtml(payment.referencia)}` : 'Sin referencia'}</small>
                </td>
                <td class="small text-muted">${escapePaymentHtml(payment.observacion || '--')}</td>
                <td class="text-end fw-bold">$${Number(payment.monto || 0).toFixed(2)}</td>
                <td class="text-end pe-4 text-nowrap">
                    <button type="button" class="btn btn-sm btn-success me-1" data-review-payment="${Number(payment.id)}" data-decision="Aprobado">
                        <i class="bi bi-check-lg me-1"></i>Aprobar
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger" data-review-payment="${Number(payment.id)}" data-decision="Rechazado">
                        <i class="bi bi-x-lg me-1"></i>Rechazar
                    </button>
                </td>
            </tr>
        `).join('');
    } catch (error) {
        pendingPaymentsBody.innerHTML = `<tr><td colspan="7" class="text-center py-5 text-danger">${escapePaymentHtml(error.message || 'Error al cargar reportes.')}</td></tr>`;
        Swal.fire({ icon: 'error', title: 'No se pudieron cargar los pagos', text: error.message || 'Ocurrió un error inesperado.' });
    }
}

async function handlePaymentReviewClick(event) {
    const button = event.target.closest('[data-review-payment]');
    if (!button) return;

    const paymentId = Number(button.dataset.reviewPayment);
    const decision = button.dataset.decision;
    let motivoRechazo = '';

    if (decision === 'Aprobado') {
        const confirmation = await Swal.fire({
            icon: 'question',
            title: '¿Aprobar este pago?',
            text: 'El monto se sumará al total pagado del pedido.',
            showCancelButton: true,
            confirmButtonText: 'Aprobar pago',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#198754',
        });
        if (!confirmation.isConfirmed) return;
    } else {
        const result = await Swal.fire({
            icon: 'warning',
            title: 'Rechazar reporte',
            input: 'textarea',
            inputLabel: 'Motivo del rechazo',
            inputPlaceholder: 'Indica al cliente por qué no se aprobó...',
            inputAttributes: { maxlength: 255 },
            showCancelButton: true,
            confirmButtonText: 'Rechazar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#dc3545',
            inputValidator: value => value.trim() ? undefined : 'El motivo del rechazo es obligatorio.',
        });
        if (!result.isConfirmed) return;
        motivoRechazo = result.value.trim();
    }

    button.disabled = true;
    try {
        const response = await fetch(`${PAYMENTS_API_URL}?action=admin_pago_revisar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ pago_id: paymentId, decision, motivo_rechazo: motivoRechazo }),
        });
        const data = await response.json();
        if (!response.ok || !data.success) {
            throw new Error(data.message || 'No se pudo revisar el reporte.');
        }

        await Swal.fire({
            icon: 'success',
            title: decision === 'Aprobado' ? 'Pago aprobado' : 'Reporte rechazado',
            text: data.message,
            timer: 1800,
            showConfirmButton: false,
        });
        await loadPendingPayments();
    } catch (error) {
        button.disabled = false;
        Swal.fire({ icon: 'error', title: 'No se pudo revisar el pago', text: error.message || 'Ocurrió un error inesperado.' });
    }
}

function formatPaymentDate(value) {
    if (!value) return '--';
    const date = new Date(String(value).replace(' ', 'T'));
    return Number.isNaN(date.getTime()) ? escapePaymentHtml(value) : date.toLocaleString('es-VE');
}

function escapePaymentHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    })[char]);
}
