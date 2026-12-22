-- ============================================================================
-- Migración 005: Índices de rendimiento en la tabla `albumes`
-- Acelera ordenamiento alfabético, búsqueda y filtro por característica.
-- ============================================================================

CREATE INDEX IF NOT EXISTS `idx_albumes_nombre` ON `albumes` (`nombre`);
CREATE INDEX IF NOT EXISTS `idx_albumes_caracteristica` ON `albumes` (`caracteristica`);
