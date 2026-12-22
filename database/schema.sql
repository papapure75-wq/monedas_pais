-- ============================================================================
-- NumisControl — Colección Personal de Monedas del Mundo por Álbumes
-- Base de datos: control_monedas (MariaDB / InnoDB / utf8mb4)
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
    ('admin', 'Administrador del sistema con acceso total a la colección y usuarios'),
    ('usuario', 'Usuario estándar con acceso de consulta a la colección y planillas');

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
-- 3. Tabla: paises (195 países soberanos del mundo en español + ISO alpha-2)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `paises` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(100) NOT NULL,
    `codigo_iso` VARCHAR(5) NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_paises_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `paises` (`nombre`, `codigo_iso`) VALUES
    ('Afganistán', 'AF'),
    ('Albania', 'AL'),
    ('Alemania', 'DE'),
    ('Andorra', 'AD'),
    ('Angola', 'AO'),
    ('Antigua y Barbuda', 'AG'),
    ('Arabia Saudita', 'SA'),
    ('Argelia', 'DZ'),
    ('Argentina', 'AR'),
    ('Armenia', 'AM'),
    ('Australia', 'AU'),
    ('Austria', 'AT'),
    ('Azerbaiyán', 'AZ'),
    ('Bahamas', 'BS'),
    ('Bangladés', 'BD'),
    ('Barbados', 'BB'),
    ('Baréin', 'BH'),
    ('Bélgica', 'BE'),
    ('Belice', 'BZ'),
    ('Benín', 'BJ'),
    ('Bielorrusia', 'BY'),
    ('Birmania', 'MM'),
    ('Bolivia', 'BO'),
    ('Bosnia y Herzegovina', 'BA'),
    ('Botsuana', 'BW'),
    ('Brasil', 'BR'),
    ('Brunéi', 'BN'),
    ('Bulgaria', 'BG'),
    ('Burkina Faso', 'BF'),
    ('Burundi', 'BI'),
    ('Bután', 'BT'),
    ('Cabo Verde', 'CV'),
    ('Camboya', 'KH'),
    ('Camerún', 'CM'),
    ('Canadá', 'CA'),
    ('Catar', 'QA'),
    ('Chad', 'TD'),
    ('Chile', 'CL'),
    ('China', 'CN'),
    ('Chipre', 'CY'),
    ('Ciudad del Vaticano', 'VA'),
    ('Colombia', 'CO'),
    ('Comoras', 'KM'),
    ('Corea del Norte', 'KP'),
    ('Corea del Sur', 'KR'),
    ('Costa de Marfil', 'CI'),
    ('Costa Rica', 'CR'),
    ('Croacia', 'HR'),
    ('Cuba', 'CU'),
    ('Dinamarca', 'DK'),
    ('Dominica', 'DM'),
    ('Ecuador', 'EC'),
    ('Egipto', 'EG'),
    ('El Salvador', 'SV'),
    ('Emiratos Árabes Unidos', 'AE'),
    ('Eritrea', 'ER'),
    ('Eslovaquia', 'SK'),
    ('Eslovenia', 'SI'),
    ('España', 'ES'),
    ('Estados Unidos', 'US'),
    ('Estonia', 'EE'),
    ('Esuatini', 'SZ'),
    ('Etiopía', 'ET'),
    ('Filipinas', 'PH'),
    ('Finlandia', 'FI'),
    ('Fiyi', 'FJ'),
    ('Francia', 'FR'),
    ('Gabón', 'GA'),
    ('Gambia', 'GM'),
    ('Georgia', 'GE'),
    ('Ghana', 'GH'),
    ('Granada', 'GD'),
    ('Grecia', 'GR'),
    ('Guatemala', 'GT'),
    ('Guinea', 'GN'),
    ('Guinea-Bisáu', 'GW'),
    ('Guinea Ecuatorial', 'GQ'),
    ('Guyana', 'GY'),
    ('Haití', 'HT'),
    ('Honduras', 'HN'),
    ('Hungría', 'HU'),
    ('India', 'IN'),
    ('Indonesia', 'ID'),
    ('Irak', 'IQ'),
    ('Irán', 'IR'),
    ('Irlanda', 'IE'),
    ('Islandia', 'IS'),
    ('Islas Marshall', 'MH'),
    ('Islas Salomón', 'SB'),
    ('Israel', 'IL'),
    ('Italia', 'IT'),
    ('Jamaica', 'JM'),
    ('Japón', 'JP'),
    ('Jordania', 'JO'),
    ('Kazajistán', 'KZ'),
    ('Kenia', 'KE'),
    ('Kirguistán', 'KG'),
    ('Kiribati', 'KI'),
    ('Kuwait', 'KW'),
    ('Laos', 'LA'),
    ('Lesoto', 'LS'),
    ('Letonia', 'LV'),
    ('Líbano', 'LB'),
    ('Liberia', 'LR'),
    ('Libia', 'LY'),
    ('Liechtenstein', 'LI'),
    ('Lituania', 'LT'),
    ('Luxemburgo', 'LU'),
    ('Macedonia del Norte', 'MK'),
    ('Madagascar', 'MG'),
    ('Malasia', 'MY'),
    ('Malaui', 'MW'),
    ('Maldivas', 'MV'),
    ('Malí', 'ML'),
    ('Malta', 'MT'),
    ('Marruecos', 'MA'),
    ('Mauricio', 'MU'),
    ('Mauritania', 'MR'),
    ('México', 'MX'),
    ('Micronesia', 'FM'),
    ('Moldavia', 'MD'),
    ('Mónaco', 'MC'),
    ('Mongolia', 'MN'),
    ('Montenegro', 'ME'),
    ('Mozambique', 'MZ'),
    ('Namibia', 'NA'),
    ('Nauru', 'NR'),
    ('Nepal', 'NP'),
    ('Nicaragua', 'NI'),
    ('Níger', 'NE'),
    ('Nigeria', 'NG'),
    ('Noruega', 'NO'),
    ('Nueva Zelanda', 'NZ'),
    ('Omán', 'OM'),
    ('Países Bajos', 'NL'),
    ('Pakistán', 'PK'),
    ('Palaos', 'PW'),
    ('Palestina', 'PS'),
    ('Panamá', 'PA'),
    ('Papúa Nueva Guinea', 'PG'),
    ('Paraguay', 'PY'),
    ('Perú', 'PE'),
    ('Polonia', 'PL'),
    ('Portugal', 'PT'),
    ('Reino Unido', 'GB'),
    ('República Centroafricana', 'CF'),
    ('República Checa', 'CZ'),
    ('República del Congo', 'CG'),
    ('República Democrática del Congo', 'CD'),
    ('República Dominicana', 'DO'),
    ('Ruanda', 'RW'),
    ('Rumania', 'RO'),
    ('Rusia', 'RU'),
    ('Samoa', 'WS'),
    ('San Cristóbal y Nieves', 'KN'),
    ('San Marino', 'SM'),
    ('San Vicente y las Granadinas', 'VC'),
    ('Santa Lucía', 'LC'),
    ('Santo Tomé y Príncipe', 'ST'),
    ('Senegal', 'SN'),
    ('Serbia', 'RS'),
    ('Seychelles', 'SC'),
    ('Sierra Leona', 'SL'),
    ('Singapur', 'SG'),
    ('Siria', 'SY'),
    ('Somalia', 'SO'),
    ('Sri Lanka', 'LK'),
    ('Sudáfrica', 'ZA'),
    ('Sudán', 'SD'),
    ('Sudán del Sur', 'SS'),
    ('Suecia', 'SE'),
    ('Suiza', 'CH'),
    ('Surinam', 'SR'),
    ('Tailandia', 'TH'),
    ('Tanzania', 'TZ'),
    ('Tayikistán', 'TJ'),
    ('Timor Oriental', 'TL'),
    ('Togo', 'TG'),
    ('Tonga', 'TO'),
    ('Trinidad y Tobago', 'TT'),
    ('Túnez', 'TN'),
    ('Turkmenistán', 'TM'),
    ('Turquía', 'TR'),
    ('Tuvalu', 'TV'),
    ('Ucrania', 'UA'),
    ('Uganda', 'UG'),
    ('Uruguay', 'UY'),
    ('Uzbekistán', 'UZ'),
    ('Vanuatu', 'VU'),
    ('Venezuela', 'VE'),
    ('Vietnam', 'VN'),
    ('Yemen', 'YE'),
    ('Yibuti', 'DJ'),
    ('Zambia', 'ZM'),
    ('Zimbabue', 'ZW');

-- ----------------------------------------------------------------------------
-- 4. Tabla: albumes
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `albumes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(120) NOT NULL,
    `caracteristica` VARCHAR(120) NOT NULL DEFAULT 'Por País',
    `descripcion` TEXT NULL DEFAULT NULL,
    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tabla: monedas (simplificada para colección personal)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `monedas` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `pais_id` INT UNSIGNED NOT NULL,
    `album_id` INT UNSIGNED NULL DEFAULT NULL,
    `denominacion` VARCHAR(100) NOT NULL,
    `anio` SMALLINT NULL DEFAULT NULL,
    `cantidad` INT UNSIGNED NOT NULL DEFAULT 1,
    `repetidas` INT UNSIGNED NOT NULL DEFAULT 0,
    `imagen_anverso` VARCHAR(255) NULL DEFAULT NULL,
    `imagen_reverso` VARCHAR(255) NULL DEFAULT NULL,
    `descripcion` TEXT NULL DEFAULT NULL,
    `usuario_id` INT UNSIGNED NOT NULL,
    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `actualizado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_monedas_pais_id` (`pais_id`),
    KEY `idx_monedas_album_id` (`album_id`),
    KEY `idx_monedas_usuario_id` (`usuario_id`),
    KEY `idx_monedas_anio` (`anio`),
    CONSTRAINT `fk_monedas_pais`
        FOREIGN KEY (`pais_id`) REFERENCES `paises` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT `fk_monedas_album`
        FOREIGN KEY (`album_id`) REFERENCES `albumes` (`id`)
        ON UPDATE CASCADE
        ON DELETE SET NULL,
    CONSTRAINT `fk_monedas_usuario`
        FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
