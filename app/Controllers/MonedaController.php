<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Url;
use App\Models\Album;
use App\Models\Moneda;
use App\Models\Pais;
use finfo;
use Throwable;

/**
 * Controlador simplificado de Monedas (/monedas).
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

        $monedaModel = new Moneda();
        $paisModel   = new Pais();
        $albumModel  = new Album();

        $q             = trim((string) ($_GET['q'] ?? ''));
        $paisId        = isset($_GET['pais_id']) && ctype_digit((string) $_GET['pais_id']) ? (int) $_GET['pais_id'] : 0;
        $albumId       = isset($_GET['album_id']) && ctype_digit((string) $_GET['album_id']) ? (int) $_GET['album_id'] : 0;
        $anio          = trim((string) ($_GET['anio'] ?? ''));
        $soloRepetidas = isset($_GET['solo_repetidas']) && (string) $_GET['solo_repetidas'] === '1';
        $page          = isset($_GET['page']) && ctype_digit((string) $_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        $perPageRaw = isset($_GET['per_page']) && ctype_digit((string) $_GET['per_page']) ? (int) $_GET['per_page'] : 25;
        $perPage    = in_array($perPageRaw, Moneda::ALLOWED_PER_PAGE, true) ? $perPageRaw : 25;

        $ordenRaw = trim((string) ($_GET['orden'] ?? 'recientes'));
        $orden    = array_key_exists($ordenRaw, Moneda::ORDER_OPTIONS) ? $ordenRaw : 'recientes';

        if ($anio !== '' && !preg_match('/^-?\d{1,4}$/', $anio)) {
            $anio = '';
        }

        $filters = [
            'q'              => $q,
            'pais_id'        => $paisId,
            'album_id'       => $albumId,
            'anio'           => $anio,
            'solo_repetidas' => $soloRepetidas,
        ];

        $result = $monedaModel->paginate($filters, $page, $perPage, $orden);

        $activeFilters = [];
        if ($q !== '') {
            $activeFilters['q'] = $q;
        }
        if ($paisId > 0) {
            $activeFilters['pais_id'] = (string) $paisId;
        }
        if ($albumId > 0) {
            $activeFilters['album_id'] = (string) $albumId;
        }
        if ($anio !== '') {
            $activeFilters['anio'] = $anio;
        }
        if ($soloRepetidas) {
            $activeFilters['solo_repetidas'] = '1';
        }

        $queryParams = $activeFilters;
        if ($orden !== 'recientes') {
            $queryParams['orden'] = $orden;
        }
        if ($perPage !== 25) {
            $queryParams['per_page'] = (string) $perPage;
        }

        $this->view('monedas/index', [
            'pageTitle'      => 'Inventario de Monedas',
            'activePage'     => 'monedas',
            'monedas'        => $result['items'],
            'totalRows'      => $result['total'],
            'page'           => $result['page'],
            'perPage'        => $result['perPage'],
            'totalPages'     => $result['totalPages'],
            'offset'         => $result['offset'],
            'orden'          => $orden,
            'orderOptions'   => Moneda::ORDER_OPTIONS,
            'allowedPerPage' => Moneda::ALLOWED_PER_PAGE,
            'paises'         => $paisModel->all(),
            'albumes'        => $albumModel->all(),
            'filters'        => $filters,
            'activeFilters'  => $activeFilters,
            'queryParams'    => $queryParams,
        ], 'main');
    }

    public function create(): void
    {
        Auth::requirePermission('monedas.crear');

        $paisModel  = new Pais();
        $albumModel = new Album();

        $preselectedAlbum = isset($_GET['album_id']) && ctype_digit((string) $_GET['album_id'])
            ? (string) $_GET['album_id']
            : '';

        $preselectedPais = 0;
        if (isset($_GET['pais_id']) && ctype_digit((string) $_GET['pais_id'])) {
            $candidatePaisId = (int) $_GET['pais_id'];
            if ($candidatePaisId > 0 && $paisModel->findById($candidatePaisId) !== null) {
                $preselectedPais = $candidatePaisId;
            }
        }

        $this->view('monedas/crear', [
            'pageTitle'  => 'Nueva Moneda',
            'activePage' => 'monedas',
            'formMode'   => 'create',
            'formAction' => Url::to('/monedas/crear'),
            'errors'     => [],
            'paises'     => $paisModel->all(),
            'albumes'    => $albumModel->all(),
            'formData'   => [
                'pais_id'       => $preselectedPais,
                'album_id'      => $preselectedAlbum,
                'valor_facial'  => '',
                'unidad_moneda' => '',
                'anio'          => '',
                'cantidad'      => '1',
                'repetidas'     => '0',
                'descripcion'   => '',
            ],
        ], 'main');
    }

    public function store(): void
    {
        Auth::requirePermission('monedas.crear');

        $monedaModel = new Moneda();
        $paisModel   = new Pais();
        $albumModel  = new Album();
        $user        = Auth::currentUser();

        $validation = $this->validateInput($_POST, $paisModel, $albumModel);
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
                $monedaId = $monedaModel->create([
                    'pais_id'        => $formData['pais_id'],
                    'album_id'       => $formData['album_id_int'],
                    'denominacion'   => $formData['denominacion'],
                    'valor_facial'   => $formData['valor_facial'],
                    'unidad_moneda'  => $formData['unidad_moneda'],
                    'anio'           => $formData['anio_int'],
                    'cantidad'       => (int) $formData['cantidad'],
                    'repetidas'      => (int) $formData['repetidas'],
                    'imagen_anverso' => $anversoFile,
                    'imagen_reverso' => $reversoFile,
                    'descripcion'    => $formData['descripcion'],
                ], (int) $user['id']);

                $this->flash('success', 'Moneda "' . $formData['denominacion'] . '" registrada correctamente.');
                $this->redirect('/monedas/ver/' . $monedaId);
            } catch (Throwable $e) {
                $this->deleteImage($anversoFile);
                $this->deleteImage($reversoFile);
                error_log('[Control Monedas] Error al crear moneda: ' . $e->getMessage());
                $errors[] = 'Ocurrió un error al guardar la moneda en la base de datos.';
            }
        }

        $this->view('monedas/crear', [
            'pageTitle'  => 'Nueva Moneda',
            'activePage' => 'monedas',
            'formMode'   => 'create',
            'formAction' => Url::to('/monedas/crear'),
            'errors'     => $errors,
            'paises'     => $paisModel->all(),
            'albumes'    => $albumModel->all(),
            'formData'   => $formData,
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

        $monedaModel = new Moneda();
        $paisModel   = new Pais();
        $albumModel  = new Album();
        $moneda      = $monedaModel->findById($id);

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
            'albumes'           => $albumModel->all(),
            'currentAnversoUrl' => self::imageUrl($moneda['imagen_anverso']),
            'currentReversoUrl' => self::imageUrl($moneda['imagen_reverso']),
            'formData'          => [
                'pais_id'       => (int) $moneda['pais_id'],
                'album_id'      => $moneda['album_id'] !== null ? (string) $moneda['album_id'] : '',
                'valor_facial'  => (string) ($moneda['valor_facial'] ?? $moneda['denominacion']),
                'unidad_moneda' => (string) ($moneda['unidad_moneda'] ?? ''),
                'anio'          => $moneda['anio'] !== null ? (string) $moneda['anio'] : '',
                'cantidad'      => (string) $moneda['cantidad'],
                'repetidas'     => (string) $moneda['repetidas'],
                'descripcion'   => (string) ($moneda['descripcion'] ?? ''),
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

        $monedaModel = new Moneda();
        $paisModel   = new Pais();
        $albumModel  = new Album();
        $moneda      = $monedaModel->findById($id);

        if ($moneda === null) {
            $this->flash('danger', 'La moneda solicitada no existe.');
            $this->redirect('/monedas');
        }

        $validation = $this->validateInput($_POST, $paisModel, $albumModel);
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
                    'pais_id'        => $formData['pais_id'],
                    'album_id'       => $formData['album_id_int'],
                    'denominacion'   => $formData['denominacion'],
                    'valor_facial'   => $formData['valor_facial'],
                    'unidad_moneda'  => $formData['unidad_moneda'],
                    'anio'           => $formData['anio_int'],
                    'cantidad'       => (int) $formData['cantidad'],
                    'repetidas'      => (int) $formData['repetidas'],
                    'imagen_anverso' => $finalAnverso,
                    'imagen_reverso' => $finalReverso,
                    'descripcion'    => $formData['descripcion'],
                ]);

                if ($oldAnverso !== null && $oldAnverso !== $finalAnverso) {
                    $this->deleteImage($oldAnverso);
                }
                if ($oldReverso !== null && $oldReverso !== $finalReverso) {
                    $this->deleteImage($oldReverso);
                }

                $this->flash('success', 'Moneda "' . $formData['denominacion'] . '" actualizada correctamente.');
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
            'albumes'           => $albumModel->all(),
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

        $monedaModel = new Moneda();
        $moneda      = $monedaModel->findDetailedById($id);

        if ($moneda === null) {
            $this->flash('danger', 'La moneda solicitada no existe.');
            $this->redirect('/monedas');
        }

        $this->view('monedas/ver', [
            'pageTitle'  => $moneda['denominacion'] . ($moneda['anio'] !== null ? ' (' . $moneda['anio'] . ')' : ''),
            'activePage' => 'monedas',
            'moneda'     => $moneda,
            'anversoUrl' => self::imageUrl($moneda['imagen_anverso']),
            'reversoUrl' => self::imageUrl($moneda['imagen_reverso']),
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

            $this->flash('success', 'Moneda "' . $deleted['denominacion'] . '" eliminada correctamente.');
        } catch (Throwable $e) {
            error_log('[Control Monedas] Error al eliminar moneda: ' . $e->getMessage());
            $this->flash('danger', 'Ocurrió un error al eliminar la moneda.');
        }

        $this->redirect('/monedas');
    }

    private function validateInput(array $post, Pais $paisModel, Album $albumModel): array
    {
        $valorFacial  = trim((string) ($post['valor_facial'] ?? ''));
        $unidadMoneda = trim((string) ($post['unidad_moneda'] ?? ''));

        $data = [
            'pais_id'       => (int) ($post['pais_id'] ?? 0),
            'album_id'      => trim((string) ($post['album_id'] ?? '')),
            'valor_facial'  => $valorFacial,
            'unidad_moneda' => $unidadMoneda,
            'denominacion'  => trim($valorFacial . ' ' . $unidadMoneda),
            'anio'          => trim((string) ($post['anio'] ?? '')),
            'cantidad'      => trim((string) ($post['cantidad'] ?? '1')),
            'repetidas'     => trim((string) ($post['repetidas'] ?? '0')),
            'descripcion'   => trim((string) ($post['descripcion'] ?? '')),
        ];

        $errors = [];

        if ($data['pais_id'] <= 0 || $paisModel->findById($data['pais_id']) === null) {
            $errors[] = 'Debes seleccionar un país válido.';
        }

        $albumId = null;
        if ($data['album_id'] !== '') {
            if (!ctype_digit($data['album_id']) || $albumModel->findById((int) $data['album_id']) === null) {
                $errors[] = 'El álbum seleccionado no es válido.';
            } else {
                $albumId = (int) $data['album_id'];
            }
        }

        if ($valorFacial === '' || mb_strlen($valorFacial) > 40) {
            $errors[] = 'El valor de la moneda es obligatorio (máx. 40 caracteres, ej. 5, 25, 0.50).';
        }

        if ($unidadMoneda === '' || mb_strlen($unidadMoneda) > 25) {
            $errors[] = 'La moneda / símbolo es obligatoria (máx. 25 caracteres, ej. Bs, €, $).';
        }

        $anioInt = null;
        if ($data['anio'] !== '') {
            if (!preg_match('/^-?\d{1,4}$/', $data['anio']) || (int) $data['anio'] < -3000 || (int) $data['anio'] > 2100) {
                $errors[] = 'Ingresa un año válido (entre -3000 y 2100) o déjalo vacío.';
            } else {
                $anioInt = (int) $data['anio'];
            }
        }

        if ($data['cantidad'] === '' || !ctype_digit($data['cantidad']) || (int) $data['cantidad'] < 1) {
            $errors[] = 'La cantidad total debe ser un número entero mayor o igual a 1.';
        }

        if ($data['repetidas'] === '' || !ctype_digit($data['repetidas'])) {
            $errors[] = 'Las repetidas deben ser un número entero mayor o igual a 0.';
        }

        if (ctype_digit($data['cantidad']) && ctype_digit($data['repetidas']) && (int) $data['repetidas'] > (int) $data['cantidad']) {
            $errors[] = 'Las monedas repetidas no pueden ser mayores que la cantidad total.';
        }

        $data['album_id_int'] = $albumId;
        $data['anio_int']     = $anioInt;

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
