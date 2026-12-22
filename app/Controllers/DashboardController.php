<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Moneda;

/**
 * Controlador del Dashboard principal (/dashboard).
 */
final class DashboardController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();

        $monedaModel = new Moneda();

        $this->view('dashboard/index', [
            'pageTitle'          => 'Dashboard',
            'activePage'         => 'dashboard',
            'user'               => Auth::currentUser(),
            'kpis'               => $monedaModel->kpis(),
            'ultimasMonedas'     => $monedaModel->latest(5),
            'resumenPaises'      => $monedaModel->summaryByPais(8),
            'resumenUbicaciones' => $monedaModel->summaryByUbicacion(8),
            'conservaciones'     => Moneda::conservacionCatalogo(),
        ], 'main');
    }
}
