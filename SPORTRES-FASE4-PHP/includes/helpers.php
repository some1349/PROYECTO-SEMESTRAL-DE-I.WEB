<?php
// Funciones de apoyo: escapar texto, CSRF, mensajes, fechas.

function e($t): string { return htmlspecialchars((string) $t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function url(string $ruta = ''): string { return BASE . '/' . ltrim($ruta, '/'); }

function ir(string $ruta): never { header('Location: ' . url($ruta)); exit; }

/* ---- CSRF: cada formulario POST lleva un código secreto de la sesión ---- */
function csrf_campo(): string
{
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}
function csrf_validar(): void
{
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
    if (!$ok) { http_response_code(400); exit('Solicitud no válida (token CSRF). Vuelve atrás y recarga la página.'); }
}
function es_post(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }

/* ---- Mensajes que sobreviven a una redirección ---- */
function aviso(string $texto, bool $error = false): void { $_SESSION['aviso'] = [$texto, $error]; }

/* ---- Fechas ---- */
function fecha_valida(?string $f): bool
{
    if (!$f) return false;
    $d = DateTime::createFromFormat('Y-m-d', $f);
    return $d && $d->format('Y-m-d') === $f;
}
function fecha_larga(string $f): string
{
    $dias = ['domingo','lunes','martes','miércoles','jueves','viernes','sábado'];
    $d = new DateTime($f);
    return $dias[(int) $d->format('w')] . ' ' . $d->format('d/m/Y');
}
function hora_corta(string $h): string { return substr($h, 0, 5); }
function dinero($n): string { return 'B/. ' . number_format((float) $n, 2); }
function dia_semana(string $fecha): int { return (int) (new DateTime($fecha))->format('N'); }

const NOMBRES_DIA = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
const NOMBRES_ROL = ['CLIENTE' => 'Cliente', 'PERSONAL_OPERATIVO' => 'Personal operativo', 'ADMINISTRADOR' => 'Administrador'];
const NOMBRES_ESTADO = ['ACTIVA' => 'Confirmada', 'CANCELADA' => 'Cancelada', 'ASISTIDA' => 'Asistida'];
const CLASE_ESTADO = ['ACTIVA' => 'confirmada', 'CANCELADA' => 'cancelada', 'ASISTIDA' => 'asistida'];

function etiqueta_estado(string $estado): string
{
    return '<span class="estado ' . CLASE_ESTADO[$estado] . '">' . e(NOMBRES_ESTADO[$estado]) . '</span>';
}

/** Mensaje de error junto al campo (para lectores de pantalla: aria-describedby). */
function campo_error(array $errores, string $campo): string
{
    return '<p class="error" id="error-' . e($campo) . '">' . e($errores[$campo] ?? '') . '</p>';
}
function atrib_error(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? ' class="invalido" aria-invalid="true" aria-describedby="error-' . e($campo) . '"' : ' aria-describedby="error-' . e($campo) . '"';
}

/** Fecha pedida por la URL (?fecha=...). Si no es válida o está fuera de rango, usa hoy. */
function fecha_param(string $clave = 'fecha', bool $permitirPasado = false): string
{
    global $CONFIG;
    $f = $_GET[$clave] ?? $_POST[$clave] ?? '';
    $hoy = date('Y-m-d');
    $max = date('Y-m-d', strtotime('+' . (int) $CONFIG['dias_adelanto'] . ' days'));
    if (!fecha_valida($f) || $f > $max || (!$permitirPasado && $f < $hoy)) { return $hoy; }
    return $f;
}
function fecha_min(): string { return date('Y-m-d'); }
function fecha_max(): string { global $CONFIG; return date('Y-m-d', strtotime('+' . (int) $CONFIG['dias_adelanto'] . ' days')); }

/** Pasos de la reserva (indicador 1-2-3). */
function pasos(int $actual): string
{
    $t = ['Elegir instalación', 'Elegir horario', 'Confirmar'];
    $h = '<ol class="pasos" aria-label="Pasos de la reserva">';
    foreach ($t as $i => $n) {
        $h .= '<li' . ($i + 1 === $actual ? ' aria-current="step"' : '') . '><span class="n">' . ($i + 1) . '</span> ' . e($n) . '</li>';
    }
    return $h . '</ol>';
}

/** <option> de horas enteras (para formularios de horarios y bloqueos). */
function opciones_hora(int $desde, int $hasta, $sel = null): string
{
    $h = '';
    for ($x = $desde; $x <= $hasta; $x++) {
        $v = sprintf('%02d:00', $x);
        $h .= '<option value="' . $v . '"' . ($sel === $v ? ' selected' : '') . '>' . $v . '</option>';
    }
    return $h;
}

/** Teléfono de Panamá: 7 u 8 dígitos (con o sin +507; se permiten espacios y guiones). */
function telefono_valido(string $t): bool
{
    if (!preg_match('/^\+?[0-9 \-]+$/', $t)) return false;
    $d = preg_replace('/\D/', '', $t);
    if (strlen($d) >= 10 && str_starts_with($d, '507')) $d = substr($d, 3);
    return strlen($d) === 7 || strlen($d) === 8;
}
const MSG_TELEFONO = 'El teléfono debe tener 8 dígitos (celular) o 7 (fijo). Ejemplo: 6000-1111';
