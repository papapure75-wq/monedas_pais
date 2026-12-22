<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Url;
use App\Models\Moneda;
use App\Models\Movimiento;
use App\Models\Pais;
use App\Models\Ubicacion;
use finfo;
use RuntimeException;
use Throwable;

/**
 * Controlador principal de Monedas y Movimientos (/monedas).
 */
final class MonedaController extends Controller
{
    private const MAX_IMAGE_BYTES = 3 * 1024 * 1024; // 3 MB

    private static function uploadDir(): string
    {
        return Database::rootPath() . '/uploads/monedas';
    }

    public static function imageUrl(?string $filename): ?string
    {
        if ($filename === null || $filename === '') {
            return null;
        }
        $safe = basename($filename);
        return is_file(self::uploadDir() . '/' . $safe)
            ? Url::file('uploads/monedas/' . rawurlencode($safe))
            : null;
    }

    public function index(): void
    {
        Auth::requirePermission('monedas.ver');

        $monedaModel    = new Moneda();
        $paisModel      = new Pais();
        $ubicacionModel = new Ubicacion();
        $conservaciones = Moneda::conservacionCatalogo();

        $q             = trim((string) ($_GET['q'] ?? ''));
        $paisId        = isset($_GET['pais_id']) && ctype_digit((string) $_GET['pais_id']) ? (int) $_GET['pais_id'] : 0;
        $ubicacionId   = isset($_GET['ubicacion_id']) && ctype_digit((string) $_GET['ubicacion_id']) ? (int) $_GET['ubicacion_id'] : 0;
        $conservacion  = strtoupper(trim((string) ($_GET['conservacion'] ?? '')));
        $soloRepetidas = isset($_GET['solo_repetidas']) && (string) $_GET['solo_repetidas'] === '1';
        $page          = isset($_GET['page']) && ctype_digit((string) $_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        if ($conservacion !== '' && !array_key_exists($conservacion, $conservaciones)) {
            $conservacion = '';
        }

        $filters = [
            'q'              => $q,
            'pais_id'        => $paisId,
            'ubicacion_id'   => $ubicacionId,
            'conservacion'   => $conservacion,
            'solo_repetidas' => $soloRepetidas,
        ];

        $result = $monedaModel->paginate($filters, $page, 20);

        $activeFilters = [];
        if ($q !== '') {
            $activeFilters['q'] = $q;
        }
        if ($paisId > 0) {
            $activeFilters['pais_id'] = (string) $paisId;
        }
        if ($ubicacionId > 0) {
            $activeFilters['ubicacion_id'] = (string) $ubicacionId;
        }
        if ($conservacion !== '') {
            $activeFilters['conservacion'] = $conservacion;
        }
        if ($soloRepetidas) {
            $activeFilters['solo_repetidas'] = '1';
        }

        $this->view('monedas/index', [
            'pageTitle'       => 'Inventario de Monedas',
            'activePage'      => 'monedas',
            'monedas'         => $result['items'],
            'totalRows'       => $result['total'],
            'page'            => $result['page'],
            'totalPages'      => $result['totalPages'],
            'paises'          => $paisModel->all(),
            'ubicaciones'     => $ubicacionModel->all(),
            'conservaciones'  => $conservaciones,
            'movimientoTipos' => Movimiento::tiposCatalogo(),
            'filters'         => $filters,
            'activeFilters'   => $activeFilters,
        ], 'main');
    }

    public function create(): void
    {
        Auth::requirePermission('monedas.crear');

        $paisModel      = new Pais();
        $ubicacionModel = new Ubicacion();

        $this->view('monedas/crear', [
            'pageTitle'      => 'Nueva Moneda',
            'activePage'     => 'monedas',
            'formMode'       => 'create',
            'formAction'     => Url::to('/monedas/crear'),
            'errors'         => [],
            'paises'         => $paisModel->all(),
            'ubicaciones'    => $ubicacionModel->all(),
            'conservaciones' => Moneda::conservacionCatalogo(),
            'formData'       => [
                'codigo_unico'        => '',
                'pais_id'             => 0,
                'denominacion'        => '',
                'anio'                => date('Y'),
                'ceca'                => '',
                'metal'               => '',
                'variedad'            => 'Normal',
                'conservacion'        => 'MBC',
                'cantidad'            => '1',
                'repetidas'           => '0',
                'ubicacion_id'        => '',
                'posicion_exacta'     => '',
                'referencia_catalogo' => '',
                'valor_estimado'      => '0.00',
                'notas'               => '',
            ],
        ], 'main');
    }

    public function store(): void
    {
        Auth::requirePermission('monedas.crear');

        $monedaModel    = new Moneda();
        $paisModel      = new Pais();
        $ubicacionModel = new Ubicacion();
        $user           = Auth::currentUser();

        $validation = $this->validateInput($_POST, $monedaModel, $paisModel, $ubicacionModel, null);
        $formData   = $validation['data'];
        $errors     = $validation['errors'];

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $errors = ['Token de seguridad inválido o expirado. Recarga la página e inténtalo nuevamente.'];
        }

        $anversoFile = null;
        $reversoFile = null;

        if ($errors === []) {
            $upA = $this->uploadImage($_FILES['imagen_anverso'] ?? [], 'anverso');
            if ($upA['error'] !== null) {
                $errors[] = 'Anverso: ' . $upA['error'];
            } else {
                $anversoFile = $upA['filename'];
            }

            $upR = $this->uploadImage($_FILES['imagen_reverso'] ?? [], 'reverso');
            if ($upR['error'] !== null) {
                $errors[] = 'Reverso: ' . $upR['error'];
            } else {
                $reversoFile = $upR['filename'];
            }

            if ($errors !== []) {
                $this->deleteImage($anversoFile);
                $this->deleteImage($reversoFile);
            }
        }

        if ($errors === []) {
            try {
                $payload = [
                    'codigo_unico'        => $formData['codigo_unico'],
                    'pais_id'             => $formData['pais_id'],
                    'denominacion'        => $formData['denominacion'],
                    'anio'                => (int) $formData['anio'],
                    'ceca'                => $formData['ceca'],
                    'metal'               => $formData['metal'],
                    'variedad'            => $formData['variedad'],
                    'conservacion'        => $formData['conservacion'],
                    'cantidad'            => (int) $formData['cantidad'],
                    'repetidas'           => (int) $formData['repetidas'],
                    'ubicacion_id'        => $formData['ubicacion_id_int'],
                    'posicion_exacta'     => $formData['posicion_exacta'],
                    'referencia_catalogo' => $formData['referencia_catalogo'],
                    'valor_estimado'      => $formData['valor_estimado_num'],
                    'imagen_anverso'      => $anversoFile,
                    'imagen_reverso'      => $reversoFile,
                    'notas'               => $formData['notas'],
                ];

                $monedaId = $monedaModel->createWithInitialMovement($payload, (int) $user['id']);
                $this->flash('success', 'Moneda "' . $formData['codigo_unico'] . '" registrada correctamente.');
                $this->redirect('/monedas/ver/' . $monedaId);
            } catch (Throwable $e) {
                $this->deleteImage($anversoFile);
                $this->deleteImage($reversoFile);
                error_log('[Control Monedas] Error al crear moneda: ' . $e->getMessage());
                $errors[] = 'Ocurrió un error al guardar la moneda en la base de datos.';
            }
        }

        $this->view('monedas/crear', [
            'pageTitle'      => 'Nueva Moneda',
            'activePage'     => 'monedas',
            'formMode'       => 'create',
            'formAction'     => Url::to('/monedas/crear'),
            'errors'         => $errors,
            'paises'         => $paisModel->all(),
            'ubicaciones'    => $ubicacionModel->all(),
            'conservaciones' => Moneda::conservacionCatalogo(),
            'formData'       => $formData,
        ], 'main');
    }

    public function edit(string $idParam): void
    {
        Auth::requirePermission('monedas.editar');

        $id = ctype_digit($idParam) ? (int) $idParam : 0;
        if ($id <= 0) {
            $this->flash('danger', 'Identificador de moneda inválido.');
            $this->redirect('/monedas');
        }

        $monedaModel    = new Moneda();
        $paisModel      = new Pais();
        $ubicacionModel = new Ubicacion();
        $moneda         = $monedaModel->findById($id);

        if ($moneda === null) {
            $this->flash('danger', 'La moneda solicitada no existe.');
            $this->redirect('/monedas');
        }

        $this->view('monedas/editar', [
            'pageTitle'         => 'Editar Moneda',
            'activePage'        => 'monedas',
            'moneda'            => $moneda,
            'formMode'          => 'edit',
            'formAction'        => Url::to('/monedas/editar/' . $id),
            'errors'            => [],
            'paises'            => $paisModel->all(),
            'ubicaciones'       => $ubicacionModel->all(),
            'conservaciones'    => Moneda::conservacionCatalogo(),
            'currentAnversoUrl' => self::imageUrl($moneda['imagen_anverso']),
            'currentReversoUrl' => self::imageUrl($moneda['imagen_reverso']),
            'formData'          => [
                'codigo_unico'        => (string) $moneda['codigo_unico'],
                'pais_id'             => (int) $moneda['pais_id'],
                'denominacion'        => (string) $moneda['denominacion'],
                'anio'                => (string) $moneda['anio'],
                'ceca'                => (string) ($moneda['ceca'] ?? ''),
                'metal'               => (string) ($moneda['metal'] ?? ''),
                'variedad'            => (string) $moneda['variedad'],
                'conservacion'        => (string) $moneda['conservacion'],
                'cantidad'            => (string) $moneda['cantidad'],
                'repetidas'           => (string) $moneda['repetidas'],
                'ubicacion_id'        => $moneda['ubicacion_id'] !== null ? (string) $moneda['ubicacion_id'] : '',
                'posicion_exacta'     => (string) ($moneda['posicion_exacta'] ?? ''),
                'referencia_catalogo' => (string) ($moneda['referencia_catalogo'] ?? ''),
                'valor_estimado'      => number_format((float) $moneda['valor_estimado'], 2, '.', ''),
                'notas'               => (string) ($moneda['notas'] ?? ''),
            ],
        ], 'main');
    }

    public function update(string $idParam): void
    {
        Auth::requirePermission('monedas.editar');

        $id = ctype_digit($idParam) ? (int) $idParam : 0;
        if ($id <= 0) {
            $this->flash('danger', 'Identificador de moneda inválido.');
            $this->redirect('/monedas');
        }

        $monedaModel    = new Moneda();
        $paisModel      = new Pais();
        $ubicacionModel = new Ubicacion();
        $moneda         = $monedaModel->findById($id);

        if ($moneda === null) {
            $this->flash('danger', 'La moneda solicitada no existe.');
            $this->redirect('/monedas');
        }

        $validation = $this->validateInput($_POST, $monedaModel, $paisModel, $ubicacionModel, $id);
        $formData   = $validation['data'];
        $errors     = $validation['errors'];

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $errors = ['Token de seguridad inválido o expirado. Recarga la página e inténtalo nuevamente.'];
        }

        $oldAnverso     = $moneda['imagen_anverso'] !== null ? (string) $moneda['imagen_anverso'] : null;
        $oldReverso     = $moneda['imagen_reverso'] !== null ? (string) $moneda['imagen_reverso'] : null;
        $finalAnverso   = $oldAnverso;
        $finalReverso   = $oldReverso;
        $newAnversoFile = null;
        $newReversoFile = null;
        $removeAnverso  = isset($_POST['eliminar_anverso']) && (string) $_POST['eliminar_anverso'] === '1';
        $removeReverso  = isset($_POST['eliminar_reverso']) && (string) $_POST['eliminar_reverso'] === '1';

        if ($errors === []) {
            $upA = $this->uploadImage($_FILES['imagen_anverso'] ?? [], 'anverso');
            if ($upA['error'] !== null) {
                $errors[] = 'Anverso: ' . $upA['error'];
            } else {
                $newAnversoFile = $upA['filename'];
            }

            $upR = $this->uploadImage($_FILES['imagen_reverso'] ?? [], 'reverso');
            if ($upR['error'] !== null) {
                $errors[] = 'Reverso: ' . $upR['error'];
            } else {
                $newReversoFile = $upR['filename'];
            }

            if ($errors !== []) {
                $this->deleteImage($newAnversoFile);
                $this->deleteImage($newReversoFile);
            } else {
                if ($newAnversoFile !== null) {
                    $finalAnverso = $newAnversoFile;
                } elseif ($removeAnverso) {
                    $finalAnverso = null;
                }

                if ($newReversoFile !== null) {
                    $finalReverso = $newReversoFile;
                } elseif ($removeReverso) {
                    $finalReverso = null;
                }
            }
        }

        if ($errors === []) {
            try {
                $monedaModel->update($id, [
                    'codigo_unico'        => $formData['codigo_unico'],
                    'pais_id'             => $formData['pais_id'],
                    'denominacion'        => $formData['denominacion'],
                    'anio'                => (int) $formData['anio'],
                    'ceca'                => $formData['ceca'],
                    'metal'               => $formData['metal'],
                    'variedad'            => $formData['variedad'],
                    'conservacion'        => $formData['conservacion'],
                    'cantidad'            => (int) $formData['cantidad'],
                    'repetidas'           => (int) $formData['repetidas'],
                    'ubicacion_id'        => $formData['ubicacion_id_int'],
                    'posicion_exacta'     => $formData['posicion_exacta'],
                    'referencia_catalogo' => $formData['referencia_catalogo'],
                    'valor_estimado'      => $formData['valor_estimado_num'],
                    'imagen_anverso'      => $finalAnverso,
                    'imagen_reverso'      => $finalReverso,
                    'notas'               => $formData['notas'],
                ]);

                if ($oldAnverso !== null && $oldAnverso !== $finalAnverso) {
                    $this->deleteImage($oldAnverso);
                }
                if ($oldReverso !== null && $oldReverso !== $finalReverso) {
                    $this->deleteImage($oldReverso);
                }

                $this->flash('success', 'Moneda "' . $formData['codigo_unico'] . '" actualizada correctamente.');
                $this->redirect('/monedas/ver/' . $id);
            } catch (Throwable $e) {
                $this->deleteImage($newAnversoFile);
                $this->deleteImage($newReversoFile);
                error_log('[Control Monedas] Error al actualizar moneda: ' . $e->getMessage());
                $errors[] = 'Ocurrió un error al actualizar la moneda.';
            }
        }

        $this->view('monedas/editar', [
            'pageTitle'         => 'Editar Moneda',
            'activePage'        => 'monedas',
            'moneda'            => $moneda,
            'formMode'          => 'edit',
            'formAction'        => Url::to('/monedas/editar/' . $id),
            'errors'            => $errors,
            'paises'            => $paisModel->all(),
            'ubicaciones'       => $ubicacionModel->all(),
            'conservaciones'    => Moneda::conservacionCatalogo(),
            'currentAnversoUrl' => self::imageUrl($moneda['imagen_anverso']),
            'currentReversoUrl' => self::imageUrl($moneda['imagen_reverso']),
            'formData'          => $formData,
        ], 'main');
    }

    public function show(string $idParam): void
    {
        Auth::requirePermission('monedas.ver');

        $id = ctype_digit($idParam) ? (int) $idParam : 0;
        if ($id <= 0) {
            $this->flash('danger', 'Identificador de moneda inválido.');
            $this->redirect('/monedas');
        }

        $monedaModel     = new Moneda();
        $movimientoModel = new Movimiento();
        $moneda          = $monedaModel->findDetailedById($id);

        if ($moneda === null) {
            $this->flash('danger', 'La moneda solicitada no existe.');
            $this->redirect('/monedas');
        }

        $this->view('monedas/ver', [
            'pageTitle'       => 'Ficha: ' . $moneda['codigo_unico'],
            'activePage'      => 'monedas',
            'moneda'          => $moneda,
            'movimientos'     => $movimientoModel->forMoneda($id),
            'conservaciones'  => Moneda::conservacionCatalogo(),
            'movimientoTipos' => Movimiento::tiposCatalogo(),
            'anversoUrl'      => self::imageUrl($moneda['imagen_anverso']),
            'reversoUrl'      => self::imageUrl($moneda['imagen_reverso']),
        ], 'main');
    }

    public function delete(string $idParam): void
    {
        Auth::requirePermission('monedas.eliminar');

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $this->flash('danger', 'Token de seguridad inválido o expirado.');
            $this->redirect('/monedas');
        }

        $id = ctype_digit($idParam) ? (int) $idParam : 0;
        if ($id <= 0) {
            $this->flash('danger', 'Identificador de moneda inválido.');
            $this->redirect('/monedas');
        }

        try {
            $monedaModel = new Moneda();
            $deleted     = $monedaModel->delete($id);

            if ($deleted === null) {
                $this->flash('danger', 'La moneda que intentas eliminar no existe.');
                $this->redirect('/monedas');
            }

            $this->deleteImage($deleted['imagen_anverso'] !== null ? (string) $deleted['imagen_anverso'] : null);
            $this->deleteImage($deleted['imagen_reverso'] !== null ? (string) $deleted['imagen_reverso'] : null);

            $this->flash('success', 'Moneda "' . $deleted['codigo_unico'] . '" eliminada correctamente junto con su historial.');
        } catch (Throwable $e) {
            error_log('[Control Monedas] Error al eliminar moneda: ' . $e->getMessage());
            $this->flash('danger', 'Ocurrió un error al eliminar la moneda.');
        }

        $this->redirect('/monedas');
    }

    public function registerMovement(string $idParam): void
    {
        Auth::requirePermission('movimientos.crear');

        $id          = ctype_digit($idParam) ? (int) $idParam : 0;
        $redirectTo  = (string) ($_POST['redirect_to'] ?? 'ver');
        $targetRoute = ($redirectTo === 'index' || $id <= 0) ? '/monedas' : '/monedas/ver/' . $id;

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $this->flash('danger', 'Token de seguridad inválido o expirado.');
            $this->redirect($targetRoute);
        }

        $tipo        = trim((string) ($_POST['tipo'] ?? ''));
        $cantidadStr = trim((string) ($_POST['cantidad'] ?? ''));
        $direccion   = trim((string) ($_POST['direccion'] ?? 'sumar'));
        $nuevaRepStr = trim((string) ($_POST['nueva_repetidas'] ?? ''));
        $observacion = trim((string) ($_POST['observacion'] ?? ''));

        if ($id <= 0) {
            $this->flash('danger', 'Identificador de moneda inválido.');
            $this->redirect('/monedas');
        }
        if (!array_key_exists($tipo, Movimiento::tiposCatalogo())) {
            $this->flash('danger', 'El tipo de movimiento seleccionado no es válido.');
            $this->redirect($targetRoute);
        }
        if ($cantidadStr === '' || !ctype_digit($cantidadStr) || (int) $cantidadStr <= 0) {
            $this->flash('danger', 'La cantidad del movimiento debe ser un entero mayor a 0.');
            $this->redirect($targetRoute);
        }
        if ($nuevaRepStr !== '' && !ctype_digit($nuevaRepStr)) {
            $this->flash('danger', 'Las repetidas deben ser un entero mayor o igual a 0.');
            $this->redirect($targetRoute);
        }
        if (mb_strlen($observacion) > 255) {
            $this->flash('danger', 'La observación no puede exceder los 255 caracteres.');
            $this->redirect($targetRoute);
        }

        try {
            $movModel = new Movimiento();
            $user     = Auth::currentUser();
            $res      = $movModel->register(
                $id,
                $tipo,
                (int) $cantidadStr,
                $direccion,
                $nuevaRepStr === '' ? null : (int) $nuevaRepStr,
                $observacion === '' ? null : $observacion,
                (int) $user['id']
            );

            $this->flash(
                'success',
                sprintf(
                    'Movimiento (%s) registrado en "%s". Nuevo stock: %d (repetidas: %d).',
                    $tipo,
                    $res['codigo_unico'],
                    $res['nuevo_stock'],
                    $res['repetidas']
                )
            );
        } catch (RuntimeException $e) {
            $this->flash('danger', $e->getMessage());
        } catch (Throwable $e) {
            error_log('[Control Monedas] Error al registrar movimiento: ' . $e->getMessage());
            $this->flash('danger', 'No se pudo registrar el movimiento debido a un error interno.');
        }

        $this->redirect($targetRoute);
    }

    private function validateInput(
        array $post,
        Moneda $monedaModel,
        Pais $paisModel,
        Ubicacion $ubicacionModel,
        ?int $excludeId
    ): array {
        $conservaciones = array_keys(Moneda::conservacionCatalogo());

        $data = [
            'codigo_unico'        => mb_strtoupper(trim((string) ($post['codigo_unico'] ?? ''))),
            'pais_id'             => (int) ($post['pais_id'] ?? 0),
            'denominacion'        => trim((string) ($post['denominacion'] ?? '')),
            'anio'                => trim((string) ($post['anio'] ?? '')),
            'ceca'                => trim((string) ($post['ceca'] ?? '')),
            'metal'               => trim((string) ($post['metal'] ?? '')),
            'variedad'            => trim((string) ($post['variedad'] ?? '')),
            'conservacion'        => strtoupper(trim((string) ($post['conservacion'] ?? 'MBC'))),
            'cantidad'            => trim((string) ($post['cantidad'] ?? '1')),
            'repetidas'           => trim((string) ($post['repetidas'] ?? '0')),
            'ubicacion_id'        => trim((string) ($post['ubicacion_id'] ?? '')),
            'posicion_exacta'     => trim((string) ($post['posicion_exacta'] ?? '')),
            'referencia_catalogo' => trim((string) ($post['referencia_catalogo'] ?? '')),
            'valor_estimado'      => trim((string) ($post['valor_estimado'] ?? '0.00')),
            'notas'               => trim((string) ($post['notas'] ?? '')),
        ];

        $errors = [];

        if ($data['codigo_unico'] === '' || mb_strlen($data['codigo_unico']) > 50 || !preg_match('/^[A-Z0-9._-]+$/', $data['codigo_unico'])) {
            $errors[] = 'El código único es obligatorio (máx. 50 caracteres: mayúsculas, números, guion, punto o guion bajo).';
        } elseif ($monedaModel->codeExists($data['codigo_unico'], $excludeId)) {
            $errors[] = 'Ya existe una moneda registrada con el código único "' . $data['codigo_unico'] . '".';
        }

        if ($data['pais_id'] <= 0 || $paisModel->findById($data['pais_id']) === null) {
            $errors[] = 'Debes seleccionar un país o emisor válido.';
        }

        if ($data['denominacion'] === '' || mb_strlen($data['denominacion']) > 100) {
            $errors[] = 'La denominación es obligatoria (máx. 100 caracteres).';
        }

        if ($data['anio'] === '' || !preg_match('/^-?\d{1,4}$/', $data['anio']) || (int) $data['anio'] < -3000 || (int) $data['anio'] > 2100) {
            $errors[] = 'Ingresa un año válido entre -3000 y 2100.';
        }

        if (mb_strlen($data['ceca']) > 100) {
            $errors[] = 'La ceca no puede exceder los 100 caracteres.';
        }
        if (mb_strlen($data['metal']) > 80) {
            $errors[] = 'El metal no puede exceder los 80 caracteres.';
        }
        if ($data['variedad'] === '' || mb_strlen($data['variedad']) > 255) {
            $errors[] = 'La variedad es obligatoria (máx. 255 caracteres).';
        }
        if (!in_array($data['conservacion'], $conservaciones, true)) {
            $errors[] = 'Selecciona un grado de conservación válido.';
        }
        if ($data['cantidad'] === '' || !ctype_digit($data['cantidad'])) {
            $errors[] = 'La cantidad debe ser un entero mayor o igual a 0.';
        }
        if ($data['repetidas'] === '' || !ctype_digit($data['repetidas'])) {
            $errors[] = 'Las repetidas deben ser un entero mayor o igual a 0.';
        }
        if (ctype_digit($data['cantidad']) && ctype_digit($data['repetidas']) && (int) $data['repetidas'] > (int) $data['cantidad']) {
            $errors[] = 'Las monedas repetidas no pueden ser mayores que la cantidad total.';
        }

        $ubicacionId = null;
        if ($data['ubicacion_id'] !== '') {
            if (!ctype_digit($data['ubicacion_id']) || $ubicacionModel->findById((int) $data['ubicacion_id']) === null) {
                $errors[] = 'La ubicación seleccionada no es válida.';
            } else {
                $ubicacionId = (int) $data['ubicacion_id'];
            }
        }

        if (mb_strlen($data['posicion_exacta']) > 100) {
            $errors[] = 'La posición exacta no puede exceder los 100 caracteres.';
        }
        if (mb_strlen($data['referencia_catalogo']) > 80) {
            $errors[] = 'La referencia de catálogo no puede exceder los 80 caracteres.';
        }

        $valorStr = str_replace(',', '.', $data['valor_estimado']);
        if ($valorStr === '') {
            $valorStr = '0.00';
        }
        if (!is_numeric($valorStr) || (float) $valorStr < 0 || (float) $valorStr > 9999999999.99) {
            $errors[] = 'El valor estimado debe ser un monto numérico mayor o igual a 0.';
        }

        $data['ubicacion_id_int']   = $ubicacionId;
        $data['valor_estimado_num'] = number_format(max(0.0, (float) $valorStr), 2, '.', '');

        return ['data' => $data, 'errors' => $errors];
    }

    private function uploadImage(array $file, string $prefix): array
    {
        $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode === UPLOAD_ERR_NO_FILE) {
            return ['filename' => null, 'error' => null];
        }
        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['filename' => null, 'error' => 'Error al subir la imagen (código ' . $errorCode . ').'];
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        $size    = (int) ($file['size'] ?? 0);
        $orig    = (string) ($file['name'] ?? '');

        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            return ['filename' => null, 'error' => 'Archivo subido inválido.'];
        }
        if ($size <= 0 || $size > self::MAX_IMAGE_BYTES) {
            return ['filename' => null, 'error' => 'La imagen debe pesar máximo 3 MB.'];
        }

        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return ['filename' => null, 'error' => 'Solo se aceptan imágenes JPG, PNG o WEBP.'];
        }

        $finfo     = new finfo(FILEINFO_MIME_TYPE);
        $mime      = (string) $finfo->file($tmpName);
        $mimeToExt = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!array_key_exists($mime, $mimeToExt)) {
            return ['filename' => null, 'error' => 'El contenido real no corresponde a una imagen JPG, PNG o WEBP válida.'];
        }

        $dir = self::uploadDir();
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['filename' => null, 'error' => 'No se pudo crear el directorio uploads/monedas.'];
        }
        if (!is_writable($dir)) {
            return ['filename' => null, 'error' => 'El directorio uploads/monedas no tiene permisos de escritura.'];
        }

        $filename = sprintf('%s_%s_%s.%s', strtolower($prefix), date('YmdHis'), bin2hex(random_bytes(6)), $mimeToExt[$mime]);
        if (!move_uploaded_file($tmpName, $dir . '/' . $filename)) {
            return ['filename' => null, 'error' => 'No se pudo guardar la imagen en el servidor.'];
        }

        return ['filename' => $filename, 'error' => null];
    }

    private function deleteImage(?string $filename): void
    {
        if ($filename === null || $filename === '') {
            return;
        }
        $fullPath = self::uploadDir() . '/' . basename($filename);
        if (is_file($fullPath) && is_writable($fullPath)) {
            @unlink($fullPath);
        }
    }
}
