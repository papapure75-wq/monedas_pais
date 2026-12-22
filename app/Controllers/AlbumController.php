<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Album;
use App\Models\Moneda;

/**
 * Controlador del módulo de Álbumes (/albumes).
 */
final class AlbumController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();

        $albumModel = new Album();

        $this->view('albumes/index', [
            'pageTitle'       => 'Álbumes',
            'activePage'      => 'albumes',
            'albumes'         => $albumModel->allWithStats(),
            'caracteristicas' => $albumModel->distinctCaracteristicas(),
            'sugerencias'     => Album::caracteristicasSugeridas(),
        ], 'main');
    }

    public function show(string $idParam): void
    {
        Auth::requireLogin();

        $id = ctype_digit($idParam) ? (int) $idParam : 0;
        if ($id <= 0) {
            $this->flash('danger', 'Identificador de álbum inválido.');
            $this->redirect('/albumes');
        }

        $albumModel  = new Album();
        $monedaModel = new Moneda();
        $album       = $albumModel->findById($id);

        if ($album === null) {
            $this->flash('danger', 'El álbum solicitado no existe.');
            $this->redirect('/albumes');
        }

        $monedas     = $monedaModel->byAlbum($id);
        $totalPiezas = 0;
        $totalRep    = 0;
        foreach ($monedas as $m) {
            $totalPiezas += (int) $m['cantidad'];
            $totalRep    += (int) $m['repetidas'];
        }

        $this->view('albumes/ver', [
            'pageTitle'   => 'Álbum: ' . $album['nombre'],
            'activePage'  => 'albumes',
            'album'       => $album,
            'monedas'     => $monedas,
            'totalPiezas' => $totalPiezas,
            'totalRep'    => $totalRep,
        ], 'main');
    }

    public function store(): void
    {
        Auth::requirePermission('catalogos.gestionar');

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $this->flash('danger', 'Token de seguridad inválido o expirado.');
            $this->redirect('/albumes');
        }

        $nombre         = trim((string) ($_POST['nombre'] ?? ''));
        $caracteristica = trim((string) ($_POST['caracteristica'] ?? ''));
        $descripcion    = trim((string) ($_POST['descripcion'] ?? ''));

        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 120) {
            $this->flash('danger', 'El nombre del álbum debe tener entre 2 y 120 caracteres.');
            $this->redirect('/albumes');
        }
        if (mb_strlen($caracteristica) < 2 || mb_strlen($caracteristica) > 120) {
            $this->flash('danger', 'La característica del álbum debe tener entre 2 y 120 caracteres.');
            $this->redirect('/albumes');
        }

        $albumModel = new Album();
        $albumModel->create($nombre, $caracteristica, $descripcion === '' ? null : $descripcion);

        $this->flash('success', 'Álbum "' . $nombre . '" creado correctamente.');
        $this->redirect('/albumes');
    }

    public function update(): void
    {
        Auth::requirePermission('catalogos.gestionar');

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $this->flash('danger', 'Token de seguridad inválido o expirado.');
            $this->redirect('/albumes');
        }

        $id             = isset($_POST['id']) && ctype_digit((string) $_POST['id']) ? (int) $_POST['id'] : 0;
        $nombre         = trim((string) ($_POST['nombre'] ?? ''));
        $caracteristica = trim((string) ($_POST['caracteristica'] ?? ''));
        $descripcion    = trim((string) ($_POST['descripcion'] ?? ''));

        if ($id <= 0 || mb_strlen($nombre) < 2 || mb_strlen($nombre) > 120) {
            $this->flash('danger', 'Datos de álbum inválidos.');
            $this->redirect('/albumes');
        }
        if (mb_strlen($caracteristica) < 2 || mb_strlen($caracteristica) > 120) {
            $this->flash('danger', 'La característica del álbum debe tener entre 2 y 120 caracteres.');
            $this->redirect('/albumes');
        }

        $albumModel = new Album();
        if ($albumModel->findById($id) === null) {
            $this->flash('danger', 'El álbum seleccionado no existe.');
            $this->redirect('/albumes');
        }

        $albumModel->update($id, $nombre, $caracteristica, $descripcion === '' ? null : $descripcion);
        $this->flash('success', 'Álbum "' . $nombre . '" actualizado correctamente.');
        $this->redirect('/albumes');
    }

    public function delete(): void
    {
        Auth::requirePermission('catalogos.gestionar');

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $this->flash('danger', 'Token de seguridad inválido o expirado.');
            $this->redirect('/albumes');
        }

        $id = isset($_POST['id']) && ctype_digit((string) $_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            $this->flash('danger', 'Identificador de álbum inválido.');
            $this->redirect('/albumes');
        }

        $albumModel = new Album();
        $album      = $albumModel->findById($id);
        if ($album === null) {
            $this->flash('danger', 'El álbum que intentas eliminar no existe.');
            $this->redirect('/albumes');
        }

        $count = $albumModel->countCoins($id);
        if ($count > 0) {
            $this->flash(
                'warning',
                sprintf(
                    'No se puede eliminar el álbum "%s" porque contiene %d %s asignada(s).',
                    $album['nombre'],
                    $count,
                    $count === 1 ? 'registro de moneda' : 'registros de monedas'
                )
            );
            $this->redirect('/albumes');
        }

        $albumModel->delete($id);
        $this->flash('success', 'Álbum "' . $album['nombre'] . '" eliminado correctamente.');
        $this->redirect('/albumes');
    }
}
