<?php
// Clase Instalacion (Fase 1): cancha que se puede reservar (CU-05).
final class Instalacion
{
    public static function listar(bool $soloActivas = true, ?string $deporte = null): array
    {
        $sql = 'SELECT * FROM instalaciones WHERE 1=1';
        $p = [];
        if ($soloActivas) { $sql .= ' AND activa = 1'; }
        if ($deporte) { $sql .= ' AND deporte = ?'; $p[] = $deporte; }
        return Db::filas($sql . ' ORDER BY deporte, nombre', $p);
    }
    public static function porId(int $id): ?array { return Db::fila('SELECT * FROM instalaciones WHERE id = ?', [$id]); }
    public static function deportes(): array { return array_column(Db::filas('SELECT DISTINCT deporte FROM instalaciones WHERE activa = 1 ORDER BY deporte'), 'deporte'); }

    public static function crear(string $nombre, string $deporte, string $desc, int $cap): int
    {
        Db::ejecuta('INSERT INTO instalaciones (nombre, deporte, descripcion, capacidad) VALUES (?,?,?,?)', [$nombre, $deporte, $desc, $cap]);
        return Db::ultimoId();
    }
    public static function actualizar(int $id, string $nombre, string $deporte, string $desc, int $cap, bool $activa): void
    {
        Db::ejecuta('UPDATE instalaciones SET nombre=?, deporte=?, descripcion=?, capacidad=?, activa=? WHERE id=?', [$nombre, $deporte, $desc, $cap, $activa ? 1 : 0, $id]);
    }
    public static function icono(string $deporte): string { return ['Fútbol' => '⚽', 'Baloncesto' => '🏀', 'Pádel' => '🎾'][$deporte] ?? '🏟️'; }
    public static function claseImagen(string $deporte): string { return ['Baloncesto' => 'baloncesto', 'Pádel' => 'padel'][$deporte] ?? ''; }
}
