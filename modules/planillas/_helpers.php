<?php
declare(strict_types=1);

require_once __DIR__ . '/../monedas/_helpers.php';

/**
 * Helpers de consultas, filtros y metadatos compartidos por las 4 planillas y exportar.php.
 */

/**
 * Retorna la lista de metales distintos registrados en la tabla monedas.
 */
function fetch_metales_distintos(PDO $pdo): array
{
    $sql = "SELECT DISTINCT metal
            FROM monedas
            WHERE metal IS NOT NULL AND TRIM(metal) <> ''
            ORDER BY metal ASC";
    return $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Parsea y normaliza los filtros de la Planilla Maestra.
 */
function parse_filtros_maestra(array $get): array
{
    $conservaciones = conservacion_catalogo();
    $conservacion   = strtoupper(trim((string) ($get['conservacion'] ?? '')));
    if ($conservacion !== '' && !array_key_exists($conservacion, $conservaciones)) {
        $conservacion = '';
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
        'conservacion'   => $conservacion,
        'metal'          => trim((string) ($get['metal'] ?? '')),
        'anio_desde'     => $anioDesde,
        'anio_hasta'     => $anioHasta,
        'solo_repetidas' => isset($get['solo_repetidas']) && (string) $get['solo_repetidas'] === '1',
    ];
}

/**
 * Ejecuta la consulta de la Planilla Maestra Detallada.
 */
function query_planilla_maestra(PDO $pdo, array $f): array
{
    $where  = [];
    $params = [];

    if ($f['pais_id'] > 0) {
        $where[]            = 'm.pais_id = :pais_id';
        $params[':pais_id'] = $f['pais_id'];
    }
    if ($f['ubicacion_id'] > 0) {
        $where[]                 = 'm.ubicacion_id = :ubicacion_id';
        $params[':ubicacion_id'] = $f['ubicacion_id'];
    }
    if ($f['conservacion'] !== '') {
        $where[]                 = 'm.conservacion = :conservacion';
        $params[':conservacion'] = $f['conservacion'];
    }
    if ($f['metal'] !== '') {
        $where[]          = 'm.metal LIKE :metal';
        $params[':metal'] = '%' . $f['metal'] . '%';
    }
    if ($f['anio_desde'] !== '') {
        $where[]               = 'm.anio >= :anio_desde';
        $params[':anio_desde'] = (int) $f['anio_desde'];
    }
    if ($f['anio_hasta'] !== '') {
        $where[]               = 'm.anio <= :anio_hasta';
        $params[':anio_hasta'] = (int) $f['anio_hasta'];
    }
    if ($f['solo_repetidas']) {
        $where[] = 'm.repetidas > 0';
    }

    $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

    $sql = "SELECT
                m.id,
                m.codigo_unico,
                p.nombre AS pais_nombre,
                p.codigo_iso AS pais_iso,
                m.denominacion,
                m.anio,
                m.ceca,
                m.metal,
                m.variedad,
                m.conservacion,
                m.cantidad,
                m.repetidas,
                u.codigo AS ubicacion_codigo,
                u.nombre AS ubicacion_nombre,
                m.posicion_exacta,
                m.referencia_catalogo,
                m.valor_estimado,
                (m.cantidad * m.valor_estimado) AS valor_total
            FROM monedas m
            INNER JOIN paises p ON p.id = m.pais_id
            LEFT JOIN ubicaciones u ON u.id = m.ubicacion_id
            {$whereSql}
            ORDER BY p.nombre ASC, m.anio ASC, m.denominacion ASC, m.codigo_unico ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Parsea los filtros de la Planilla de Variedades Agrupadas.
 */
function parse_filtros_variedades(array $get): array
{
    return [
        'pais_id'      => isset($get['pais_id']) && ctype_digit((string) $get['pais_id']) ? (int) $get['pais_id'] : 0,
        'denominacion' => trim((string) ($get['denominacion'] ?? '')),
        'metal'        => trim((string) ($get['metal'] ?? '')),
    ];
}

/**
 * Ejecuta la consulta de la Planilla de Variedades Agrupadas.
 */
function query_planilla_variedades(PDO $pdo, array $f): array
{
    $where  = [];
    $params = [];

    if ($f['pais_id'] > 0) {
        $where[]            = 'm.pais_id = :pais_id';
        $params[':pais_id'] = $f['pais_id'];
    }
    if ($f['denominacion'] !== '') {
        $where[]                 = 'm.denominacion LIKE :denominacion';
        $params[':denominacion'] = '%' . $f['denominacion'] . '%';
    }
    if ($f['metal'] !== '') {
        $where[]          = 'm.metal LIKE :metal';
        $params[':metal'] = '%' . $f['metal'] . '%';
    }

    $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

    $sql = "SELECT
                m.id,
                m.codigo_unico,
                p.nombre AS pais_nombre,
                p.codigo_iso AS pais_iso,
                m.denominacion,
                m.anio,
                m.ceca,
                m.metal,
                m.variedad,
                m.conservacion,
                m.cantidad,
                m.repetidas,
                u.codigo AS ubicacion_codigo,
                m.posicion_exacta,
                m.referencia_catalogo
            FROM monedas m
            INNER JOIN paises p ON p.id = m.pais_id
            LEFT JOIN ubicaciones u ON u.id = m.ubicacion_id
            {$whereSql}
            ORDER BY p.nombre ASC, m.denominacion ASC, m.anio ASC, m.variedad ASC, m.codigo_unico ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Parsea los filtros de la Planilla de Repetidas / Canje.
 */
function parse_filtros_repetidas(array $get): array
{
    return [
        'pais_id'      => isset($get['pais_id']) && ctype_digit((string) $get['pais_id']) ? (int) $get['pais_id'] : 0,
        'ubicacion_id' => isset($get['ubicacion_id']) && ctype_digit((string) $get['ubicacion_id']) ? (int) $get['ubicacion_id'] : 0,
    ];
}

/**
 * Ejecuta la consulta de la Planilla de Repetidas / Canje (exclusivamente repetidas > 0).
 */
function query_planilla_repetidas(PDO $pdo, array $f): array
{
    $where  = ['m.repetidas > 0'];
    $params = [];

    if ($f['pais_id'] > 0) {
        $where[]            = 'm.pais_id = :pais_id';
        $params[':pais_id'] = $f['pais_id'];
    }
    if ($f['ubicacion_id'] > 0) {
        $where[]                 = 'm.ubicacion_id = :ubicacion_id';
        $params[':ubicacion_id'] = $f['ubicacion_id'];
    }

    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $sql = "SELECT
                m.id,
                m.codigo_unico,
                p.nombre AS pais_nombre,
                m.denominacion,
                m.anio,
                m.variedad,
                m.conservacion,
                m.repetidas,
                u.codigo AS ubicacion_codigo,
                u.nombre AS ubicacion_nombre,
                m.posicion_exacta,
                m.valor_estimado,
                (m.repetidas * m.valor_estimado) AS valor_total_repetidas
            FROM monedas m
            INNER JOIN paises p ON p.id = m.pais_id
            LEFT JOIN ubicaciones u ON u.id = m.ubicacion_id
            {$whereSql}
            ORDER BY p.nombre ASC, m.denominacion ASC, m.anio ASC, m.codigo_unico ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Parsea los filtros de la Planilla de Movimientos.
 */
function parse_filtros_movimientos(array $get): array
{
    $tipos   = movimiento_tipos_catalogo();
    $tipoMov = trim((string) ($get['tipo_mov'] ?? ''));
    if ($tipoMov !== '' && !array_key_exists($tipoMov, $tipos)) {
        $tipoMov = '';
    }

    $fechaDesde = trim((string) ($get['fecha_desde'] ?? ''));
    $fechaHasta = trim((string) ($get['fecha_hasta'] ?? ''));
    if ($fechaDesde !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDesde)) {
        $fechaDesde = '';
    }
    if ($fechaHasta !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaHasta)) {
        $fechaHasta = '';
    }

    return [
        'tipo_mov'    => $tipoMov,
        'fecha_desde' => $fechaDesde,
        'fecha_hasta' => $fechaHasta,
        'q'           => trim((string) ($get['q'] ?? '')),
    ];
}

/**
 * Construye WHERE y parámetros para Planilla de Movimientos.
 */
function build_where_movimientos(array $f): array
{
    $where  = [];
    $params = [];

    if ($f['tipo_mov'] !== '') {
        $where[]             = 'mv.tipo = :tipo_mov';
        $params[':tipo_mov'] = $f['tipo_mov'];
    }
    if ($f['fecha_desde'] !== '') {
        $where[]                = 'mv.fecha >= :fecha_desde';
        $params[':fecha_desde'] = $f['fecha_desde'] . ' 00:00:00';
    }
    if ($f['fecha_hasta'] !== '') {
        $where[]                = 'mv.fecha <= :fecha_hasta';
        $params[':fecha_hasta'] = $f['fecha_hasta'] . ' 23:59:59';
    }
    if ($f['q'] !== '') {
        $like          = '%' . $f['q'] . '%';
        $where[]       = '(m.codigo_unico LIKE :q1 OR m.denominacion LIKE :q2)';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
    }

    $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';
    return [$whereSql, $params];
}

/**
 * Ejecuta la consulta de Planilla de Movimientos (opcionalmente paginada).
 */
function query_planilla_movimientos(PDO $pdo, array $f, ?int $limit = null, ?int $offset = null): array
{
    [$whereSql, $params] = build_where_movimientos($f);

    $sql = "SELECT
                mv.id,
                mv.fecha,
                mv.tipo,
                mv.cantidad,
                mv.observacion,
                m.id AS moneda_id,
                m.codigo_unico,
                m.denominacion,
                m.anio,
                p.nombre AS pais_nombre,
                us.nombre AS usuario_nombre
            FROM movimientos mv
            INNER JOIN monedas m ON m.id = mv.moneda_id
            INNER JOIN paises p ON p.id = m.pais_id
            INNER JOIN usuarios us ON us.id = mv.usuario_id
            {$whereSql}
            ORDER BY mv.fecha DESC, mv.id DESC";

    if ($limit !== null && $offset !== null) {
        $sql .= ' LIMIT :limit OFFSET :offset';
    }

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    if ($limit !== null && $offset !== null) {
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    }
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Cuenta los registros totales de Planilla de Movimientos para paginación.
 */
function count_planilla_movimientos(PDO $pdo, array $f): int
{
    [$whereSql, $params] = build_where_movimientos($f);

    $sql = "SELECT COUNT(*)
            FROM movimientos mv
            INNER JOIN monedas m ON m.id = mv.moneda_id
            {$whereSql}";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    $stmt->execute();
    return (int) $stmt->fetchColumn();
}

/**
 * Construye URL de exportación CSV preservando los filtros activos.
 */
function planilla_export_url(string $tipo, array $filters): string
{
    $clean = ['tipo' => $tipo];
    foreach ($filters as $k => $v) {
        if ($v === true) {
            $clean[$k] = '1';
        } elseif ($v !== false && $v !== '' && $v !== 0 && $v !== null) {
            $clean[$k] = (string) $v;
        }
    }
    return url('modules/planillas/exportar.php') . '?' . http_build_query($clean);
}

/**
 * Formatea una ubicación + posición exacta para planillas y CSV.
 */
function format_ubicacion_completa(?string $codigo, ?string $posicion): string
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
