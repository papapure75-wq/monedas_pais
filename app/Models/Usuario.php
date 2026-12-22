<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Modelo de Usuarios y Roles.
 */
final class Usuario
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function findByEmail(string $email): ?array
    {
        $sql = 'SELECT u.id, u.rol_id, u.nombre, u.email, u.password_hash, u.activo, u.creado_en, r.nombre AS rol_nombre
                FROM usuarios u
                INNER JOIN roles r ON r.id = u.rol_id
                WHERE u.email = :email
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => mb_strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT u.id, u.rol_id, u.nombre, u.email, u.password_hash, u.activo, u.creado_en,
                       r.nombre AS rol_nombre, r.descripcion AS rol_descripcion
                FROM usuarios u
                INNER JOIN roles r ON r.id = u.rol_id
                WHERE u.id = :id
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findActiveStatusById(int $id): ?array
    {
        $sql = 'SELECT u.id, u.nombre, u.activo, r.nombre AS rol_nombre
                FROM usuarios u
                INNER JOIN roles r ON r.id = u.rol_id
                WHERE u.id = :id
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function hasAnyUsers(): bool
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() > 0;
    }

    public function hasAnyAdmin(): bool
    {
        $sql = "SELECT COUNT(*)
                FROM usuarios u
                INNER JOIN roles r ON r.id = u.rol_id
                WHERE r.nombre = 'admin'";
        return (int) $this->db->query($sql)->fetchColumn() > 0;
    }

    public function countActiveAdmins(?int $excludeId = null): int
    {
        $sql = "SELECT COUNT(*)
                FROM usuarios u
                INNER JOIN roles r ON r.id = u.rol_id
                WHERE r.nombre = 'admin' AND u.activo = 1";
        $params = [];
        if ($excludeId !== null) {
            $sql .= ' AND u.id <> :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function allRoles(): array
    {
        return $this->db->query('SELECT id, nombre, descripcion FROM roles ORDER BY id ASC')->fetchAll();
    }

    public function findRoleIdByName(string $roleName): ?int
    {
        $stmt = $this->db->prepare('SELECT id FROM roles WHERE nombre = :nombre LIMIT 1');
        $stmt->execute([':nombre' => $roleName]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int) $id : null;
    }

    public function allWithCoinCount(): array
    {
        $sql = 'SELECT u.id, u.rol_id, u.nombre, u.email, u.activo, u.creado_en,
                       r.nombre AS rol_nombre,
                       COUNT(m.id) AS total_monedas
                FROM usuarios u
                INNER JOIN roles r ON r.id = u.rol_id
                LEFT JOIN monedas m ON m.usuario_id = u.id
                GROUP BY u.id, u.rol_id, u.nombre, u.email, u.activo, u.creado_en, r.nombre
                ORDER BY u.activo DESC, u.nombre ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM usuarios WHERE email = :email';
        $params = [':email' => mb_strtolower(trim($email))];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetch();
    }

    public function create(int $rolId, string $nombre, string $email, string $passwordHash): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO usuarios (rol_id, nombre, email, password_hash, activo)
             VALUES (:rol_id, :nombre, :email, :password_hash, 1)'
        );
        $stmt->execute([
            ':rol_id'        => $rolId,
            ':nombre'        => $nombre,
            ':email'         => mb_strtolower(trim($email)),
            ':password_hash' => $passwordHash,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $nombre, string $email, int $rolId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE usuarios SET nombre = :nombre, email = :email, rol_id = :rol_id WHERE id = :id'
        );
        return $stmt->execute([
            ':nombre' => $nombre,
            ':email'  => mb_strtolower(trim($email)),
            ':rol_id' => $rolId,
            ':id'     => $id,
        ]);
    }

    public function updateProfile(int $id, string $nombre, string $email): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE usuarios SET nombre = :nombre, email = :email WHERE id = :id'
        );
        return $stmt->execute([
            ':nombre' => $nombre,
            ':email'  => mb_strtolower(trim($email)),
            ':id'     => $id,
        ]);
    }

    public function updatePassword(int $id, string $passwordHash): bool
    {
        $stmt = $this->db->prepare('UPDATE usuarios SET password_hash = :hash WHERE id = :id');
        return $stmt->execute([
            ':hash' => $passwordHash,
            ':id'   => $id,
        ]);
    }

    public function setActive(int $id, int $activo): bool
    {
        $stmt = $this->db->prepare('UPDATE usuarios SET activo = :activo WHERE id = :id');
        return $stmt->execute([
            ':activo' => $activo ? 1 : 0,
            ':id'     => $id,
        ]);
    }

    public function getStats(int $id): array
    {
        $mStmt = $this->db->prepare('SELECT COUNT(*) FROM monedas WHERE usuario_id = :id');
        $mStmt->execute([':id' => $id]);

        $mvStmt = $this->db->prepare('SELECT COUNT(*) FROM movimientos WHERE usuario_id = :id');
        $mvStmt->execute([':id' => $id]);

        return [
            'monedas'     => (int) $mStmt->fetchColumn(),
            'movimientos' => (int) $mvStmt->fetchColumn(),
        ];
    }
}
