-- ============================================================================
-- Migración 004: Índices de rendimiento en la tabla `monedas`
-- Acelera filtros, ordenamientos y paginación con miles de monedas registradas.
-- Compatible con MariaDB (idempotente mediante IF NOT EXISTS).
-- ============================================================================

CREATE INDEX IF NOT EXISTS `idx_monedas_anio` ON `monedas` (`anio`);
CREATE INDEX IF NOT EXISTS `idx_monedas_repetidas` ON `monedas` (`repetidas`);
CREATE INDEX IF NOT EXISTS `idx_monedas_creado_en` ON `monedas` (`creado_en`);
CREATE INDEX IF NOT EXISTS `idx_monedas_pais_anio` ON `monedas` (`pais_id`, `anio`);
CREATE INDEX IF NOT EXISTS `idx_monedas_album_anio` ON `monedas` (`album_id`, `anio`);
