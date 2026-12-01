<?php
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/plantilla.php';

if ($u = Sesion::usuario()) { ir(Sesion::inicio($u['rol'])); }

$errores = [];
// Cookie propia "sr_correo": recuerda el correo 30 días si la persona lo pidió (Unidad 5: Sesiones y Cookies)
$correo = '';
$recordar = false;
if (isset($_COOKIE['sr_correo']) && filter_var($_COOKIE['sr_correo'], FILTER_VALIDATE_EMAIL)) {
    $correo = $_COOKIE['sr_correo'];
    $recordar = true;
}
if (es_post()) {
    csrf_validar();
    $correo = trim($_POST['correo'] ?? ''); $clave = (string) ($_POST['clave'] ?? '');
    $recordar = isset($_POST['recordar']);
    if ($correo === '') $errores['correo'] = 'Escribe tu correo electrónico.';
    elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) $errores['correo'] = 'El correo no es válido. Ejemplo: nombre@correo.com';
    if ($clave === '') $errores['clave'] = 'Escribe tu contraseña.';

    // Límite simple de intentos fallidos por sesión
    $_SESSION['intentos'] = $_SESSION['intentos'] ?? 0;
    $bloqueado = $_SESSION['intentos'] >= 5 && time() < ($_SESSION['espera'] ?? 0);
    if ($bloqueado) { $errores['clave'] = 'Demasiados intentos. Espera un minuto e inténtalo de nuevo.'; }

    if (!$errores) {
        $u = Usuario::autenticar($correo, $clave);
        if ($u) {
            $_SESSION['intentos'] = 0;
            // crear la cookie (30 días) o eliminarla (fecha pasada) según la casilla
            $opc = ['path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])];
            if ($recordar) { setcookie('sr_correo', $u['correo'], ['expires' => time() + (86400 * 30)] + $opc); }
            else { setcookie('sr_correo', '', ['expires' => time() - 3600] + $opc); }
            Sesion::iniciar($u);
            ir(Sesion::inicio($u['rol']));
        }
        $_SESSION['intentos']++;
        if ($_SESSION['intentos'] >= 5) { $_SESSION['espera'] = time() + 60; $_SESSION['intentos'] = 5; }
        $errores['clave'] = 'Correo o contraseña incorrectos.';
    }
}
cabecera('Iniciar sesión');
?>
<section class="pantalla-form" aria-labelledby="titulo">
  <div class="banner">
    <h1 id="titulo">Iniciar sesión</h1>
    <p>Reserva canchas de fútbol, baloncesto y pádel en tres pasos.</p>
  </div>
  <form method="post" class="tarjeta angosta" novalidate>
    <?= csrf_campo() ?>
    <label for="correo">Correo electrónico</label>
    <input type="email" id="correo" name="correo" value="<?= e($correo) ?>" autocomplete="email" placeholder="correo@ejemplo.com" required<?= atrib_error($errores, 'correo') ?>>
    <?= campo_error($errores, 'correo') ?>

    <label for="clave">Contraseña</label>
    <input type="password" id="clave" name="clave" autocomplete="current-password" required<?= atrib_error($errores, 'clave') ?>>
    <?= campo_error($errores, 'clave') ?>
    <label class="opcion"><input type="checkbox" data-mostrar="#clave"> Mostrar contraseña</label>
    <label class="opcion"><input type="checkbox" name="recordar" value="1"<?= $recordar ? ' checked' : '' ?>> Recordar mi correo en este navegador (30 días)</label>

    <button type="submit" class="boton">Iniciar sesión</button>
    <p>¿No tienes cuenta? <a href="<?= e(url('registro.php')) ?>">Regístrate</a></p>
  </form>
</section>
<?php pie();
