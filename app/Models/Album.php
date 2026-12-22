<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Modelo de Álbumes de la colección personal.
 */
final class Album
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public static function caracteristicasSugeridas(): array
    {
        return [
            'Por País',
            'Por Año / Época',
            'Por Continente / Región',
            'Monedas Antiguas',
            'Conmemorativas',
            'Repetidas / Canje',
        ];
    }

    public function all(): array
    {
        return $this->db->query(
            'SELECT id, nombre, caracteristica, descripcion, creado_en FROM albumes ORDER BY nombre ASC'
        )->fetchAll();
    }

    public function allWithStats(): array
    {
        $sql = 'SELECT a.id, a.nombre, a.caracteristica, a.descripcion, a.creado_en,
                       COUNT(m.id) AS total_registros,
                       COALESCE(SUM(m.cantidad), 0) AS total_piezas,
                       COALESCE(SUM(m.repetidas), 0) AS total_repetidas
                FROM albumes a
                LEFT JOIN monedas m ON m.album_id = a.id
                GROUP BY a.id, a.nombre, a.caracteristica, a.descripcion, a.creado_en
                ORDER BY a.nombre ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function distinctCaracteristicas(): array
    {
        $sql = "SELECT DISTINCT caracteristica
                FROM albumes
                WHERE caracteristica IS NOT NULL AND TRIM(caracteristica) <> ''
                ORDER BY caracteristica ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nombre, caracteristica, descripcion, creado_en FROM albumes WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function countCoins(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM monedas WHERE album_id = :id');
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn();
    }

    public function create(string $nombre, string $caracteristica, ?string $descripcion): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO albumes (nombre, caracteristica, descripcion)
             VALUES (:nombre, :caracteristica, :descripcion)'
        );
        $stmt->execute([
            ':nombre'         => trim($nombre),
            ':caracteristica' => trim($caracteristica),
            ':descripcion'    => ($descripcion !== null && trim($descripcion) !== '') ? trim($descripcion) : null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $nombre, string $caracteristica, ?string $descripcion): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE albumes
             SET nombre = :nombre, caracteristica = :caracteristica, descripcion = :descripcion
             WHERE id = :id'
        );
        return $stmt->execute([
            ':nombre'         => trim($nombre),
            ':caracteristica' => trim($caracteristica),
            ':descripcion'    => ($descripcion !== null && trim($descripcion) !== '') ? trim($descripcion) : null,
            ':id'             => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        if ($this->countCoins($id) > 0) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM albumes WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }
}
