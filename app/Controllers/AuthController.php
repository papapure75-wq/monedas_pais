<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Usuario;

/**
 * Controlador de Autenticación: /login, /logout, /register-admin.
 */
final class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::isLoggedIn()) {
            $this->redirect('/dashboard');
        }

        $usuarioModel = new Usuario();

        $this->view('auth/login', [
            'pageTitle'   => 'Iniciar Sesión',
            'isFirstBoot' => !$usuarioModel->hasAnyUsers(),
            'errors'      => [],
            'email'       => '',
            'flashes'     => Auth::getFlashes(),
        ], 'auth');
    }

    public function login(): void
    {
        if (Auth::isLoggedIn()) {
            $this->redirect('/dashboard');
        }

        $usuarioModel = new Usuario();
        $errors       = [];
        $email        = trim((string) ($_POST['email'] ?? ''));
        $password     = (string) ($_POST['password'] ?? '');
        $csrfToken    = $_POST['csrf_token'] ?? null;

        if (!Auth::verifyCsrf(is_string($csrfToken) ? $csrfToken : null)) {
            $errors[] = 'Token de seguridad inválido o expirado. Recarga la página e inténtalo nuevamente.';
        } else {
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Ingresa un correo electrónico válido.';
            }
            if ($password === '') {
                $errors[] = 'Ingresa tu contraseña.';
            }

            if ($errors === []) {
                $user = $usuarioModel->findByEmail($email);

                if (!$user || !password_verify($password, (string) $user['password_hash'])) {
                    $errors[] = 'Correo electrónico o contraseña incorrectos.';
                } elseif ((int) $user['activo'] !== 1) {
                    $errors[] = 'Tu cuenta se encuentra suspendida o inactiva. Contacta a un administrador.';
                } else {
                    Auth::login($user);
                    $this->flash('success', 'Bienvenido de nuevo, ' . $user['nombre'] . '.');
                    $this->redirect('/dashboard');
                }
            }
        }

        $this->view('auth/login', [
            'pageTitle'   => 'Iniciar Sesión',
            'isFirstBoot' => !$usuarioModel->hasAnyUsers(),
            'errors'      => $errors,
            'email'       => $email,
            'flashes'     => Auth::getFlashes(),
        ], 'auth');
    }

    public function showRegisterAdmin(): void
    {
        $usuarioModel = new Usuario();
        $isFirstBoot  = !$usuarioModel->hasAnyUsers();

        if (!$isFirstBoot) {
            if (!Auth::isLoggedIn()) {
                $this->flash('warning', 'El registro público está deshabilitado. Inicia sesión como administrador.');
                $this->redirect('/login');
            }
            Auth::requireAdmin();
        }

        $this->view('auth/register_admin', [
            'pageTitle'   => $isFirstBoot ? 'Registro de Primer Administrador' : 'Registrar Nuevo Administrador',
            'activePage'  => 'register_admin',
            'isFirstBoot' => $isFirstBoot,
            'errors'      => [],
            'nombre'      => '',
            'email'       => '',
        ], $isFirstBoot ? 'auth' : 'main');
    }

    public function registerAdmin(): void
    {
        $usuarioModel = new Usuario();
        $isFirstBoot  = !$usuarioModel->hasAnyUsers();

        if (!$isFirstBoot) {
            if (!Auth::isLoggedIn()) {
                $this->flash('warning', 'El registro público está deshabilitado. Inicia sesión como administrador.');
                $this->redirect('/login');
            }
            Auth::requireAdmin();
        }

        $errors          = [];
        $nombre          = trim((string) ($_POST['nombre'] ?? ''));
        $email           = trim((string) ($_POST['email'] ?? ''));
        $password        = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');
        $csrfToken       = $_POST['csrf_token'] ?? null;

        if (!Auth::verifyCsrf(is_string($csrfToken) ? $csrfToken : null)) {
            $errors[] = 'Token de seguridad inválido o expirado. Recarga la página e inténtalo nuevamente.';
        } else {
            if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 120) {
                $errors[] = 'El nombre debe tener entre 3 y 120 caracteres.';
            }
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
                $errors[] = 'Ingresa un correo electrónico válido.';
            }
            if (mb_strlen($password) < 8) {
                $errors[] = 'La contraseña debe tener al menos 8 caracteres.';
            }
            if ($password !== $passwordConfirm) {
                $errors[] = 'Las contraseñas no coinciden.';
            }

            if ($errors === []) {
                if ($usuarioModel->emailExists($email)) {
                    $errors[] = 'Ya existe un usuario registrado con ese correo electrónico.';
                } else {
                    $adminRoleId = $usuarioModel->findRoleIdByName('admin');
                    if ($adminRoleId === null) {
                        $errors[] = 'No se encontró el rol "admin" en la tabla roles.';
                    } else {
                        $usuarioModel->create(
                            $adminRoleId,
                            $nombre,
                            $email,
                            password_hash($password, PASSWORD_DEFAULT)
                        );

                        if ($isFirstBoot) {
                            $this->flash('success', 'Primer administrador registrado correctamente. Ahora puedes iniciar sesión.');
                            $this->redirect('/login');
                        }

                        $this->flash('success', 'Nuevo administrador "' . $nombre . '" registrado correctamente.');
                        $this->redirect('/register-admin');
                    }
                }
            }
        }

        $this->view('auth/register_admin', [
            'pageTitle'   => $isFirstBoot ? 'Registro de Primer Administrador' : 'Registrar Nuevo Administrador',
            'activePage'  => 'register_admin',
            'isFirstBoot' => $isFirstBoot,
            'errors'      => $errors,
            'nombre'      => $nombre,
            'email'       => $email,
        ], $isFirstBoot ? 'auth' : 'main');
    }

    public function logout(): void
    {
        $csrfToken = $_POST['csrf_token'] ?? null;

        if (!Auth::verifyCsrf(is_string($csrfToken) ? $csrfToken : null)) {
            $this->flash('danger', 'No se pudo validar la solicitud de cierre de sesión.');
            $this->redirect('/dashboard');
        }

        Auth::logout();
        Auth::startSession();
        $this->flash('info', 'Has cerrado sesión correctamente.');
        $this->redirect('/login');
    }
}
