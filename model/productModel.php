<?php
require_once __DIR__ . '/ProductModelInterface.php';

/**
 * Modelo de Productos con consultas PDO a MySQL para el catálogo del cliente.
 * Consume las tablas unificadas 'productos' y 'categorias'.
 */
class ProductModel implements ProductModelInterface {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /** Obtener todos los productos activos junto con su categoría */
    public function getActiveProducts(): array {
        $sql = "SELECT
                    p.id_producto AS id,
                    p.id_producto,
                    p.id_categoria,
                    c.nombre AS categoria_nombre,
                    p.codigo,
                    COALESCE(NULLIF(p.marca, ''), c.nombre) AS marca,
                    p.nombre,
                    p.presentacion,
                    p.sabor,
                    p.talla,
                    p.color,
                    p.precio_venta AS precio,
                    p.precio_venta,
                    p.stock,
                    p.stock_minimo,
                    p.imagen,
                    COALESCE(p.descripcion, '') AS descripcion
                FROM productos p
                INNER JOIN categorias c ON p.id_categoria = c.id_categoria
                WHERE p.estado = 1 AND c.estado = 1
                ORDER BY p.id_producto DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /** Obtener todas las categorías activas */
    public function getActiveCategories(): array {
        $sql = "SELECT id_categoria, nombre, descripcion
                FROM categorias
                WHERE estado = 1
                ORDER BY id_categoria ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /** Obtener un producto activo por ID */
    public function getProductById(int $id): ?array {
        $sql = "SELECT
                    p.id_producto AS id,
                    p.id_producto,
                    p.id_categoria,
                    c.nombre AS categoria_nombre,
                    p.codigo,
                    COALESCE(NULLIF(p.marca, ''), c.nombre) AS marca,
                    p.nombre,
                    p.presentacion,
                    p.sabor,
                    p.talla,
                    p.color,
                    p.precio_venta AS precio,
                    p.precio_venta,
                    p.stock,
                    p.stock_minimo,
                    p.imagen,
                    COALESCE(p.descripcion, '') AS descripcion
                FROM productos p
                INNER JOIN categorias c ON p.id_categoria = c.id_categoria
                WHERE p.id_producto = :id AND p.estado = 1
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
