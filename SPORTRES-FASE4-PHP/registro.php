<?php
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/plantilla.php';

if ($u = Sesion::usuario()) { ir(Sesion::inicio($u['rol'])); }

$errores = []; $v = ['nombre' => '', 'correo' => '', 'telefono' => ''];
if (es_post()) {
    csrf_validar();
    foreach ($v as $k => $_) { $v[$k] = trim($_POST[$k] ?? ''); }
    $clave = (string) ($_POST['clave'] ?? ''); $clave2 = (string) ($_POST['clave2'] ?? '');
    if (mb_strlen($v['nombre']) < 3) $errores['nombre'] = 'Escribe tu nombre completo (mínimo 3 letras).';
    if (!filter_var($v['correo'], FILTER_VALIDATE_EMAIL)) $errores['correo'] = 'El correo no es válido. Ejemplo: nombre@correo.com';
    elseif (Usuario::porCorreo($v['correo'])) $errores['correo'] = 'Ese correo ya tiene una cuenta. Inicia sesión.';
    if ($v['telefono'] !== '' && !telefono_valido($v['telefono'])) $errores['telefono'] = MSG_TELEFONO;
    if ($e = Usuario::errorClave($clave)) $errores['clave'] = $e;
    if ($clave2 !== $clave) $errores['clave2'] = 'Las contraseñas no coinciden.';
    if (!$errores) {
        $id = Usuario::crear($v['nombre'], $v['correo'], $v['telefono'], $clave, 'CLIENTE');
        Sesion::iniciar(Usuario::porId($id));
        aviso('¡Cuenta creada! Ya puedes reservar.');
        ir('cliente/buscar.php');
    }
}
cabecera('Crear cuenta');
?>
<section class="pantalla-form" aria-labelledby="titulo">
  <h1 id="titulo">Crear cuenta</h1>
  <p class="sub">Los campos con * son obligatorios.</p>
  <form method="post" class="tarjeta angosta" novalidate>
    <?= csrf_campo() ?>
    <label for="nombre">Nombre completo *</label>
    <input type="text" id="nombre" name="nombre" value="<?= e($v['nombre']) ?>" autocomplete="name" required<?= atrib_error($errores, 'nombre') ?>>
    <?= campo_error($errores, 'nombre') ?>

    <label for="correo">Correo electrónico *</label>
    <input type="email" id="correo" name="correo" value="<?= e($v['correo']) ?>" autocomplete="email" required<?= atrib_error($errores, 'correo') ?>>
    <?= campo_error($errores, 'correo') ?>

    <label for="telefono">Teléfono</label>
    <input type="tel" id="telefono" name="telefono" value="<?= e($v['telefono']) ?>" autocomplete="tel"<?= atrib_error($errores, 'telefono') ?>>
    <?= campo_error($errores, 'telefono') ?>

    <label for="clave">Contraseña *</label>
    <input type="password" id="clave" name="clave" autocomplete="new-password" required<?= atrib_error($errores, 'clave') ?>>
    <p class="ayuda">Mínimo 8 caracteres, con letras y números.</p>
    <?= campo_error($errores, 'clave') ?>

    <label for="clave2">Repite la contraseña *</label>
    <input type="password" id="clave2" name="clave2" autocomplete="new-password" required<?= atrib_error($errores, 'clave2') ?>>
    <?= campo_error($errores, 'clave2') ?>
    <label class="opcion"><input type="checkbox" data-mostrar="#clave, #clave2"> Mostrar contraseñas</label>

    <button type="submit" class="boton">Crear cuenta</button>
    <a class="boton claro enlace-boton" href="<?= e(url('login.php')) ?>">Ya tengo cuenta</a>
  </form>
</section>
<?php pie();
