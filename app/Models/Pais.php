<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Modelo de Países / Emisores.
 */
final class Pais
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function all(): array
    {
        return $this->db->query('SELECT id, nombre, codigo_iso FROM paises ORDER BY nombre ASC')->fetchAll();
    }

    public function allWithCoinCount(): array
    {
        $sql = 'SELECT p.id, p.nombre, p.codigo_iso,
                       COUNT(m.id) AS total_monedas,
                       COALESCE(SUM(m.cantidad), 0) AS total_piezas
                FROM paises p
                LEFT JOIN monedas m ON m.pais_id = p.id
                GROUP BY p.id, p.nombre, p.codigo_iso
                ORDER BY (COUNT(m.id) > 0) DESC, p.nombre ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, nombre, codigo_iso FROM paises WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function nameExists(string $nombre, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM paises WHERE nombre = :nombre';
        $params = [':nombre' => trim($nombre)];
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
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM monedas WHERE pais_id = :id');
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    public function create(string $nombre, ?string $codigoIso): int
    {
        $stmt = $this->db->prepare('INSERT INTO paises (nombre, codigo_iso) VALUES (:nombre, :codigo_iso)');
        $stmt->execute([
            ':nombre'     => trim($nombre),
            ':codigo_iso' => ($codigoIso !== null && $codigoIso !== '') ? mb_strtoupper(trim($codigoIso)) : null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $nombre, ?string $codigoIso): bool
    {
        $stmt = $this->db->prepare('UPDATE paises SET nombre = :nombre, codigo_iso = :codigo_iso WHERE id = :id');
        return $stmt->execute([
            ':nombre'     => trim($nombre),
            ':codigo_iso' => ($codigoIso !== null && $codigoIso !== '') ? mb_strtoupper(trim($codigoIso)) : null,
            ':id'         => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        if ($this->countCoins($id) > 0) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM paises WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }
}
