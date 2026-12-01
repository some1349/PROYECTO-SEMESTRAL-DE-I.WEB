<?php
// Clase Usuario (Fase 1): persona con acceso al sistema.
final class Usuario
{
    public static function porCorreo(string $correo): ?array
    {
        return Db::fila('SELECT * FROM usuarios WHERE correo = ?', [mb_strtolower(trim($correo))]);
    }
    public static function porId(int $id): ?array { return Db::fila('SELECT * FROM usuarios WHERE id = ?', [$id]); }

    /** CU-01: devuelve el usuario si correo y contraseña son correctos y la cuenta está activa. */
    public static function autenticar(string $correo, string $clave): ?array
    {
        $u = self::porCorreo($correo);
        // password_verify compara contra el hash; se ejecuta siempre para no revelar si el correo existe
        $hash = $u['clave_hash'] ?? '$2y$10$usesomesillystringforsalt0000000000000000000000000000000';
        $ok = password_verify($clave, $hash);
        return ($u && $ok && (int) $u['activo'] === 1) ? $u : null;
    }

    public static function crear(string $nombre, string $correo, ?string $tel, string $clave, string $rol = 'CLIENTE'): int
    {
        Db::ejecuta('INSERT INTO usuarios (nombre, correo, telefono, clave_hash, rol) VALUES (?,?,?,?,?)',
            [$nombre, mb_strtolower(trim($correo)), $tel ?: null, password_hash($clave, PASSWORD_DEFAULT), $rol]);
        return Db::ultimoId();
    }

    public static function listar(): array { return Db::filas('SELECT id, nombre, correo, telefono, rol, activo FROM usuarios ORDER BY rol, nombre'); }

    public static function actualizarPerfil(int $id, string $nombre, ?string $tel): void
    {
        Db::ejecuta('UPDATE usuarios SET nombre = ?, telefono = ? WHERE id = ?', [$nombre, $tel ?: null, $id]);
    }
    public static function cambiarClave(int $id, string $clave): void
    {
        Db::ejecuta('UPDATE usuarios SET clave_hash = ? WHERE id = ?', [password_hash($clave, PASSWORD_DEFAULT), $id]);
    }
    public static function cambiarRol(int $id, string $rol): void { Db::ejecuta('UPDATE usuarios SET rol = ? WHERE id = ?', [$rol, $id]); }
    public static function fijarActivo(int $id, bool $activo): void { Db::ejecuta('UPDATE usuarios SET activo = ? WHERE id = ?', [$activo ? 1 : 0, $id]); }

    /** Validación común de contraseña (mín. 8, letra y número). */
    public static function errorClave(string $clave): ?string
    {
        if (strlen($clave) < 8) return 'La contraseña debe tener al menos 8 caracteres.';
        if (!preg_match('/[A-Za-z]/', $clave) || !preg_match('/\d/', $clave)) return 'Usa letras y números en la contraseña.';
        return null;
    }
}
