<?php
// Clase Bloqueo (Fase 1): cierre puntual de una instalación (mantenimiento) (CU-05).
final class Bloqueo
{
    public static function listar(): array
    {
        return Db::filas('SELECT b.*, i.nombre AS instalacion FROM bloqueos b JOIN instalaciones i ON i.id = b.instalacion_id WHERE b.fecha >= CURDATE() ORDER BY b.fecha, b.hora_inicio');
    }
    public static function crear(int $instId, string $fecha, string $ini, string $fin, string $motivo, int $porUsuario): void
    {
        Db::ejecuta('INSERT INTO bloqueos (instalacion_id, fecha, hora_inicio, hora_fin, motivo, creado_por) VALUES (?,?,?,?,?,?)', [$instId, $fecha, $ini, $fin, $motivo, $porUsuario]);
    }
    public static function eliminar(int $id): void { Db::ejecuta('DELETE FROM bloqueos WHERE id = ?', [$id]); }
    /** Reservas activas que quedarían dentro de un bloqueo (para avisar al administrador). */
    public static function reservasAfectadas(int $instId, string $fecha, string $ini, string $fin): int
    {
        return (int) Db::valor("SELECT COUNT(*) FROM reservas WHERE instalacion_id=? AND fecha=? AND hora_inicio >= ? AND hora_inicio < ? AND estado <> 'CANCELADA'", [$instId, $fecha, $ini, $fin]);
    }
}
