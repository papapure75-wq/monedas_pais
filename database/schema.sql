-- ============================================================================
-- CurrenSearch — Colección Personal de Monedas del Mundo por Álbumes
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
    `simbolo_moneda` VARCHAR(15) NULL DEFAULT NULL,
    `codigo_moneda` VARCHAR(10) NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_paises_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `paises` (`nombre`, `codigo_iso`, `moneda_oficial`, `simbolo_moneda`, `codigo_moneda`) VALUES
    ('Afganistán', 'AF', 'Afgani afgano', 'AFN', 'AFN'),
    ('Albania', 'AL', 'Lek albanés', 'ALL', 'ALL'),
    ('Alemania', 'DE', 'Euro alemán', '€', 'EUR'),
    ('Andorra', 'AD', 'Euro andorrano', '€', 'EUR'),
    ('Angola', 'AO', 'Kwanza angoleño', 'AOA', 'AOA'),
    ('Antigua y Barbuda', 'AG', 'Dólar del Caribe Oriental (Antigua y Barbuda)', 'EC$', 'XCD'),
    ('Arabia Saudita', 'SA', 'Riyal saudí', 'SAR', 'SAR'),
    ('Argelia', 'DZ', 'Dinar argelino', 'DZD', 'DZD'),
    ('Argentina', 'AR', 'Peso argentino', 'ARS', 'ARS'),
    ('Armenia', 'AM', 'Dram armenio', 'AMD', 'AMD'),
    ('Australia', 'AU', 'Dólar australiano', 'A$', 'AUD'),
    ('Austria', 'AT', 'Euro austriaco', '€', 'EUR'),
    ('Azerbaiyán', 'AZ', 'Manat azerbaiyano', '₼', 'AZN'),
    ('Bahamas', 'BS', 'Dólar bahameño', 'B$', 'BSD'),
    ('Bangladés', 'BD', 'Taka bangladesí', '৳', 'BDT'),
    ('Barbados', 'BB', 'Dólar barbadense', 'Bds$', 'BBD'),
    ('Baréin', 'BH', 'Dinar bareiní', 'BHD', 'BHD'),
    ('Bélgica', 'BE', 'Euro belga', '€', 'EUR'),
    ('Belice', 'BZ', 'Dólar beliceño', 'BZ$', 'BZD'),
    ('Benín', 'BJ', 'Franco CFA (Benín)', 'CFA', 'XOF'),
    ('Bielorrusia', 'BY', 'Rublo bielorruso', 'BYN', 'BYN'),
    ('Birmania', 'MM', 'Kyat birmano', 'MMK', 'MMK'),
    ('Bolivia', 'BO', 'Boliviano', 'Bs', 'BOB'),
    ('Bosnia y Herzegovina', 'BA', 'Marco convertible bosnio', 'BAM', 'BAM'),
    ('Botsuana', 'BW', 'Pula botsuana', 'BWP', 'BWP'),
    ('Brasil', 'BR', 'Real brasileño', 'R$', 'BRL'),
    ('Brunéi', 'BN', 'Dólar de Brunéi', 'BND', 'BND'),
    ('Bulgaria', 'BG', 'Lev búlgaro', 'BGN', 'BGN'),
    ('Burkina Faso', 'BF', 'Franco CFA (Burkina Faso)', 'CFA', 'XOF'),
    ('Burundi', 'BI', 'Franco burundés', 'BIF', 'BIF'),
    ('Bután', 'BT', 'Ngultrum butanés', 'BTN', 'BTN'),
    ('Cabo Verde', 'CV', 'Escudo caboverdiano', 'CVE', 'CVE'),
    ('Camboya', 'KH', 'Riel camboyano', '៛', 'KHR'),
    ('Camerún', 'CM', 'Franco CFA (Camerún)', 'CFA', 'XAF'),
    ('Canadá', 'CA', 'Dólar canadiense', 'C$', 'CAD'),
    ('Catar', 'QA', 'Riyal catarí', 'QAR', 'QAR'),
    ('Chad', 'TD', 'Franco CFA (Chad)', 'CFA', 'XAF'),
    ('Chile', 'CL', 'Peso chileno', 'CLP', 'CLP'),
    ('China', 'CN', 'Yuan chino', '¥', 'CNY'),
    ('Chipre', 'CY', 'Euro chipriota', '€', 'EUR'),
    ('Ciudad del Vaticano', 'VA', 'Euro vaticano', '€', 'EUR'),
    ('Colombia', 'CO', 'Peso colombiano', 'COP', 'COP'),
    ('Comoras', 'KM', 'Franco comorense', 'KMF', 'KMF'),
    ('Corea del Norte', 'KP', 'Won norcoreano', '₩', 'KPW'),
    ('Corea del Sur', 'KR', 'Won surcoreano', '₩', 'KRW'),
    ('Costa de Marfil', 'CI', 'Franco CFA (Costa de Marfil)', 'CFA', 'XOF'),
    ('Costa Rica', 'CR', 'Colón costarricense', '₡', 'CRC'),
    ('Croacia', 'HR', 'Euro croata', '€', 'EUR'),
    ('Cuba', 'CU', 'Peso cubano', 'CUP', 'CUP'),
    ('Dinamarca', 'DK', 'Corona danesa', 'kr', 'DKK'),
    ('Dominica', 'DM', 'Dólar del Caribe Oriental (Dominica)', 'EC$', 'XCD'),
    ('Ecuador', 'EC', 'Dólar estadounidense (Ecuador)', '$', 'USD'),
    ('Egipto', 'EG', 'Libra egipcia', 'EGP', 'EGP'),
    ('El Salvador', 'SV', 'Dólar estadounidense (El Salvador)', '$', 'USD'),
    ('Emiratos Árabes Unidos', 'AE', 'Dírham emiratí', 'AED', 'AED'),
    ('Eritrea', 'ER', 'Nakfa eritreo', 'ERN', 'ERN'),
    ('Eslovaquia', 'SK', 'Euro eslovaco', '€', 'EUR'),
    ('Eslovenia', 'SI', 'Euro esloveno', '€', 'EUR'),
    ('España', 'ES', 'Euro español', '€', 'EUR'),
    ('Estados Unidos', 'US', 'Dólar estadounidense', '$', 'USD'),
    ('Estonia', 'EE', 'Euro estonio', '€', 'EUR'),
    ('Esuatini', 'SZ', 'Lilangeni suazi', 'SZL', 'SZL'),
    ('Etiopía', 'ET', 'Birr etíope', 'ETB', 'ETB'),
    ('Filipinas', 'PH', 'Peso filipino', '₱', 'PHP'),
    ('Finlandia', 'FI', 'Euro finlandés', '€', 'EUR'),
    ('Fiyi', 'FJ', 'Dólar fiyiano', 'FJD', 'FJD'),
    ('Francia', 'FR', 'Euro francés', '€', 'EUR'),
    ('Gabón', 'GA', 'Franco CFA (Gabón)', 'CFA', 'XAF'),
    ('Gambia', 'GM', 'Dalasi gambiano', 'GMD', 'GMD'),
    ('Georgia', 'GE', 'Lari georgiano', '₾', 'GEL'),
    ('Ghana', 'GH', 'Cedi ghanés', '₵', 'GHS'),
    ('Granada', 'GD', 'Dólar del Caribe Oriental (Granada)', 'EC$', 'XCD'),
    ('Grecia', 'GR', 'Euro griego', '€', 'EUR'),
    ('Guatemala', 'GT', 'Quetzal guatemalteco', 'Q', 'GTQ'),
    ('Guinea', 'GN', 'Franco guineano', 'GNF', 'GNF'),
    ('Guinea Ecuatorial', 'GQ', 'Franco CFA (Guinea Ecuatorial)', 'CFA', 'XAF'),
    ('Guinea-Bisáu', 'GW', 'Franco CFA (Guinea-Bisáu)', 'CFA', 'XOF'),
    ('Guyana', 'GY', 'Dólar guyanés', 'GYD', 'GYD'),
    ('Haití', 'HT', 'Gourde haitiano', 'HTG', 'HTG'),
    ('Honduras', 'HN', 'Lempira hondureño', 'L', 'HNL'),
    ('Hungría', 'HU', 'Forinto húngaro', 'Ft', 'HUF'),
    ('India', 'IN', 'Rupia india', '₹', 'INR'),
    ('Indonesia', 'ID', 'Rupia indonesia', 'Rp', 'IDR'),
    ('Irak', 'IQ', 'Dinar iraquí', 'IQD', 'IQD'),
    ('Irán', 'IR', 'Rial iraní', 'IRR', 'IRR'),
    ('Irlanda', 'IE', 'Euro irlandés', '€', 'EUR'),
    ('Islandia', 'IS', 'Corona islandesa', 'kr', 'ISK'),
    ('Islas Marshall', 'MH', 'Dólar estadounidense (Islas Marshall)', '$', 'USD'),
    ('Islas Salomón', 'SB', 'Dólar de las Islas Salomón', 'SBD', 'SBD'),
    ('Israel', 'IL', 'Nuevo séquel israelí', '₪', 'ILS'),
    ('Italia', 'IT', 'Euro italiano', '€', 'EUR'),
    ('Jamaica', 'JM', 'Dólar jamaiquino', 'J$', 'JMD'),
    ('Japón', 'JP', 'Yen japonés', '¥', 'JPY'),
    ('Jordania', 'JO', 'Dinar jordano', 'JOD', 'JOD'),
    ('Kazajistán', 'KZ', 'Tenge kazajo', '₸', 'KZT'),
    ('Kenia', 'KE', 'Chelín keniano', 'KES', 'KES'),
    ('Kirguistán', 'KG', 'Som kirguís', 'KGS', 'KGS'),
    ('Kiribati', 'KI', 'Dólar australiano (Kiribati)', 'A$', 'AUD'),
    ('Kuwait', 'KW', 'Dinar kuwaití', 'KWD', 'KWD'),
    ('Laos', 'LA', 'Kip laosiano', '₭', 'LAK'),
    ('Lesoto', 'LS', 'Loti lesotense', 'LSL', 'LSL'),
    ('Letonia', 'LV', 'Euro letón', '€', 'EUR'),
    ('Líbano', 'LB', 'Libra libanesa', 'LBP', 'LBP'),
    ('Liberia', 'LR', 'Dólar liberiano', 'LRD', 'LRD'),
    ('Libia', 'LY', 'Dinar libio', 'LYD', 'LYD'),
    ('Liechtenstein', 'LI', 'Franco suizo (Liechtenstein)', 'CHF', 'CHF'),
    ('Lituania', 'LT', 'Euro lituano', '€', 'EUR'),
    ('Luxemburgo', 'LU', 'Euro luxemburgués', '€', 'EUR'),
    ('Macedonia del Norte', 'MK', 'Denar macedonio', 'MKD', 'MKD'),
    ('Madagascar', 'MG', 'Ariary malgache', 'MGA', 'MGA'),
    ('Malasia', 'MY', 'Ringgit malasio', 'RM', 'MYR'),
    ('Malaui', 'MW', 'Kwacha malauí', 'MWK', 'MWK'),
    ('Maldivas', 'MV', 'Rufiyaa maldiva', 'MVR', 'MVR'),
    ('Malí', 'ML', 'Franco CFA (Malí)', 'CFA', 'XOF'),
    ('Malta', 'MT', 'Euro maltés', '€', 'EUR'),
    ('Marruecos', 'MA', 'Dírham marroquí', 'MAD', 'MAD'),
    ('Mauricio', 'MU', 'Rupia mauriciana', 'Rs', 'MUR'),
    ('Mauritania', 'MR', 'Uguiya mauritana', 'MRU', 'MRU'),
    ('México', 'MX', 'Peso mexicano', 'MX$', 'MXN'),
    ('Micronesia', 'FM', 'Dólar estadounidense (Micronesia)', '$', 'USD'),
    ('Moldavia', 'MD', 'Leu moldavo', 'MDL', 'MDL'),
    ('Mónaco', 'MC', 'Euro monegasco', '€', 'EUR'),
    ('Mongolia', 'MN', 'Tugrik mongol', '₮', 'MNT'),
    ('Montenegro', 'ME', 'Euro montenegrino', '€', 'EUR'),
    ('Mozambique', 'MZ', 'Metical mozambiqueño', 'MZN', 'MZN'),
    ('Namibia', 'NA', 'Dólar namibio', 'NAD', 'NAD'),
    ('Nauru', 'NR', 'Dólar australiano (Nauru)', 'A$', 'AUD'),
    ('Nepal', 'NP', 'Rupia nepalí', 'Rs', 'NPR'),
    ('Nicaragua', 'NI', 'Córdoba nicaragüense', 'C$', 'NIO'),
    ('Níger', 'NE', 'Franco CFA (Níger)', 'CFA', 'XOF'),
    ('Nigeria', 'NG', 'Naira nigeriana', '₦', 'NGN'),
    ('Noruega', 'NO', 'Corona noruega', 'kr', 'NOK'),
    ('Nueva Zelanda', 'NZ', 'Dólar neozelandés', 'NZ$', 'NZD'),
    ('Omán', 'OM', 'Rial omaní', 'OMR', 'OMR'),
    ('Países Bajos', 'NL', 'Euro neerlandés', '€', 'EUR'),
    ('Pakistán', 'PK', 'Rupia pakistaní', 'Rs', 'PKR'),
    ('Palaos', 'PW', 'Dólar estadounidense (Palaos)', '$', 'USD'),
    ('Palestina', 'PS', 'Séquel / Dinar (Palestina)', '₪', 'ILS'),
    ('Panamá', 'PA', 'Balboa panameño', 'B/.', 'PAB'),
    ('Papúa Nueva Guinea', 'PG', 'Kina papuana', 'PGK', 'PGK'),
    ('Paraguay', 'PY', 'Guaraní paraguayo', 'Gs', 'PYG'),
    ('Perú', 'PE', 'Sol peruano', 'S/', 'PEN'),
    ('Polonia', 'PL', 'Zloty polaco', 'zł', 'PLN'),
    ('Portugal', 'PT', 'Euro portugués', '€', 'EUR'),
    ('Reino Unido', 'GB', 'Libra esterlina', '£', 'GBP'),
    ('República Centroafricana', 'CF', 'Franco CFA (República Centroafricana)', 'CFA', 'XAF'),
    ('República Checa', 'CZ', 'Corona checa', 'Kč', 'CZK'),
    ('República del Congo', 'CG', 'Franco CFA (República del Congo)', 'CFA', 'XAF'),
    ('República Democrática del Congo', 'CD', 'Franco congoleño', 'CDF', 'CDF'),
    ('República Dominicana', 'DO', 'Peso dominicano', 'RD$', 'DOP'),
    ('Ruanda', 'RW', 'Franco ruandés', 'RWF', 'RWF'),
    ('Rumania', 'RO', 'Leu rumano', 'RON', 'RON'),
    ('Rusia', 'RU', 'Rublo ruso', '₽', 'RUB'),
    ('Samoa', 'WS', 'Tala samoana', 'WST', 'WST'),
    ('San Cristóbal y Nieves', 'KN', 'Dólar del Caribe Oriental (San Cristóbal y Nieves)', 'EC$', 'XCD'),
    ('San Marino', 'SM', 'Euro sanmarinense', '€', 'EUR'),
    ('San Vicente y las Granadinas', 'VC', 'Dólar del Caribe Oriental (San Vicente)', 'EC$', 'XCD'),
    ('Santa Lucía', 'LC', 'Dólar del Caribe Oriental (Santa Lucía)', 'EC$', 'XCD'),
    ('Santo Tomé y Príncipe', 'ST', 'Dobra santotomense', 'STN', 'STN'),
    ('Senegal', 'SN', 'Franco CFA (Senegal)', 'CFA', 'XOF'),
    ('Serbia', 'RS', 'Dinar serbio', 'RSD', 'RSD'),
    ('Seychelles', 'SC', 'Rupia seychellense', 'SCR', 'SCR'),
    ('Sierra Leona', 'SL', 'Leone sierraleonés', 'SLE', 'SLE'),
    ('Singapur', 'SG', 'Dólar de Singapur', 'S$', 'SGD'),
    ('Siria', 'SY', 'Libra siria', 'SYP', 'SYP'),
    ('Somalia', 'SO', 'Chelín somalí', 'SOS', 'SOS'),
    ('Sri Lanka', 'LK', 'Rupia esrilanquesa', 'Rs', 'LKR'),
    ('Sudáfrica', 'ZA', 'Rand sudafricano', 'R', 'ZAR'),
    ('Sudán', 'SD', 'Libra sudanesa', 'SDG', 'SDG'),
    ('Sudán del Sur', 'SS', 'Libra sursudanesa', 'SSP', 'SSP'),
    ('Suecia', 'SE', 'Corona sueca', 'kr', 'SEK'),
    ('Suiza', 'CH', 'Franco suizo', 'CHF', 'CHF'),
    ('Surinam', 'SR', 'Dólar surinamés', 'SRD', 'SRD'),
    ('Tailandia', 'TH', 'Baht tailandés', '฿', 'THB'),
    ('Tanzania', 'TZ', 'Chelín tanzano', 'TZS', 'TZS'),
    ('Tayikistán', 'TJ', 'Somoni tayiko', 'TJS', 'TJS'),
    ('Timor Oriental', 'TL', 'Centavo timorense (USD)', '$', 'USD'),
    ('Togo', 'TG', 'Franco CFA (Togo)', 'CFA', 'XOF'),
    ('Tonga', 'TO', 'Pa\'anga tongana', 'TOP', 'TOP'),
    ('Trinidad y Tobago', 'TT', 'Dólar de Trinidad y Tobago', 'TT$', 'TTD'),
    ('Túnez', 'TN', 'Dinar tunecino', 'TND', 'TND'),
    ('Turkmenistán', 'TM', 'Manat turcomano', 'TMT', 'TMT'),
    ('Turquía', 'TR', 'Lira turca', '₺', 'TRY'),
    ('Tuvalu', 'TV', 'Dólar tuvaluano', 'A$', 'AUD'),
    ('Ucrania', 'UA', 'Grivna ucraniana', '₴', 'UAH'),
    ('Uganda', 'UG', 'Chelín ugandés', 'UGX', 'UGX'),
    ('Uruguay', 'UY', 'Peso uruguayo', '$U', 'UYU'),
    ('Uzbekistán', 'UZ', 'Som uzbeko', 'UZS', 'UZS'),
    ('Vanuatu', 'VU', 'Vatu vanuatuense', 'VUV', 'VUV'),
    ('Venezuela', 'VE', 'Bolívar', 'Bs', 'VES'),
    ('Vietnam', 'VN', 'Dong vietnamita', '₫', 'VND'),
    ('Yemen', 'YE', 'Rial yemení', 'YER', 'YER'),
    ('Yibuti', 'DJ', 'Franco yibutiano', 'DJF', 'DJF'),
    ('Zambia', 'ZM', 'Kwacha zambiano', 'ZMW', 'ZMW'),
    ('Zimbabue', 'ZW', 'Oro de Zimbabue (ZiG)', 'ZWG', 'ZWG'),
    ('Antillas Holandesas', 'AN', 'Florín antillano neerlandés', 'ƒ', 'ANG'),
    ('Aruba', 'AW', 'Florín arubeño', 'ƒ', 'AWG'),
    ('Hong Kong', 'HK', 'Dólar de Hong Kong', 'HK$', 'HKD');

-- ----------------------------------------------------------------------------
-- 4. Tabla: albumes
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `albumes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(120) NOT NULL,
    `caracteristica` VARCHAR(120) NOT NULL DEFAULT 'Por País',
    `descripcion` TEXT NULL DEFAULT NULL,
    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_albumes_nombre` (`nombre`),
    KEY `idx_albumes_caracteristica` (`caracteristica`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tabla: monedas (simplificada para colección personal)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `monedas` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `pais_id` INT UNSIGNED NOT NULL,
    `album_id` INT UNSIGNED NULL DEFAULT NULL,
    `denominacion` VARCHAR(100) NOT NULL,
    `valor_facial` VARCHAR(40) NULL DEFAULT NULL,
    `unidad_moneda` VARCHAR(25) NULL DEFAULT NULL,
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
    KEY `idx_monedas_repetidas` (`repetidas`),
    KEY `idx_monedas_creado_en` (`creado_en`),
    KEY `idx_monedas_pais_anio` (`pais_id`, `anio`),
    KEY `idx_monedas_album_anio` (`album_id`, `anio`),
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
