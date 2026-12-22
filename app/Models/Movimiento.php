<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Modelo de Movimientos de Inventario (transaccional).
 */
final class Movimiento
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public static function tiposCatalogo(): array
    {
        return [
            'entrada' => ['label' => 'Entrada', 'badge' => 'text-bg-success',           'icon' => 'bi-arrow-down-left-circle'],
            'salida'  => ['label' => 'Salida',  'badge' => 'text-bg-danger',            'icon' => 'bi-arrow-up-right-circle'],
            'canje'   => ['label' => 'Canje',   'badge' => 'text-bg-warning text-dark', 'icon' => 'bi-arrow-left-right'],
            'ajuste'  => ['label' => 'Ajuste',  'badge' => 'text-bg-info text-dark',    'icon' => 'bi-sliders'],
        ];
    }

    public function forMoneda(int $monedaId): array
    {
        $sql = 'SELECT mv.id, mv.tipo, mv.cantidad, mv.observacion, mv.fecha, us.nombre AS usuario_nombre
                FROM movimientos mv
                INNER JOIN usuarios us ON us.id = mv.usuario_id
                WHERE mv.moneda_id = :id
                ORDER BY mv.fecha DESC, mv.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $monedaId]);
        return $stmt->fetchAll();
    }

    public function paginateGlobal(array $f, ?int $page = 1, ?int $perPage = 25): array
    {
        $where  = [];
        $params = [];

        if (!empty($f['tipo_mov'])) {
            $where[]             = 'mv.tipo = :tipo_mov';
            $params[':tipo_mov'] = $f['tipo_mov'];
        }
        if (!empty($f['fecha_desde'])) {
            $where[]                = 'mv.fecha >= :fecha_desde';
            $params[':fecha_desde'] = $f['fecha_desde'] . ' 00:00:00';
        }
        if (!empty($f['fecha_hasta'])) {
            $where[]                = 'mv.fecha <= :fecha_hasta';
            $params[':fecha_hasta'] = $f['fecha_hasta'] . ' 23:59:59';
        }
        if (!empty($f['q'])) {
            $like          = '%' . $f['q'] . '%';
            $where[]       = '(m.codigo_unico LIKE :q1 OR m.denominacion LIKE :q2)';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM movimientos mv INNER JOIN monedas m ON m.id = mv.moneda_id {$whereSql}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT mv.id, mv.fecha, mv.tipo, mv.cantidad, mv.observacion,
                       m.id AS moneda_id, m.codigo_unico, m.denominacion, m.anio,
                       p.nombre AS pais_nombre, us.nombre AS usuario_nombre
                FROM movimientos mv
                INNER JOIN monedas m ON m.id = mv.moneda_id
                INNER JOIN paises p ON p.id = m.pais_id
                INNER JOIN usuarios us ON us.id = mv.usuario_id
                {$whereSql}
                ORDER BY mv.fecha DESC, mv.id DESC";

        $totalPages  = 1;
        $currentPage = 1;
        if ($perPage !== null && $page !== null) {
            $totalPages  = max(1, (int) ceil($total / $perPage));
            $currentPage = max(1, min($page, $totalPages));
            $offset      = ($currentPage - 1) * $perPage;
            $sql        .= ' LIMIT :limit OFFSET :offset';
        }

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        if ($perPage !== null && $page !== null) {
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        }
        $stmt->execute();

        return [
            'items'      => $stmt->fetchAll(),
            'total'      => $total,
            'page'       => $currentPage,
            'totalPages' => $totalPages,
        ];
    }

    /**
     * Registra un movimiento y actualiza stock y repetidas dentro de una transacción PDO.
     */
    public function register(
        int $monedaId,
        string $tipo,
        int $cantidadMov,
        string $direccion,
        ?int $nuevaRepetidas,
        ?string $observacion,
        int $userId
    ): array {
        try {
            $this->db->beginTransaction();

            $lock = $this->db->prepare('SELECT id, codigo_unico, cantidad, repetidas FROM monedas WHERE id = :id FOR UPDATE');
            $lock->execute([':id' => $monedaId]);
            $moneda = $lock->fetch();

            if (!$moneda) {
                throw new RuntimeException('La moneda especificada no existe.');
            }

            $stockActual = (int) $moneda['cantidad'];
            $repActual   = (int) $moneda['repetidas'];

            $delta = match ($tipo) {
                'entrada' => $cantidadMov,
                'salida', 'canje' => -$cantidadMov,
                'ajuste' => ($direccion === 'restar') ? -$cantidadMov : $cantidadMov,
                default => throw new RuntimeException('Tipo de movimiento inválido.'),
            };

            $nuevoStock = $stockActual + $delta;
            if ($nuevoStock < 0) {
                throw new RuntimeException(
                    sprintf('El stock actual de "%s" es %d y no puede quedar negativo.', $moneda['codigo_unico'], $stockActual)
                );
            }

            if ($nuevaRepetidas !== null) {
                if ($nuevaRepetidas < 0 || $nuevaRepetidas > $nuevoStock) {
                    throw new RuntimeException(
                        sprintf('Las repetidas (%d) no pueden superar el nuevo stock (%d).', $nuevaRepetidas, $nuevoStock)
                    );
                }
                $repFinal = $nuevaRepetidas;
            } else {
                $repFinal = ($tipo === 'canje')
                    ? max(0, min($nuevoStock, $repActual - $cantidadMov))
                    : min($repActual, $nuevoStock);
            }

            $upd = $this->db->prepare('UPDATE monedas SET cantidad = :cantidad, repetidas = :repetidas WHERE id = :id');
            $upd->execute([
                ':cantidad'  => $nuevoStock,
                ':repetidas' => $repFinal,
                ':id'        => $monedaId,
            ]);

            $ins = $this->db->prepare(
                'INSERT INTO movimientos (moneda_id, tipo, cantidad, observacion, usuario_id)
                 VALUES (:moneda_id, :tipo, :cantidad, :observacion, :usuario_id)'
            );
            $ins->execute([
                ':moneda_id'   => $monedaId,
                ':tipo'        => $tipo,
                ':cantidad'    => ($tipo === 'ajuste') ? $delta : $cantidadMov,
                ':observacion' => ($observacion !== null && trim($observacion) !== '') ? trim($observacion) : null,
                ':usuario_id'  => $userId,
            ]);

            $this->db->commit();

            return [
                'codigo_unico' => $moneda['codigo_unico'],
                'nuevo_stock'  => $nuevoStock,
                'repetidas'    => $repFinal,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
