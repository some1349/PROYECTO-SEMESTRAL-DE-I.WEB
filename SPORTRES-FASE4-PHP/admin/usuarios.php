<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/plantilla.php';
$yo = Sesion::requerir(['ADMINISTRADOR']);

$errores = []; $v = ['nombre' => '', 'correo' => '', 'rol' => 'PERSONAL_OPERATIVO'];
if (es_post()) {
    csrf_validar();
    $accion = $_POST['accion'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    if ($accion === 'rol' || $accion === 'activo') {
        $objetivo = Usuario::porId($id);
        if (!$objetivo) { aviso('Usuario no encontrado.', true); }
        elseif ($id === $yo['id']) { aviso('No puedes cambiar tu propio rol ni desactivarte.', true); }
        elseif ($accion === 'rol' && isset(NOMBRES_ROL[$_POST['rol'] ?? ''])) { Usuario::cambiarRol($id, $_POST['rol']); aviso('Rol actualizado para ' . $objetivo['nombre'] . '.'); }
        elseif ($accion === 'activo') { Usuario::fijarActivo($id, !$objetivo['activo']); aviso('Cuenta de ' . $objetivo['nombre'] . ($objetivo['activo'] ? ' desactivada.' : ' activada.')); }
        ir('admin/usuarios.php');
    }
    $v = ['nombre' => trim($_POST['nombre'] ?? ''), 'correo' => trim($_POST['correo'] ?? ''), 'rol' => (string) ($_POST['rol'] ?? '')];
    $clave = (string) ($_POST['clave'] ?? '');
    if (mb_strlen($v['nombre']) < 3) $errores['nombre'] = 'Escribe el nombre completo (mínimo 3 letras).';
    if (!filter_var($v['correo'], FILTER_VALIDATE_EMAIL)) $errores['correo'] = 'El correo no es válido.';
    elseif (Usuario::porCorreo($v['correo'])) $errores['correo'] = 'Ese correo ya tiene una cuenta.';
    if (!isset(NOMBRES_ROL[$v['rol']])) $errores['rol'] = 'Elige un rol.';
    if ($e = Usuario::errorClave($clave)) $errores['clave'] = $e;
    if (!$errores) { Usuario::crear($v['nombre'], $v['correo'], null, $clave, $v['rol']); aviso('Cuenta creada para ' . $v['nombre'] . '.'); ir('admin/usuarios.php'); }
}
$lista = Usuario::listar();
cabecera('Usuarios y roles');
?>
<h1 id="titulo">Usuarios y roles</h1>
<div class="tabla-caja"><table>
  <caption class="solo-lector">Cuentas del sistema</caption>
  <thead><tr><th scope="col">Nombre</th><th scope="col">Correo</th><th scope="col">Rol</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
  <tbody>
  <?php foreach ($lista as $x): $yoMismo = (int) $x['id'] === $yo['id']; ?>
    <tr>
      <td data-label="Nombre"><?= e($x['nombre']) ?><?= $yoMismo ? ' (tú)' : '' ?></td><td data-label="Correo"><?= e($x['correo']) ?></td>
      <td data-label="Rol"><?= e(NOMBRES_ROL[$x['rol']]) ?></td>
      <td data-label="Estado"><span class="estado <?= $x['activo'] ? 'libre' : 'ocupada' ?>"><?= $x['activo'] ? 'Activa' : 'Desactivada' ?></span></td>
      <td data-label="Acciones">
        <?php if ($yoMismo): ?>—<?php else: ?>
        <form method="post" class="en-linea"><?= csrf_campo() ?><input type="hidden" name="accion" value="rol"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
          <label class="solo-lector" for="rol<?= (int) $x['id'] ?>">Rol de <?= e($x['nombre']) ?></label>
          <select id="rol<?= (int) $x['id'] ?>" name="rol" style="width:auto;min-height:40px"><?php foreach (NOMBRES_ROL as $k => $t): ?><option value="<?= $k ?>"<?= $k === $x['rol'] ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select>
          <button class="boton claro chico" type="submit">Cambiar rol<span class="solo-lector"> de <?= e($x['nombre']) ?></span></button></form>
        <form method="post" class="en-linea"><?= csrf_campo() ?><input type="hidden" name="accion" value="activo"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
          <button class="boton <?= $x['activo'] ? 'rojo' : 'claro' ?> chico" type="submit"><?= $x['activo'] ? 'Desactivar' : 'Activar' ?><span class="solo-lector"> a <?= e($x['nombre']) ?></span></button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>

<section class="pantalla-form" aria-labelledby="t-form">
  <form method="post" class="tarjeta angosta" novalidate>
    <h2 id="t-form">Crear cuenta de personal o administrador</h2>
    <?= csrf_campo() ?><input type="hidden" name="accion" value="crear">
    <label for="nombre">Nombre completo *</label>
    <input type="text" id="nombre" name="nombre" value="<?= e($v['nombre']) ?>" required<?= atrib_error($errores, 'nombre') ?>><?= campo_error($errores, 'nombre') ?>
    <label for="correo">Correo *</label>
    <input type="email" id="correo" name="correo" value="<?= e($v['correo']) ?>" required<?= atrib_error($errores, 'correo') ?>><?= campo_error($errores, 'correo') ?>
    <label for="rol">Rol *</label>
    <select id="rol" name="rol"<?= atrib_error($errores, 'rol') ?>><?php foreach (NOMBRES_ROL as $k => $t): ?><option value="<?= $k ?>"<?= $k === $v['rol'] ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select><?= campo_error($errores, 'rol') ?>
    <label for="clave">Contraseña inicial *</label>
    <input type="password" id="clave" name="clave" autocomplete="new-password" required<?= atrib_error($errores, 'clave') ?>>
    <p class="ayuda">Mínimo 8 caracteres, con letras y números.</p><?= campo_error($errores, 'clave') ?>
    <label class="opcion"><input type="checkbox" data-mostrar="#clave"> Mostrar contraseña</label>
    <button type="submit" class="boton">Crear cuenta</button>
  </form>
</section>
<?php pie();
