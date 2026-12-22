-- ============================================================================
-- Sistema de Administración y Control Numismático
-- Base de datos: control_monedas (MariaDB / InnoDB / utf8mb4)
-- Fase 1: Esquema completo preparado para crecimiento futuro
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `control_monedas`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `control_monedas`;

-- ----------------------------------------------------------------------------
-- 1. Tabla: roles
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `roles` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(50) NOT NULL,
    `descripcion` VARCHAR(255) NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_roles_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `roles` (`nombre`, `descripcion`) VALUES
    ('admin', 'Administrador del sistema con acceso total a la gestión numismática y de usuarios'),
    ('usuario', 'Usuario estándar con acceso de consulta y operaciones asignadas');

-- ----------------------------------------------------------------------------
-- 2. Tabla: usuarios
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `usuarios` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `rol_id` INT UNSIGNED NOT NULL,
    `nombre` VARCHAR(120) NOT NULL,
    `email` VARCHAR(180) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_usuarios_email` (`email`),
    KEY `idx_usuarios_rol_id` (`rol_id`),
    CONSTRAINT `fk_usuarios_rol`
        FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabla: paises
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `paises` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(100) NOT NULL,
    `codigo_iso` VARCHAR(5) NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_paises_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `paises` (`nombre`, `codigo_iso`) VALUES
    ('Venezuela', 'VE'),
    ('Estados Unidos', 'US'),
    ('España', 'ES'),
    ('México', 'MX'),
    ('Colombia', 'CO');

-- ----------------------------------------------------------------------------
-- 4. Tabla: ubicaciones
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ubicaciones` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo` VARCHAR(50) NOT NULL,
    `nombre` VARCHAR(120) NOT NULL,
    `tipo` ENUM('album', 'caja', 'tubo', 'sobre', 'otro') NOT NULL DEFAULT 'album',
    `descripcion` TEXT NULL DEFAULT NULL,
    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_ubicaciones_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tabla: monedas
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `monedas` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo_unico` VARCHAR(50) NOT NULL,
    `pais_id` INT UNSIGNED NOT NULL,
    `denominacion` VARCHAR(100) NOT NULL,
    `anio` SMALLINT NOT NULL,
    `ceca` VARCHAR(100) NULL DEFAULT NULL,
    `metal` VARCHAR(80) NULL DEFAULT NULL,
    `variedad` VARCHAR(255) NOT NULL,
    `conservacion` ENUM('SC', 'EBC', 'MBC', 'BC', 'RC') NOT NULL DEFAULT 'MBC',
    `cantidad` INT UNSIGNED NOT NULL DEFAULT 1,
    `repetidas` INT UNSIGNED NOT NULL DEFAULT 0,
    `ubicacion_id` INT UNSIGNED NULL DEFAULT NULL,
    `posicion_exacta` VARCHAR(100) NULL DEFAULT NULL,
    `referencia_catalogo` VARCHAR(80) NULL DEFAULT NULL,
    `valor_estimado` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `imagen_anverso` VARCHAR(255) NULL DEFAULT NULL,
    `imagen_reverso` VARCHAR(255) NULL DEFAULT NULL,
    `notas` TEXT NULL DEFAULT NULL,
    `usuario_id` INT UNSIGNED NOT NULL,
    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `actualizado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_monedas_codigo_unico` (`codigo_unico`),
    KEY `idx_monedas_pais_id` (`pais_id`),
    KEY `idx_monedas_ubicacion_id` (`ubicacion_id`),
    KEY `idx_monedas_usuario_id` (`usuario_id`),
    KEY `idx_monedas_anio` (`anio`),
    KEY `idx_monedas_conservacion` (`conservacion`),
    CONSTRAINT `fk_monedas_pais`
        FOREIGN KEY (`pais_id`) REFERENCES `paises` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT `fk_monedas_ubicacion`
        FOREIGN KEY (`ubicacion_id`) REFERENCES `ubicaciones` (`id`)
        ON UPDATE CASCADE
        ON DELETE SET NULL,
    CONSTRAINT `fk_monedas_usuario`
        FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Tabla: movimientos
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `movimientos` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `moneda_id` INT UNSIGNED NOT NULL,
    `tipo` ENUM('entrada', 'salida', 'canje', 'ajuste') NOT NULL,
    `cantidad` INT NOT NULL,
    `observacion` VARCHAR(255) NULL DEFAULT NULL,
    `usuario_id` INT UNSIGNED NOT NULL,
    `fecha` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_movimientos_moneda_id` (`moneda_id`),
    KEY `idx_movimientos_usuario_id` (`usuario_id`),
    KEY `idx_movimientos_fecha` (`fecha`),
    CONSTRAINT `fk_movimientos_moneda`
        FOREIGN KEY (`moneda_id`) REFERENCES `monedas` (`id`)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT `fk_movimientos_usuario`
        FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
