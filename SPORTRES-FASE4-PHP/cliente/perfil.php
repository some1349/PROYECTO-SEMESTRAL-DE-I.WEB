<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/plantilla.php';
$u = Sesion::requerir(['CLIENTE', 'PERSONAL_OPERATIVO', 'ADMINISTRADOR']);
$fila = Usuario::porId($u['id']);
$errores = []; $nombre = $fila['nombre']; $tel = (string) $fila['telefono'];

if (es_post()) {
    csrf_validar();
    $nombre = trim($_POST['nombre'] ?? ''); $tel = trim($_POST['telefono'] ?? '');
    $actual = (string) ($_POST['clave_actual'] ?? ''); $nueva = (string) ($_POST['clave_nueva'] ?? '');
    if (mb_strlen($nombre) < 3) $errores['nombre'] = 'Escribe tu nombre completo (mínimo 3 letras).';
    if ($tel !== '' && !telefono_valido($tel)) $errores['telefono'] = MSG_TELEFONO;
    if ($nueva !== '') {
        if (!password_verify($actual, $fila['clave_hash'])) $errores['clave_actual'] = 'La contraseña actual no es correcta.';
        if ($e = Usuario::errorClave($nueva)) $errores['clave_nueva'] = $e;
    }
    if (!$errores) {
        Usuario::actualizarPerfil($u['id'], $nombre, $tel);
        if ($nueva !== '') Usuario::cambiarClave($u['id'], $nueva);
        $_SESSION['usuario']['nombre'] = $nombre;
        aviso('Perfil actualizado.');
        ir('cliente/perfil.php');
    }
}
cabecera('Mi perfil');
?>
<section class="pantalla-form" aria-labelledby="titulo">
  <h1 id="titulo">Mi perfil</h1>
  <form method="post" class="tarjeta angosta" novalidate>
    <?= csrf_campo() ?>
    <label for="nombre">Nombre completo</label>
    <input type="text" id="nombre" name="nombre" value="<?= e($nombre) ?>" autocomplete="name" required<?= atrib_error($errores, 'nombre') ?>>
    <?= campo_error($errores, 'nombre') ?>
    <label for="correo">Correo (no se puede cambiar)</label>
    <input type="email" id="correo" value="<?= e($fila['correo']) ?>" readonly>
    <label for="telefono">Teléfono</label>
    <input type="tel" id="telefono" name="telefono" value="<?= e($tel) ?>" autocomplete="tel"<?= atrib_error($errores, 'telefono') ?>>
    <?= campo_error($errores, 'telefono') ?>
    <h2 style="margin-top:1rem">Cambiar contraseña (opcional)</h2>
    <label for="clave_actual">Contraseña actual</label>
    <input type="password" id="clave_actual" name="clave_actual" autocomplete="current-password"<?= atrib_error($errores, 'clave_actual') ?>>
    <?= campo_error($errores, 'clave_actual') ?>
    <label for="clave_nueva">Contraseña nueva</label>
    <input type="password" id="clave_nueva" name="clave_nueva" autocomplete="new-password"<?= atrib_error($errores, 'clave_nueva') ?>>
    <?= campo_error($errores, 'clave_nueva') ?>
    <label class="opcion"><input type="checkbox" data-mostrar="#clave_actual, #clave_nueva"> Mostrar contraseñas</label>
    <button type="submit" class="boton">Guardar</button>
  </form>
</section>
<?php pie();
