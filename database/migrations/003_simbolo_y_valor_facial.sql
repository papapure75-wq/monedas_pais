-- ============================================================================
-- Migración 003: Agregar simbolo_moneda a paises y separar valor_facial +
-- unidad_moneda en monedas (manteniendo denominacion sincronizada).
-- ============================================================================

USE `control_monedas`;

-- 1. Agregar simbolo_moneda a paises
ALTER TABLE `paises`
    ADD COLUMN IF NOT EXISTS `simbolo_moneda` VARCHAR(15) NULL DEFAULT NULL AFTER `moneda_oficial`;

-- Base: asignar codigo_moneda ISO 4217 a todos para garantizar 0 nulos
UPDATE `paises`
SET `simbolo_moneda` = `codigo_moneda`
WHERE `codigo_moneda` IS NOT NULL AND `codigo_moneda` <> '';

-- Símbolos y abreviaturas cortas más reconocidas
UPDATE `paises` SET `simbolo_moneda` = '€'   WHERE `codigo_moneda` = 'EUR';
UPDATE `paises` SET `simbolo_moneda` = '$'   WHERE `codigo_moneda` = 'USD';
UPDATE `paises` SET `simbolo_moneda` = 'EC$' WHERE `codigo_moneda` = 'XCD';
UPDATE `paises` SET `simbolo_moneda` = 'CFA' WHERE `codigo_moneda` IN ('XOF', 'XAF');
UPDATE `paises` SET `simbolo_moneda` = 'A$'  WHERE `codigo_moneda` = 'AUD';

UPDATE `paises` SET `simbolo_moneda` = 'Bs'  WHERE `codigo_iso` IN ('VE', 'BO');
UPDATE `paises` SET `simbolo_moneda` = '£'   WHERE `codigo_iso` = 'GB';
UPDATE `paises` SET `simbolo_moneda` = '¥'   WHERE `codigo_iso` IN ('JP', 'CN');
UPDATE `paises` SET `simbolo_moneda` = 'R$'  WHERE `codigo_iso` = 'BR';
UPDATE `paises` SET `simbolo_moneda` = 'S/'  WHERE `codigo_iso` = 'PE';
UPDATE `paises` SET `simbolo_moneda` = 'MX$' WHERE `codigo_iso` = 'MX';
UPDATE `paises` SET `simbolo_moneda` = 'COP' WHERE `codigo_iso` = 'CO';
UPDATE `paises` SET `simbolo_moneda` = 'ARS' WHERE `codigo_iso` = 'AR';
UPDATE `paises` SET `simbolo_moneda` = 'CLP' WHERE `codigo_iso` = 'CL';
UPDATE `paises` SET `simbolo_moneda` = 'RD$' WHERE `codigo_iso` = 'DO';
UPDATE `paises` SET `simbolo_moneda` = 'Q'   WHERE `codigo_iso` = 'GT';
UPDATE `paises` SET `simbolo_moneda` = 'L'   WHERE `codigo_iso` = 'HN';
UPDATE `paises` SET `simbolo_moneda` = 'C$'  WHERE `codigo_iso` IN ('NI', 'CA');
UPDATE `paises` SET `simbolo_moneda` = '₡'   WHERE `codigo_iso` = 'CR';
UPDATE `paises` SET `simbolo_moneda` = 'Gs'  WHERE `codigo_iso` = 'PY';
UPDATE `paises` SET `simbolo_moneda` = 'B/.' WHERE `codigo_iso` = 'PA';
UPDATE `paises` SET `simbolo_moneda` = '$U'  WHERE `codigo_iso` = 'UY';
UPDATE `paises` SET `simbolo_moneda` = 'NZ$' WHERE `codigo_iso` = 'NZ';
UPDATE `paises` SET `simbolo_moneda` = 'CHF' WHERE `codigo_iso` IN ('CH', 'LI');
UPDATE `paises` SET `simbolo_moneda` = '₽'   WHERE `codigo_iso` = 'RU';
UPDATE `paises` SET `simbolo_moneda` = '₹'   WHERE `codigo_iso` = 'IN';
UPDATE `paises` SET `simbolo_moneda` = '₩'   WHERE `codigo_iso` IN ('KR', 'KP');
UPDATE `paises` SET `simbolo_moneda` = '₫'   WHERE `codigo_iso` = 'VN';
UPDATE `paises` SET `simbolo_moneda` = '฿'   WHERE `codigo_iso` = 'TH';
UPDATE `paises` SET `simbolo_moneda` = '₱'   WHERE `codigo_iso` = 'PH';
UPDATE `paises` SET `simbolo_moneda` = '₺'   WHERE `codigo_iso` = 'TR';
UPDATE `paises` SET `simbolo_moneda` = '₴'   WHERE `codigo_iso` = 'UA';
UPDATE `paises` SET `simbolo_moneda` = '₪'   WHERE `codigo_iso` IN ('IL', 'PS');
UPDATE `paises` SET `simbolo_moneda` = 'zł'  WHERE `codigo_iso` = 'PL';
UPDATE `paises` SET `simbolo_moneda` = 'kr'  WHERE `codigo_iso` IN ('SE', 'NO', 'DK', 'IS');
UPDATE `paises` SET `simbolo_moneda` = 'Kč'  WHERE `codigo_iso` = 'CZ';
UPDATE `paises` SET `simbolo_moneda` = 'Ft'  WHERE `codigo_iso` = 'HU';
UPDATE `paises` SET `simbolo_moneda` = 'R'   WHERE `codigo_iso` = 'ZA';
UPDATE `paises` SET `simbolo_moneda` = '₦'   WHERE `codigo_iso` = 'NG';
UPDATE `paises` SET `simbolo_moneda` = '₵'   WHERE `codigo_iso` = 'GH';
UPDATE `paises` SET `simbolo_moneda` = '₸'   WHERE `codigo_iso` = 'KZ';
UPDATE `paises` SET `simbolo_moneda` = '₾'   WHERE `codigo_iso` = 'GE';
UPDATE `paises` SET `simbolo_moneda` = '₼'   WHERE `codigo_iso` = 'AZ';
UPDATE `paises` SET `simbolo_moneda` = '₮'   WHERE `codigo_iso` = 'MN';
UPDATE `paises` SET `simbolo_moneda` = '₭'   WHERE `codigo_iso` = 'LA';
UPDATE `paises` SET `simbolo_moneda` = '៛'   WHERE `codigo_iso` = 'KH';
UPDATE `paises` SET `simbolo_moneda` = 'S$'  WHERE `codigo_iso` = 'SG';
UPDATE `paises` SET `simbolo_moneda` = 'RM'  WHERE `codigo_iso` = 'MY';
UPDATE `paises` SET `simbolo_moneda` = 'Rp'  WHERE `codigo_iso` = 'ID';
UPDATE `paises` SET `simbolo_moneda` = 'Rs'  WHERE `codigo_iso` IN ('PK', 'LK', 'NP', 'MU');
UPDATE `paises` SET `simbolo_moneda` = '৳'   WHERE `codigo_iso` = 'BD';
UPDATE `paises` SET `simbolo_moneda` = 'J$'  WHERE `codigo_iso` = 'JM';
UPDATE `paises` SET `simbolo_moneda` = 'TT$' WHERE `codigo_iso` = 'TT';
UPDATE `paises` SET `simbolo_moneda` = 'BZ$' WHERE `codigo_iso` = 'BZ';
UPDATE `paises` SET `simbolo_moneda` = 'Bds$' WHERE `codigo_iso` = 'BB';
UPDATE `paises` SET `simbolo_moneda` = 'B$'  WHERE `codigo_iso` = 'BS';

-- 2. Agregar valor_facial y unidad_moneda a monedas
ALTER TABLE `monedas`
    ADD COLUMN IF NOT EXISTS `valor_facial` VARCHAR(40) NULL DEFAULT NULL AFTER `denominacion`,
    ADD COLUMN IF NOT EXISTS `unidad_moneda` VARCHAR(25) NULL DEFAULT NULL AFTER `valor_facial`;

-- Migrar registros existentes en monedas separando valor inicial y unidad sin perder datos
UPDATE `monedas` m
INNER JOIN `paises` p ON p.id = m.pais_id
SET
    m.valor_facial = CASE
        WHEN m.denominacion REGEXP '^[0-9]+([./,][0-9]+)?[[:space:]]+' THEN SUBSTRING_INDEX(TRIM(m.denominacion), ' ', 1)
        ELSE TRIM(m.denominacion)
    END,
    m.unidad_moneda = CASE
        WHEN m.denominacion REGEXP '^[0-9]+([./,][0-9]+)?[[:space:]]+' THEN LEFT(TRIM(SUBSTRING(TRIM(m.denominacion), LOCATE(' ', TRIM(m.denominacion)) + 1)), 25)
        ELSE COALESCE(p.simbolo_moneda, p.codigo_moneda, '')
    END
WHERE m.valor_facial IS NULL OR m.unidad_moneda IS NULL;
