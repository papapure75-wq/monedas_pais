<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Modelo simplificado de Monedas (colección personal por país y álbum).
 */
final class Moneda
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function kpis(): array
    {
        return [
            'total_monedas'       => (int) $this->db->query('SELECT COALESCE(SUM(cantidad), 0) FROM monedas')->fetchColumn(),
            'paises_en_coleccion' => (int) $this->db->query('SELECT COUNT(DISTINCT pais_id) FROM monedas')->fetchColumn(),
            'monedas_repetidas'   => (int) $this->db->query('SELECT COALESCE(SUM(repetidas), 0) FROM monedas')->fetchColumn(),
            'albumes_creados'     => (int) $this->db->query('SELECT COUNT(*) FROM albumes')->fetchColumn(),
        ];
    }

    public function latest(int $limit = 5): array
    {
        $sql = 'SELECT m.id, m.denominacion, m.anio, m.cantidad, m.repetidas,
                       m.imagen_anverso, m.descripcion,
                       p.nombre AS pais_nombre, p.codigo_iso AS pais_iso,
                       a.id AS album_id, a.nombre AS album_nombre
                FROM monedas m
                INNER JOIN paises p ON p.id = m.pais_id
                LEFT JOIN albumes a ON a.id = m.album_id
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
                       COUNT(m.id) AS registros,
                       COALESCE(SUM(m.cantidad), 0) AS piezas,
                       COALESCE(SUM(m.repetidas), 0) AS repetidas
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

    public function summaryByAlbum(int $limit = 8): array
    {
        $sql = 'SELECT a.id, a.nombre, a.caracteristica,
                       COUNT(m.id) AS registros,
                       COALESCE(SUM(m.cantidad), 0) AS piezas,
                       COALESCE(SUM(m.repetidas), 0) AS repetidas
                FROM albumes a
                LEFT JOIN monedas m ON m.album_id = a.id
                GROUP BY a.id, a.nombre, a.caracteristica
                ORDER BY piezas DESC, a.nombre ASC
                LIMIT :limit';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function byAlbum(int $albumId): array
    {
        $sql = 'SELECT m.id, m.denominacion, m.anio, m.cantidad, m.repetidas,
                       m.imagen_anverso, m.descripcion,
                       p.nombre AS pais_nombre, p.codigo_iso AS pais_iso
                FROM monedas m
                INNER JOIN paises p ON p.id = m.pais_id
                WHERE m.album_id = :album_id
                ORDER BY p.nombre ASC, m.anio ASC, m.denominacion ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':album_id' => $albumId]);
        return $stmt->fetchAll();
    }

    public function byPais(int $paisId): array
    {
        $sql = 'SELECT m.id, m.denominacion, m.anio, m.cantidad, m.repetidas,
                       m.imagen_anverso, m.descripcion, m.album_id,
                       a.nombre AS album_nombre
                FROM monedas m
                LEFT JOIN albumes a ON a.id = m.album_id
                WHERE m.pais_id = :pais_id
                ORDER BY (m.anio IS NULL) ASC, m.anio DESC, m.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':pais_id' => $paisId]);
        return $stmt->fetchAll();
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
                       a.nombre AS album_nombre, a.caracteristica AS album_caracteristica,
                       us.nombre AS creador_nombre
                FROM monedas m
                INNER JOIN paises p ON p.id = m.pais_id
                LEFT JOIN albumes a ON a.id = m.album_id
                INNER JOIN usuarios us ON us.id = m.usuario_id
                WHERE m.id = :id
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public const ALLOWED_PER_PAGE = [25, 50, 100];

    public const ORDER_OPTIONS = [
        'recientes'     => 'Más recientes',
        'pais_asc'      => 'País (A–Z)',
        'pais_desc'     => 'País (Z–A)',
        'anio_asc'      => 'Año (más antiguo)',
        'anio_desc'     => 'Año (más reciente)',
        'cantidad_desc' => 'Mayor cantidad',
    ];

    public function paginate(array $f, int $page = 1, int $perPage = 25, string $orden = 'recientes'): array
    {
        if (!in_array($perPage, self::ALLOWED_PER_PAGE, true)) {
            $perPage = 25;
        }

        $orderBySql = match ($orden) {
            'pais_asc'      => 'p.nombre ASC, m.anio ASC, m.id ASC',
            'pais_desc'     => 'p.nombre DESC, m.anio DESC, m.id DESC',
            'anio_asc'      => 'm.anio ASC, p.nombre ASC, m.id ASC',
            'anio_desc'     => 'm.anio DESC, p.nombre ASC, m.id DESC',
            'cantidad_desc' => 'm.cantidad DESC, p.nombre ASC, m.id DESC',
            default         => 'm.creado_en DESC, m.id DESC',
        };

        [$whereSql, $params] = $this->buildFilters($f);

        $countSql = "SELECT COUNT(*)
                     FROM monedas m
                     INNER JOIN paises p ON p.id = m.pais_id
                     LEFT JOIN albumes a ON a.id = m.album_id
                     {$whereSql}";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total      = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = max(1, min($page, $totalPages));
        $offset     = ($page - 1) * $perPage;

        $sql = "SELECT m.id, m.denominacion, m.anio, m.cantidad, m.repetidas,
                       m.imagen_anverso, m.descripcion, m.album_id,
                       p.nombre AS pais_nombre, p.codigo_iso AS pais_iso,
                       a.nombre AS album_nombre
                FROM monedas m
                INNER JOIN paises p ON p.id = m.pais_id
                LEFT JOIN albumes a ON a.id = m.album_id
                {$whereSql}
                ORDER BY {$orderBySql}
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
            'perPage'    => $perPage,
            'totalPages' => $totalPages,
            'offset'     => $offset,
        ];
    }

    public function create(array $data, int $userId): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO monedas (
                pais_id, album_id, denominacion, valor_facial, unidad_moneda, anio, cantidad, repetidas,
                imagen_anverso, imagen_reverso, descripcion, usuario_id
             ) VALUES (
                :pais_id, :album_id, :denominacion, :valor_facial, :unidad_moneda, :anio, :cantidad, :repetidas,
                :imagen_anverso, :imagen_reverso, :descripcion, :usuario_id
             )'
        );
        $stmt->execute([
            ':pais_id'        => (int) $data['pais_id'],
            ':album_id'       => $data['album_id'] ?? null,
            ':denominacion'   => $data['denominacion'],
            ':valor_facial'   => $data['valor_facial'] ?? null,
            ':unidad_moneda'  => $data['unidad_moneda'] ?? null,
            ':anio'           => $data['anio'] !== null ? (int) $data['anio'] : null,
            ':cantidad'       => (int) $data['cantidad'],
            ':repetidas'      => (int) $data['repetidas'],
            ':imagen_anverso' => $data['imagen_anverso'] ?? null,
            ':imagen_reverso' => $data['imagen_reverso'] ?? null,
            ':descripcion'    => $data['descripcion'] ?: null,
            ':usuario_id'     => $userId,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE monedas SET
                pais_id = :pais_id, album_id = :album_id, denominacion = :denominacion,
                valor_facial = :valor_facial, unidad_moneda = :unidad_moneda,
                anio = :anio, cantidad = :cantidad, repetidas = :repetidas,
                imagen_anverso = :imagen_anverso, imagen_reverso = :imagen_reverso,
                descripcion = :descripcion
             WHERE id = :id'
        );
        return $stmt->execute([
            ':pais_id'        => (int) $data['pais_id'],
            ':album_id'       => $data['album_id'] ?? null,
            ':denominacion'   => $data['denominacion'],
            ':valor_facial'   => $data['valor_facial'] ?? null,
            ':unidad_moneda'  => $data['unidad_moneda'] ?? null,
            ':anio'           => $data['anio'] !== null ? (int) $data['anio'] : null,
            ':cantidad'       => (int) $data['cantidad'],
            ':repetidas'      => (int) $data['repetidas'],
            ':imagen_anverso' => $data['imagen_anverso'] ?? null,
            ':imagen_reverso' => $data['imagen_reverso'] ?? null,
            ':descripcion'    => $data['descripcion'] ?: null,
            ':id'             => $id,
        ]);
    }

    public function delete(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, denominacion, imagen_anverso, imagen_reverso FROM monedas WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $moneda = $stmt->fetch();

        if (!$moneda) {
            return null;
        }

        $del = $this->db->prepare('DELETE FROM monedas WHERE id = :id');
        $del->execute([':id' => $id]);
        return $moneda;
    }

    public function planillaGeneral(array $f): array
    {
        [$whereSql, $params] = $this->buildFilters($f);

        $sql = "SELECT m.id, p.nombre AS pais_nombre, p.codigo_iso AS pais_iso,
                       a.nombre AS album_nombre, a.caracteristica AS album_caracteristica,
                       m.denominacion, m.anio, m.cantidad, m.repetidas, m.descripcion
                FROM monedas m
                INNER JOIN paises p ON p.id = m.pais_id
                LEFT JOIN albumes a ON a.id = m.album_id
                {$whereSql}
                ORDER BY p.nombre ASC, m.anio ASC, m.denominacion ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function planillaPorAlbum(array $f): array
    {
        [$whereSql, $params] = $this->buildFilters($f);

        $sql = "SELECT m.id, p.nombre AS pais_nombre, p.codigo_iso AS pais_iso,
                       m.album_id,
                       COALESCE(a.nombre, 'Sin álbum asignado') AS album_nombre,
                       COALESCE(a.caracteristica, 'Sin clasificar') AS album_caracteristica,
                       m.denominacion, m.anio, m.cantidad, m.repetidas, m.descripcion
                FROM monedas m
                INNER JOIN paises p ON p.id = m.pais_id
                LEFT JOIN albumes a ON a.id = m.album_id
                {$whereSql}
                ORDER BY (m.album_id IS NULL) ASC, a.nombre ASC, p.nombre ASC, m.anio ASC, m.denominacion ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function planillaRepetidas(array $f): array
    {
        $f['solo_repetidas'] = true;
        return $this->planillaGeneral($f);
    }

    private function buildFilters(array $f): array
    {
        $where  = [];
        $params = [];

        if (!empty($f['pais_id'])) {
            $where[]            = 'm.pais_id = :pais_id';
            $params[':pais_id'] = (int) $f['pais_id'];
        }
        if (!empty($f['album_id'])) {
            $where[]             = 'm.album_id = :album_id';
            $params[':album_id'] = (int) $f['album_id'];
        }
        if (($f['anio'] ?? '') !== '') {
            $where[]         = 'm.anio = :anio';
            $params[':anio'] = (int) $f['anio'];
        }
        if (!empty($f['solo_repetidas'])) {
            $where[] = 'm.repetidas > 0';
        }
        if (!empty($f['q'])) {
            $like = '%' . $f['q'] . '%';
            $where[] = '(
                p.nombre LIKE :q1
                OR m.denominacion LIKE :q2
                OR CAST(m.anio AS CHAR) LIKE :q3
                OR a.nombre LIKE :q4
                OR m.descripcion LIKE :q5
            )';
            for ($i = 1; $i <= 5; $i++) {
                $params[':q' . $i] = $like;
            }
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';
        return [$whereSql, $params];
    }
}
