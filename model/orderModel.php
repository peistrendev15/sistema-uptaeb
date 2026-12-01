<?php
require_once __DIR__ . '/OrderModelInterface.php';

/**
 * Modelo de Pedidos con transacciones PDO en MySQL.
 * Principio SRP: Encapsula la persistencia y consulta de 'pedidos' y 'pedido_items'.
 * Principio DIP: Recibe la conexión PDO por constructor.
 */
class OrderModel implements OrderModelInterface {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /**
     * Registra un pedido completo en una transacción atómica, valida y descuenta stock,
     * y calcula precios desde BD para garantizar integridad.
     */
    public function createOrder(int $clientId, array $orderData, array $items): array {
        if (empty($items)) {
            throw new InvalidArgumentException('El carrito está vacío.');
        }

        $this->db->beginTransaction();
        try {
            $selectProduct = $this->db->prepare(
                "SELECT p.id_producto, COALESCE(NULLIF(p.marca, ''), c.nombre) AS marca, p.nombre, p.precio_venta, p.stock
                 FROM productos p
                 INNER JOIN categorias c ON p.id_categoria = c.id_categoria
                 WHERE p.id_producto = :id AND p.estado = 1
                 FOR UPDATE"
            );

            $normalizedItems = [];
            $total = 0.0;

            foreach ($items as $item) {
                $productId = (int)($item['id'] ?? 0);
                $qty = (int)($item['qty'] ?? 0);

                if ($productId <= 0 || $qty <= 0) {
                    throw new InvalidArgumentException('Producto o cantidad inválida en el carrito.');
                }

                $selectProduct->execute([':id' => $productId]);
                $product = $selectProduct->fetch();

                if (!$product) {
                    throw new RuntimeException('Uno de los productos seleccionados ya no está disponible.');
                }

                if ((int)$product['stock'] < $qty) {
                    throw new RuntimeException(
                        'Stock insuficiente para "' . $product['nombre'] . '" (disponible: ' . $product['stock'] . ').'
                    );
                }

                $unitPrice = (float)$product['precio_venta'];
                $subtotal = round($unitPrice * $qty, 2);
                $total = round($total + $subtotal, 2);

                $normalizedItems[] = [
                    'producto_id'     => (int)$product['id_producto'],
                    'marca'           => $product['marca'],
                    'producto_nombre' => $product['nombre'],
                    'cantidad'        => $qty,
                    'precio_unitario' => $unitPrice,
                    'subtotal'        => $subtotal,
                ];
            }

            $codigo = 'PF-' . date('ymd') . '-' . random_int(1000, 9999);

            $insertOrder = $this->db->prepare(
                "INSERT INTO pedidos (codigo, cliente_id, cliente_nombre, telefono, zona, metodo_pago, direccion, notas, total, estado)
                 VALUES (:codigo, :cliente_id, :cliente_nombre, :telefono, :zona, :metodo_pago, :direccion, :notas, :total, 'Pendiente')"
            );
            $insertOrder->execute([
                ':codigo'         => $codigo,
                ':cliente_id'     => $clientId,
                ':cliente_nombre' => $orderData['cliente_nombre'],
                ':telefono'       => $orderData['telefono'],
                ':zona'           => $orderData['zona'],
                ':metodo_pago'    => $orderData['metodo_pago'],
                ':direccion'      => $orderData['direccion'] ?: null,
                ':notas'          => $orderData['notas'] ?: null,
                ':total'          => $total,
            ]);

            $orderId = (int)$this->db->lastInsertId();

            $insertItem = $this->db->prepare(
                "INSERT INTO pedido_items (pedido_id, producto_id, marca, producto_nombre, cantidad, precio_unitario, subtotal)
                 VALUES (:pedido_id, :producto_id, :marca, :producto_nombre, :cantidad, :precio_unitario, :subtotal)"
            );
            $updateStock = $this->db->prepare(
                "UPDATE productos SET stock = stock - :qty WHERE id_producto = :id"
            );

            foreach ($normalizedItems as $line) {
                $insertItem->execute([
                    ':pedido_id'       => $orderId,
                    ':producto_id'     => $line['producto_id'],
                    ':marca'           => $line['marca'],
                    ':producto_nombre' => $line['producto_nombre'],
                    ':cantidad'        => $line['cantidad'],
                    ':precio_unitario' => $line['precio_unitario'],
                    ':subtotal'        => $line['subtotal'],
                ]);

                $updateStock->execute([
                    ':qty' => $line['cantidad'],
                    ':id'  => $line['producto_id'],
                ]);
            }

            $this->db->commit();

            return [
                'id'     => $orderId,
                'codigo' => $codigo,
                'total'  => $total,
                'estado' => 'Pendiente',
                'items'  => $normalizedItems,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** Lista los pedidos de un cliente con resumen de ítems */
    public function getOrdersByClientId(int $clientId): array {
        $sql = "SELECT p.id, p.codigo, p.cliente_nombre, p.telefono, p.zona, p.metodo_pago,
                       p.direccion, p.total, p.estado, p.created_at,
                       COALESCE(SUM(pi.cantidad), 0) AS total_items,
                       GROUP_CONCAT(CONCAT(pi.cantidad, 'x ', pi.producto_nombre) SEPARATOR ', ') AS resumen
                FROM pedidos p
                LEFT JOIN pedido_items pi ON pi.pedido_id = p.id
                WHERE p.cliente_id = :cliente_id
                GROUP BY p.id
                ORDER BY p.id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':cliente_id' => $clientId]);
        return $stmt->fetchAll();
    }

    /** Obtiene un pedido y sus líneas validando pertenencia al cliente */
    public function getOrderDetail(int $orderId, int $clientId): ?array {
        $sql = "SELECT id, codigo, cliente_id, cliente_nombre, telefono, zona, metodo_pago, direccion, notas, total, estado, created_at
                FROM pedidos
                WHERE id = :id AND cliente_id = :cliente_id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $orderId, ':cliente_id' => $clientId]);
        $order = $stmt->fetch();

        if (!$order) {
            return null;
        }

        $itemsStmt = $this->db->prepare(
            "SELECT id, producto_id, marca, producto_nombre, cantidad, precio_unitario, subtotal
             FROM pedido_items
             WHERE pedido_id = :pedido_id
             ORDER BY id ASC"
        );
        $itemsStmt->execute([':pedido_id' => $orderId]);
        $order['items'] = $itemsStmt->fetchAll();

        return $order;
    }

    /** Cuenta los pedidos realizados por un cliente */
    public function countOrdersByClientId(int $clientId): int {
        $sql = "SELECT COUNT(*) AS total FROM pedidos WHERE cliente_id = :cliente_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':cliente_id' => $clientId]);
        $row = $stmt->fetch();
        return (int)($row['total'] ?? 0);
    }

    /** Métricas globales para el panel administrativo (Inicio) */
    public function getGlobalStats(): array {
        $sql = "SELECT
                    COUNT(*) AS total_pedidos,
                    COALESCE(SUM(CASE WHEN estado != 'Cancelado' THEN total ELSE 0 END), 0) AS ingresos_totales,
                    COALESCE(SUM(CASE WHEN estado != 'Cancelado'
                        AND MONTH(created_at) = MONTH(CURRENT_DATE())
                        AND YEAR(created_at) = YEAR(CURRENT_DATE()) THEN total ELSE 0 END), 0) AS ingresos_mes
                FROM pedidos";
        $row = $this->db->query($sql)->fetch();

        return [
            'total_pedidos'    => (int)($row['total_pedidos'] ?? 0),
            'ingresos_mes'     => (float)($row['ingresos_mes'] ?? 0),
            'ingresos_totales' => (float)($row['ingresos_totales'] ?? 0),
        ];
    }
}
