<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Usuario;

/**
 * Controlador de Gestión de Usuarios (/usuarios - solo admin) y Mi Perfil (/perfil).
 */
final class UsuarioController extends Controller
{
    public function index(): void
    {
        Auth::requireAdmin();

        $usuarioModel = new Usuario();

        $this->view('usuarios/index', [
            'pageTitle'   => 'Gestión de Usuarios',
            'activePage'  => 'usuarios',
            'usuarios'    => $usuarioModel->allWithCoinCount(),
            'roles'       => $usuarioModel->allRoles(),
            'currentUser' => Auth::currentUser(),
        ], 'main');
    }

    public function store(): void
    {
        Auth::requireAdmin();

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $this->flash('danger', 'Token de seguridad inválido o expirado.');
            $this->redirect('/usuarios');
        }

        $usuarioModel    = new Usuario();
        $roles           = $this->rolesMap($usuarioModel);
        $nombre          = trim((string) ($_POST['nombre'] ?? ''));
        $email           = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $rolId           = isset($_POST['rol_id']) && ctype_digit((string) $_POST['rol_id']) ? (int) $_POST['rol_id'] : 0;
        $password        = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

        if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 120) {
            $this->flash('danger', 'El nombre debe tener entre 3 y 120 caracteres.');
            $this->redirect('/usuarios');
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
            $this->flash('danger', 'Ingresa un correo electrónico válido.');
            $this->redirect('/usuarios');
        }
        if (!isset($roles[$rolId])) {
            $this->flash('danger', 'Selecciona un rol válido.');
            $this->redirect('/usuarios');
        }
        if (mb_strlen($password) < 8) {
            $this->flash('danger', 'La contraseña debe tener al menos 8 caracteres.');
            $this->redirect('/usuarios');
        }
        if ($password !== $passwordConfirm) {
            $this->flash('danger', 'Las contraseñas no coinciden.');
            $this->redirect('/usuarios');
        }
        if ($usuarioModel->emailExists($email)) {
            $this->flash('danger', 'Ya existe un usuario registrado con el correo "' . $email . '".');
            $this->redirect('/usuarios');
        }

        $usuarioModel->create($rolId, $nombre, $email, password_hash($password, PASSWORD_DEFAULT));
        $this->flash('success', 'Usuario "' . $nombre . '" (' . $roles[$rolId] . ') creado correctamente.');
        $this->redirect('/usuarios');
    }

    public function update(): void
    {
        Auth::requireAdmin();

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $this->flash('danger', 'Token de seguridad inválido o expirado.');
            $this->redirect('/usuarios');
        }

        $usuarioModel = new Usuario();
        $currentUser  = Auth::currentUser();
        $roles        = $this->rolesMap($usuarioModel);

        $id     = isset($_POST['id']) && ctype_digit((string) $_POST['id']) ? (int) $_POST['id'] : 0;
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $email  = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $rolId  = isset($_POST['rol_id']) && ctype_digit((string) $_POST['rol_id']) ? (int) $_POST['rol_id'] : 0;

        if ($id <= 0 || mb_strlen($nombre) < 3 || mb_strlen($nombre) > 120) {
            $this->flash('danger', 'Datos de usuario inválidos.');
            $this->redirect('/usuarios');
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
            $this->flash('danger', 'Ingresa un correo electrónico válido.');
            $this->redirect('/usuarios');
        }
        if (!isset($roles[$rolId])) {
            $this->flash('danger', 'Selecciona un rol válido.');
            $this->redirect('/usuarios');
        }

        $target = $usuarioModel->findById($id);
        if ($target === null) {
            $this->flash('danger', 'El usuario seleccionado no existe.');
            $this->redirect('/usuarios');
        }

        $newRoleName = $roles[$rolId];

        if ($id === $currentUser['id'] && $newRoleName !== 'admin') {
            $this->flash('danger', 'No puedes cambiar tu propio rol de Administrador.');
            $this->redirect('/usuarios');
        }

        if ($target['rol_nombre'] === 'admin' && (int) $target['activo'] === 1 && $newRoleName !== 'admin') {
            if ($usuarioModel->countActiveAdmins($id) < 1) {
                $this->flash('danger', 'No se puede cambiar el rol: debe existir al menos un administrador activo.');
                $this->redirect('/usuarios');
            }
        }

        if ($usuarioModel->emailExists($email, $id)) {
            $this->flash('danger', 'El correo "' . $email . '" ya está registrado por otro usuario.');
            $this->redirect('/usuarios');
        }

        $usuarioModel->update($id, $nombre, $email, $rolId);
        if ($id === $currentUser['id']) {
            $_SESSION['user_name'] = $nombre;
        }

        $this->flash('success', 'Usuario "' . $nombre . '" actualizado correctamente.');
        $this->redirect('/usuarios');
    }

    public function resetPassword(): void
    {
        Auth::requireAdmin();

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $this->flash('danger', 'Token de seguridad inválido o expirado.');
            $this->redirect('/usuarios');
        }

        $id              = isset($_POST['id']) && ctype_digit((string) $_POST['id']) ? (int) $_POST['id'] : 0;
        $password        = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

        if ($id <= 0 || mb_strlen($password) < 8 || $password !== $passwordConfirm) {
            $this->flash('danger', 'La contraseña debe tener al menos 8 caracteres y coincidir con la confirmación.');
            $this->redirect('/usuarios');
        }

        $usuarioModel = new Usuario();
        $target       = $usuarioModel->findById($id);
        if ($target === null) {
            $this->flash('danger', 'El usuario seleccionado no existe.');
            $this->redirect('/usuarios');
        }

        $usuarioModel->updatePassword($id, password_hash($password, PASSWORD_DEFAULT));
        $this->flash('success', 'Contraseña restablecida correctamente para "' . $target['nombre'] . '".');
        $this->redirect('/usuarios');
    }

    public function toggleStatus(): void
    {
        Auth::requireAdmin();

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $this->flash('danger', 'Token de seguridad inválido o expirado.');
            $this->redirect('/usuarios');
        }

        $currentUser = Auth::currentUser();
        $id          = isset($_POST['id']) && ctype_digit((string) $_POST['id']) ? (int) $_POST['id'] : 0;

        if ($id <= 0) {
            $this->flash('danger', 'Identificador de usuario inválido.');
            $this->redirect('/usuarios');
        }
        if ($id === $currentUser['id']) {
            $this->flash('danger', 'No puedes desactivar tu propia cuenta.');
            $this->redirect('/usuarios');
        }

        $usuarioModel = new Usuario();
        $target       = $usuarioModel->findById($id);
        if ($target === null) {
            $this->flash('danger', 'El usuario seleccionado no existe.');
            $this->redirect('/usuarios');
        }

        $nuevoEstado = ((int) $target['activo'] === 1) ? 0 : 1;

        if ($nuevoEstado === 0 && $target['rol_nombre'] === 'admin') {
            if ($usuarioModel->countActiveAdmins($id) < 1) {
                $this->flash('danger', 'No se puede desactivar: debe quedar al menos un administrador activo.');
                $this->redirect('/usuarios');
            }
        }

        $usuarioModel->setActive($id, $nuevoEstado);
        $this->flash('success', 'La cuenta de "' . $target['nombre'] . '" ha sido ' . ($nuevoEstado === 1 ? 'activada' : 'desactivada') . '.');
        $this->redirect('/usuarios');
    }

    public function profile(): void
    {
        Auth::requireLogin();

        $currentUser  = Auth::currentUser();
        $usuarioModel = new Usuario();
        $perfil       = $usuarioModel->findById((int) $currentUser['id']);

        if ($perfil === null) {
            Auth::logout();
            $this->redirect('/login');
        }

        $stats = $usuarioModel->getStats((int) $currentUser['id']);

        $this->view('usuarios/perfil', [
            'pageTitle'      => 'Mi Perfil',
            'activePage'     => 'perfil',
            'perfil'         => $perfil,
            'misMonedas'     => $stats['monedas'],
            'misMovimientos' => $stats['movimientos'],
        ], 'main');
    }

    public function updateProfile(): void
    {
        Auth::requireLogin();

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $this->flash('danger', 'Token de seguridad inválido o expirado.');
            $this->redirect('/perfil');
        }

        $currentUser  = Auth::currentUser();
        $userId       = (int) $currentUser['id'];
        $nombre       = trim((string) ($_POST['nombre'] ?? ''));
        $email        = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $usuarioModel = new Usuario();

        if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 120) {
            $this->flash('danger', 'El nombre debe tener entre 3 y 120 caracteres.');
            $this->redirect('/perfil');
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 180) {
            $this->flash('danger', 'Ingresa un correo electrónico válido.');
            $this->redirect('/perfil');
        }
        if ($usuarioModel->emailExists($email, $userId)) {
            $this->flash('danger', 'Ese correo electrónico ya está en uso por otra cuenta.');
            $this->redirect('/perfil');
        }

        $usuarioModel->updateProfile($userId, $nombre, $email);
        $_SESSION['user_name'] = $nombre;

        $this->flash('success', 'Tus datos de perfil fueron actualizados correctamente.');
        $this->redirect('/perfil');
    }

    public function updateOwnPassword(): void
    {
        Auth::requireLogin();

        if (!Auth::verifyCsrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            $this->flash('danger', 'Token de seguridad inválido o expirado.');
            $this->redirect('/perfil');
        }

        $currentUser     = Auth::currentUser();
        $userId          = (int) $currentUser['id'];
        $usuarioModel    = new Usuario();
        $perfil          = $usuarioModel->findById($userId);
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword     = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($perfil === null || !password_verify($currentPassword, (string) $perfil['password_hash'])) {
            $this->flash('danger', 'La contraseña actual ingresada es incorrecta.');
            $this->redirect('/perfil');
        }
        if (mb_strlen($newPassword) < 8) {
            $this->flash('danger', 'La nueva contraseña debe tener al menos 8 caracteres.');
            $this->redirect('/perfil');
        }
        if ($newPassword !== $confirmPassword) {
            $this->flash('danger', 'La nueva contraseña y su confirmación no coinciden.');
            $this->redirect('/perfil');
        }

        $usuarioModel->updatePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
        session_regenerate_id(true);

        $this->flash('success', 'Tu contraseña ha sido actualizada correctamente.');
        $this->redirect('/perfil');
    }

    private function rolesMap(Usuario $usuarioModel): array
    {
        $map = [];
        foreach ($usuarioModel->allRoles() as $r) {
            $map[(int) $r['id']] = $r['nombre'];
        }
        return $map;
    }
}
