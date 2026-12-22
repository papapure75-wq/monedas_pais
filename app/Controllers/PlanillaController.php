<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Url;
use App\Models\Album;
use App\Models\Moneda;
use App\Models\Pais;

/**
 * Controlador de Planillas y Reportes (General, Por Álbum y Repetidas + CSV UTF-8 BOM).
 */
final class PlanillaController extends Controller
{
    public function index(): void
    {
        Auth::requirePermission('planillas.ver');

        $monedaModel = new Moneda();
        $paisModel   = new Pais();
        $albumModel  = new Album();
        $paises      = $paisModel->all();
        $albumes     = $albumModel->all();

        $filtros = $this->parseFiltros($_GET);
        $rows    = $monedaModel->planillaGeneral($filtros);

        $totalCantidad  = 0;
        $totalRepetidas = 0;
        foreach ($rows as $r) {
            $totalCantidad  += (int) $r['cantidad'];
            $totalRepetidas += (int) $r['repetidas'];
        }

        $this->view('planillas/index', [
            'pageTitle'         => 'Planilla General',
            'activePage'        => 'planillas',
            'planillaTab'       => 'general',
            'planillaTitulo'    => 'Planilla General de Monedas',
            'planillaSubtitulo' => 'Listado completo de tu colección personal con totales de piezas y repetidas.',
            'exportUrl'         => $this->exportUrl('general', $filtros),
            'filtrosResumen'    => $this->buildFiltrosResumen($filtros, $paises, $albumes),
            'filtros'           => $filtros,
            'rows'              => $rows,
            'paises'            => $paises,
            'albumes'           => $albumes,
            'totalRegistros'    => count($rows),
            'totalCantidad'     => $totalCantidad,
            'totalRepetidas'    => $totalRepetidas,
        ], 'main');
    }

    public function albumes(): void
    {
        Auth::requirePermission('planillas.ver');

        $monedaModel = new Moneda();
        $paisModel   = new Pais();
        $albumModel  = new Album();
        $paises      = $paisModel->all();
        $albumes     = $albumModel->all();

        $filtros = $this->parseFiltros($_GET);
        $rows    = $monedaModel->planillaPorAlbum($filtros);

        $grupos = [];
        foreach ($rows as $r) {
            $key = (string) ($r['album_id'] ?? 'sin_album');
            if (!isset($grupos[$key])) {
                $grupos[$key] = [
                    'album_id'       => $r['album_id'],
                    'nombre'         => $r['album_nombre'],
                    'caracteristica' => $r['album_caracteristica'],
                    'items'          => [],
                    'total_piezas'   => 0,
                    'total_rep'      => 0,
                ];
            }
            $grupos[$key]['items'][]       = $r;
            $grupos[$key]['total_piezas'] += (int) $r['cantidad'];
            $grupos[$key]['total_rep']    += (int) $r['repetidas'];
        }

        $this->view('planillas/albumes', [
            'pageTitle'         => 'Planilla por Álbum',
            'activePage'        => 'planillas',
            'planillaTab'       => 'albumes',
            'planillaTitulo'    => 'Planilla Agrupada por Álbum',
            'planillaSubtitulo' => 'Detalle de monedas organizadas por cada álbum con subtotales.',
            'exportUrl'         => $this->exportUrl('albumes', $filtros),
            'filtrosResumen'    => $this->buildFiltrosResumen($filtros, $paises, $albumes),
            'filtros'           => $filtros,
            'grupos'            => $grupos,
            'totalRows'         => count($rows),
            'paises'            => $paises,
            'albumes'           => $albumes,
        ], 'main');
    }

    public function repetidas(): void
    {
        Auth::requirePermission('planillas.ver');

        $monedaModel = new Moneda();
        $paisModel   = new Pais();
        $albumModel  = new Album();
        $paises      = $paisModel->all();
        $albumes     = $albumModel->all();

        $filtros                   = $this->parseFiltros($_GET);
        $filtros['solo_repetidas'] = true;
        $rows                      = $monedaModel->planillaRepetidas($filtros);

        $totalPiezasRep = 0;
        foreach ($rows as $r) {
            $totalPiezasRep += (int) $r['repetidas'];
        }

        $this->view('planillas/repetidas', [
            'pageTitle'         => 'Planilla de Repetidas',
            'activePage'        => 'planillas',
            'planillaTab'       => 'repetidas',
            'planillaTitulo'    => 'Planilla de Monedas Repetidas',
            'planillaSubtitulo' => 'Control rápido de piezas disponibles para intercambio o regalo.',
            'exportUrl'         => $this->exportUrl('repetidas', $filtros),
            'filtrosResumen'    => $this->buildFiltrosResumen($filtros, $paises, $albumes),
            'filtros'           => $filtros,
            'rows'              => $rows,
            'paises'            => $paises,
            'albumes'           => $albumes,
            'totalRegistrosRep' => count($rows),
            'totalPiezasRep'    => $totalPiezasRep,
        ], 'main');
    }

    public function exportar(): void
    {
        Auth::requirePermission('planillas.ver');

        $tipo    = strtolower(trim((string) ($_GET['tipo'] ?? 'general')));
        $allowed = ['general', 'albumes', 'repetidas'];

        if (!in_array($tipo, $allowed, true)) {
            $this->flash('danger', 'Tipo de planilla de exportación no válido.');
            $this->redirect('/planillas');
        }

        $monedaModel = new Moneda();
        $filtros     = $this->parseFiltros($_GET);

        $safeText = static function (?string $val): string {
            $str = (string) $val;
            if ($str !== '' && in_array($str[0], ['=', '+', '@', "\t", "\r"], true)) {
                return "'" . $str;
            }
            return $str;
        };

        $fileNames = [
            'general'   => 'planilla_general_' . date('Y-m-d') . '.csv',
            'albumes'   => 'planilla_por_album_' . date('Y-m-d') . '.csv',
            'repetidas' => 'planilla_repetidas_' . date('Y-m-d') . '.csv',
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

        if ($tipo === 'general') {
            $rows = $monedaModel->planillaGeneral($filtros);
            $writeRow(['País', 'Álbum', 'Denominación', 'Año', 'Cantidad Total', 'Repetidas', 'Descripción']);
            $tCant = 0;
            $tRep  = 0;
            foreach ($rows as $r) {
                $tCant += (int) $r['cantidad'];
                $tRep  += (int) $r['repetidas'];
                $writeRow([
                    $safeText($r['pais_nombre']),
                    $safeText($r['album_nombre'] ?? 'Sin álbum'),
                    $safeText($r['denominacion']),
                    $r['anio'] !== null ? (int) $r['anio'] : '',
                    (int) $r['cantidad'],
                    (int) $r['repetidas'],
                    $safeText($r['descripcion']),
                ]);
            }
            $writeRow(['TOTALES (' . count($rows) . ' registros)', '', '', '', $tCant, $tRep, '']);
        } elseif ($tipo === 'albumes') {
            $rows = $monedaModel->planillaPorAlbum($filtros);
            $writeRow(['Álbum', 'Característica', 'País', 'Denominación', 'Año', 'Cantidad Total', 'Repetidas', 'Descripción']);
            foreach ($rows as $r) {
                $writeRow([
                    $safeText($r['album_nombre']),
                    $safeText($r['album_caracteristica']),
                    $safeText($r['pais_nombre']),
                    $safeText($r['denominacion']),
                    $r['anio'] !== null ? (int) $r['anio'] : '',
                    (int) $r['cantidad'],
                    (int) $r['repetidas'],
                    $safeText($r['descripcion']),
                ]);
            }
        } elseif ($tipo === 'repetidas') {
            $rows = $monedaModel->planillaRepetidas($filtros);
            $writeRow(['País', 'Álbum', 'Denominación', 'Año', 'Repetidas', 'Cantidad Total', 'Descripción']);
            $tRep = 0;
            foreach ($rows as $r) {
                $tRep += (int) $r['repetidas'];
                $writeRow([
                    $safeText($r['pais_nombre']),
                    $safeText($r['album_nombre'] ?? 'Sin álbum'),
                    $safeText($r['denominacion']),
                    $r['anio'] !== null ? (int) $r['anio'] : '',
                    (int) $r['repetidas'],
                    (int) $r['cantidad'],
                    $safeText($r['descripcion']),
                ]);
            }
            $writeRow(['TOTALES (' . count($rows) . ' registros)', '', '', '', $tRep, '', '']);
        }

        fclose($out);
        exit;
    }

    private function parseFiltros(array $get): array
    {
        $anio = trim((string) ($get['anio'] ?? ''));
        if ($anio !== '' && !preg_match('/^-?\d{1,4}$/', $anio)) {
            $anio = '';
        }

        return [
            'pais_id'        => isset($get['pais_id']) && ctype_digit((string) $get['pais_id']) ? (int) $get['pais_id'] : 0,
            'album_id'       => isset($get['album_id']) && ctype_digit((string) $get['album_id']) ? (int) $get['album_id'] : 0,
            'anio'           => $anio,
            'q'              => trim((string) ($get['q'] ?? '')),
            'solo_repetidas' => isset($get['solo_repetidas']) && (string) $get['solo_repetidas'] === '1',
        ];
    }

    private function buildFiltrosResumen(array $f, array $paises, array $albumes): array
    {
        $resumen = [];
        if ($f['pais_id'] > 0) {
            foreach ($paises as $p) {
                if ((int) $p['id'] === $f['pais_id']) {
                    $resumen[] = 'País: ' . $p['nombre'];
                    break;
                }
            }
        }
        if ($f['album_id'] > 0) {
            foreach ($albumes as $a) {
                if ((int) $a['id'] === $f['album_id']) {
                    $resumen[] = 'Álbum: ' . $a['nombre'];
                    break;
                }
            }
        }
        if ($f['anio'] !== '') {
            $resumen[] = 'Año: ' . $f['anio'];
        }
        if ($f['q'] !== '') {
            $resumen[] = 'Búsqueda: ' . $f['q'];
        }
        if ($f['solo_repetidas']) {
            $resumen[] = 'Solo repetidas';
        }
        return $resumen;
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
