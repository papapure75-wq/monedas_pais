-- ============================================================================
-- Migración 006: Agregar territorios emisores (Aruba, Antillas Holandesas,
-- Hong Kong) al catálogo de países/emisores.
-- ============================================================================

INSERT IGNORE INTO `paises` (`nombre`, `codigo_iso`, `moneda_oficial`, `simbolo_moneda`, `codigo_moneda`) VALUES
    ('Antillas Holandesas', 'AN', 'Florín antillano neerlandés', 'ƒ', 'ANG'),
    ('Aruba', 'AW', 'Florín arubeño', 'ƒ', 'AWG'),
    ('Hong Kong', 'HK', 'Dólar de Hong Kong', 'HK$', 'HKD');
