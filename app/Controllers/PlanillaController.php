<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Url;
use App\Models\Moneda;
use App\Models\Movimiento;
use App\Models\Pais;
use App\Models\Ubicacion;

/**
 * Controlador de Planillas, Reportes y Exportación CSV (/planillas).
 */
final class PlanillaController extends Controller
{
    public static function formatUbicacion(?string $codigo, ?string $posicion): string
    {
        $cod = trim((string) $codigo);
        $pos = trim((string) $posicion);

        if ($cod === '' && $pos === '') {
            return 'Sin asignar';
        }
        if ($cod !== '' && $pos !== '') {
            return $cod . ' (' . $pos . ')';
        }
        return $cod !== '' ? $cod : $pos;
    }

    public function index(): void
    {
        Auth::requirePermission('planillas.ver');

        $monedaModel    = new Moneda();
        $paisModel      = new Pais();
        $ubicacionModel = new Ubicacion();
        $paises         = $paisModel->all();
        $ubicaciones    = $ubicacionModel->all();
        $conservaciones = Moneda::conservacionCatalogo();

        $filtros = $this->parseFiltrosMaestra($_GET);
        $rows    = $monedaModel->planillaMaestra($filtros);

        $totalCantidad  = 0;
        $totalRepetidas = 0;
        $totalValor     = 0.0;
        foreach ($rows as $r) {
            $totalCantidad  += (int) $r['cantidad'];
            $totalRepetidas += (int) $r['repetidas'];
            $totalValor     += (float) $r['valor_total'];
        }

        $filtrosResumen = [];
        if ($filtros['pais_id'] > 0) {
            foreach ($paises as $p) {
                if ((int) $p['id'] === $filtros['pais_id']) {
                    $filtrosResumen[] = 'País: ' . $p['nombre'];
                    break;
                }
            }
        }
        if ($filtros['ubicacion_id'] > 0) {
            foreach ($ubicaciones as $u) {
                if ((int) $u['id'] === $filtros['ubicacion_id']) {
                    $filtrosResumen[] = 'Ubicación: ' . $u['codigo'] . ' - ' . $u['nombre'];
                    break;
                }
            }
        }
        if ($filtros['conservacion'] !== '') {
            $filtrosResumen[] = 'Conservación: ' . $filtros['conservacion'];
        }
        if ($filtros['metal'] !== '') {
            $filtrosResumen[] = 'Metal: ' . $filtros['metal'];
        }
        if ($filtros['anio_desde'] !== '' || $filtros['anio_hasta'] !== '') {
            $filtrosResumen[] = 'Año: ' . ($filtros['anio_desde'] ?: '...') . ' a ' . ($filtros['anio_hasta'] ?: '...');
        }
        if ($filtros['solo_repetidas']) {
            $filtrosResumen[] = 'Solo con repetidas';
        }

        $this->view('planillas/index', [
            'pageTitle'         => 'Planilla Maestra Detallada',
            'activePage'        => 'planillas',
            'planillaTab'       => 'maestra',
            'planillaTitulo'    => 'Planilla Maestra Detallada',
            'planillaSubtitulo' => 'Listado técnico completo del inventario numismático con totales valorados.',
            'exportUrl'         => $this->exportUrl('maestra', $filtros),
            'filtrosResumen'    => $filtrosResumen,
            'filtros'           => $filtros,
            'rows'              => $rows,
            'paises'            => $paises,
            'ubicaciones'       => $ubicaciones,
            'metales'           => $monedaModel->distinctMetales(),
            'conservaciones'    => $conservaciones,
            'totalVariedades'   => count($rows),
            'totalCantidad'     => $totalCantidad,
            'totalRepetidas'    => $totalRepetidas,
            'totalValor'        => $totalValor,
        ], 'main');
    }

    public function variedades(): void
    {
        Auth::requirePermission('planillas.ver');

        $monedaModel    = new Moneda();
        $paisModel      = new Pais();
        $paises         = $paisModel->all();
        $conservaciones = Moneda::conservacionCatalogo();

        $filtros = $this->parseFiltrosVariedades($_GET);
        $rows    = $monedaModel->planillaVariedades($filtros);

        $grupos = [];
        foreach ($rows as $r) {
            $key = $r['pais_nombre'] . '||' . $r['denominacion'] . '||' . $r['anio'];
            if (!isset($grupos[$key])) {
                $grupos[$key] = [
                    'pais'         => $r['pais_nombre'],
                    'denominacion' => $r['denominacion'],
                    'anio'         => (int) $r['anio'],
                    'items'        => [],
                    'total_piezas' => 0,
                ];
            }
            $grupos[$key]['items'][]       = $r;
            $grupos[$key]['total_piezas'] += (int) $r['cantidad'];
        }

        $filtrosResumen = [];
        if ($filtros['pais_id'] > 0) {
            foreach ($paises as $p) {
                if ((int) $p['id'] === $filtros['pais_id']) {
                    $filtrosResumen[] = 'País: ' . $p['nombre'];
                    break;
                }
            }
        }
        if ($filtros['denominacion'] !== '') {
            $filtrosResumen[] = 'Denominación: ' . $filtros['denominacion'];
        }
        if ($filtros['metal'] !== '') {
            $filtrosResumen[] = 'Metal: ' . $filtros['metal'];
        }

        $this->view('planillas/variedades', [
            'pageTitle'         => 'Planilla de Variedades Agrupadas',
            'activePage'        => 'planillas',
            'planillaTab'       => 'variedades',
            'planillaTitulo'    => 'Planilla de Variedades Agrupadas',
            'planillaSubtitulo' => 'Revisión de variedades agrupadas por País → Denominación → Año.',
            'exportUrl'         => $this->exportUrl('variedades', $filtros),
            'filtrosResumen'    => $filtrosResumen,
            'filtros'           => $filtros,
            'grupos'            => $grupos,
            'totalRows'         => count($rows),
            'paises'            => $paises,
            'metales'           => $monedaModel->distinctMetales(),
            'conservaciones'    => $conservaciones,
        ], 'main');
    }

    public function repetidas(): void
    {
        Auth::requirePermission('planillas.ver');

        $monedaModel    = new Moneda();
        $paisModel      = new Pais();
        $ubicacionModel = new Ubicacion();
        $paises         = $paisModel->all();
        $ubicaciones    = $ubicacionModel->all();

        $filtros = $this->parseFiltrosRepetidas($_GET);
        $rows    = $monedaModel->planillaRepetidas($filtros);

        $totalPiezasRep = 0;
        $totalValorRep  = 0.0;
        foreach ($rows as $r) {
            $totalPiezasRep += (int) $r['repetidas'];
            $totalValorRep  += (float) $r['valor_total_repetidas'];
        }

        $filtrosResumen = ['Solo monedas con repetidas > 0'];
        if ($filtros['pais_id'] > 0) {
            foreach ($paises as $p) {
                if ((int) $p['id'] === $filtros['pais_id']) {
                    $filtrosResumen[] = 'País: ' . $p['nombre'];
                    break;
                }
            }
        }
        if ($filtros['ubicacion_id'] > 0) {
            foreach ($ubicaciones as $u) {
                if ((int) $u['id'] === $filtros['ubicacion_id']) {
                    $filtrosResumen[] = 'Ubicación: ' . $u['codigo'] . ' - ' . $u['nombre'];
                    break;
                }
            }
        }

        $this->view('planillas/repetidas', [
            'pageTitle'          => 'Planilla de Repetidas / Canje',
            'activePage'         => 'planillas',
            'planillaTab'        => 'repetidas',
            'planillaTitulo'     => 'Planilla de Repetidas / Canje',
            'planillaSubtitulo'  => 'Control exclusivo de piezas disponibles para intercambio o venta.',
            'exportUrl'          => $this->exportUrl('repetidas', $filtros),
            'filtrosResumen'     => $filtrosResumen,
            'filtros'            => $filtros,
            'rows'               => $rows,
            'paises'             => $paises,
            'ubicaciones'        => $ubicaciones,
            'conservaciones'     => Moneda::conservacionCatalogo(),
            'totalVariedadesRep' => count($rows),
            'totalPiezasRep'     => $totalPiezasRep,
            'totalValorRep'      => $totalValorRep,
        ], 'main');
    }

    public function movimientos(): void
    {
        Auth::requirePermission('planillas.ver');

        $movimientoModel = new Movimiento();
        $movimientoTipos = Movimiento::tiposCatalogo();

        $filtros = $this->parseFiltrosMovimientos($_GET);
        $page    = isset($_GET['page']) && ctype_digit((string) $_GET['page']) ? max(1, (int) $_GET['page']) : 1;
        $result  = $movimientoModel->paginateGlobal($filtros, $page, 25);

        $filtrosResumen = [];
        if ($filtros['tipo_mov'] !== '') {
            $filtrosResumen[] = 'Tipo: ' . ($movimientoTipos[$filtros['tipo_mov']]['label'] ?? $filtros['tipo_mov']);
        }
        if ($filtros['fecha_desde'] !== '' || $filtros['fecha_hasta'] !== '') {
            $filtrosResumen[] = 'Fecha: ' . ($filtros['fecha_desde'] ?: '...') . ' a ' . ($filtros['fecha_hasta'] ?: '...');
        }
        if ($filtros['q'] !== '') {
            $filtrosResumen[] = 'Búsqueda: ' . $filtros['q'];
        }

        $this->view('planillas/movimientos', [
            'pageTitle'         => 'Planilla de Movimientos',
            'activePage'        => 'planillas',
            'planillaTab'       => 'movimientos',
            'planillaTitulo'    => 'Planilla de Movimientos',
            'planillaSubtitulo' => 'Auditoría cronológica global de entradas, salidas, canjes y ajustes de inventario.',
            'exportUrl'         => $this->exportUrl('movimientos', $filtros),
            'filtrosResumen'    => $filtrosResumen,
            'filtros'           => $filtros,
            'rows'              => $result['items'],
            'totalRows'         => $result['total'],
            'page'              => $result['page'],
            'totalPages'        => $result['totalPages'],
            'movimientoTipos'   => $movimientoTipos,
        ], 'main');
    }

    public function exportar(): void
    {
        Auth::requirePermission('planillas.ver');

        $tipo    = strtolower(trim((string) ($_GET['tipo'] ?? 'maestra')));
        $allowed = ['maestra', 'variedades', 'repetidas', 'movimientos'];

        if (!in_array($tipo, $allowed, true)) {
            $this->flash('danger', 'Tipo de planilla de exportación no válido.');
            $this->redirect('/planillas');
        }

        $monedaModel     = new Moneda();
        $movimientoModel = new Movimiento();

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

        fwrite($out, "\xEF\xBB\xBF");
        $writeRow = static fn(array $row) => fputcsv($out, $row, ';', '"', '\\');

        if ($tipo === 'maestra') {
            $rows = $monedaModel->planillaMaestra($this->parseFiltrosMaestra($_GET));
            $writeRow(['Código Único', 'País', 'Denominación', 'Año', 'Ceca', 'Metal', 'Variedad', 'Conservación', 'Cantidad', 'Repetidas', 'Ubicación / Posición', 'Referencia Catálogo', 'Valor Unitario', 'Valor Total']);

            $totalCant = 0;
            $totalRep  = 0;
            $totalVal  = 0.0;
            foreach ($rows as $r) {
                $totalCant += (int) $r['cantidad'];
                $totalRep  += (int) $r['repetidas'];
                $totalVal  += (float) $r['valor_total'];
                $writeRow([
                    $safeText($r['codigo_unico']), $safeText($r['pais_nombre']), $safeText($r['denominacion']),
                    (int) $r['anio'], $safeText($r['ceca']), $safeText($r['metal']), $safeText($r['variedad']),
                    $safeText($r['conservacion']), (int) $r['cantidad'], (int) $r['repetidas'],
                    $safeText(self::formatUbicacion($r['ubicacion_codigo'], $r['posicion_exacta'])),
                    $safeText($r['referencia_catalogo']),
                    number_format((float) $r['valor_estimado'], 2, '.', ''),
                    number_format((float) $r['valor_total'], 2, '.', ''),
                ]);
            }
            $writeRow(['TOTALES (' . count($rows) . ' variedades)', '', '', '', '', '', '', '', $totalCant, $totalRep, '', '', '', number_format($totalVal, 2, '.', '')]);
        } elseif ($tipo === 'variedades') {
            $rows = $monedaModel->planillaVariedades($this->parseFiltrosVariedades($_GET));
            $writeRow(['País', 'Denominación', 'Año', 'Código Único', 'Variedad', 'Ceca', 'Metal', 'Conservación', 'Cantidad', 'Ubicación / Posición', 'Referencia Catálogo']);
            foreach ($rows as $r) {
                $writeRow([
                    $safeText($r['pais_nombre']), $safeText($r['denominacion']), (int) $r['anio'],
                    $safeText($r['codigo_unico']), $safeText($r['variedad']), $safeText($r['ceca']),
                    $safeText($r['metal']), $safeText($r['conservacion']), (int) $r['cantidad'],
                    $safeText(self::formatUbicacion($r['ubicacion_codigo'], $r['posicion_exacta'])),
                    $safeText($r['referencia_catalogo']),
                ]);
            }
        } elseif ($tipo === 'repetidas') {
            $rows = $monedaModel->planillaRepetidas($this->parseFiltrosRepetidas($_GET));
            $writeRow(['Código Único', 'País', 'Denominación', 'Año', 'Variedad', 'Conservación', 'Cantidad Repetida', 'Ubicación Exacta', 'Valor Unitario', 'Valor Total Repetidas']);
            $totalRep = 0;
            $totalVal = 0.0;
            foreach ($rows as $r) {
                $totalRep += (int) $r['repetidas'];
                $totalVal += (float) $r['valor_total_repetidas'];
                $writeRow([
                    $safeText($r['codigo_unico']), $safeText($r['pais_nombre']), $safeText($r['denominacion']),
                    (int) $r['anio'], $safeText($r['variedad']), $safeText($r['conservacion']),
                    (int) $r['repetidas'],
                    $safeText(self::formatUbicacion($r['ubicacion_codigo'], $r['posicion_exacta'])),
                    number_format((float) $r['valor_estimado'], 2, '.', ''),
                    number_format((float) $r['valor_total_repetidas'], 2, '.', ''),
                ]);
            }
            $writeRow(['TOTALES (' . count($rows) . ' variedades)', '', '', '', '', '', $totalRep, '', '', number_format($totalVal, 2, '.', '')]);
        } elseif ($tipo === 'movimientos') {
            $result = $movimientoModel->paginateGlobal($this->parseFiltrosMovimientos($_GET), null, null);
            $writeRow(['Fecha / Hora', 'Tipo', 'Código Moneda', 'País', 'Denominación', 'Año', 'Cantidad', 'Observación', 'Usuario']);
            foreach ($result['items'] as $mv) {
                $qty = (int) $mv['cantidad'];
                if ($mv['tipo'] === 'salida' || $mv['tipo'] === 'canje') {
                    $qty = -$qty;
                }
                $writeRow([
                    date('Y-m-d H:i:s', strtotime((string) $mv['fecha'])),
                    $safeText($mv['tipo']), $safeText($mv['codigo_unico']), $safeText($mv['pais_nombre']),
                    $safeText($mv['denominacion']), (int) $mv['anio'], $qty,
                    $safeText($mv['observacion']), $safeText($mv['usuario_nombre']),
                ]);
            }
        }

        fclose($out);
        exit;
    }

    private function parseFiltrosMaestra(array $get): array
    {
        $cons = strtoupper(trim((string) ($get['conservacion'] ?? '')));
        if ($cons !== '' && !array_key_exists($cons, Moneda::conservacionCatalogo())) {
            $cons = '';
        }
        $anioDesde = trim((string) ($get['anio_desde'] ?? ''));
        $anioHasta = trim((string) ($get['anio_hasta'] ?? ''));
        if ($anioDesde !== '' && !preg_match('/^-?\d{1,4}$/', $anioDesde)) {
            $anioDesde = '';
        }
        if ($anioHasta !== '' && !preg_match('/^-?\d{1,4}$/', $anioHasta)) {
            $anioHasta = '';
        }

        return [
            'pais_id'        => isset($get['pais_id']) && ctype_digit((string) $get['pais_id']) ? (int) $get['pais_id'] : 0,
            'ubicacion_id'   => isset($get['ubicacion_id']) && ctype_digit((string) $get['ubicacion_id']) ? (int) $get['ubicacion_id'] : 0,
            'conservacion'   => $cons,
            'metal'          => trim((string) ($get['metal'] ?? '')),
            'anio_desde'     => $anioDesde,
            'anio_hasta'     => $anioHasta,
            'solo_repetidas' => isset($get['solo_repetidas']) && (string) $get['solo_repetidas'] === '1',
        ];
    }

    private function parseFiltrosVariedades(array $get): array
    {
        return [
            'pais_id'      => isset($get['pais_id']) && ctype_digit((string) $get['pais_id']) ? (int) $get['pais_id'] : 0,
            'denominacion' => trim((string) ($get['denominacion'] ?? '')),
            'metal'        => trim((string) ($get['metal'] ?? '')),
        ];
    }

    private function parseFiltrosRepetidas(array $get): array
    {
        return [
            'pais_id'      => isset($get['pais_id']) && ctype_digit((string) $get['pais_id']) ? (int) $get['pais_id'] : 0,
            'ubicacion_id' => isset($get['ubicacion_id']) && ctype_digit((string) $get['ubicacion_id']) ? (int) $get['ubicacion_id'] : 0,
        ];
    }

    private function parseFiltrosMovimientos(array $get): array
    {
        $tipoMov = trim((string) ($get['tipo_mov'] ?? ''));
        if ($tipoMov !== '' && !array_key_exists($tipoMov, Movimiento::tiposCatalogo())) {
            $tipoMov = '';
        }
        $fDesde = trim((string) ($get['fecha_desde'] ?? ''));
        $fHasta = trim((string) ($get['fecha_hasta'] ?? ''));
        if ($fDesde !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fDesde)) {
            $fDesde = '';
        }
        if ($fHasta !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fHasta)) {
            $fHasta = '';
        }

        return [
            'tipo_mov'    => $tipoMov,
            'fecha_desde' => $fDesde,
            'fecha_hasta' => $fHasta,
            'q'           => trim((string) ($get['q'] ?? '')),
        ];
    }

    private function exportUrl(string $tipo, array $filters): string
    {
        $clean = ['tipo' => $tipo];
        foreach ($filters as $k => $v) {
            if ($v === true) {
                $clean[$k] = '1';
            } elseif ($v !== false && $v !== '' && $v !== 0 && $v !== null) {
                $clean[$k] = (string) $v;
            }
        }
        return Url::to('/planillas/exportar?' . http_build_query($clean));
    }
}
