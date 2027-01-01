<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Url;
use App\Models\Moneda;
use App\Models\Pais;

/**
 * Controlador del módulo interactivo Mapa Mundi (/mapa-mundi).
 */
final class MapaController extends Controller
{
    private const CONTINENTES = ['América', 'Europa', 'Asia', 'África', 'Oceanía'];

    public function index(): void
    {
        Auth::requireLogin();
        Auth::requirePermission('monedas.ver');

        $paisModel = new Pais();
        $rows      = $paisModel->allForWorldMap();

        $continentesStats = [];
        foreach (self::CONTINENTES as $cont) {
            $continentesStats[$cont] = [
                'nombre'       => $cont,
                'conquistados' => 0,
                'total'        => 0,
                'porcentaje'   => 0.0,
                'registros'    => 0,
                'piezas'       => 0,
                'repetidas'    => 0,
            ];
        }

        $totalPaises        = count($rows);
        $paisesConquistados = 0;
        $totalRegistros     = 0;
        $totalPiezas        = 0;
        $totalRepetidas     = 0;
        $mapaPaises         = [];

        foreach ($rows as $r) {
            $id        = (int) $r['id'];
            $registros = (int) $r['registros'];
            $piezas    = (int) $r['total_piezas'];
            $repetidas = (int) $r['total_repetidas'];
            $cont      = (string) ($r['continente'] ?? '');
            $iso       = strtoupper(trim((string) ($r['codigo_iso'] ?? '')));
            $isoNum    = trim((string) ($r['codigo_iso_num'] ?? ''));

            if ($registros > 0) {
                $paisesConquistados++;
            }
            $totalRegistros += $registros;
            $totalPiezas    += $piezas;
            $totalRepetidas += $repetidas;

            if (isset($continentesStats[$cont])) {
                $continentesStats[$cont]['total']++;
                if ($registros > 0) {
                    $continentesStats[$cont]['conquistados']++;
                }
                $continentesStats[$cont]['registros'] += $registros;
                $continentesStats[$cont]['piezas']    += $piezas;
                $continentesStats[$cont]['repetidas'] += $repetidas;
            }

            $mapaPaises[] = [
                'id'             => $id,
                'nombre'         => (string) $r['nombre'],
                'iso'            => $iso,
                'iso_lower'      => preg_match('/^[A-Z]{2}$/', $iso) ? strtolower($iso) : '',
                'iso_num'        => $isoNum,
                'continente'     => $cont,
                'lat'            => $r['latitud'] !== null ? (float) $r['latitud'] : null,
                'lng'            => $r['longitud'] !== null ? (float) $r['longitud'] : null,
                'moneda_oficial' => (string) ($r['moneda_oficial'] ?? ''),
                'simbolo_moneda' => (string) ($r['simbolo_moneda'] ?? ''),
                'codigo_moneda'  => (string) ($r['codigo_moneda'] ?? ''),
                'registros'      => $registros,
                'piezas'         => $piezas,
                'repetidas'      => $repetidas,
            ];
        }

        $continentesAlcanzados = 0;
        foreach ($continentesStats as $cont => &$st) {
            $st['porcentaje'] = $st['total'] > 0
                ? round(($st['conquistados'] / $st['total']) * 100, 1)
                : 0.0;
            if ($st['conquistados'] > 0) {
                $continentesAlcanzados++;
            }
        }
        unset($st);

        $porcentajeMundial = $totalPaises > 0
            ? round(($paisesConquistados / $totalPaises) * 100, 1)
            : 0.0;

        $globalStats = [
            'paises_conquistados'    => $paisesConquistados,
            'total_paises'           => $totalPaises,
            'paises_faltantes'       => max(0, $totalPaises - $paisesConquistados),
            'porcentaje_mundial'     => $porcentajeMundial,
            'total_registros'        => $totalRegistros,
            'total_piezas'           => $totalPiezas,
            'total_repetidas'        => $totalRepetidas,
            'continentes_alcanzados' => $continentesAlcanzados,
            'total_continentes'      => count(self::CONTINENTES),
        ];

        $ver = APP_ASSET_VERSION;

        $this->view('mapa/index', [
            'pageTitle'        => 'Mapa Mundi',
            'activePage'       => 'mapa_mundi',
            'globalStats'      => $globalStats,
            'continentesStats' => $continentesStats,
            'mapaPaises'       => $mapaPaises,
            'canCreateMoneda'  => Auth::can('monedas.crear'),
            'extraScripts'     => [
                Url::asset('vendor/world-map/d3.min.js?v=' . $ver),
                Url::asset('vendor/world-map/topojson-client.min.js?v=' . $ver),
                Url::asset('js/mapa-mundi.js?v=' . $ver),
            ],
        ], 'main');
    }

    public function paisDetalle(string $idParam): void
    {
        if (!Auth::isLoggedIn()) {
            $this->json(['ok' => false, 'error' => 'Sesión expirada.'], 401);
        }
        Auth::syncActiveSessionUser();
        if (!Auth::can('monedas.ver')) {
            $this->json(['ok' => false, 'error' => 'Permisos insuficientes.'], 403);
        }

        $id = ctype_digit($idParam) ? (int) $idParam : 0;
        if ($id <= 0) {
            $this->json(['ok' => false, 'error' => 'Identificador de país inválido.'], 400);
        }

        $paisModel = new Pais();
        $pais      = $paisModel->findForWorldMap($id);
        if ($pais === null) {
            $this->json(['ok' => false, 'error' => 'El país solicitado no existe.'], 404);
        }

        $monedaModel = new Moneda();
        $monedasRows = $monedaModel->byPais($id);

        $monedas = [];
        foreach ($monedasRows as $m) {
            $desc = trim((string) ($m['descripcion'] ?? ''));
            if (mb_strlen($desc) > 110) {
                $desc = rtrim(mb_substr($desc, 0, 107)) . '...';
            }

            $monedas[] = [
                'id'                 => (int) $m['id'],
                'denominacion'       => (string) $m['denominacion'],
                'anio'               => $m['anio'] !== null ? (int) $m['anio'] : null,
                'cantidad'           => (int) $m['cantidad'],
                'repetidas'          => (int) $m['repetidas'],
                'imagen_anverso'     => $m['imagen_anverso'],
                'imagen_anverso_url' => MonedaController::imageUrl($m['imagen_anverso'] !== null ? (string) $m['imagen_anverso'] : null),
                'album_id'           => $m['album_id'] !== null ? (int) $m['album_id'] : null,
                'album_nombre'       => (string) ($m['album_nombre'] ?? ''),
                'album_url'          => $m['album_id'] !== null ? Url::to('/albumes/ver/' . (int) $m['album_id']) : null,
                'descripcion'        => $desc,
                'url_ver'            => Url::to('/monedas/ver/' . (int) $m['id']),
            ];
        }

        $iso = strtoupper(trim((string) ($pais['codigo_iso'] ?? '')));

        $this->json([
            'ok'         => true,
            'can_create' => Auth::can('monedas.crear'),
            'pais'       => [
                'id'              => (int) $pais['id'],
                'nombre'          => (string) $pais['nombre'],
                'codigo_iso'      => $iso,
                'iso_lower'       => preg_match('/^[A-Z]{2}$/', $iso) ? strtolower($iso) : '',
                'continente'      => (string) ($pais['continente'] ?? ''),
                'moneda_oficial'  => (string) ($pais['moneda_oficial'] ?? ''),
                'simbolo_moneda'  => (string) ($pais['simbolo_moneda'] ?? ''),
                'codigo_moneda'   => (string) ($pais['codigo_moneda'] ?? ''),
                'registros'       => (int) $pais['registros'],
                'total_piezas'    => (int) $pais['total_piezas'],
                'total_repetidas' => (int) $pais['total_repetidas'],
                'url_inventario'  => Url::to('/monedas?pais_id=' . (int) $pais['id']),
                'url_crear'       => Url::to('/monedas/crear?pais_id=' . (int) $pais['id']),
            ],
            'monedas'    => $monedas,
        ]);
    }
}
