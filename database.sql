-- Creación de la base de datos unificada PRIME FITNESS
CREATE DATABASE IF NOT EXISTS `sistema_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `sistema_db`;

-- 1. Tabla de Administradores / Usuarios del sistema
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(120) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabla de Clientes
CREATE TABLE IF NOT EXISTS `clientes` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(120) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Administrador de prueba inicial (Clave: 123456)
INSERT INTO `users` (`name`, `email`, `password`) VALUES
('Administrador', 'admin@correo.com', '$2y$10$ItZcZHqPaKsesV5jYe05suXXZnf/IsJ9Z4WJdKSjC0WTooytLpn12')
ON DUPLICATE KEY UPDATE `id`=`id`;

-- Cliente de prueba inicial (Clave: 123456)
INSERT INTO `clientes` (`name`, `email`, `password`) VALUES
('Cliente Demo', 'cliente@correo.com', '$2y$10$ItZcZHqPaKsesV5jYe05suXXZnf/IsJ9Z4WJdKSjC0WTooytLpn12')
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 3. Tabla de Categorías de Productos
CREATE TABLE IF NOT EXISTS `categorias` (
    `id_categoria` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(100) NOT NULL,
    `descripcion` VARCHAR(255) DEFAULT NULL,
    `estado` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id_categoria`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categorias` (`id_categoria`, `nombre`, `descripcion`, `estado`) VALUES
(1, 'Suplementos', 'Proteínas, creatinas, pre-entrenos y vitaminas', 1),
(2, 'Ropa Deportiva', 'Franela, short, leggins, sudaderas y calzado', 1),
(3, 'Materiales de Entrenamiento', 'Mancuernas, bandas, discos, guantes y accesorios', 1)
ON DUPLICATE KEY UPDATE `nombre` = VALUES(`nombre`), `descripcion` = VALUES(`descripcion`), `estado` = VALUES(`estado`);

-- 4. Tabla Unificada de Productos (Admin Productos + Tienda Clientes)
CREATE TABLE IF NOT EXISTS `productos` (
    `id_producto` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_categoria` INT UNSIGNED NOT NULL,
    `codigo` VARCHAR(50) NOT NULL,
    `marca` VARCHAR(100) DEFAULT NULL,
    `nombre` VARCHAR(150) NOT NULL,
    `presentacion` VARCHAR(100) DEFAULT NULL,
    `sabor` VARCHAR(100) DEFAULT NULL,
    `talla` VARCHAR(50) DEFAULT NULL,
    `color` VARCHAR(50) DEFAULT NULL,
    `precio_compra` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `precio_venta` DECIMAL(10,2) NOT NULL,
    `stock` INT NOT NULL DEFAULT 0,
    `stock_minimo` INT NOT NULL DEFAULT 5,
    `imagen` VARCHAR(255) DEFAULT NULL,
    `descripcion` TEXT DEFAULT NULL,
    `estado` TINYINT(1) NOT NULL DEFAULT 1,
    `creado_en` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_producto`),
    UNIQUE KEY `codigo` (`codigo`),
    KEY `fk_productos_categoria` (`id_categoria`),
    CONSTRAINT `fk_productos_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id_categoria`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `productos` (`id_producto`, `id_categoria`, `codigo`, `marca`, `nombre`, `presentacion`, `sabor`, `talla`, `color`, `precio_compra`, `precio_venta`, `stock`, `stock_minimo`, `imagen`, `descripcion`, `estado`) VALUES
(1, 1, 'PR-001', 'Optimum Max', 'Whey Protein', '5 lb', 'Limón', NULL, NULL, 20.00, 60.00, 7, 5, NULL, 'Proteína concentrada de suero de rápida absorción para recuperación muscular.', 1),
(2, 1, 'PR-002', 'Prime Labs', 'Creatina Monohidratada Micronizada', '300 g', 'Sin sabor', NULL, NULL, 14.00, 28.00, 20, 5, NULL, 'Pureza 100% para fuerza, potencia y rendimiento diario.', 1),
(3, 1, 'PR-003', 'C4 Energy', 'Pre-Entreno Explosive Energy', '30 servicios', 'Fruit Punch', NULL, NULL, 18.00, 34.00, 9, 5, NULL, 'Fórmula energética con beta-alanina y cafeína para entrenamientos intensos.', 1),
(4, 2, 'PR-004', 'Prime Wear', 'Franela Dry-Fit Compresión Pro', 'Unidad', NULL, 'M / L', 'Negro', 11.00, 24.00, 15, 5, NULL, 'Tela transpirable de secado rápido con corte atlético ergonómico.', 1),
(5, 2, 'PR-005', 'Prime Wear', 'Short Training Pro', 'Unidad', NULL, 'S / M / L', 'Gris', 10.00, 22.00, 12, 4, NULL, 'Short deportivo ligero con bolsillos con cierre y ajuste elástico.', 1),
(6, 3, 'PR-006', 'Prime Gear', 'Straps de Levantamiento Pro', 'Par', NULL, 'Única', 'Negro', 7.00, 16.00, 18, 5, NULL, 'Correas de algodón reforzado con soporte de neopreno para peso muerto.', 1),
(7, 3, 'PR-007', 'Prime Gear', 'Shaker Térmico Acero Inoxidable', '700 ml', NULL, 'Única', 'Mate', 9.00, 18.50, 12, 4, NULL, 'Vaso mezclador antiderrame con rejilla silenciosa y tapa hermética.', 1),
(8, 3, 'PR-008', 'Prime Gear', 'Cinturón Lumbar Deportivo Neopreno', '6 pulgadas', NULL, 'M / L', 'Negro', 16.00, 32.00, 7, 3, NULL, 'Soporte ergonómico para sentadillas y levantamientos pesados.', 1)
ON DUPLICATE KEY UPDATE `id_producto`=`id_producto`;

-- 5. Tabla de Pedidos realizados por Clientes o Registrados por Admin
CREATE TABLE IF NOT EXISTS `pedidos` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `codigo` VARCHAR(30) NOT NULL UNIQUE,
    `cliente_id` INT NOT NULL,
    `cliente_nombre` VARCHAR(120) NOT NULL,
    `telefono` VARCHAR(30) NOT NULL,
    `zona` VARCHAR(80) NOT NULL,
    `metodo_pago` VARCHAR(60) NOT NULL,
    `direccion` VARCHAR(255) DEFAULT NULL,
    `notas` VARCHAR(255) DEFAULT NULL,
    `total` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `monto_pagado` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `saldo_pendiente` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `estado_pago` ENUM('Pendiente', 'Abonado', 'Saldada') NOT NULL DEFAULT 'Pendiente',
    `estado` ENUM('Pendiente', 'Confirmado', 'En Camino', 'Entregado', 'Cancelado') NOT NULL DEFAULT 'Pendiente',
    `fecha_despacho` DATETIME NULL DEFAULT NULL,
    `fecha_entrega` DATETIME NULL DEFAULT NULL,
    `nota_despacho` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_pedidos_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabla de Detalle de Productos por Pedido (vinculada a productos.id_producto)
CREATE TABLE IF NOT EXISTS `pedido_items` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `pedido_id` INT NOT NULL,
    `producto_id` INT UNSIGNED NOT NULL,
    `marca` VARCHAR(100) NOT NULL,
    `producto_nombre` VARCHAR(150) NOT NULL,
    `cantidad` INT NOT NULL,
    `precio_unitario` DECIMAL(10, 2) NOT NULL,
    `subtotal` DECIMAL(10, 2) NOT NULL,
    PRIMARY KEY (`id`),
    CONSTRAINT `fk_items_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_items_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos`(`id_producto`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabla de Pagos / Abonos (Reportados por Cliente o Registrados por Admin)
CREATE TABLE IF NOT EXISTS `pagos` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `pedido_id` INT NOT NULL,
    `cliente_id` INT NOT NULL,
    `monto` DECIMAL(10, 2) NOT NULL,
    `metodo_pago` VARCHAR(60) NOT NULL,
    `referencia` VARCHAR(100) DEFAULT NULL,
    `observacion` VARCHAR(255) DEFAULT NULL,
    `origen` ENUM('Cliente', 'Admin') NOT NULL DEFAULT 'Admin',
    `estado` ENUM('Pendiente', 'Aprobado', 'Rechazado') NOT NULL DEFAULT 'Aprobado',
    `registrado_por` VARCHAR(100) DEFAULT NULL,
    `revisado_por` VARCHAR(100) DEFAULT NULL,
    `fecha_revision` DATETIME NULL DEFAULT NULL,
    `motivo_rechazo` VARCHAR(255) DEFAULT NULL,
    `fecha_pago` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pagos_pedido` (`pedido_id`),
    KEY `idx_pagos_cliente` (`cliente_id`),
    KEY `idx_pagos_estado` (`estado`),
    CONSTRAINT `fk_pagos_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pagos_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
