-- Run once on databases created before client payment reporting was added.
ALTER TABLE `pagos`
    ADD COLUMN `origen` ENUM('Cliente', 'Admin') NOT NULL DEFAULT 'Admin' AFTER `observacion`,
    ADD COLUMN `estado` ENUM('Pendiente', 'Aprobado', 'Rechazado') NOT NULL DEFAULT 'Aprobado' AFTER `origen`,
    ADD COLUMN `revisado_por` VARCHAR(100) DEFAULT NULL AFTER `registrado_por`,
    ADD COLUMN `fecha_revision` DATETIME NULL DEFAULT NULL AFTER `revisado_por`,
    ADD COLUMN `motivo_rechazo` VARCHAR(255) DEFAULT NULL AFTER `fecha_revision`,
    ADD KEY `idx_pagos_estado` (`estado`);
