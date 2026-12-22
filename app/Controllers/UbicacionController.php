<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Ubicacion;

/**
 * Controlador de Ubicaciones Físicas (/ubicaciones).
 */
final class UbicacionController extends Controller
{
    public static function tiposCatalogo(): array
    {
        return [
            'album' => ['label' => 'Álbum', 'badge' => 'text-bg-primary',           'icon' => 'bi-book'],
            'caja'  => ['label' => 'Caja',  'badge' => 'text-bg-warning text-dark', 'icon' => 'bi-box-seam'],
            'tubo'  => ['label' => 'Tubo',  'badge' => 'text-bg-info text-dark',    'icon' => 'bi-capsule'],
            'sobre' => ['label' => 'Sobre', 'badge' => 'text-bg-success',           'icon' => 'bi-envelope'],
            'otro'  => ['label' => 'Otro',  'badge' => 'text-bg-secondary',         'icon' => 'bi-archive'],
        ];
    }

    public function index(): void
    {
        Auth::requirePermission('catalogos.gestionar');

        $ubicacionModel = new Ubicacion();

        $this->view('ubicaciones/index', [
            'pageTitle'      => 'Ubicaciones Físicas',
            'activePage'     => 'ubicaciones',
            'ubicaciones'    => $ubicacionModel->allWithStats(),
            'tiposUbicacion' => self::tiposCatalogo(),
        ], 'main');
    }

    public function store(): void
    {
        Auth::requirePermission('catalogos.gestionar');

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $this->flash('danger', 'Token de seguridad inválido o expirado. Inténtalo nuevamente.');
            $this->redirect('/ubicaciones');
        }

        $codigo      = mb_strtoupper(trim((string) ($_POST['codigo'] ?? '')));
        $nombre      = trim((string) ($_POST['nombre'] ?? ''));
        $tipo        = trim((string) ($_POST['tipo'] ?? 'album'));
        $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
        $tipos       = self::tiposCatalogo();

        if ($codigo === '' || mb_strlen($codigo) > 50 || !preg_match('/^[A-Z0-9_-]+$/', $codigo)) {
            $this->flash('danger', 'El código es obligatorio (máx. 50 caracteres, mayúsculas, números, guion o guion bajo).');
            $this->redirect('/ubicaciones');
        }
        if ($nombre === '' || mb_strlen($nombre) < 2 || mb_strlen($nombre) > 120) {
            $this->flash('danger', 'El nombre de la ubicación debe tener entre 2 y 120 caracteres.');
            $this->redirect('/ubicaciones');
        }
        if (!array_key_exists($tipo, $tipos)) {
            $this->flash('danger', 'El tipo de ubicación seleccionado no es válido.');
            $this->redirect('/ubicaciones');
        }

        $ubicacionModel = new Ubicacion();
        if ($ubicacionModel->codeExists($codigo)) {
            $this->flash('danger', 'Ya existe una ubicación registrada con el código "' . $codigo . '".');
            $this->redirect('/ubicaciones');
        }

        $ubicacionModel->create($codigo, $nombre, $tipo, $descripcion === '' ? null : $descripcion);
        $this->flash('success', 'Ubicación "' . $codigo . ' - ' . $nombre . '" registrada correctamente.');
        $this->redirect('/ubicaciones');
    }

    public function update(): void
    {
        Auth::requirePermission('catalogos.gestionar');

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $this->flash('danger', 'Token de seguridad inválido o expirado. Inténtalo nuevamente.');
            $this->redirect('/ubicaciones');
        }

        $id          = (int) ($_POST['id'] ?? 0);
        $codigo      = mb_strtoupper(trim((string) ($_POST['codigo'] ?? '')));
        $nombre      = trim((string) ($_POST['nombre'] ?? ''));
        $tipo        = trim((string) ($_POST['tipo'] ?? 'album'));
        $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
        $tipos       = self::tiposCatalogo();

        if ($id <= 0) {
            $this->flash('danger', 'Identificador de ubicación inválido.');
            $this->redirect('/ubicaciones');
        }
        if ($codigo === '' || mb_strlen($codigo) > 50 || !preg_match('/^[A-Z0-9_-]+$/', $codigo)) {
            $this->flash('danger', 'El código es obligatorio (máx. 50 caracteres, mayúsculas, números, guion o guion bajo).');
            $this->redirect('/ubicaciones');
        }
        if ($nombre === '' || mb_strlen($nombre) < 2 || mb_strlen($nombre) > 120) {
            $this->flash('danger', 'El nombre de la ubicación debe tener entre 2 y 120 caracteres.');
            $this->redirect('/ubicaciones');
        }
        if (!array_key_exists($tipo, $tipos)) {
            $this->flash('danger', 'El tipo de ubicación seleccionado no es válido.');
            $this->redirect('/ubicaciones');
        }

        $ubicacionModel = new Ubicacion();
        if ($ubicacionModel->findById($id) === null) {
            $this->flash('danger', 'La ubicación seleccionada no existe.');
            $this->redirect('/ubicaciones');
        }
        if ($ubicacionModel->codeExists($codigo, $id)) {
            $this->flash('danger', 'Ya existe otra ubicación con el código "' . $codigo . '".');
            $this->redirect('/ubicaciones');
        }

        $ubicacionModel->update($id, $codigo, $nombre, $tipo, $descripcion === '' ? null : $descripcion);
        $this->flash('success', 'Ubicación "' . $codigo . '" actualizada correctamente.');
        $this->redirect('/ubicaciones');
    }

    public function delete(): void
    {
        Auth::requirePermission('catalogos.gestionar');

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $this->flash('danger', 'Token de seguridad inválido o expirado. Inténtalo nuevamente.');
            $this->redirect('/ubicaciones');
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            $this->flash('danger', 'Identificador de ubicación inválido.');
            $this->redirect('/ubicaciones');
        }

        $ubicacionModel = new Ubicacion();
        $ubicacion      = $ubicacionModel->findById($id);
        if ($ubicacion === null) {
            $this->flash('danger', 'La ubicación que intentas eliminar no existe.');
            $this->redirect('/ubicaciones');
        }

        $monedasAsignadas = $ubicacionModel->countCoins($id);
        if ($monedasAsignadas > 0) {
            $this->flash(
                'warning',
                sprintf(
                    'No se puede eliminar la ubicación "%s (%s)" porque tiene %d %s asignada(s).',
                    $ubicacion['codigo'],
                    $ubicacion['nombre'],
                    $monedasAsignadas,
                    $monedasAsignadas === 1 ? 'variedad de moneda' : 'variedades de monedas'
                )
            );
            $this->redirect('/ubicaciones');
        }

        $ubicacionModel->delete($id);
        $this->flash('success', 'Ubicación "' . $ubicacion['codigo'] . '" eliminada correctamente.');
        $this->redirect('/ubicaciones');
    }
}
