<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Modelo de Ubicaciones Físicas (álbumes, cajas, tubos, sobres, otros).
 */
final class Ubicacion
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function all(): array
    {
        return $this->db->query('SELECT id, codigo, nombre, tipo, descripcion, creado_en FROM ubicaciones ORDER BY codigo ASC')->fetchAll();
    }

    public function allWithStats(?string $tipo = null): array
    {
        $where  = '';
        $params = [];
        if ($tipo !== null && $tipo !== '') {
            $where = 'WHERE u.tipo = :tipo';
            $params[':tipo'] = $tipo;
        }

        $sql = "SELECT u.id, u.codigo, u.nombre, u.tipo, u.descripcion, u.creado_en,
                       COUNT(m.id) AS total_variedades,
                       COALESCE(SUM(m.cantidad), 0) AS total_piezas
                FROM ubicaciones u
                LEFT JOIN monedas m ON m.ubicacion_id = u.id
                {$where}
                GROUP BY u.id, u.codigo, u.nombre, u.tipo, u.descripcion, u.creado_en
                ORDER BY u.codigo ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM ubicaciones')->fetchColumn();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, codigo, nombre, tipo, descripcion, creado_en FROM ubicaciones WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function codeExists(string $codigo, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM ubicaciones WHERE codigo = :codigo';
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

    public function countCoins(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM monedas WHERE ubicacion_id = :id');
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    public function create(string $codigo, string $nombre, string $tipo, ?string $descripcion): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO ubicaciones (codigo, nombre, tipo, descripcion)
             VALUES (:codigo, :nombre, :tipo, :descripcion)'
        );
        $stmt->execute([
            ':codigo'      => mb_strtoupper(trim($codigo)),
            ':nombre'      => trim($nombre),
            ':tipo'        => $tipo,
            ':descripcion' => ($descripcion !== null && trim($descripcion) !== '') ? trim($descripcion) : null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $codigo, string $nombre, string $tipo, ?string $descripcion): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE ubicaciones
             SET codigo = :codigo, nombre = :nombre, tipo = :tipo, descripcion = :descripcion
             WHERE id = :id'
        );
        return $stmt->execute([
            ':codigo'      => mb_strtoupper(trim($codigo)),
            ':nombre'      => trim($nombre),
            ':tipo'        => $tipo,
            ':descripcion' => ($descripcion !== null && trim($descripcion) !== '') ? trim($descripcion) : null,
            ':id'          => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        if ($this->countCoins($id) > 0) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM ubicaciones WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }
}
