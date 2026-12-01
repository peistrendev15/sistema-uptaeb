-- Creación de la base de datos (si no existe)
CREATE DATABASE IF NOT EXISTS `sistema_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `sistema_db`;

-- 1. Tabla de Administradores / Usuarios del sistema
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(120) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabla de Clientes
CREATE TABLE IF NOT EXISTS `clientes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(120) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Administrador de prueba inicial (Clave: 123456)
INSERT INTO `users` (`name`, `email`, `password`) VALUES
('Administrador', 'admin@correo.com', '$2y$10$ItZcZHqPaKsesV5jYe05suXXZnf/IsJ9Z4WJdKSjC0WTooytLpn12')
ON DUPLICATE KEY UPDATE `id`=`id`;

-- Cliente de prueba inicial (Clave: 123456)
INSERT INTO `clientes` (`name`, `email`, `password`) VALUES
('Cliente Demo', 'cliente@correo.com', '$2y$10$ItZcZHqPaKsesV5jYe05suXXZnf/IsJ9Z4WJdKSjC0WTooytLpn12')
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 3. Tabla de Productos (Catálogo de Tienda PRIME FITNESS)
CREATE TABLE IF NOT EXISTS `productos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `marca` VARCHAR(80) NOT NULL,
    `nombre` VARCHAR(150) NOT NULL,
    `descripcion` VARCHAR(255) NOT NULL,
    `categoria` ENUM('suplementos', 'accesorios', 'ropa', 'planes') NOT NULL DEFAULT 'suplementos',
    `precio` DECIMAL(10, 2) NOT NULL,
    `precio_anterior` DECIMAL(10, 2) DEFAULT NULL,
    `stock` INT NOT NULL DEFAULT 0,
    `icono` VARCHAR(60) NOT NULL DEFAULT 'bi-bag-heart-fill',
    `tag` VARCHAR(40) DEFAULT NULL,
    `destacado` TINYINT(1) NOT NULL DEFAULT 0,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabla de Pedidos realizados por Clientes
CREATE TABLE IF NOT EXISTS `pedidos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `codigo` VARCHAR(30) NOT NULL UNIQUE,
    `cliente_id` INT NOT NULL,
    `cliente_nombre` VARCHAR(120) NOT NULL,
    `telefono` VARCHAR(30) NOT NULL,
    `zona` VARCHAR(80) NOT NULL,
    `metodo_pago` VARCHAR(60) NOT NULL,
    `direccion` VARCHAR(255) DEFAULT NULL,
    `notas` VARCHAR(255) DEFAULT NULL,
    `total` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `estado` ENUM('Pendiente', 'Confirmado', 'En Camino', 'Entregado', 'Cancelado') NOT NULL DEFAULT 'Pendiente',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pedidos_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabla de Detalle de Productos por Pedido
CREATE TABLE IF NOT EXISTS `pedido_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `pedido_id` INT NOT NULL,
    `producto_id` INT NOT NULL,
    `marca` VARCHAR(80) NOT NULL,
    `producto_nombre` VARCHAR(150) NOT NULL,
    `cantidad` INT NOT NULL,
    `precio_unitario` DECIMAL(10, 2) NOT NULL,
    `subtotal` DECIMAL(10, 2) NOT NULL,
    CONSTRAINT `fk_items_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_items_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Productos iniciales de ejemplo para PRIME FITNESS
INSERT INTO `productos` (`id`, `marca`, `nombre`, `descripcion`, `categoria`, `precio`, `precio_anterior`, `stock`, `icono`, `tag`, `destacado`, `activo`) VALUES
(1, 'Optimum Nutrition', 'Gold Standard 100% Whey Protein (2 lb)', 'Proteína aislada de suero de rápida absorción, sabor Double Rich Chocolate.', 'suplementos', 48.00, 55.00, 14, 'bi-cup-straw', 'Más vendido', 1, 1),
(2, 'Prime Labs', 'Creatina Monohidratada Micronizada (300 g)', 'Pureza 100% para fuerza, potencia y recuperación muscular diaria.', 'suplementos', 28.00, NULL, 20, 'bi-lightning-charge-fill', 'Nuevo', 1, 1),
(3, 'C4 Energy', 'Pre-Entreno Explosive Energy (30 servicios)', 'Fórmula energética con beta-alanina y cafeína para máximo rendimiento.', 'suplementos', 34.00, 39.00, 9, 'bi-fire', 'Oferta', 0, 1),
(4, 'Prime Gear', 'Straps de Levantamiento Pro Acolchados', 'Correas de algodón reforzado con soporte de neopreno para peso muerto.', 'accesorios', 16.00, NULL, 18, 'bi-shield-check', NULL, 0, 1),
(5, 'Prime Gear', 'Shaker Térmico Acero Inoxidable (700 ml)', 'Vaso mezclador antiderrame con rejilla silenciosa y tapa hermética.', 'accesorios', 18.50, 22.00, 12, 'bi-droplet-half', 'Oferta', 0, 1),
(6, 'Prime Gear', 'Cinturón Lumbar Deportivo Neopreno', 'Soporte ergonómico de 6 pulgadas para sentadillas y levantamientos pesados.', 'accesorios', 32.00, NULL, 7, 'bi-award-fill', 'Top', 0, 1),
(7, 'Prime Wear', 'Franela Dry-Fit Compresión Pro', 'Tela transpirable de secado rápido con corte atlético ergonómico.', 'ropa', 24.00, NULL, 15, 'bi-person-arms-up', 'Nuevo', 1, 1),
(8, 'Prime Wear', 'Guantes Training Antideslizantes', 'Palma reforzada con agarre de silicona y ajuste en muñeca.', 'ropa', 15.00, 19.00, 11, 'bi-hand-thumbs-up-fill', NULL, 0, 1),
(9, 'Prime Fitness', 'Plan Mensual Full + Asesoría Nutricional', 'Acceso ilimitado a sala de musculación, clases grupales y guía básica.', 'planes', 45.00, NULL, 50, 'bi-calendar2-check-fill', 'Popular', 1, 1),
(10, 'Prime Fitness', 'Combo Definición (Whey + Creatina + Shaker)', 'Paquete completo de suplementación y accesorio con descuento especial.', 'planes', 82.00, 94.50, 6, 'bi-box2-heart-fill', 'Combo', 1, 1)
ON DUPLICATE KEY UPDATE `id`=`id`;
