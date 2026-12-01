<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/plantilla.php';
$u = Sesion::requerir(['ADMINISTRADOR']);

$todas = Instalacion::listar(false);
$errores = []; $v = ['inst' => (string) ($todas[0]['id'] ?? ''), 'fecha' => date('Y-m-d'), 'ini' => '08:00', 'fin' => '09:00', 'motivo' => ''];

if (es_post()) {
    csrf_validar();
    if (isset($_POST['borrar'])) { Bloqueo::eliminar((int) $_POST['borrar']); aviso('Bloqueo eliminado.'); ir('admin/bloqueos.php'); }
    $v = ['inst' => (string) ($_POST['inst'] ?? ''), 'fecha' => (string) ($_POST['fecha'] ?? ''), 'ini' => (string) ($_POST['ini'] ?? ''), 'fin' => (string) ($_POST['fin'] ?? ''), 'motivo' => trim($_POST['motivo'] ?? '')];
    if (!Instalacion::porId((int) $v['inst'])) $errores['inst'] = 'Elige una instalación.';
    if (!fecha_valida($v['fecha']) || $v['fecha'] < date('Y-m-d')) $errores['fecha'] = 'Elige una fecha de hoy en adelante.';
    if (!preg_match('/^\d{2}:00$/', $v['ini']) || !preg_match('/^\d{2}:00$/', $v['fin']) || $v['fin'] <= $v['ini']) $errores['fin'] = 'La hora de fin debe ser posterior a la de inicio.';
    if (mb_strlen($v['motivo']) < 3) $errores['motivo'] = 'Escribe el motivo del bloqueo (mínimo 3 letras).';
    if (!$errores) {
        $n = Bloqueo::reservasAfectadas((int) $v['inst'], $v['fecha'], $v['ini'] . ':00', $v['fin'] . ':00');
        Bloqueo::crear((int) $v['inst'], $v['fecha'], $v['ini'] . ':00', $v['fin'] . ':00', $v['motivo'], $u['id']);
        aviso('Bloqueo creado.' . ($n ? " Atención: hay $n reserva(s) activa(s) en ese rango; avisa a los clientes." : ''), $n > 0);
        ir('admin/bloqueos.php');
    }
}
$lista = Bloqueo::listar();
cabecera('Bloqueos');
?>
<h1 id="titulo">Bloqueos por mantenimiento</h1>
<p class="sub">Un bloqueo cierra una instalación en una fecha y horas concretas.</p>
<?php if (!$lista): ?><p class="aviso">No hay bloqueos programados.</p><?php else: ?>
<div class="tabla-caja"><table>
  <caption class="solo-lector">Bloqueos programados</caption>
  <thead><tr><th scope="col">Fecha</th><th scope="col">Desde</th><th scope="col">Hasta</th><th scope="col">Instalación</th><th scope="col">Motivo</th><th scope="col">Acción</th></tr></thead>
  <tbody>
  <?php foreach ($lista as $b): ?>
    <tr><td data-label="Fecha"><?= e((new DateTime($b['fecha']))->format('d/m/Y')) ?></td><td data-label="Desde"><?= e(hora_corta($b['hora_inicio'])) ?></td><td data-label="Hasta"><?= e(hora_corta($b['hora_fin'])) ?></td><td data-label="Instalación"><?= e($b['instalacion']) ?></td><td data-label="Motivo"><?= e($b['motivo']) ?></td>
      <td data-label="Acción"><form method="post" class="en-linea"><?= csrf_campo() ?><input type="hidden" name="borrar" value="<?= (int) $b['id'] ?>"><button class="boton rojo chico" type="submit">Eliminar<span class="solo-lector"> bloqueo de <?= e($b['instalacion']) ?> del <?= e((new DateTime($b['fecha']))->format('d/m/Y')) ?></span></button></form></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
<section class="pantalla-form" aria-labelledby="t-form">
  <form method="post" class="tarjeta angosta" novalidate>
    <h2 id="t-form">Nuevo bloqueo</h2>
    <?= csrf_campo() ?>
    <label for="inst">Instalación</label>
    <select id="inst" name="inst"<?= atrib_error($errores, 'inst') ?>><?php foreach ($todas as $i): ?><option value="<?= (int) $i['id'] ?>"<?= (string) $i['id'] === $v['inst'] ? ' selected' : '' ?>><?= e($i['nombre']) ?></option><?php endforeach; ?></select>
    <?= campo_error($errores, 'inst') ?>
    <label for="fecha">Fecha</label>
    <input type="date" id="fecha" name="fecha" value="<?= e($v['fecha']) ?>" min="<?= e(fecha_min()) ?>"<?= atrib_error($errores, 'fecha') ?>>
    <?= campo_error($errores, 'fecha') ?>
    <div class="fila">
      <div><label for="ini">Desde</label><select id="ini" name="ini"><?= opciones_hora(5, 23, $v['ini']) ?></select></div>
      <div><label for="fin">Hasta</label><select id="fin" name="fin"<?= atrib_error($errores, 'fin') ?>><?= opciones_hora(6, 24, $v['fin']) ?></select></div>
    </div>
    <?= campo_error($errores, 'fin') ?>
    <label for="motivo">Motivo</label>
    <input type="text" id="motivo" name="motivo" maxlength="200" value="<?= e($v['motivo']) ?>" required<?= atrib_error($errores, 'motivo') ?>>
    <?= campo_error($errores, 'motivo') ?>
    <button type="submit" class="boton">Crear bloqueo</button>
  </form>
</section>
<?php pie();
