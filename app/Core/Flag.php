<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Helper reutilizable para renderizar banderas SVG locales (flag-icons 4x3)
 * a partir del código ISO 3166-1 alpha-2 almacenado en `paises.codigo_iso`.
 */
final class Flag
{
    private const ALLOWED_SIZES = ['sm', 'md', 'lg'];

    /**
     * Genera el HTML de una bandera SVG local o un ícono de globo discreto si el ISO no es válido.
     */
    public static function html(?string $iso, string $nombre = '', string $size = 'md'): string
    {
        $sizeKey = in_array($size, self::ALLOWED_SIZES, true) ? $size : 'md';
        $clean   = trim((string) ($iso ?? ''));

        if (!preg_match('/^[a-zA-Z]{2}$/', $clean)) {
            $titleAttr = $nombre !== '' ? ' title="' . Url::e($nombre) . '"' : '';
            return '<i class="bi bi-globe2 text-muted cs-flag-fallback cs-flag-' . $sizeKey . '"' . $titleAttr . ' aria-hidden="true"></i>';
        }

        $code      = strtolower($clean);
        $titleAttr = $nombre !== '' ? ' title="' . Url::e($nombre) . '"' : '';

        return '<span class="fi fi-' . $code . ' cs-flag cs-flag-' . $sizeKey . '"' . $titleAttr . ' aria-hidden="true"></span>';
    }
}
