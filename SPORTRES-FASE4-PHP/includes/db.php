<?php
// Conexión a MySQL con mysqli y consultas preparadas (evitan inyección SQL).
final class Db
{
    private static ?mysqli $con = null;

    public static function con(): mysqli
    {
        if (self::$con === null) {
            global $CONFIG;
            self::$con = new mysqli($CONFIG['db_host'], $CONFIG['db_user'], $CONFIG['db_pass'], $CONFIG['db_name']);
            self::$con->set_charset('utf8mb4');
            self::$con->query("SET time_zone = '" . date('P') . "'");
        }
        return self::$con;
    }

    /** Ejecuta una consulta preparada y devuelve el statement ya ejecutado. */
    private static function ejecutar(string $sql, array $params): mysqli_stmt
    {
        $st = self::con()->prepare($sql);
        if ($params) {
            $tipos = '';
            foreach ($params as $p) {
                $tipos .= is_int($p) ? 'i' : (is_float($p) ? 'd' : 's');
            }
            $st->bind_param($tipos, ...$params);
        }
        $st->execute();
        return $st;
    }

    /** SELECT: devuelve todas las filas. */
    public static function filas(string $sql, array $params = []): array
    {
        $st = self::ejecutar($sql, $params);
        $filas = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
        return $filas;
    }

    /** SELECT: devuelve una fila o null. */
    public static function fila(string $sql, array $params = []): ?array
    {
        return self::filas($sql, $params)[0] ?? null;
    }

    /** SELECT: devuelve un solo valor. */
    public static function valor(string $sql, array $params = [])
    {
        $f = self::fila($sql, $params);
        return $f ? array_values($f)[0] : null;
    }

    /** INSERT/UPDATE/DELETE: devuelve filas afectadas. */
    public static function ejecuta(string $sql, array $params = []): int
    {
        $st = self::ejecutar($sql, $params);
        $n = $st->affected_rows;
        $st->close();
        return $n;
    }

    public static function ultimoId(): int { return (int) self::con()->insert_id; }
    public static function inicio(): void { self::con()->begin_transaction(); }
    public static function confirma(): void { self::con()->commit(); }
    public static function deshace(): void { self::con()->rollback(); }
}
