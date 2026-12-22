<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use Throwable;

/**
 * Modelo principal de Monedas, KPIs, resúmenes y consultas de Planillas.
 */
final class Moneda
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public static function conservacionCatalogo(): array
    {
        return [
            'SC'  => ['label' => 'SC — Sin Circular',    'short' => 'SC',  'badge' => 'text-bg-success'],
            'EBC' => ['label' => 'EBC — Extraordinaria', 'short' => 'EBC', 'badge' => 'text-bg-primary'],
            'MBC' => ['label' => 'MBC — Muy Buena',      'short' => 'MBC', 'badge' => 'text-bg-info text-dark'],
            'BC'  => ['label' => 'BC — Buena',           'short' => 'BC',  'badge' => 'text-bg-warning text-dark'],
            'RC'  => ['label' => 'RC — Regular',         'short' => 'RC',  'badge' => 'text-bg-secondary'],
        ];
    }

    public function kpis(): array
    {
        return [
            'total_monedas'         => (int) $this->db->query('SELECT COALESCE(SUM(cantidad), 0) FROM monedas')->fetchColumn(),
            'variedades_unicas'     => (int) $this->db->query('SELECT COUNT(*) FROM monedas')->fetchColumn(),
            'repetidas_disponibles' => (int) $this->db->query('SELECT COALESCE(SUM(repetidas), 0) FROM monedas')->fetchColumn(),
            'ubicaciones_count'     => (int) $this->db->query('SELECT COUNT(*) FROM ubicaciones')->fetchColumn(),
        ];
    }

    public function latest(int $limit = 5): array
    {
        $sql = 'SELECT m.id, m.codigo_unico, m.denominacion, m.anio, m.conservacion,
                       m.cantidad, m.repetidas, m.imagen_anverso,
                       p.nombre AS pais_nombre, u.codigo AS ubicacion_codigo
                FROM monedas m
                INNER JOIN paises p ON p.id = m.pais_id
                LEFT JOIN ubicaciones u ON u.id = m.ubicacion_id
                ORDER BY m.creado_en DESC, m.id DESC
                LIMIT :limit';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function summaryByPais(int $limit = 8): array
    {
        $sql = 'SELECT p.id, p.nombre, p.codigo_iso,
                       COUNT(m.id) AS variedades,
                       COALESCE(SUM(m.cantidad), 0) AS piezas,
                       COALESCE(SUM(m.cantidad * m.valor_estimado), 0) AS valor_total
                FROM paises p
                INNER JOIN monedas m ON m.pais_id = p.id
                GROUP BY p.id, p.nombre, p.codigo_iso
                ORDER BY piezas DESC, p.nombre ASC
                LIMIT :limit';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function summaryByUbicacion(int $limit = 8): array
    {
        $sql = 'SELECT u.id, u.codigo, u.nombre,
                       COUNT(m.id) AS variedades,
                       COALESCE(SUM(m.cantidad), 0) AS piezas,
                       COALESCE(SUM(m.cantidad * m.valor_estimado), 0) AS valor_total
                FROM ubicaciones u
                LEFT JOIN monedas m ON m.ubicacion_id = u.id
                GROUP BY u.id, u.codigo, u.nombre
                ORDER BY piezas DESC, u.codigo ASC
                LIMIT :limit';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function distinctMetales(): array
    {
        $sql = "SELECT DISTINCT metal FROM monedas WHERE metal IS NOT NULL AND TRIM(metal) <> '' ORDER BY metal ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM monedas WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findDetailedById(int $id): ?array
    {
        $sql = 'SELECT m.*,
                       p.nombre AS pais_nombre, p.codigo_iso AS pais_iso,
                       u.codigo AS ubicacion_codigo, u.nombre AS ubicacion_nombre, u.tipo AS ubicacion_tipo,
                       us.nombre AS creador_nombre
                FROM monedas m
                INNER JOIN paises p ON p.id = m.pais_id
                LEFT JOIN ubicaciones u ON u.id = m.ubicacion_id
                INNER JOIN usuarios us ON us.id = m.usuario_id
                WHERE m.id = :id
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function codeExists(string $codigo, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM monedas WHERE codigo_unico = :codigo';
        $params = [':codigo' => mb_strtoupper(trim($codigo))];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetch();
    }

    public function paginate(array $f, int $page = 1, int $perPage = 20): array
    {
        $where  = [];
        $params = [];

        if (!empty($f['pais_id'])) {
            $where[]            = 'm.pais_id = :pais_id';
            $params[':pais_id'] = (int) $f['pais_id'];
        }
        if (!empty($f['ubicacion_id'])) {
            $where[]                 = 'm.ubicacion_id = :ubicacion_id';
            $params[':ubicacion_id'] = (int) $f['ubicacion_id'];
        }
        if (!empty($f['conservacion'])) {
            $where[]                 = 'm.conservacion = :conservacion';
            $params[':conservacion'] = (string) $f['conservacion'];
        }
        if (!empty($f['solo_repetidas'])) {
            $where[] = 'm.repetidas > 0';
        }
        if (!empty($f['q'])) {
            $like = '%' . $f['q'] . '%';
            $where[] = '(m.codigo_unico LIKE :q1 OR m.denominacion LIKE :q2 OR CAST(m.anio AS CHAR) LIKE :q3 OR m.ceca LIKE :q4 OR m.metal LIKE :q5 OR m.variedad LIKE :q6 OR m.referencia_catalogo LIKE :q7)';
            for ($i = 1; $i <= 7; $i++) {
                $params[':q' . $i] = $like;
            }
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM monedas m {$whereSql}");
        $countStmt->execute($params);
        $total      = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = max(1, min($page, $totalPages));
        $offset     = ($page - 1) * $perPage;

        $sql = "SELECT m.id, m.codigo_unico, m.denominacion, m.anio, m.ceca, m.metal, m.variedad,
                       m.conservacion, m.cantidad, m.repetidas, m.posicion_exacta, m.referencia_catalogo,
                       m.valor_estimado, m.imagen_anverso,
                       p.nombre AS pais_nombre, p.codigo_iso AS pais_iso,
                       u.codigo AS ubicacion_codigo, u.nombre AS ubicacion_nombre
                FROM monedas m
                INNER JOIN paises p ON p.id = m.pais_id
                LEFT JOIN ubicaciones u ON u.id = m.ubicacion_id
                {$whereSql}
                ORDER BY m.creado_en DESC, m.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items'      => $stmt->fetchAll(),
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
        ];
    }

    public function createWithInitialMovement(array $data, int $userId): int
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                'INSERT INTO monedas (
                    codigo_unico, pais_id, denominacion, anio, ceca, metal, variedad,
                    conservacion, cantidad, repetidas, ubicacion_id, posicion_exacta,
                    referencia_catalogo, valor_estimado, imagen_anverso, imagen_reverso,
                    notas, usuario_id
                 ) VALUES (
                    :codigo_unico, :pais_id, :denominacion, :anio, :ceca, :metal, :variedad,
                    :conservacion, :cantidad, :repetidas, :ubicacion_id, :posicion_exacta,
                    :referencia_catalogo, :valor_estimado, :imagen_anverso, :imagen_reverso,
                    :notas, :usuario_id
                 )'
            );
            $stmt->execute([
                ':codigo_unico'        => $data['codigo_unico'],
                ':pais_id'             => (int) $data['pais_id'],
                ':denominacion'        => $data['denominacion'],
                ':anio'                => (int) $data['anio'],
                ':ceca'                => $data['ceca'] ?: null,
                ':metal'               => $data['metal'] ?: null,
                ':variedad'            => $data['variedad'],
                ':conservacion'        => $data['conservacion'],
                ':cantidad'            => (int) $data['cantidad'],
                ':repetidas'           => (int) $data['repetidas'],
                ':ubicacion_id'        => $data['ubicacion_id'] ?? null,
                ':posicion_exacta'     => $data['posicion_exacta'] ?: null,
                ':referencia_catalogo' => $data['referencia_catalogo'] ?: null,
                ':valor_estimado'      => $data['valor_estimado'],
                ':imagen_anverso'      => $data['imagen_anverso'] ?? null,
                ':imagen_reverso'      => $data['imagen_reverso'] ?? null,
                ':notas'               => $data['notas'] ?: null,
                ':usuario_id'          => $userId,
            ]);

            $monedaId = (int) $this->db->lastInsertId();

            if ((int) $data['cantidad'] > 0) {
                $movStmt = $this->db->prepare(
                    'INSERT INTO movimientos (moneda_id, tipo, cantidad, observacion, usuario_id)
                     VALUES (:moneda_id, :tipo, :cantidad, :observacion, :usuario_id)'
                );
                $movStmt->execute([
                    ':moneda_id'   => $monedaId,
                    ':tipo'        => 'entrada',
                    ':cantidad'    => (int) $data['cantidad'],
                    ':observacion' => 'Registro inicial',
                    ':usuario_id'  => $userId,
                ]);
            }

            $this->db->commit();
            return $monedaId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE monedas SET
                codigo_unico = :codigo_unico, pais_id = :pais_id, denominacion = :denominacion,
                anio = :anio, ceca = :ceca, metal = :metal, variedad = :variedad,
                conservacion = :conservacion, cantidad = :cantidad, repetidas = :repetidas,
                ubicacion_id = :ubicacion_id, posicion_exacta = :posicion_exacta,
                referencia_catalogo = :referencia_catalogo, valor_estimado = :valor_estimado,
                imagen_anverso = :imagen_anverso, imagen_reverso = :imagen_reverso, notas = :notas
             WHERE id = :id'
        );
        return $stmt->execute([
            ':codigo_unico'        => $data['codigo_unico'],
            ':pais_id'             => (int) $data['pais_id'],
            ':denominacion'        => $data['denominacion'],
            ':anio'                => (int) $data['anio'],
            ':ceca'                => $data['ceca'] ?: null,
            ':metal'               => $data['metal'] ?: null,
            ':variedad'            => $data['variedad'],
            ':conservacion'        => $data['conservacion'],
            ':cantidad'            => (int) $data['cantidad'],
            ':repetidas'           => (int) $data['repetidas'],
            ':ubicacion_id'        => $data['ubicacion_id'] ?? null,
            ':posicion_exacta'     => $data['posicion_exacta'] ?: null,
            ':referencia_catalogo' => $data['referencia_catalogo'] ?: null,
            ':valor_estimado'      => $data['valor_estimado'],
            ':imagen_anverso'      => $data['imagen_anverso'] ?? null,
            ':imagen_reverso'      => $data['imagen_reverso'] ?? null,
            ':notas'               => $data['notas'] ?: null,
            ':id'                  => $id,
        ]);
    }

    public function delete(int $id): ?array
    {
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare('SELECT id, codigo_unico, imagen_anverso, imagen_reverso FROM monedas WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $id]);
            $moneda = $stmt->fetch();

            if (!$moneda) {
                $this->db->rollBack();
                return null;
            }

            $del = $this->db->prepare('DELETE FROM monedas WHERE id = :id');
            $del->execute([':id' => $id]);
            $this->db->commit();
            return $moneda;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function planillaMaestra(array $f): array
    {
        $where  = [];
        $params = [];

        if (!empty($f['pais_id'])) {
            $where[] = 'm.pais_id = :pais_id';
            $params[':pais_id'] = (int) $f['pais_id'];
        }
        if (!empty($f['ubicacion_id'])) {
            $where[] = 'm.ubicacion_id = :ubicacion_id';
            $params[':ubicacion_id'] = (int) $f['ubicacion_id'];
        }
        if (!empty($f['conservacion'])) {
            $where[] = 'm.conservacion = :conservacion';
            $params[':conservacion'] = $f['conservacion'];
        }
        if (!empty($f['metal'])) {
            $where[] = 'm.metal LIKE :metal';
            $params[':metal'] = '%' . $f['metal'] . '%';
        }
        if (($f['anio_desde'] ?? '') !== '') {
            $where[] = 'm.anio >= :anio_desde';
            $params[':anio_desde'] = (int) $f['anio_desde'];
        }
        if (($f['anio_hasta'] ?? '') !== '') {
            $where[] = 'm.anio <= :anio_hasta';
            $params[':anio_hasta'] = (int) $f['anio_hasta'];
        }
        if (!empty($f['solo_repetidas'])) {
            $where[] = 'm.repetidas > 0';
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';
        $sql = "SELECT m.id, m.codigo_unico, p.nombre AS pais_nombre, p.codigo_iso AS pais_iso,
                       m.denominacion, m.anio, m.ceca, m.metal, m.variedad, m.conservacion,
                       m.cantidad, m.repetidas, u.codigo AS ubicacion_codigo, u.nombre AS ubicacion_nombre,
                       m.posicion_exacta, m.referencia_catalogo, m.valor_estimado,
                       (m.cantidad * m.valor_estimado) AS valor_total
                FROM monedas m
                INNER JOIN paises p ON p.id = m.pais_id
                LEFT JOIN ubicaciones u ON u.id = m.ubicacion_id
                {$whereSql}
                ORDER BY p.nombre ASC, m.anio ASC, m.denominacion ASC, m.codigo_unico ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function planillaVariedades(array $f): array
    {
        $where  = [];
        $params = [];

        if (!empty($f['pais_id'])) {
            $where[] = 'm.pais_id = :pais_id';
            $params[':pais_id'] = (int) $f['pais_id'];
        }
        if (!empty($f['denominacion'])) {
            $where[] = 'm.denominacion LIKE :denominacion';
            $params[':denominacion'] = '%' . $f['denominacion'] . '%';
        }
        if (!empty($f['metal'])) {
            $where[] = 'm.metal LIKE :metal';
            $params[':metal'] = '%' . $f['metal'] . '%';
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';
        $sql = "SELECT m.id, m.codigo_unico, p.nombre AS pais_nombre, p.codigo_iso AS pais_iso,
                       m.denominacion, m.anio, m.ceca, m.metal, m.variedad, m.conservacion,
                       m.cantidad, m.repetidas, u.codigo AS ubicacion_codigo, m.posicion_exacta,
                       m.referencia_catalogo
                FROM monedas m
                INNER JOIN paises p ON p.id = m.pais_id
                LEFT JOIN ubicaciones u ON u.id = m.ubicacion_id
                {$whereSql}
                ORDER BY p.nombre ASC, m.denominacion ASC, m.anio ASC, m.variedad ASC, m.codigo_unico ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function planillaRepetidas(array $f): array
    {
        $where  = ['m.repetidas > 0'];
        $params = [];

        if (!empty($f['pais_id'])) {
            $where[] = 'm.pais_id = :pais_id';
            $params[':pais_id'] = (int) $f['pais_id'];
        }
        if (!empty($f['ubicacion_id'])) {
            $where[] = 'm.ubicacion_id = :ubicacion_id';
            $params[':ubicacion_id'] = (int) $f['ubicacion_id'];
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $sql = "SELECT m.id, m.codigo_unico, p.nombre AS pais_nombre, m.denominacion, m.anio,
                       m.variedad, m.conservacion, m.repetidas, u.codigo AS ubicacion_codigo,
                       u.nombre AS ubicacion_nombre, m.posicion_exacta, m.valor_estimado,
                       (m.repetidas * m.valor_estimado) AS valor_total_repetidas
                FROM monedas m
                INNER JOIN paises p ON p.id = m.pais_id
                LEFT JOIN ubicaciones u ON u.id = m.ubicacion_id
                {$whereSql}
                ORDER BY p.nombre ASC, m.denominacion ASC, m.anio ASC, m.codigo_unico ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
