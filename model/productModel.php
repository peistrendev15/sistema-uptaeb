<?php
require_once __DIR__ . '/ProductModelInterface.php';

/**
 * Modelo de Productos con consultas PDO a MySQL.
 * Principio SRP: Se encarga exclusivamente del acceso a datos de la tabla 'productos'.
 * Principio DIP: Recibe la conexión PDO por inyección de dependencias en el constructor.
 */
class ProductModel implements ProductModelInterface {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /** Obtener todos los productos activos ordenados por destacado e id */
    public function getActiveProducts(): array {
        $sql = "SELECT id, marca, nombre, descripcion, categoria, precio, precio_anterior, stock, icono, tag, destacado
                FROM productos
                WHERE activo = 1
                ORDER BY destacado DESC, id ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /** Obtener un producto activo por ID */
    public function getProductById(int $id): ?array {
        $sql = "SELECT id, marca, nombre, descripcion, categoria, precio, precio_anterior, stock, icono, tag, destacado
                FROM productos
                WHERE id = :id AND activo = 1
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
