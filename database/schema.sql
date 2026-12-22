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
    `moneda_oficial` VARCHAR(100) NULL DEFAULT NULL,
    `codigo_moneda` VARCHAR(10) NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_paises_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `paises` (`nombre`, `codigo_iso`, `moneda_oficial`, `codigo_moneda`) VALUES
    ('Afganistán', 'AF', 'Afgani afgano', 'AFN'),
    ('Albania', 'AL', 'Lek albanés', 'ALL'),
    ('Alemania', 'DE', 'Euro alemán', 'EUR'),
    ('Andorra', 'AD', 'Euro andorrano', 'EUR'),
    ('Angola', 'AO', 'Kwanza angoleño', 'AOA'),
    ('Antigua y Barbuda', 'AG', 'Dólar del Caribe Oriental (Antigua y Barbuda)', 'XCD'),
    ('Arabia Saudita', 'SA', 'Riyal saudí', 'SAR'),
    ('Argelia', 'DZ', 'Dinar argelino', 'DZD'),
    ('Argentina', 'AR', 'Peso argentino', 'ARS'),
    ('Armenia', 'AM', 'Dram armenio', 'AMD'),
    ('Australia', 'AU', 'Dólar australiano', 'AUD'),
    ('Austria', 'AT', 'Euro austriaco', 'EUR'),
    ('Azerbaiyán', 'AZ', 'Manat azerbaiyano', 'AZN'),
    ('Bahamas', 'BS', 'Dólar bahameño', 'BSD'),
    ('Bangladés', 'BD', 'Taka bangladesí', 'BDT'),
    ('Barbados', 'BB', 'Dólar barbadense', 'BBD'),
    ('Baréin', 'BH', 'Dinar bareiní', 'BHD'),
    ('Bélgica', 'BE', 'Euro belga', 'EUR'),
    ('Belice', 'BZ', 'Dólar beliceño', 'BZD'),
    ('Benín', 'BJ', 'Franco CFA (Benín)', 'XOF'),
    ('Bielorrusia', 'BY', 'Rublo bielorruso', 'BYN'),
    ('Birmania', 'MM', 'Kyat birmano', 'MMK'),
    ('Bolivia', 'BO', 'Boliviano', 'BOB'),
    ('Bosnia y Herzegovina', 'BA', 'Marco convertible bosnio', 'BAM'),
    ('Botsuana', 'BW', 'Pula botsuana', 'BWP'),
    ('Brasil', 'BR', 'Real brasileño', 'BRL'),
    ('Brunéi', 'BN', 'Dólar de Brunéi', 'BND'),
    ('Bulgaria', 'BG', 'Lev búlgaro', 'BGN'),
    ('Burkina Faso', 'BF', 'Franco CFA (Burkina Faso)', 'XOF'),
    ('Burundi', 'BI', 'Franco burundés', 'BIF'),
    ('Bután', 'BT', 'Ngultrum butanés', 'BTN'),
    ('Cabo Verde', 'CV', 'Escudo caboverdiano', 'CVE'),
    ('Camboya', 'KH', 'Riel camboyano', 'KHR'),
    ('Camerún', 'CM', 'Franco CFA (Camerún)', 'XAF'),
    ('Canadá', 'CA', 'Dólar canadiense', 'CAD'),
    ('Catar', 'QA', 'Riyal catarí', 'QAR'),
    ('Chad', 'TD', 'Franco CFA (Chad)', 'XAF'),
    ('Chile', 'CL', 'Peso chileno', 'CLP'),
    ('China', 'CN', 'Yuan chino', 'CNY'),
    ('Chipre', 'CY', 'Euro chipriota', 'EUR'),
    ('Ciudad del Vaticano', 'VA', 'Euro vaticano', 'EUR'),
    ('Colombia', 'CO', 'Peso colombiano', 'COP'),
    ('Comoras', 'KM', 'Franco comorense', 'KMF'),
    ('Corea del Norte', 'KP', 'Won norcoreano', 'KPW'),
    ('Corea del Sur', 'KR', 'Won surcoreano', 'KRW'),
    ('Costa de Marfil', 'CI', 'Franco CFA (Costa de Marfil)', 'XOF'),
    ('Costa Rica', 'CR', 'Colón costarricense', 'CRC'),
    ('Croacia', 'HR', 'Euro croata', 'EUR'),
    ('Cuba', 'CU', 'Peso cubano', 'CUP'),
    ('Dinamarca', 'DK', 'Corona danesa', 'DKK'),
    ('Dominica', 'DM', 'Dólar del Caribe Oriental (Dominica)', 'XCD'),
    ('Ecuador', 'EC', 'Dólar estadounidense (Ecuador)', 'USD'),
    ('Egipto', 'EG', 'Libra egipcia', 'EGP'),
    ('El Salvador', 'SV', 'Dólar estadounidense (El Salvador)', 'USD'),
    ('Emiratos Árabes Unidos', 'AE', 'Dírham emiratí', 'AED'),
    ('Eritrea', 'ER', 'Nakfa eritreo', 'ERN'),
    ('Eslovaquia', 'SK', 'Euro eslovaco', 'EUR'),
    ('Eslovenia', 'SI', 'Euro esloveno', 'EUR'),
    ('España', 'ES', 'Euro español', 'EUR'),
    ('Estados Unidos', 'US', 'Dólar estadounidense', 'USD'),
    ('Estonia', 'EE', 'Euro estonio', 'EUR'),
    ('Esuatini', 'SZ', 'Lilangeni suazi', 'SZL'),
    ('Etiopía', 'ET', 'Birr etíope', 'ETB'),
    ('Filipinas', 'PH', 'Peso filipino', 'PHP'),
    ('Finlandia', 'FI', 'Euro finlandés', 'EUR'),
    ('Fiyi', 'FJ', 'Dólar fiyiano', 'FJD'),
    ('Francia', 'FR', 'Euro francés', 'EUR'),
    ('Gabón', 'GA', 'Franco CFA (Gabón)', 'XAF'),
    ('Gambia', 'GM', 'Dalasi gambiano', 'GMD'),
    ('Georgia', 'GE', 'Lari georgiano', 'GEL'),
    ('Ghana', 'GH', 'Cedi ghanés', 'GHS'),
    ('Granada', 'GD', 'Dólar del Caribe Oriental (Granada)', 'XCD'),
    ('Grecia', 'GR', 'Euro griego', 'EUR'),
    ('Guatemala', 'GT', 'Quetzal guatemalteco', 'GTQ'),
    ('Guinea', 'GN', 'Franco guineano', 'GNF'),
    ('Guinea Ecuatorial', 'GQ', 'Franco CFA (Guinea Ecuatorial)', 'XAF'),
    ('Guinea-Bisáu', 'GW', 'Franco CFA (Guinea-Bisáu)', 'XOF'),
    ('Guyana', 'GY', 'Dólar guyanés', 'GYD'),
    ('Haití', 'HT', 'Gourde haitiano', 'HTG'),
    ('Honduras', 'HN', 'Lempira hondureño', 'HNL'),
    ('Hungría', 'HU', 'Forinto húngaro', 'HUF'),
    ('India', 'IN', 'Rupia india', 'INR'),
    ('Indonesia', 'ID', 'Rupia indonesia', 'IDR'),
    ('Irak', 'IQ', 'Dinar iraquí', 'IQD'),
    ('Irán', 'IR', 'Rial iraní', 'IRR'),
    ('Irlanda', 'IE', 'Euro irlandés', 'EUR'),
    ('Islandia', 'IS', 'Corona islandesa', 'ISK'),
    ('Islas Marshall', 'MH', 'Dólar estadounidense (Islas Marshall)', 'USD'),
    ('Islas Salomón', 'SB', 'Dólar de las Islas Salomón', 'SBD'),
    ('Israel', 'IL', 'Nuevo séquel israelí', 'ILS'),
    ('Italia', 'IT', 'Euro italiano', 'EUR'),
    ('Jamaica', 'JM', 'Dólar jamaiquino', 'JMD'),
    ('Japón', 'JP', 'Yen japonés', 'JPY'),
    ('Jordania', 'JO', 'Dinar jordano', 'JOD'),
    ('Kazajistán', 'KZ', 'Tenge kazajo', 'KZT'),
    ('Kenia', 'KE', 'Chelín keniano', 'KES'),
    ('Kirguistán', 'KG', 'Som kirguís', 'KGS'),
    ('Kiribati', 'KI', 'Dólar australiano (Kiribati)', 'AUD'),
    ('Kuwait', 'KW', 'Dinar kuwaití', 'KWD'),
    ('Laos', 'LA', 'Kip laosiano', 'LAK'),
    ('Lesoto', 'LS', 'Loti lesotense', 'LSL'),
    ('Letonia', 'LV', 'Euro letón', 'EUR'),
    ('Líbano', 'LB', 'Libra libanesa', 'LBP'),
    ('Liberia', 'LR', 'Dólar liberiano', 'LRD'),
    ('Libia', 'LY', 'Dinar libio', 'LYD'),
    ('Liechtenstein', 'LI', 'Franco suizo (Liechtenstein)', 'CHF'),
    ('Lituania', 'LT', 'Euro lituano', 'EUR'),
    ('Luxemburgo', 'LU', 'Euro luxemburgués', 'EUR'),
    ('Macedonia del Norte', 'MK', 'Denar macedonio', 'MKD'),
    ('Madagascar', 'MG', 'Ariary malgache', 'MGA'),
    ('Malasia', 'MY', 'Ringgit malasio', 'MYR'),
    ('Malaui', 'MW', 'Kwacha malauí', 'MWK'),
    ('Maldivas', 'MV', 'Rufiyaa maldiva', 'MVR'),
    ('Malí', 'ML', 'Franco CFA (Malí)', 'XOF'),
    ('Malta', 'MT', 'Euro maltés', 'EUR'),
    ('Marruecos', 'MA', 'Dírham marroquí', 'MAD'),
    ('Mauricio', 'MU', 'Rupia mauriciana', 'MUR'),
    ('Mauritania', 'MR', 'Uguiya mauritana', 'MRU'),
    ('México', 'MX', 'Peso mexicano', 'MXN'),
    ('Micronesia', 'FM', 'Dólar estadounidense (Micronesia)', 'USD'),
    ('Moldavia', 'MD', 'Leu moldavo', 'MDL'),
    ('Mónaco', 'MC', 'Euro monegasco', 'EUR'),
    ('Mongolia', 'MN', 'Tugrik mongol', 'MNT'),
    ('Montenegro', 'ME', 'Euro montenegrino', 'EUR'),
    ('Mozambique', 'MZ', 'Metical mozambiqueño', 'MZN'),
    ('Namibia', 'NA', 'Dólar namibio', 'NAD'),
    ('Nauru', 'NR', 'Dólar australiano (Nauru)', 'AUD'),
    ('Nepal', 'NP', 'Rupia nepalí', 'NPR'),
    ('Nicaragua', 'NI', 'Córdoba nicaragüense', 'NIO'),
    ('Níger', 'NE', 'Franco CFA (Níger)', 'XOF'),
    ('Nigeria', 'NG', 'Naira nigeriana', 'NGN'),
    ('Noruega', 'NO', 'Corona noruega', 'NOK'),
    ('Nueva Zelanda', 'NZ', 'Dólar neozelandés', 'NZD'),
    ('Omán', 'OM', 'Rial omaní', 'OMR'),
    ('Países Bajos', 'NL', 'Euro neerlandés', 'EUR'),
    ('Pakistán', 'PK', 'Rupia pakistaní', 'PKR'),
    ('Palaos', 'PW', 'Dólar estadounidense (Palaos)', 'USD'),
    ('Palestina', 'PS', 'Séquel / Dinar (Palestina)', 'ILS'),
    ('Panamá', 'PA', 'Balboa panameño', 'PAB'),
    ('Papúa Nueva Guinea', 'PG', 'Kina papuana', 'PGK'),
    ('Paraguay', 'PY', 'Guaraní paraguayo', 'PYG'),
    ('Perú', 'PE', 'Sol peruano', 'PEN'),
    ('Polonia', 'PL', 'Zloty polaco', 'PLN'),
    ('Portugal', 'PT', 'Euro portugués', 'EUR'),
    ('Reino Unido', 'GB', 'Libra esterlina', 'GBP'),
    ('República Centroafricana', 'CF', 'Franco CFA (República Centroafricana)', 'XAF'),
    ('República Checa', 'CZ', 'Corona checa', 'CZK'),
    ('República del Congo', 'CG', 'Franco CFA (República del Congo)', 'XAF'),
    ('República Democrática del Congo', 'CD', 'Franco congoleño', 'CDF'),
    ('República Dominicana', 'DO', 'Peso dominicano', 'DOP'),
    ('Ruanda', 'RW', 'Franco ruandés', 'RWF'),
    ('Rumania', 'RO', 'Leu rumano', 'RON'),
    ('Rusia', 'RU', 'Rublo ruso', 'RUB'),
    ('Samoa', 'WS', 'Tala samoana', 'WST'),
    ('San Cristóbal y Nieves', 'KN', 'Dólar del Caribe Oriental (San Cristóbal y Nieves)', 'XCD'),
    ('San Marino', 'SM', 'Euro sanmarinense', 'EUR'),
    ('San Vicente y las Granadinas', 'VC', 'Dólar del Caribe Oriental (San Vicente)', 'XCD'),
    ('Santa Lucía', 'LC', 'Dólar del Caribe Oriental (Santa Lucía)', 'XCD'),
    ('Santo Tomé y Príncipe', 'ST', 'Dobra santotomense', 'STN'),
    ('Senegal', 'SN', 'Franco CFA (Senegal)', 'XOF'),
    ('Serbia', 'RS', 'Dinar serbio', 'RSD'),
    ('Seychelles', 'SC', 'Rupia seychellense', 'SCR'),
    ('Sierra Leona', 'SL', 'Leone sierraleonés', 'SLE'),
    ('Singapur', 'SG', 'Dólar de Singapur', 'SGD'),
    ('Siria', 'SY', 'Libra siria', 'SYP'),
    ('Somalia', 'SO', 'Chelín somalí', 'SOS'),
    ('Sri Lanka', 'LK', 'Rupia esrilanquesa', 'LKR'),
    ('Sudáfrica', 'ZA', 'Rand sudafricano', 'ZAR'),
    ('Sudán', 'SD', 'Libra sudanesa', 'SDG'),
    ('Sudán del Sur', 'SS', 'Libra sursudanesa', 'SSP'),
    ('Suecia', 'SE', 'Corona sueca', 'SEK'),
    ('Suiza', 'CH', 'Franco suizo', 'CHF'),
    ('Surinam', 'SR', 'Dólar surinamés', 'SRD'),
    ('Tailandia', 'TH', 'Baht tailandés', 'THB'),
    ('Tanzania', 'TZ', 'Chelín tanzano', 'TZS'),
    ('Tayikistán', 'TJ', 'Somoni tayiko', 'TJS'),
    ('Timor Oriental', 'TL', 'Centavo timorense (USD)', 'USD'),
    ('Togo', 'TG', 'Franco CFA (Togo)', 'XOF'),
    ('Tonga', 'TO', 'Pa\'anga tongana', 'TOP'),
    ('Trinidad y Tobago', 'TT', 'Dólar de Trinidad y Tobago', 'TTD'),
    ('Túnez', 'TN', 'Dinar tunecino', 'TND'),
    ('Turkmenistán', 'TM', 'Manat turcomano', 'TMT'),
    ('Turquía', 'TR', 'Lira turca', 'TRY'),
    ('Tuvalu', 'TV', 'Dólar tuvaluano', 'AUD'),
    ('Ucrania', 'UA', 'Grivna ucraniana', 'UAH'),
    ('Uganda', 'UG', 'Chelín ugandés', 'UGX'),
    ('Uruguay', 'UY', 'Peso uruguayo', 'UYU'),
    ('Uzbekistán', 'UZ', 'Som uzbeko', 'UZS'),
    ('Vanuatu', 'VU', 'Vatu vanuatuense', 'VUV'),
    ('Venezuela', 'VE', 'Bolívar', 'VES'),
    ('Vietnam', 'VN', 'Dong vietnamita', 'VND'),
    ('Yemen', 'YE', 'Rial yemení', 'YER'),
    ('Yibuti', 'DJ', 'Franco yibutiano', 'DJF'),
    ('Zambia', 'ZM', 'Kwacha zambiano', 'ZMW'),
    ('Zimbabue', 'ZW', 'Oro de Zimbabue (ZiG)', 'ZWG');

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
