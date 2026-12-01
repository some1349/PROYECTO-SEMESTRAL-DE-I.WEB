<?php
declare(strict_types=1);
// Se incluye al inicio de cada página: configuración, sesión y clases.
$CONFIG = require __DIR__ . '/config.php';
date_default_timezone_set($CONFIG['zona']);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// En producción no se muestran detalles técnicos al público (pon 'debug' => true solo para depurar)
if (empty($CONFIG['debug'])) {
    ini_set('display_errors', '0');
    set_exception_handler(function (Throwable $ex) {
        error_log('[SportRes] ' . $ex->getMessage() . ' en ' . $ex->getFile() . ':' . $ex->getLine());
        http_response_code(500);
        echo '<!DOCTYPE html><html lang="es"><meta charset="utf-8"><title>Error · SportRes</title><body style="font-family:sans-serif;max-width:40rem;margin:3rem auto;padding:0 1rem"><h1>Algo salió mal</h1><p>No pudimos completar la operación. Intenta de nuevo en unos minutos.</p></body></html>';
    });
}

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();

// BASE = carpeta web del proyecto (sirve en la raíz o en una subcarpeta del hosting)
$profundidad = substr_count(str_replace('\\', '/', substr(realpath($_SERVER['SCRIPT_FILENAME']), strlen(realpath(__DIR__ . '/..')) + 1)), '/');
$dir = dirname($_SERVER['SCRIPT_NAME']);
for ($i = 0; $i < $profundidad; $i++) { $dir = dirname($dir); }
define('BASE', rtrim(str_replace('\\', '/', $dir), '/'));

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
foreach (['Usuario', 'Instalacion', 'Horario', 'Bloqueo', 'Reserva', 'Sesion'] as $c) {
    require __DIR__ . '/clases/' . $c . '.php';
}
