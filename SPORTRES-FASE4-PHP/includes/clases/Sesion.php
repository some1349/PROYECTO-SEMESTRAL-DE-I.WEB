<?php
// Control de sesión y permisos por rol (CU-01, CU-07).
final class Sesion
{
    public static function usuario(): ?array { return $_SESSION['usuario'] ?? null; }
    public static function rol(): ?string { return $_SESSION['usuario']['rol'] ?? null; }
    public static function id(): int { return (int) ($_SESSION['usuario']['id'] ?? 0); }

    public static function iniciar(array $u): void
    {
        session_regenerate_id(true);                 // evita fijación de sesión
        $_SESSION['usuario'] = ['id' => (int) $u['id'], 'nombre' => $u['nombre'], 'correo' => $u['correo'], 'rol' => $u['rol']];
    }

    public static function cerrar(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /** Exige haber iniciado sesión y tener uno de los roles permitidos. */
    public static function requerir(array $roles): array
    {
        $u = self::usuario();
        if (!$u) { aviso('Inicia sesión para continuar.', true); ir('login.php'); }
        if (!in_array($u['rol'], $roles, true)) { http_response_code(403); aviso('No tienes permiso para esa pantalla.', true); ir(self::inicio($u['rol'])); }
        return $u;
    }

    public static function inicio(string $rol): string
    {
        return ['CLIENTE' => 'cliente/buscar.php', 'PERSONAL_OPERATIVO' => 'operativo/dia.php', 'ADMINISTRADOR' => 'admin/panel.php'][$rol] ?? 'login.php';
    }
}
