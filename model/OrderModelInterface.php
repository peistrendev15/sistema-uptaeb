<?php
/**
 * Interfaz para el Modelo de Pedidos.
 * Principio ISP y DIP (SOLID): Define el contrato para registrar y consultar pedidos.
 */
interface OrderModelInterface {
    public function createOrder(int $clientId, array $orderData, array $items): array;
    public function getOrdersByClientId(int $clientId): array;
    public function getOrderDetail(int $orderId, int $clientId): ?array;
    public function countOrdersByClientId(int $clientId): int;
    public function getGlobalStats(): array;
}
