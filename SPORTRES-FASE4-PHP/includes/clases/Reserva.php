<?php
// Clase Reserva (Fase 1): uso reservado de una instalación en una fecha y hora.
// Reúne las reglas del negocio: disponibilidad, reservar, cancelar, modificar, check-in, reportes.
final class Reserva
{
    /* ---------- CU-02: disponibilidad ---------- */

    /**
     * Horas de una instalación en una fecha, cada una con su estado:
     * libre | ocupada | bloqueada | pasada. $presencial permite la hora en curso (cliente que llega al local).
     */
    public static function slots(int $instId, string $fecha, bool $presencial = false): array
    {
        $ocupadas = [];
        foreach (Db::filas("SELECT hora_inicio FROM reservas WHERE instalacion_id=? AND fecha=? AND estado <> 'CANCELADA'", [$instId, $fecha]) as $r) {
            $ocupadas[hora_corta($r['hora_inicio'])] = true;
        }
        $bloqueos = Db::filas('SELECT hora_inicio, hora_fin, motivo FROM bloqueos WHERE instalacion_id=? AND fecha=?', [$instId, $fecha]);
        $ahora = new DateTime();
        $slots = [];
        foreach (Horario::delDia($instId, $fecha) as $h) {
            for ($x = (int) substr($h['hora_inicio'], 0, 2); $x < (int) substr($h['hora_fin'], 0, 2); $x++) {
                $hh = sprintf('%02d:00', $x);
                $inicio = new DateTime("$fecha $hh:00");
                $limite = $presencial ? (clone $inicio)->modify('+1 hour') : $inicio;
                $estado = 'libre';
                if ($limite <= $ahora) {
                    $estado = 'pasada';
                } else {
                    foreach ($bloqueos as $b) {
                        if ($x >= (int) substr($b['hora_inicio'], 0, 2) && $x < (int) substr($b['hora_fin'], 0, 2)) { $estado = 'bloqueada'; break; }
                    }
                    if ($estado === 'libre' && isset($ocupadas[$hh])) { $estado = 'ocupada'; }
                }
                $slots[] = ['hora' => $hh, 'tarifa' => (float) $h['tarifa'], 'estado' => $estado];
            }
        }
        return $slots;
    }

    public static function slot(int $instId, string $fecha, string $hora, bool $presencial = false): ?array
    {
        foreach (self::slots($instId, $fecha, $presencial) as $s) { if ($s['hora'] === $hora) return $s; }
        return null;
    }

    public static function contarLibres(int $instId, string $fecha): int
    {
        return count(array_filter(self::slots($instId, $fecha), fn($s) => $s['estado'] === 'libre'));
    }

    /* ---------- CU-03 y CU-09: reservar ---------- */

    /** Devuelve [true, codigo] o [false, mensaje]. */
    public static function crear(int $instId, string $fecha, string $hora, ?int $usuarioId, ?string $nombre, ?string $tel, string $origen, ?int $personalId): array
    {
        $inst = Instalacion::porId($instId);
        if (!$inst || !(int) $inst['activa']) return [false, 'La instalación no está disponible.'];
        $s = self::slot($instId, $fecha, $hora, $origen === 'PRESENCIAL');
        if (!$s) return [false, 'Ese horario no existe para la instalación.'];
        if ($s['estado'] !== 'libre') return [false, self::textoNoDisponible($s['estado'])];

        try {
            Db::inicio();
            Db::ejecuta('INSERT INTO reservas (usuario_id, nombre_cliente, telefono_cliente, instalacion_id, fecha, hora_inicio, monto, origen, registrada_por) VALUES (?,?,?,?,?,?,?,?,?)',
                [$usuarioId, $nombre, $tel, $instId, $fecha, $hora . ':00', $s['tarifa'], $origen, $personalId]);
            $id = Db::ultimoId();
            $codigo = 'SR-' . (100000 + $id);
            Db::ejecuta('UPDATE reservas SET codigo = ? WHERE id = ?', [$codigo, $id]);
            Db::confirma();
            return [true, $codigo];
        } catch (mysqli_sql_exception $ex) {
            Db::deshace();
            // 1062 = llave única repetida: otra persona reservó ese horario un instante antes
            if ($ex->getCode() === 1062) return [false, 'Alguien acaba de reservar ese horario. Elige otro.'];
            throw $ex;
        }
    }

    private static function textoNoDisponible(string $estado): string
    {
        return ['ocupada' => 'Ese horario ya está reservado.', 'bloqueada' => 'Ese horario está bloqueado por mantenimiento.', 'pasada' => 'Ese horario ya pasó.'][$estado] ?? 'Horario no disponible.';
    }

    /* ---------- CU-04: cancelar o modificar ---------- */

    public static function porId(int $id): ?array
    {
        return Db::fila('SELECT r.*, i.nombre AS instalacion, i.deporte FROM reservas r JOIN instalaciones i ON i.id = r.instalacion_id WHERE r.id = ?', [$id]);
    }

    /** Política de tiempo: solo reservas activas y hasta N horas antes del inicio. */
    public static function puedeCambiar(array $r): bool
    {
        global $CONFIG;
        if ($r['estado'] !== 'ACTIVA') return false;
        $limite = (new DateTime($r['fecha'] . ' ' . $r['hora_inicio']))->modify('-' . (int) $CONFIG['horas_limite'] . ' hours');
        return new DateTime() <= $limite;
    }

    public static function cancelar(int $id, int $usuarioId): array
    {
        $r = self::porId($id);
        if (!$r || (int) $r['usuario_id'] !== $usuarioId) return [false, 'No encontramos esa reserva.'];
        if (!self::puedeCambiar($r)) return [false, 'Ya no se puede cancelar: pasó el plazo o la reserva no está activa.'];
        Db::ejecuta("UPDATE reservas SET estado='CANCELADA', slot_activo=NULL WHERE id=? AND estado='ACTIVA'", [$id]);
        return [true, 'Reserva ' . $r['codigo'] . ' cancelada.'];
    }

    public static function modificar(int $id, int $usuarioId, string $fecha, string $hora): array
    {
        $r = self::porId($id);
        if (!$r || (int) $r['usuario_id'] !== $usuarioId) return [false, 'No encontramos esa reserva.'];
        if (!self::puedeCambiar($r)) return [false, 'Ya no se puede modificar: pasó el plazo o la reserva no está activa.'];
        if ($fecha === $r['fecha'] && $hora . ':00' === $r['hora_inicio']) return [false, 'Elige una fecha u hora distinta a la actual.'];
        $s = self::slot((int) $r['instalacion_id'], $fecha, $hora);
        if (!$s) return [false, 'Ese horario no existe para la instalación.'];
        if ($s['estado'] !== 'libre') return [false, self::textoNoDisponible($s['estado'])];
        try {
            Db::ejecuta('UPDATE reservas SET fecha=?, hora_inicio=?, monto=? WHERE id=?', [$fecha, $hora . ':00', $s['tarifa'], $id]);
            return [true, 'Reserva ' . $r['codigo'] . ' modificada.'];
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() === 1062) return [false, 'Alguien acaba de reservar ese horario. Elige otro.'];
            throw $ex;
        }
    }

    /* ---------- CU-08: check-in ---------- */

    public static function checkin(int $id): array
    {
        $r = self::porId($id);
        if (!$r) return [false, 'No encontramos esa reserva.'];
        if ($r['fecha'] !== date('Y-m-d')) return [false, 'Solo se registra la llegada de reservas de hoy.'];
        if ($r['estado'] !== 'ACTIVA') return [false, 'La reserva no está activa.'];
        if ((new DateTime($r['fecha'] . ' ' . $r['hora_inicio']))->modify('+1 hour') <= new DateTime()) return [false, 'Esa reserva ya pasó su horario.'];
        Db::ejecuta("UPDATE reservas SET estado='ASISTIDA' WHERE id=? AND estado='ACTIVA'", [$id]);
        return [true, 'Llegada registrada: ' . $r['codigo'] . '.'];
    }

    /* ---------- Listados ---------- */

    public static function delUsuario(int $usuarioId): array
    {
        return Db::filas('SELECT r.*, i.nombre AS instalacion FROM reservas r JOIN instalaciones i ON i.id = r.instalacion_id WHERE r.usuario_id = ? ORDER BY r.fecha DESC, r.hora_inicio DESC', [$usuarioId]);
    }

    public static function delDia(string $fecha): array
    {
        return Db::filas('SELECT r.*, i.nombre AS instalacion, COALESCE(u.nombre, r.nombre_cliente) AS cliente, COALESCE(u.telefono, r.telefono_cliente) AS tel
                          FROM reservas r JOIN instalaciones i ON i.id = r.instalacion_id LEFT JOIN usuarios u ON u.id = r.usuario_id
                          WHERE r.fecha = ? ORDER BY r.hora_inicio, i.nombre', [$fecha]);
    }

    /* ---------- CU-06: reportes ---------- */

    /** Por instalación: reservas (no canceladas), asistidas, canceladas e ingresos (solo asistidas). */
    public static function reporte(string $desde, string $hasta, ?int $instId, ?string $deporte): array
    {
        $sql = "SELECT i.id, i.nombre, i.deporte,
                  SUM(r.estado <> 'CANCELADA') AS reservas,
                  SUM(r.estado = 'ASISTIDA') AS asistidas,
                  SUM(r.estado = 'CANCELADA') AS canceladas,
                  COALESCE(SUM(CASE WHEN r.estado = 'ASISTIDA' THEN r.monto END), 0) AS ingresos
                FROM instalaciones i JOIN reservas r ON r.instalacion_id = i.id
                WHERE r.fecha BETWEEN ? AND ?";
        $p = [$desde, $hasta];
        if ($instId) { $sql .= ' AND i.id = ?'; $p[] = $instId; }
        if ($deporte) { $sql .= ' AND i.deporte = ?'; $p[] = $deporte; }
        return Db::filas($sql . ' GROUP BY i.id, i.nombre, i.deporte ORDER BY ingresos DESC, i.nombre', $p);
    }

    /** Reservas activas futuras de una instalación (para impedir darla de baja). */
    public static function futurasDeInstalacion(int $instId): int
    {
        return (int) Db::valor("SELECT COUNT(*) FROM reservas WHERE instalacion_id=? AND estado='ACTIVA' AND TIMESTAMP(fecha, hora_inicio) > NOW()", [$instId]);
    }

    public static function resumen(): array
    {
        return [
            'hoy'       => (int) Db::valor("SELECT COUNT(*) FROM reservas WHERE fecha = CURDATE() AND estado <> 'CANCELADA'"),
            'ingresos'  => (float) Db::valor("SELECT COALESCE(SUM(monto),0) FROM reservas WHERE estado='ASISTIDA' AND fecha >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"),
            'instalac'  => (int) Db::valor('SELECT COUNT(*) FROM instalaciones WHERE activa = 1'),
            'usuarios'  => (int) Db::valor('SELECT COUNT(*) FROM usuarios WHERE activo = 1'),
        ];
    }
}
