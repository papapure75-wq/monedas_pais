<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Pais;

/**
 * Controlador de Países / Emisores (/paises).
 */
final class PaisController extends Controller
{
    public function index(): void
    {
        Auth::requirePermission('catalogos.gestionar');

        $paisModel = new Pais();

        $this->view('paises/index', [
            'pageTitle'  => 'Países del Mundo',
            'activePage' => 'paises',
            'paises'     => $paisModel->allWithCoinCount(),
        ], 'main');
    }

    public function store(): void
    {
        Auth::requirePermission('catalogos.gestionar');

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $this->flash('danger', 'Token de seguridad inválido o expirado. Inténtalo nuevamente.');
            $this->redirect('/paises');
        }

        $nombre        = trim((string) ($_POST['nombre'] ?? ''));
        $codigoIso     = mb_strtoupper(trim((string) ($_POST['codigo_iso'] ?? '')));
        $monedaOficial = trim((string) ($_POST['moneda_oficial'] ?? ''));
        $simboloMoneda = trim((string) ($_POST['simbolo_moneda'] ?? ''));
        $codigoMoneda  = mb_strtoupper(trim((string) ($_POST['codigo_moneda'] ?? '')));

        if ($nombre === '' || mb_strlen($nombre) < 2 || mb_strlen($nombre) > 100) {
            $this->flash('danger', 'El nombre del país debe tener entre 2 y 100 caracteres.');
            $this->redirect('/paises');
        }
        if ($codigoIso !== '' && (mb_strlen($codigoIso) > 5 || !preg_match('/^[A-Z0-9-]+$/', $codigoIso))) {
            $this->flash('danger', 'El código ISO debe tener máximo 5 caracteres alfanuméricos en mayúsculas.');
            $this->redirect('/paises');
        }
        if (mb_strlen($monedaOficial) > 100) {
            $this->flash('danger', 'La moneda oficial no puede exceder los 100 caracteres.');
            $this->redirect('/paises');
        }
        if (mb_strlen($simboloMoneda) > 15) {
            $this->flash('danger', 'El símbolo corto no puede exceder los 15 caracteres.');
            $this->redirect('/paises');
        }
        if ($codigoMoneda !== '' && (mb_strlen($codigoMoneda) > 10 || !preg_match('/^[A-Z0-9-]+$/', $codigoMoneda))) {
            $this->flash('danger', 'El código de moneda (ISO 4217) debe tener máximo 10 caracteres alfanuméricos.');
            $this->redirect('/paises');
        }

        $paisModel = new Pais();
        if ($paisModel->nameExists($nombre)) {
            $this->flash('danger', 'Ya existe un país registrado con el nombre "' . $nombre . '".');
            $this->redirect('/paises');
        }

        $paisModel->create(
            $nombre,
            $codigoIso === '' ? null : $codigoIso,
            $monedaOficial === '' ? null : $monedaOficial,
            $simboloMoneda === '' ? null : $simboloMoneda,
            $codigoMoneda === '' ? null : $codigoMoneda
        );
        $this->flash('success', 'País "' . $nombre . '" registrado correctamente.');
        $this->redirect('/paises');
    }

    public function update(): void
    {
        Auth::requirePermission('catalogos.gestionar');

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $this->flash('danger', 'Token de seguridad inválido o expirado. Inténtalo nuevamente.');
            $this->redirect('/paises');
        }

        $id            = (int) ($_POST['id'] ?? 0);
        $nombre        = trim((string) ($_POST['nombre'] ?? ''));
        $codigoIso     = mb_strtoupper(trim((string) ($_POST['codigo_iso'] ?? '')));
        $monedaOficial = trim((string) ($_POST['moneda_oficial'] ?? ''));
        $simboloMoneda = trim((string) ($_POST['simbolo_moneda'] ?? ''));
        $codigoMoneda  = mb_strtoupper(trim((string) ($_POST['codigo_moneda'] ?? '')));

        if ($id <= 0 || $nombre === '' || mb_strlen($nombre) < 2 || mb_strlen($nombre) > 100) {
            $this->flash('danger', 'Datos de país inválidos.');
            $this->redirect('/paises');
        }
        if ($codigoIso !== '' && (mb_strlen($codigoIso) > 5 || !preg_match('/^[A-Z0-9-]+$/', $codigoIso))) {
            $this->flash('danger', 'El código ISO debe tener máximo 5 caracteres alfanuméricos en mayúsculas.');
            $this->redirect('/paises');
        }
        if (mb_strlen($monedaOficial) > 100) {
            $this->flash('danger', 'La moneda oficial no puede exceder los 100 caracteres.');
            $this->redirect('/paises');
        }
        if (mb_strlen($simboloMoneda) > 15) {
            $this->flash('danger', 'El símbolo corto no puede exceder los 15 caracteres.');
            $this->redirect('/paises');
        }
        if ($codigoMoneda !== '' && (mb_strlen($codigoMoneda) > 10 || !preg_match('/^[A-Z0-9-]+$/', $codigoMoneda))) {
            $this->flash('danger', 'El código de moneda (ISO 4217) debe tener máximo 10 caracteres alfanuméricos.');
            $this->redirect('/paises');
        }

        $paisModel = new Pais();
        if ($paisModel->findById($id) === null) {
            $this->flash('danger', 'El país seleccionado no existe.');
            $this->redirect('/paises');
        }
        if ($paisModel->nameExists($nombre, $id)) {
            $this->flash('danger', 'Ya existe otro país registrado con el nombre "' . $nombre . '".');
            $this->redirect('/paises');
        }

        $paisModel->update(
            $id,
            $nombre,
            $codigoIso === '' ? null : $codigoIso,
            $monedaOficial === '' ? null : $monedaOficial,
            $simboloMoneda === '' ? null : $simboloMoneda,
            $codigoMoneda === '' ? null : $codigoMoneda
        );
        $this->flash('success', 'País "' . $nombre . '" actualizado correctamente.');
        $this->redirect('/paises');
    }

    public function delete(): void
    {
        Auth::requirePermission('catalogos.gestionar');

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $this->flash('danger', 'Token de seguridad inválido o expirado. Inténtalo nuevamente.');
            $this->redirect('/paises');
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            $this->flash('danger', 'Identificador de país inválido.');
            $this->redirect('/paises');
        }

        $paisModel = new Pais();
        $pais      = $paisModel->findById($id);
        if ($pais === null) {
            $this->flash('danger', 'El país que intentas eliminar no existe.');
            $this->redirect('/paises');
        }

        $monedasAsociadas = $paisModel->countCoins($id);
        if ($monedasAsociadas > 0) {
            $this->flash(
                'warning',
                sprintf(
                    'No se puede eliminar "%s" porque tiene %d %s en el inventario.',
                    $pais['nombre'],
                    $monedasAsociadas,
                    $monedasAsociadas === 1 ? 'moneda asociada' : 'monedas asociadas'
                )
            );
            $this->redirect('/paises');
        }

        $paisModel->delete($id);
        $this->flash('success', 'País "' . $pais['nombre'] . '" eliminado correctamente.');
        $this->redirect('/paises');
    }
}
