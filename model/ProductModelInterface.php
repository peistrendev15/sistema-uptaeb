<?php
/**
 * Interfaz para el Modelo de Productos (Catálogo de Tienda).
 * Principio ISP y DIP (SOLID): Define las operaciones de lectura de productos y categorías.
 */
interface ProductModelInterface {
    public function getActiveProducts(): array;
    public function getActiveCategories(): array;
    public function getProductById(int $id): ?array;
}
