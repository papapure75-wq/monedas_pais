<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Modelo de Países / Emisores con moneda oficial, símbolo corto y código ISO 4217.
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
        return $this->db->query(
            'SELECT id, nombre, codigo_iso, moneda_oficial, simbolo_moneda, codigo_moneda FROM paises ORDER BY nombre ASC'
        )->fetchAll();
    }

    public function allWithCoinCount(): array
    {
        $sql = 'SELECT p.id, p.nombre, p.codigo_iso, p.moneda_oficial, p.simbolo_moneda, p.codigo_moneda,
                       COUNT(m.id) AS total_monedas,
                       COALESCE(SUM(m.cantidad), 0) AS total_piezas
                FROM paises p
                LEFT JOIN monedas m ON m.pais_id = p.id
                GROUP BY p.id, p.nombre, p.codigo_iso, p.moneda_oficial, p.simbolo_moneda, p.codigo_moneda
                ORDER BY (COUNT(m.id) > 0) DESC, p.nombre ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function allForWorldMap(): array
    {
        $sql = 'SELECT p.id, p.nombre, p.codigo_iso, p.codigo_iso_num, p.continente,
                       p.latitud, p.longitud, p.moneda_oficial, p.simbolo_moneda, p.codigo_moneda,
                       COUNT(m.id) AS registros,
                       COALESCE(SUM(m.cantidad), 0) AS total_piezas,
                       COALESCE(SUM(m.repetidas), 0) AS total_repetidas
                FROM paises p
                LEFT JOIN monedas m ON m.pais_id = p.id
                GROUP BY p.id, p.nombre, p.codigo_iso, p.codigo_iso_num, p.continente,
                         p.latitud, p.longitud, p.moneda_oficial, p.simbolo_moneda, p.codigo_moneda
                ORDER BY p.nombre ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function findForWorldMap(int $id): ?array
    {
        $sql = 'SELECT p.id, p.nombre, p.codigo_iso, p.codigo_iso_num, p.continente,
                       p.latitud, p.longitud, p.moneda_oficial, p.simbolo_moneda, p.codigo_moneda,
                       COUNT(m.id) AS registros,
                       COALESCE(SUM(m.cantidad), 0) AS total_piezas,
                       COALESCE(SUM(m.repetidas), 0) AS total_repetidas
                FROM paises p
                LEFT JOIN monedas m ON m.pais_id = p.id
                WHERE p.id = :id
                GROUP BY p.id, p.nombre, p.codigo_iso, p.codigo_iso_num, p.continente,
                         p.latitud, p.longitud, p.moneda_oficial, p.simbolo_moneda, p.codigo_moneda
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nombre, codigo_iso, moneda_oficial, simbolo_moneda, codigo_moneda FROM paises WHERE id = :id LIMIT 1'
        );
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

    public function create(
        string $nombre,
        ?string $codigoIso,
        ?string $monedaOficial = null,
        ?string $simboloMoneda = null,
        ?string $codigoMoneda = null
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO paises (nombre, codigo_iso, moneda_oficial, simbolo_moneda, codigo_moneda)
             VALUES (:nombre, :codigo_iso, :moneda_oficial, :simbolo_moneda, :codigo_moneda)'
        );
        $stmt->execute([
            ':nombre'         => trim($nombre),
            ':codigo_iso'     => ($codigoIso !== null && $codigoIso !== '') ? mb_strtoupper(trim($codigoIso)) : null,
            ':moneda_oficial' => ($monedaOficial !== null && trim($monedaOficial) !== '') ? trim($monedaOficial) : null,
            ':simbolo_moneda' => ($simboloMoneda !== null && trim($simboloMoneda) !== '') ? trim($simboloMoneda) : null,
            ':codigo_moneda'  => ($codigoMoneda !== null && trim($codigoMoneda) !== '') ? mb_strtoupper(trim($codigoMoneda)) : null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(
        int $id,
        string $nombre,
        ?string $codigoIso,
        ?string $monedaOficial = null,
        ?string $simboloMoneda = null,
        ?string $codigoMoneda = null
    ): bool {
        $stmt = $this->db->prepare(
            'UPDATE paises
             SET nombre = :nombre, codigo_iso = :codigo_iso,
                 moneda_oficial = :moneda_oficial, simbolo_moneda = :simbolo_moneda, codigo_moneda = :codigo_moneda
             WHERE id = :id'
        );
        return $stmt->execute([
            ':nombre'         => trim($nombre),
            ':codigo_iso'     => ($codigoIso !== null && $codigoIso !== '') ? mb_strtoupper(trim($codigoIso)) : null,
            ':moneda_oficial' => ($monedaOficial !== null && trim($monedaOficial) !== '') ? trim($monedaOficial) : null,
            ':simbolo_moneda' => ($simboloMoneda !== null && trim($simboloMoneda) !== '') ? trim($simboloMoneda) : null,
            ':codigo_moneda'  => ($codigoMoneda !== null && trim($codigoMoneda) !== '') ? mb_strtoupper(trim($codigoMoneda)) : null,
            ':id'             => $id,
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
