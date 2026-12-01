<?php
// Clase Horario (Fase 1): horas de atención y tarifa por día de la semana (CU-05).
final class Horario
{
    public static function deInstalacion(int $instId): array
    {
        return Db::filas('SELECT * FROM horarios WHERE instalacion_id = ? ORDER BY dia_semana, hora_inicio', [$instId]);
    }
    public static function delDia(int $instId, string $fecha): array
    {
        return Db::filas('SELECT * FROM horarios WHERE instalacion_id = ? AND dia_semana = ? ORDER BY hora_inicio', [$instId, dia_semana($fecha)]);
    }
    /** Devuelve error (texto) si el rango se cruza con otro del mismo día, o null si está bien. */
    public static function errorCruce(int $instId, int $dia, string $ini, string $fin): ?string
    {
        $n = Db::valor('SELECT COUNT(*) FROM horarios WHERE instalacion_id=? AND dia_semana=? AND hora_inicio < ? AND hora_fin > ?', [$instId, $dia, $fin, $ini]);
        return $n > 0 ? 'Ese rango se cruza con otro horario del mismo día.' : null;
    }
    public static function crear(int $instId, int $dia, string $ini, string $fin, float $tarifa): void
    {
        Db::ejecuta('INSERT INTO horarios (instalacion_id, dia_semana, hora_inicio, hora_fin, tarifa) VALUES (?,?,?,?,?)', [$instId, $dia, $ini, $fin, $tarifa]);
    }
    public static function eliminar(int $id): void { Db::ejecuta('DELETE FROM horarios WHERE id = ?', [$id]); }
}
