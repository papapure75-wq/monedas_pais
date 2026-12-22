<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/_helpers.php';

require_permission('planillas.ver');

$pdo  = getDB();
$tipo = strtolower(trim((string) ($_GET['tipo'] ?? 'maestra')));

$allowed = ['maestra', 'variedades', 'repetidas', 'movimientos'];
if (!in_array($tipo, $allowed, true)) {
    set_flash('danger', 'Tipo de planilla de exportación no válido.');
    redirect('modules/planillas/index.php');
}

/**
 * Neutraliza posible inyección de fórmulas en celdas de texto al abrir CSV en Excel/Calc.
 */
$safeText = static function (?string $val): string {
    $str = (string) $val;
    if ($str !== '' && in_array($str[0], ['=', '+', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
};

$fileNames = [
    'maestra'     => 'planilla_monedas_' . date('Y-m-d') . '.csv',
    'variedades'  => 'planilla_variedades_' . date('Y-m-d') . '.csv',
    'repetidas'   => 'planilla_repetidas_' . date('Y-m-d') . '.csv',
    'movimientos' => 'planilla_movimientos_' . date('Y-m-d') . '.csv',
];

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $fileNames[$tipo] . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$out = fopen('php://output', 'wb');
if ($out === false) {
    exit;
}

// BOM UTF-8 para correcta interpretación de tildes y ñ en Excel y LibreOffice Calc
fwrite($out, "\xEF\xBB\xBF");

$writeRow = static function (array $row) use ($out): void {
    fputcsv($out, $row, ';', '"', '\\');
};

if ($tipo === 'maestra') {
    $filtros = parse_filtros_maestra($_GET);
    $rows    = query_planilla_maestra($pdo, $filtros);

    $writeRow([
        'Código Único',
        'País',
        'Denominación',
        'Año',
        'Ceca',
        'Metal',
        'Variedad',
        'Conservación',
        'Cantidad',
        'Repetidas',
        'Ubicación / Posición',
        'Referencia Catálogo',
        'Valor Unitario',
        'Valor Total',
    ]);

    $totalCant = 0;
    $totalRep  = 0;
    $totalVal  = 0.0;

    foreach ($rows as $r) {
        $cant = (int) $r['cantidad'];
        $rep  = (int) $r['repetidas'];
        $valU = (float) $r['valor_estimado'];
        $valT = (float) $r['valor_total'];

        $totalCant += $cant;
        $totalRep  += $rep;
        $totalVal  += $valT;

        $writeRow([
            $safeText($r['codigo_unico']),
            $safeText($r['pais_nombre']),
            $safeText($r['denominacion']),
            (int) $r['anio'],
            $safeText($r['ceca']),
            $safeText($r['metal']),
            $safeText($r['variedad']),
            $safeText($r['conservacion']),
            $cant,
            $rep,
            $safeText(format_ubicacion_completa($r['ubicacion_codigo'], $r['posicion_exacta'])),
            $safeText($r['referencia_catalogo']),
            number_format($valU, 2, '.', ''),
            number_format($valT, 2, '.', ''),
        ]);
    }

    $writeRow([
        'TOTALES (' . count($rows) . ' variedades)',
        '', '', '', '', '', '', '',
        $totalCant,
        $totalRep,
        '', '', '',
        number_format($totalVal, 2, '.', ''),
    ]);
} elseif ($tipo === 'variedades') {
    $filtros = parse_filtros_variedades($_GET);
    $rows    = query_planilla_variedades($pdo, $filtros);

    $writeRow([
        'País',
        'Denominación',
        'Año',
        'Código Único',
        'Variedad',
        'Ceca',
        'Metal',
        'Conservación',
        'Cantidad',
        'Ubicación / Posición',
        'Referencia Catálogo',
    ]);

    foreach ($rows as $r) {
        $writeRow([
            $safeText($r['pais_nombre']),
            $safeText($r['denominacion']),
            (int) $r['anio'],
            $safeText($r['codigo_unico']),
            $safeText($r['variedad']),
            $safeText($r['ceca']),
            $safeText($r['metal']),
            $safeText($r['conservacion']),
            (int) $r['cantidad'],
            $safeText(format_ubicacion_completa($r['ubicacion_codigo'], $r['posicion_exacta'])),
            $safeText($r['referencia_catalogo']),
        ]);
    }
} elseif ($tipo === 'repetidas') {
    $filtros = parse_filtros_repetidas($_GET);
    $rows    = query_planilla_repetidas($pdo, $filtros);

    $writeRow([
        'Código Único',
        'País',
        'Denominación',
        'Año',
        'Variedad',
        'Conservación',
        'Cantidad Repetida',
        'Ubicación Exacta',
        'Valor Unitario',
        'Valor Total Repetidas',
    ]);

    $totalRep = 0;
    $totalVal = 0.0;

    foreach ($rows as $r) {
        $rep  = (int) $r['repetidas'];
        $valU = (float) $r['valor_estimado'];
        $valT = (float) $r['valor_total_repetidas'];

        $totalRep += $rep;
        $totalVal += $valT;

        $writeRow([
            $safeText($r['codigo_unico']),
            $safeText($r['pais_nombre']),
            $safeText($r['denominacion']),
            (int) $r['anio'],
            $safeText($r['variedad']),
            $safeText($r['conservacion']),
            $rep,
            $safeText(format_ubicacion_completa($r['ubicacion_codigo'], $r['posicion_exacta'])),
            number_format($valU, 2, '.', ''),
            number_format($valT, 2, '.', ''),
        ]);
    }

    $writeRow([
        'TOTALES (' . count($rows) . ' variedades)',
        '', '', '', '', '',
        $totalRep,
        '', '',
        number_format($totalVal, 2, '.', ''),
    ]);
} elseif ($tipo === 'movimientos') {
    $filtros = parse_filtros_movimientos($_GET);
    $rows    = query_planilla_movimientos($pdo, $filtros, null, null);

    $writeRow([
        'Fecha / Hora',
        'Tipo',
        'Código Moneda',
        'País',
        'Denominación',
        'Año',
        'Cantidad',
        'Observación',
        'Usuario',
    ]);

    foreach ($rows as $mv) {
        $qty = (int) $mv['cantidad'];
        if ($mv['tipo'] === 'salida' || $mv['tipo'] === 'canje') {
            $qty = -$qty;
        }

        $writeRow([
            date('Y-m-d H:i:s', strtotime((string) $mv['fecha'])),
            $safeText($mv['tipo']),
            $safeText($mv['codigo_unico']),
            $safeText($mv['pais_nombre']),
            $safeText($mv['denominacion']),
            (int) $mv['anio'],
            $qty,
            $safeText($mv['observacion']),
            $safeText($mv['usuario_nombre']),
        ]);
    }
}

fclose($out);
exit;
