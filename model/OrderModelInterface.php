<?php
/**
 * Interfaz para el Modelo de Pedidos y Pagos.
 * Principio ISP y DIP (SOLID): Define el contrato para registrar, revisar, despachar, cobrar y consultar pedidos.
 */
interface OrderModelInterface {
    public function createOrder(int $clientId, array $orderData, array $items): array;
    public function getOrdersByClientId(int $clientId): array;
    public function getOrderDetail(int $orderId, int $clientId): ?array;
    public function reportClientPayment(int $orderId, int $clientId, float $monto, string $metodoPago, string $referencia = '', string $observacion = '', string $registradoPor = 'Cliente'): array;
    public function getAllOrders(?string $estado = null, ?string $estadoPago = null): array;
    public function getOrderDetailAdmin(int $orderId): ?array;
    public function getPendingClientPayments(): array;
    public function reviewClientPayment(int $paymentId, string $decision, string $reviewedBy, string $motivoRechazo = ''): array;
    public function updateOrderStatus(int $orderId, string $nuevoEstado, ?string $fecha = null, ?string $nota = null): array;
    public function registerPayment(int $orderId, float $monto, string $metodoPago, string $referencia = '', string $observacion = '', string $registradoPor = 'Admin'): array;
    public function getAccountStatement(int $clientId): array;
    public function countOrdersByClientId(int $clientId): int;
    public function getGlobalStats(): array;
}
