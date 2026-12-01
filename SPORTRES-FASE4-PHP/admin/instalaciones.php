<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/plantilla.php';
Sesion::requerir(['ADMINISTRADOR']);

$editando = isset($_GET['editar']) ? Instalacion::porId((int) $_GET['editar']) : null;
$v = ['nombre' => $editando['nombre'] ?? '', 'deporte' => $editando['deporte'] ?? 'Fútbol', 'descripcion' => $editando['descripcion'] ?? '', 'capacidad' => $editando['capacidad'] ?? '10', 'activa' => $editando['activa'] ?? 1];
$errores = [];
$deportes = ['Fútbol', 'Baloncesto', 'Pádel', 'Voleibol', 'Tenis'];

if (es_post()) {
    csrf_validar();
    $id = (int) ($_POST['id'] ?? 0);
    $v = ['nombre' => trim($_POST['nombre'] ?? ''), 'deporte' => (string) ($_POST['deporte'] ?? ''), 'descripcion' => trim($_POST['descripcion'] ?? ''), 'capacidad' => trim($_POST['capacidad'] ?? ''), 'activa' => isset($_POST['activa']) ? 1 : 0];
    if (mb_strlen($v['nombre']) < 3) $errores['nombre'] = 'El nombre debe tener al menos 3 caracteres.';
    if (!in_array($v['deporte'], $deportes, true)) $errores['deporte'] = 'Elige un deporte de la lista.';
    if (!ctype_digit($v['capacidad']) || (int) $v['capacidad'] < 1 || (int) $v['capacidad'] > 100) $errores['capacidad'] = 'La capacidad es un número entre 1 y 100.';
    if ($id && !$v['activa'] && ($n = Reserva::futurasDeInstalacion($id)) > 0) $errores['activa'] = "No se puede dar de baja: tiene $n reserva(s) futura(s). Resuélvelas primero.";
    if (!$errores) {
        if ($id) { Instalacion::actualizar($id, $v['nombre'], $v['deporte'], $v['descripcion'], (int) $v['capacidad'], (bool) $v['activa']); aviso('Instalación actualizada.'); }
        else { Instalacion::crear($v['nombre'], $v['deporte'], $v['descripcion'], (int) $v['capacidad']); aviso('Instalación creada. Agrega sus horarios y tarifas.'); }
        ir('admin/instalaciones.php');
    }
    $editando = $id ? Instalacion::porId($id) : null;
}
$lista = Instalacion::listar(false);
cabecera('Instalaciones');
?>
<h1 id="titulo">Instalaciones</h1>
<div class="tabla-caja"><table>
  <caption class="solo-lector">Lista de instalaciones</caption>
  <thead><tr><th scope="col">Nombre</th><th scope="col">Deporte</th><th scope="col">Capacidad</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
  <tbody>
  <?php foreach ($lista as $i): ?>
    <tr>
      <td data-label="Nombre"><?= e($i['nombre']) ?></td><td data-label="Deporte"><?= e($i['deporte']) ?></td><td data-label="Capacidad"><?= (int) $i['capacidad'] ?></td>
      <td data-label="Estado"><span class="estado <?= $i['activa'] ? 'libre' : 'ocupada' ?>"><?= $i['activa'] ? 'Activa' : 'Inactiva' ?></span></td>
      <td data-label="Acciones">
        <a class="boton claro chico enlace-boton" href="<?= e(url('admin/instalaciones.php?editar=' . $i['id'])) ?>">Editar<span class="solo-lector"> <?= e($i['nombre']) ?></span></a>
        <a class="boton claro chico enlace-boton" href="<?= e(url('admin/horarios.php?inst=' . $i['id'])) ?>">Horarios<span class="solo-lector"> de <?= e($i['nombre']) ?></span></a>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>

<section class="pantalla-form" aria-labelledby="t-form">
  <form method="post" class="tarjeta angosta" novalidate>
    <h2 id="t-form"><?= $editando ? 'Editar instalación' : 'Nueva instalación' ?></h2>
    <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) ($editando['id'] ?? 0) ?>">
    <label for="nombre">Nombre *</label>
    <input type="text" id="nombre" name="nombre" value="<?= e($v['nombre']) ?>" required<?= atrib_error($errores, 'nombre') ?>>
    <?= campo_error($errores, 'nombre') ?>
    <label for="deporte">Deporte *</label>
    <select id="deporte" name="deporte"<?= atrib_error($errores, 'deporte') ?>>
      <?php foreach ($deportes as $d): ?><option<?= $d === $v['deporte'] ? ' selected' : '' ?>><?= e($d) ?></option><?php endforeach; ?>
    </select>
    <?= campo_error($errores, 'deporte') ?>
    <label for="descripcion">Descripción</label>
    <input type="text" id="descripcion" name="descripcion" maxlength="300" value="<?= e($v['descripcion']) ?>">
    <label for="capacidad">Capacidad (jugadores) *</label>
    <input type="text" inputmode="numeric" id="capacidad" name="capacidad" value="<?= e($v['capacidad']) ?>" required<?= atrib_error($errores, 'capacidad') ?>>
    <?= campo_error($errores, 'capacidad') ?>
    <?php if ($editando): ?><label class="opcion"><input type="checkbox" name="activa" value="1"<?= $v['activa'] ? ' checked' : '' ?>> Instalación activa (visible para reservar)</label><?= campo_error($errores, 'activa') ?><?php endif; ?>
    <button type="submit" class="boton"><?= $editando ? 'Guardar cambios' : 'Crear instalación' ?></button>
    <?php if ($editando): ?><a class="boton claro enlace-boton" href="<?= e(url('admin/instalaciones.php')) ?>">Cancelar edición</a><?php endif; ?>
  </form>
</section>
<?php pie();
