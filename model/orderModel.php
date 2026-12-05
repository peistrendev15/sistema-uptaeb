<?php
require_once __DIR__ . '/OrderModelInterface.php';

/**
 * Modelo de Pedidos y Pagos con transacciones PDO en MySQL.
 * Principio SRP: Encapsula la persistencia y consulta de 'pedidos', 'pedido_items' y 'pagos'.
 * Principio DIP: Recibe la conexión PDO por constructor.
 */
class OrderModel implements OrderModelInterface {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    /**
     * Registra un pedido completo en una transacción atómica, valida y descuenta stock,
     * y calcula precios y saldo inicial desde BD para garantizar integridad.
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
                    throw new InvalidArgumentException('Producto o cantidad inválida en el pedido.');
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
            $estadoInicial = !empty($orderData['estado']) && in_array($orderData['estado'], ['Pendiente', 'Confirmado'], true)
                ? $orderData['estado']
                : 'Pendiente';

            $insertOrder = $this->db->prepare(
                "INSERT INTO pedidos (
                    codigo, cliente_id, cliente_nombre, telefono, zona, metodo_pago,
                    direccion, notas, total, monto_pagado, saldo_pendiente, estado_pago, estado
                 ) VALUES (
                    :codigo, :cliente_id, :cliente_nombre, :telefono, :zona, :metodo_pago,
                    :direccion, :notas, :total, 0.00, :saldo_pendiente, 'Pendiente', :estado
                 )"
            );
            $insertOrder->execute([
                ':codigo'          => $codigo,
                ':cliente_id'      => $clientId,
                ':cliente_nombre'  => $orderData['cliente_nombre'],
                ':telefono'        => $orderData['telefono'],
                ':zona'            => $orderData['zona'],
                ':metodo_pago'     => $orderData['metodo_pago'],
                ':direccion'       => $orderData['direccion'] ?: null,
                ':notas'           => $orderData['notas'] ?: null,
                ':total'           => $total,
                ':saldo_pendiente' => $total,
                ':estado'          => $estadoInicial,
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
                'id'              => $orderId,
                'codigo'          => $codigo,
                'total'           => $total,
                'monto_pagado'    => 0.00,
                'saldo_pendiente' => $total,
                'estado_pago'     => 'Pendiente',
                'estado'          => $estadoInicial,
                'items'           => $normalizedItems,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** Lista los pedidos de un cliente con resumen de ítems y estado de pago/despacho */
    public function getOrdersByClientId(int $clientId): array {
        $sql = "SELECT p.id, p.codigo, p.cliente_nombre, p.telefono, p.zona, p.metodo_pago,
                       p.direccion, p.total, p.monto_pagado, p.saldo_pendiente, p.estado_pago,
                       p.estado, p.fecha_despacho, p.fecha_entrega, p.nota_despacho, p.created_at,
                       COALESCE((
                           SELECT SUM(pg.monto)
                           FROM pagos pg
                           WHERE pg.pedido_id = p.id AND pg.estado = 'Pendiente'
                       ), 0) AS monto_pendiente_revision,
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

    /** Obtiene un pedido y sus líneas + pagos validando pertenencia al cliente */
    public function getOrderDetail(int $orderId, int $clientId): ?array {
        $sql = "SELECT id, codigo, cliente_id, cliente_nombre, telefono, zona, metodo_pago,
                       direccion, notas, total, monto_pagado, saldo_pendiente, estado_pago,
                       estado, fecha_despacho, fecha_entrega, nota_despacho, created_at,
                       COALESCE((
                           SELECT SUM(pg.monto)
                           FROM pagos pg
                           WHERE pg.pedido_id = pedidos.id AND pg.estado = 'Pendiente'
                       ), 0) AS monto_pendiente_revision
                FROM pedidos
                WHERE id = :id AND cliente_id = :cliente_id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $orderId, ':cliente_id' => $clientId]);
        $order = $stmt->fetch();

        if (!$order) {
            return null;
        }

        return $this->hydrateOrderRelations($order);
    }

    /** Registra un reporte de pago de cliente sin afectar el saldo hasta su aprobación */
    public function reportClientPayment(
        int $orderId,
        int $clientId,
        float $monto,
        string $metodoPago,
        string $referencia = '',
        string $observacion = '',
        string $registradoPor = 'Cliente'
    ): array {
        $monto = round($monto, 2);
        $metodoPago = trim($metodoPago);
        $referencia = trim($referencia);
        $observacion = trim($observacion);
        $metodosValidos = ['Pago Móvil', 'Zelle', 'Binance Pay', 'Efectivo USD', 'Efectivo Bs'];

        if ($monto <= 0) {
            throw new InvalidArgumentException('El monto del pago debe ser mayor a 0.');
        }
        if (!in_array($metodoPago, $metodosValidos, true)) {
            throw new InvalidArgumentException('Selecciona un método de pago válido.');
        }
        if (strlen($referencia) > 100 || strlen($observacion) > 255) {
            throw new InvalidArgumentException('La referencia o la observación excede el máximo permitido.');
        }

        $this->db->beginTransaction();
        try {
            $orderStmt = $this->db->prepare(
                "SELECT id, codigo, total, saldo_pendiente, estado
                 FROM pedidos
                 WHERE id = :id AND cliente_id = :cliente_id
                 FOR UPDATE"
            );
            $orderStmt->execute([':id' => $orderId, ':cliente_id' => $clientId]);
            $order = $orderStmt->fetch();

            if (!$order) {
                throw new RuntimeException('Pedido no encontrado.');
            }
            if ($order['estado'] === 'Cancelado') {
                throw new RuntimeException('No se pueden reportar pagos para un pedido cancelado.');
            }

            $pendingStmt = $this->db->prepare(
                "SELECT COALESCE(SUM(monto), 0)
                 FROM pagos
                 WHERE pedido_id = :pedido_id AND estado = 'Pendiente'"
            );
            $pendingStmt->execute([':pedido_id' => $orderId]);
            $montoEnRevision = (float)$pendingStmt->fetchColumn();
            $saldoDisponible = round((float)$order['saldo_pendiente'] - $montoEnRevision, 2);

            if ($saldoDisponible <= 0) {
                throw new RuntimeException('No hay saldo disponible para reportar; el pago está en revisión o el pedido ya fue saldado.');
            }
            if ($monto > $saldoDisponible + 0.001) {
                throw new InvalidArgumentException(
                    'El monto supera el saldo disponible para reportar ($' . number_format($saldoDisponible, 2) . ').'
                );
            }

            $insertStmt = $this->db->prepare(
                "INSERT INTO pagos (
                    pedido_id, cliente_id, monto, metodo_pago, referencia, observacion,
                    origen, estado, registrado_por
                 ) VALUES (
                    :pedido_id, :cliente_id, :monto, :metodo_pago, :referencia, :observacion,
                    'Cliente', 'Pendiente', :registrado_por
                 )"
            );
            $insertStmt->execute([
                ':pedido_id'      => $orderId,
                ':cliente_id'     => $clientId,
                ':monto'          => $monto,
                ':metodo_pago'    => $metodoPago,
                ':referencia'     => $referencia !== '' ? $referencia : null,
                ':observacion'    => $observacion !== '' ? $observacion : null,
                ':registrado_por' => trim($registradoPor),
            ]);

            $paymentId = (int)$this->db->lastInsertId();
            $this->db->commit();

            return [
                'id'              => $paymentId,
                'pedido_id'       => $orderId,
                'codigo'          => $order['codigo'],
                'monto'           => $monto,
                'saldo_disponible'=> $saldoDisponible,
                'estado'          => 'Pendiente',
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** Lista todos los pedidos para el panel administrativo (Encargado) */
    public function getAllOrders(?string $estado = null, ?string $estadoPago = null): array {
        $where = [];
        $params = [];

        if (!empty($estado)) {
            $where[] = "p.estado = :estado";
            $params[':estado'] = $estado;
        }

        if (!empty($estadoPago)) {
            $where[] = "p.estado_pago = :estado_pago";
            $params[':estado_pago'] = $estadoPago;
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT p.id, p.codigo, p.cliente_id, p.cliente_nombre, c.email AS cliente_email,
                       p.telefono, p.zona, p.metodo_pago, p.direccion, p.notas,
                       p.total, p.monto_pagado, p.saldo_pendiente, p.estado_pago, p.estado,
                       p.fecha_despacho, p.fecha_entrega, p.nota_despacho, p.created_at,
                       COALESCE(SUM(pi.cantidad), 0) AS total_items,
                       GROUP_CONCAT(CONCAT(pi.cantidad, 'x ', pi.producto_nombre) SEPARATOR ', ') AS resumen
                FROM pedidos p
                LEFT JOIN clientes c ON c.id = p.cliente_id
                LEFT JOIN pedido_items pi ON pi.pedido_id = p.id
                {$whereSql}
                GROUP BY p.id
                ORDER BY p.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Obtiene el detalle completo de un pedido para el Encargado (Admin) */
    public function getOrderDetailAdmin(int $orderId): ?array {
        $sql = "SELECT p.id, p.codigo, p.cliente_id, p.cliente_nombre, c.email AS cliente_email,
                       p.telefono, p.zona, p.metodo_pago, p.direccion, p.notas,
                       p.total, p.monto_pagado, p.saldo_pendiente, p.estado_pago, p.estado,
                       p.fecha_despacho, p.fecha_entrega, p.nota_despacho, p.created_at
                FROM pedidos p
                LEFT JOIN clientes c ON c.id = p.cliente_id
                WHERE p.id = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            return null;
        }

        return $this->hydrateOrderRelations($order);
    }

    /** Lista reportes de pago enviados por clientes que requieren revisión */
    public function getPendingClientPayments(): array {
        $stmt = $this->db->query(
            "SELECT pg.id, pg.pedido_id, pg.cliente_id, pg.monto, pg.metodo_pago,
                    pg.referencia, pg.observacion, pg.registrado_por, pg.fecha_pago,
                    p.codigo AS pedido_codigo, p.total AS pedido_total,
                    p.monto_pagado, p.saldo_pendiente, p.estado AS pedido_estado,
                    c.name AS cliente_nombre, c.email AS cliente_email
             FROM pagos pg
             INNER JOIN pedidos p ON p.id = pg.pedido_id
             INNER JOIN clientes c ON c.id = pg.cliente_id
             WHERE pg.origen = 'Cliente' AND pg.estado = 'Pendiente'
             ORDER BY pg.fecha_pago ASC, pg.id ASC"
        );
        return $stmt->fetchAll();
    }

    /** Aprueba o rechaza un reporte de pago actualizando el saldo solo al aprobar */
    public function reviewClientPayment(
        int $paymentId,
        string $decision,
        string $reviewedBy,
        string $motivoRechazo = ''
    ): array {
        if (!in_array($decision, ['Aprobado', 'Rechazado'], true)) {
            throw new InvalidArgumentException('La decisión de revisión no es válida.');
        }
        if ($decision === 'Rechazado' && trim($motivoRechazo) === '') {
            throw new InvalidArgumentException('Indica el motivo del rechazo.');
        }
        if (strlen($motivoRechazo) > 255) {
            throw new InvalidArgumentException('El motivo del rechazo no puede superar 255 caracteres.');
        }

        $this->db->beginTransaction();
        try {
            $paymentOrderStmt = $this->db->prepare(
                "SELECT pedido_id
                 FROM pagos
                 WHERE id = :id AND origen = 'Cliente'"
            );
            $paymentOrderStmt->execute([':id' => $paymentId]);
            $paymentOrderId = $paymentOrderStmt->fetchColumn();

            if (!$paymentOrderId) {
                throw new RuntimeException('Reporte de pago no encontrado.');
            }

            $orderStmt = $this->db->prepare(
                "SELECT id, codigo, total, monto_pagado, saldo_pendiente, estado, estado_pago
                 FROM pedidos
                 WHERE id = :id
                 FOR UPDATE"
            );
            $orderStmt->execute([':id' => (int)$paymentOrderId]);
            $order = $orderStmt->fetch();

            $paymentStmt = $this->db->prepare(
                "SELECT id, pedido_id, monto, estado
                 FROM pagos
                 WHERE id = :id AND origen = 'Cliente'
                 FOR UPDATE"
            );
            $paymentStmt->execute([':id' => $paymentId]);
            $payment = $paymentStmt->fetch();

            if (!$order || !$payment) {
                throw new RuntimeException('El pedido o el reporte ya no existe.');
            }
            if ($payment['estado'] !== 'Pendiente') {
                throw new RuntimeException('Este reporte ya fue revisado.');
            }

            $monto = round((float)$payment['monto'], 2);
            $nuevoPagado = (float)$order['monto_pagado'];
            $nuevoSaldo = (float)$order['saldo_pendiente'];
            $nuevoEstadoPago = null;

            if ($decision === 'Aprobado') {
                if ($order['estado'] === 'Cancelado') {
                    throw new RuntimeException('No se puede aprobar un pago de un pedido cancelado. Rechaza el reporte.');
                }
                if ($monto > (float)$order['saldo_pendiente'] + 0.001) {
                    throw new RuntimeException('El reporte supera el saldo pendiente actual. No puede aprobarse.');
                }

                $nuevoPagado = round((float)$order['monto_pagado'] + $monto, 2);
                $nuevoSaldo = round((float)$order['total'] - $nuevoPagado, 2);
                if ($nuevoSaldo <= 0.009) {
                    $nuevoSaldo = 0.00;
                    $nuevoPagado = round((float)$order['total'], 2);
                    $nuevoEstadoPago = 'Saldada';
                } else {
                    $nuevoEstadoPago = 'Abonado';
                }

                $updateOrderStmt = $this->db->prepare(
                    "UPDATE pedidos
                     SET monto_pagado = :monto_pagado,
                         saldo_pendiente = :saldo_pendiente,
                         estado_pago = :estado_pago
                     WHERE id = :id"
                );
                $updateOrderStmt->execute([
                    ':monto_pagado'    => $nuevoPagado,
                    ':saldo_pendiente' => $nuevoSaldo,
                    ':estado_pago'     => $nuevoEstadoPago,
                    ':id'              => (int)$order['id'],
                ]);
            }

            $updatePaymentStmt = $this->db->prepare(
                "UPDATE pagos
                 SET estado = :estado,
                     revisado_por = :revisado_por,
                     fecha_revision = CURRENT_TIMESTAMP,
                     motivo_rechazo = :motivo_rechazo
                 WHERE id = :id"
            );
            $updatePaymentStmt->execute([
                ':estado'         => $decision,
                ':revisado_por'   => trim($reviewedBy),
                ':motivo_rechazo' => $decision === 'Rechazado' ? trim($motivoRechazo) : null,
                ':id'             => $paymentId,
            ]);

            $this->db->commit();

            return [
                'id'              => $paymentId,
                'pedido_id'       => (int)$order['id'],
                'pedido_codigo'   => $order['codigo'],
                'monto'           => $monto,
                'estado'          => $decision,
                'monto_pagado'    => $nuevoPagado,
                'saldo_pendiente' => $nuevoSaldo,
                'estado_pago'     => $nuevoEstadoPago ?? $order['estado_pago'] ?? null,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Cambia el estado de un pedido (Confirmar, Despachar -> En Camino, Entregar -> Entregado, Cancelar/Rechazar).
     * Registra fechas de despacho/entrega y restaura stock si se cancela.
     */
    public function updateOrderStatus(int $orderId, string $nuevoEstado, ?string $fecha = null, ?string $nota = null): array {
        $estadosValidos = ['Confirmado', 'En Camino', 'Entregado', 'Cancelado'];
        if (!in_array($nuevoEstado, $estadosValidos, true)) {
            throw new InvalidArgumentException('Estado de pedido no permitido.');
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT id, codigo, estado FROM pedidos WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $orderId]);
            $order = $stmt->fetch();

            if (!$order) {
                throw new RuntimeException('Pedido no encontrado.');
            }

            $actual = $order['estado'];
            if ($actual === 'Cancelado') {
                throw new RuntimeException('El pedido ya se encuentra cancelado.');
            }
            if ($actual === 'Entregado') {
                throw new RuntimeException('El pedido ya fue entregado y no puede modificarse.');
            }

            // Validar transiciones permitidas
            $transiciones = [
                'Pendiente'  => ['Confirmado', 'Cancelado'],
                'Confirmado' => ['En Camino', 'Cancelado'],
                'En Camino'  => ['Entregado', 'Cancelado'],
            ];

            if (!in_array($nuevoEstado, $transiciones[$actual] ?? [], true)) {
                throw new RuntimeException("No se puede pasar de '{$actual}' a '{$nuevoEstado}'.");
            }

            $fechaNormalizada = null;
            if (!empty($fecha)) {
                $ts = strtotime($fecha);
                if ($ts === false) {
                    throw new InvalidArgumentException('La fecha proporcionada no es válida.');
                }
                $fechaNormalizada = date('Y-m-d H:i:s', $ts);
            } else {
                $fechaNormalizada = date('Y-m-d H:i:s');
            }

            if ($nuevoEstado === 'Confirmado') {
                $upd = $this->db->prepare("UPDATE pedidos SET estado = 'Confirmado' WHERE id = :id");
                $upd->execute([':id' => $orderId]);
            } elseif ($nuevoEstado === 'En Camino') {
                $upd = $this->db->prepare(
                    "UPDATE pedidos SET estado = 'En Camino', fecha_despacho = :fecha, nota_despacho = :nota WHERE id = :id"
                );
                $upd->execute([
                    ':fecha' => $fechaNormalizada,
                    ':nota'  => !empty($nota) ? trim($nota) : null,
                    ':id'    => $orderId,
                ]);
            } elseif ($nuevoEstado === 'Entregado') {
                $upd = $this->db->prepare(
                    "UPDATE pedidos SET estado = 'Entregado', fecha_entrega = :fecha WHERE id = :id"
                );
                $upd->execute([
                    ':fecha' => $fechaNormalizada,
                    ':id'    => $orderId,
                ]);
            } elseif ($nuevoEstado === 'Cancelado') {
                // Restaurar stock de los productos del pedido cancelado
                $itemsStmt = $this->db->prepare("SELECT producto_id, cantidad FROM pedido_items WHERE pedido_id = :id");
                $itemsStmt->execute([':id' => $orderId]);
                $items = $itemsStmt->fetchAll();

                $restoreStock = $this->db->prepare(
                    "UPDATE productos SET stock = stock + :qty WHERE id_producto = :prod_id"
                );
                foreach ($items as $item) {
                    $restoreStock->execute([
                        ':qty'     => (int)$item['cantidad'],
                        ':prod_id' => (int)$item['producto_id'],
                    ]);
                }

                $upd = $this->db->prepare(
                    "UPDATE pedidos SET estado = 'Cancelado', nota_despacho = COALESCE(:nota, nota_despacho) WHERE id = :id"
                );
                $upd->execute([
                    ':nota' => !empty($nota) ? trim($nota) : null,
                    ':id'   => $orderId,
                ]);
            }

            $this->db->commit();

            return [
                'id'     => $orderId,
                'codigo' => $order['codigo'],
                'estado' => $nuevoEstado,
                'fecha'  => $fechaNormalizada,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Registra un pago/abono recibido sobre un pedido, actualiza monto_pagado,
     * recalcula saldo_pendiente y cambia estado_pago a 'Abonado' o 'Saldada'.
     */
    public function registerPayment(
        int $orderId,
        float $monto,
        string $metodoPago,
        string $referencia = '',
        string $observacion = '',
        string $registradoPor = 'Admin'
    ): array {
        $monto = round($monto, 2);
        if ($monto <= 0) {
            throw new InvalidArgumentException('El monto del pago debe ser mayor a 0.');
        }
        if (empty(trim($metodoPago))) {
            throw new InvalidArgumentException('El método de pago es obligatorio.');
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT id, codigo, cliente_id, total, monto_pagado, saldo_pendiente, estado_pago, estado
                 FROM pedidos WHERE id = :id FOR UPDATE"
            );
            $stmt->execute([':id' => $orderId]);
            $order = $stmt->fetch();

            if (!$order) {
                throw new RuntimeException('Pedido no encontrado.');
            }
            if ($order['estado'] === 'Cancelado') {
                throw new RuntimeException('No se pueden registrar pagos en un pedido cancelado.');
            }

            $saldoActual = round((float)$order['saldo_pendiente'], 2);
            if ($saldoActual <= 0) {
                throw new RuntimeException('Este pedido ya se encuentra completamente saldado.');
            }
            if ($monto > $saldoActual + 0.001) {
                throw new InvalidArgumentException(
                    'El monto ($' . number_format($monto, 2) . ') supera el saldo pendiente ($' . number_format($saldoActual, 2) . ').'
                );
            }

            $insertPago = $this->db->prepare(
                "INSERT INTO pagos (
                    pedido_id, cliente_id, monto, metodo_pago, referencia, observacion,
                    origen, estado, registrado_por, revisado_por, fecha_revision
                 ) VALUES (
                    :pedido_id, :cliente_id, :monto, :metodo_pago, :referencia, :observacion,
                    'Admin', 'Aprobado', :registrado_por, :revisado_por, CURRENT_TIMESTAMP
                 )"
            );
            $insertPago->execute([
                ':pedido_id'      => $orderId,
                ':cliente_id'     => (int)$order['cliente_id'],
                ':monto'          => $monto,
                ':metodo_pago'    => trim($metodoPago),
                ':referencia'     => !empty(trim($referencia)) ? trim($referencia) : null,
                ':observacion'    => !empty(trim($observacion)) ? trim($observacion) : null,
                ':registrado_por' => trim($registradoPor),
                ':revisado_por'   => trim($registradoPor),
            ]);

            $nuevoPagado = round((float)$order['monto_pagado'] + $monto, 2);
            $nuevoSaldo = round((float)$order['total'] - $nuevoPagado, 2);
            if ($nuevoSaldo <= 0.009) {
                $nuevoSaldo = 0.00;
                $nuevoPagado = round((float)$order['total'], 2);
                $nuevoEstadoPago = 'Saldada';
            } else {
                $nuevoEstadoPago = 'Abonado';
            }

            $upd = $this->db->prepare(
                "UPDATE pedidos
                 SET monto_pagado = :monto_pagado, saldo_pendiente = :saldo_pendiente, estado_pago = :estado_pago
                 WHERE id = :id"
            );
            $upd->execute([
                ':monto_pagado'    => $nuevoPagado,
                ':saldo_pendiente' => $nuevoSaldo,
                ':estado_pago'     => $nuevoEstadoPago,
                ':id'              => $orderId,
            ]);

            $this->db->commit();

            return [
                'pedido_id'       => $orderId,
                'codigo'          => $order['codigo'],
                'monto_abonado'   => $monto,
                'monto_pagado'    => $nuevoPagado,
                'saldo_pendiente' => $nuevoSaldo,
                'estado_pago'     => $nuevoEstadoPago,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** Consulta completa del Estado de Cuenta de un cliente (Pedidos + Saldos + Pagos) */
    public function getAccountStatement(int $clientId): array {
        $pedidos = $this->getOrdersByClientId($clientId);

        $totalFacturado = 0.0;
        $totalPagado = 0.0;
        $saldoPendiente = 0.0;
        $saldados = 0;
        $pendientesPago = 0;

        foreach ($pedidos as $ped) {
            if ($ped['estado'] === 'Cancelado') {
                continue;
            }
            $totalFacturado = round($totalFacturado + (float)$ped['total'], 2);
            $totalPagado = round($totalPagado + (float)$ped['monto_pagado'], 2);
            $saldoPendiente = round($saldoPendiente + (float)$ped['saldo_pendiente'], 2);
            if ($ped['estado_pago'] === 'Saldada') {
                $saldados++;
            } else {
                $pendientesPago++;
            }
        }

        $pagosStmt = $this->db->prepare(
            "SELECT pg.id, pg.pedido_id, p.codigo AS pedido_codigo, pg.monto, pg.metodo_pago,
                    pg.referencia, pg.observacion, pg.registrado_por, pg.fecha_pago,
                    pg.origen, pg.estado, pg.revisado_por, pg.fecha_revision, pg.motivo_rechazo
             FROM pagos pg
             INNER JOIN pedidos p ON p.id = pg.pedido_id
             WHERE pg.cliente_id = :cliente_id
             ORDER BY pg.id DESC"
        );
        $pagosStmt->execute([':cliente_id' => $clientId]);
        $pagos = $pagosStmt->fetchAll();

        return [
            'resumen' => [
                'total_pedidos'          => count($pedidos),
                'total_facturado'        => $totalFacturado,
                'total_pagado'           => $totalPagado,
                'saldo_pendiente'        => $saldoPendiente,
                'pedidos_saldados'       => $saldados,
                'pedidos_pendientes_pago'=> $pendientesPago,
            ],
            'pedidos' => $pedidos,
            'pagos'   => $pagos,
        ];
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
        $ordersSql = "SELECT
                        COUNT(*) AS total_pedidos,
                        SUM(CASE WHEN estado = 'Pendiente' THEN 1 ELSE 0 END) AS pedidos_pendientes,
                        COALESCE(SUM(CASE WHEN estado != 'Cancelado' THEN saldo_pendiente ELSE 0 END), 0) AS saldo_por_cobrar
                      FROM pedidos";
        $ordersRow = $this->db->query($ordersSql)->fetch();

        $pagosSql = "SELECT
                        COALESCE(SUM(CASE WHEN estado = 'Aprobado' THEN monto ELSE 0 END), 0) AS ingresos_totales,
                        COALESCE(SUM(CASE WHEN MONTH(fecha_pago) = MONTH(CURRENT_DATE())
                            AND YEAR(fecha_pago) = YEAR(CURRENT_DATE()) AND estado = 'Aprobado'
                            THEN monto ELSE 0 END), 0) AS ingresos_mes
                     FROM pagos";
        $pagosRow = $this->db->query($pagosSql)->fetch();

        return [
            'total_pedidos'      => (int)($ordersRow['total_pedidos'] ?? 0),
            'pedidos_pendientes' => (int)($ordersRow['pedidos_pendientes'] ?? 0),
            'saldo_por_cobrar'   => (float)($ordersRow['saldo_por_cobrar'] ?? 0),
            'ingresos_mes'       => (float)($pagosRow['ingresos_mes'] ?? 0),
            'ingresos_totales'   => (float)($pagosRow['ingresos_totales'] ?? 0),
        ];
    }

    /** Adjunta ítems y pagos a un registro de pedido */
    private function hydrateOrderRelations(array $order): array {
        $orderId = (int)$order['id'];

        $itemsStmt = $this->db->prepare(
            "SELECT id, producto_id, marca, producto_nombre, cantidad, precio_unitario, subtotal
             FROM pedido_items
             WHERE pedido_id = :pedido_id
             ORDER BY id ASC"
        );
        $itemsStmt->execute([':pedido_id' => $orderId]);
        $order['items'] = $itemsStmt->fetchAll();

        $pagosStmt = $this->db->prepare(
            "SELECT id, monto, metodo_pago, referencia, observacion, registrado_por, fecha_pago,
                    origen, estado, revisado_por, fecha_revision, motivo_rechazo
             FROM pagos
             WHERE pedido_id = :pedido_id
             ORDER BY id DESC"
        );
        $pagosStmt->execute([':pedido_id' => $orderId]);
        $order['pagos'] = $pagosStmt->fetchAll();

        return $order;
    }
}
