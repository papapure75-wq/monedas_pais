<?php
declare(strict_types=1);

/**
 * Funciones y catálogos compartidos para el módulo de Monedas.
 */

const MONEDAS_UPLOAD_DIR      = __DIR__ . '/../../uploads/monedas';
const MONEDAS_MAX_IMAGE_BYTES = 3 * 1024 * 1024; // 3 MB

/**
 * Grados de conservación numismática con etiqueta y estilo Bootstrap 5.
 */
function conservacion_catalogo(): array
{
    return [
        'SC'  => ['label' => 'SC — Sin Circular',        'short' => 'SC',  'badge' => 'text-bg-success'],
        'EBC' => ['label' => 'EBC — Extraordinaria',     'short' => 'EBC', 'badge' => 'text-bg-primary'],
        'MBC' => ['label' => 'MBC — Muy Buena',          'short' => 'MBC', 'badge' => 'text-bg-info text-dark'],
        'BC'  => ['label' => 'BC — Buena',               'short' => 'BC',  'badge' => 'text-bg-warning text-dark'],
        'RC'  => ['label' => 'RC — Regular',             'short' => 'RC',  'badge' => 'text-bg-secondary'],
    ];
}

/**
 * Tipos de movimiento de inventario con etiqueta, ícono y estilo Bootstrap 5.
 */
function movimiento_tipos_catalogo(): array
{
    return [
        'entrada' => ['label' => 'Entrada', 'badge' => 'text-bg-success',          'icon' => 'bi-arrow-down-left-circle'],
        'salida'  => ['label' => 'Salida',  'badge' => 'text-bg-danger',           'icon' => 'bi-arrow-up-right-circle'],
        'canje'   => ['label' => 'Canje',   'badge' => 'text-bg-warning text-dark', 'icon' => 'bi-arrow-left-right'],
        'ajuste'  => ['label' => 'Ajuste',  'badge' => 'text-bg-info text-dark',   'icon' => 'bi-sliders'],
    ];
}

/**
 * Obtiene la lista de países ordenados alfabéticamente.
 */
function fetch_paises(PDO $pdo): array
{
    return $pdo->query('SELECT id, nombre, codigo_iso FROM paises ORDER BY nombre ASC')->fetchAll();
}

/**
 * Obtiene la lista de ubicaciones ordenadas por código.
 */
function fetch_ubicaciones(PDO $pdo): array
{
    return $pdo->query('SELECT id, codigo, nombre, tipo FROM ubicaciones ORDER BY codigo ASC')->fetchAll();
}

/**
 * Retorna la URL pública de una imagen de moneda si existe en disco, o null.
 */
function moneda_image_url(?string $filename): ?string
{
    if ($filename === null || $filename === '') {
        return null;
    }

    $safeName = basename($filename);
    $fullPath = MONEDAS_UPLOAD_DIR . '/' . $safeName;

    if (!is_file($fullPath)) {
        return null;
    }

    return url('uploads/monedas/' . rawurlencode($safeName));
}

/**
 * Elimina físicamente una imagen de /uploads/monedas/ de forma segura.
 */
function delete_moneda_image(?string $filename): void
{
    if ($filename === null || $filename === '') {
        return;
    }

    $safeName = basename($filename);
    $fullPath = MONEDAS_UPLOAD_DIR . '/' . $safeName;

    if (is_file($fullPath) && is_writable($fullPath)) {
        @unlink($fullPath);
    }
}

/**
 * Valida y guarda una imagen subida (JPG, PNG, WEBP, máx. 3 MB) usando finfo_file().
 *
 * @return array{filename: ?string, error: ?string}
 */
function upload_moneda_image(array $file, string $prefix): array
{
    $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return ['filename' => null, 'error' => null];
    }

    if ($errorCode !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE   => 'El archivo excede el límite permitido por el servidor.',
            UPLOAD_ERR_FORM_SIZE  => 'El archivo excede el tamaño máximo permitido (3 MB).',
            UPLOAD_ERR_PARTIAL    => 'El archivo se subió de forma incompleta. Inténtalo nuevamente.',
            UPLOAD_ERR_NO_TMP_DIR => 'No existe directorio temporal en el servidor.',
            UPLOAD_ERR_CANT_WRITE => 'No se pudo escribir el archivo en el servidor.',
            UPLOAD_ERR_EXTENSION  => 'Una extensión de PHP detuvo la subida del archivo.',
        ];
        return ['filename' => null, 'error' => $messages[$errorCode] ?? 'Error al subir la imagen.'];
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    $size    = (int) ($file['size'] ?? 0);
    $orig    = (string) ($file['name'] ?? '');

    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['filename' => null, 'error' => 'Archivo subido inválido.'];
    }

    if ($size <= 0 || $size > MONEDAS_MAX_IMAGE_BYTES) {
        return ['filename' => null, 'error' => 'La imagen debe pesar máximo 3 MB.'];
    }

    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowedExtensions, true)) {
        return ['filename' => null, 'error' => 'Formato no permitido. Solo se aceptan imágenes JPG, PNG o WEBP.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string) $finfo->file($tmpName);

    $mimeToExt = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!array_key_exists($mime, $mimeToExt)) {
        return ['filename' => null, 'error' => 'El contenido real del archivo no corresponde a una imagen JPG, PNG o WEBP válida.'];
    }

    if (!is_dir(MONEDAS_UPLOAD_DIR)) {
        if (!@mkdir(MONEDAS_UPLOAD_DIR, 0775, true) && !is_dir(MONEDAS_UPLOAD_DIR)) {
            return ['filename' => null, 'error' => 'No se pudo crear el directorio de imágenes en el servidor.'];
        }
    }

    if (!is_writable(MONEDAS_UPLOAD_DIR)) {
        return ['filename' => null, 'error' => 'El directorio uploads/monedas no tiene permisos de escritura.'];
    }

    $safePrefix = preg_replace('/[^a-z0-9_-]/i', '', $prefix) ?: 'moneda';
    $filename   = sprintf(
        '%s_%s_%s.%s',
        strtolower($safePrefix),
        date('YmdHis'),
        bin2hex(random_bytes(6)),
        $mimeToExt[$mime]
    );

    $destination = MONEDAS_UPLOAD_DIR . '/' . $filename;
    if (!move_uploaded_file($tmpName, $destination)) {
        return ['filename' => null, 'error' => 'No se pudo guardar la imagen en el servidor.'];
    }

    return ['filename' => $filename, 'error' => null];
}

/**
 * Extrae y valida los campos de formulario de una moneda (crear/editar).
 *
 * @return array{data: array, errors: string[]}
 */
function validate_moneda_input(PDO $pdo, array $post, ?int $excludeId = null): array
{
    $conservaciones = array_keys(conservacion_catalogo());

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
        $errors[] = 'El código único es obligatorio (máx. 50 caracteres: letras mayúsculas, números, guion, punto o guion bajo).';
    } else {
        $sql = 'SELECT id FROM monedas WHERE codigo_unico = :codigo';
        $params = [':codigo' => $data['codigo_unico']];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if ($stmt->fetch()) {
            $errors[] = 'Ya existe una moneda registrada con el código único "' . $data['codigo_unico'] . '".';
        }
    }

    if ($data['pais_id'] <= 0) {
        $errors[] = 'Debes seleccionar un país o emisor.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM paises WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $data['pais_id']]);
        if (!$stmt->fetch()) {
            $errors[] = 'El país seleccionado no es válido.';
        }
    }

    if ($data['denominacion'] === '' || mb_strlen($data['denominacion']) > 100) {
        $errors[] = 'La denominación es obligatoria (máx. 100 caracteres).';
    }

    if ($data['anio'] === '' || !preg_match('/^-?\d{1,4}$/', $data['anio'])) {
        $errors[] = 'Ingresa un año válido (ej. 1936).';
    } else {
        $anioInt = (int) $data['anio'];
        if ($anioInt < -3000 || $anioInt > 2100) {
            $errors[] = 'El año debe estar comprendido entre -3000 y 2100.';
        }
    }

    if (mb_strlen($data['ceca']) > 100) {
        $errors[] = 'La ceca no puede exceder los 100 caracteres.';
    }

    if (mb_strlen($data['metal']) > 80) {
        $errors[] = 'El metal no puede exceder los 80 caracteres.';
    }

    if ($data['variedad'] === '' || mb_strlen($data['variedad']) > 255) {
        $errors[] = 'La variedad es obligatoria (máx. 255 caracteres). Si es estándar, indica "Normal" o "Estándar".';
    }

    if (!in_array($data['conservacion'], $conservaciones, true)) {
        $errors[] = 'Selecciona un grado de conservación válido.';
    }

    if ($data['cantidad'] === '' || !ctype_digit($data['cantidad'])) {
        $errors[] = 'La cantidad debe ser un número entero mayor o igual a 0.';
    }

    if ($data['repetidas'] === '' || !ctype_digit($data['repetidas'])) {
        $errors[] = 'Las repetidas deben ser un número entero mayor o igual a 0.';
    }

    if (ctype_digit($data['cantidad']) && ctype_digit($data['repetidas'])) {
        if ((int) $data['repetidas'] > (int) $data['cantidad']) {
            $errors[] = 'Las monedas repetidas no pueden ser mayores que la cantidad total.';
        }
    }

    $ubicacionId = null;
    if ($data['ubicacion_id'] !== '') {
        if (!ctype_digit($data['ubicacion_id']) || (int) $data['ubicacion_id'] <= 0) {
            $errors[] = 'La ubicación seleccionada no es válida.';
        } else {
            $ubicacionId = (int) $data['ubicacion_id'];
            $stmt = $pdo->prepare('SELECT id FROM ubicaciones WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $ubicacionId]);
            if (!$stmt->fetch()) {
                $errors[] = 'La ubicación seleccionada no existe.';
            }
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
