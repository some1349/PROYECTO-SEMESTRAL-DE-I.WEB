<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/plantilla.php';
Sesion::requerir(['ADMINISTRADOR']);

$todas = Instalacion::listar(false);
$instId = (int) ($_GET['inst'] ?? $_POST['inst'] ?? ($todas[0]['id'] ?? 0));
$inst = Instalacion::porId($instId);
$errores = []; $v = ['dia' => '1', 'ini' => '08:00', 'fin' => '12:00', 'tarifa' => ''];

if ($inst && es_post()) {
    csrf_validar();
    if (isset($_POST['borrar'])) {
        Horario::eliminar((int) $_POST['borrar']); aviso('Horario eliminado.'); ir('admin/horarios.php?inst=' . $instId);
    }
    $v = ['dia' => (string) ($_POST['dia'] ?? ''), 'ini' => (string) ($_POST['ini'] ?? ''), 'fin' => (string) ($_POST['fin'] ?? ''), 'tarifa' => trim(str_replace(',', '.', $_POST['tarifa'] ?? ''))];
    if (!ctype_digit($v['dia']) || $v['dia'] < 1 || $v['dia'] > 7) $errores['dia'] = 'Elige un día.';
    if (!preg_match('/^\d{2}:00$/', $v['ini']) || !preg_match('/^\d{2}:00$/', $v['fin'])) $errores['fin'] = 'Elige horas válidas.';
    elseif ($v['fin'] <= $v['ini']) $errores['fin'] = 'La hora de fin debe ser posterior a la de inicio.';
    if (!is_numeric($v['tarifa']) || (float) $v['tarifa'] <= 0 || (float) $v['tarifa'] > 999) $errores['tarifa'] = 'La tarifa debe ser un número mayor que 0. Ejemplo: 25.00';
    if (!$errores && ($c = Horario::errorCruce($instId, (int) $v['dia'], $v['ini'] . ':00', $v['fin'] . ':00'))) $errores['fin'] = $c;
    if (!$errores) {
        Horario::crear($instId, (int) $v['dia'], $v['ini'] . ':00', $v['fin'] . ':00', (float) $v['tarifa']);
        aviso('Horario agregado.'); ir('admin/horarios.php?inst=' . $instId);
    }
}
$horarios = $inst ? Horario::deInstalacion($instId) : [];
cabecera('Horarios y tarifas');
?>
<h1 id="titulo">Horarios y tarifas</h1>
<form method="get" class="tarjeta">
  <label for="inst">Instalación</label>
  <select id="inst" name="inst"><?php foreach ($todas as $i): ?><option value="<?= (int) $i['id'] ?>"<?= (int) $i['id'] === $instId ? ' selected' : '' ?>><?= e($i['nombre']) ?></option><?php endforeach; ?></select>
  <button type="submit" class="boton claro">Ver horarios</button>
</form>
<?php if ($inst): ?>
<div class="tabla-caja"><table>
  <caption class="solo-lector">Horarios de <?= e($inst['nombre']) ?></caption>
  <thead><tr><th scope="col">Día</th><th scope="col">Desde</th><th scope="col">Hasta</th><th scope="col">Tarifa por hora</th><th scope="col">Acción</th></tr></thead>
  <tbody>
  <?php foreach ($horarios as $h): ?>
    <tr><td data-label="Día"><?= e(NOMBRES_DIA[$h['dia_semana']]) ?></td><td data-label="Desde"><?= e(hora_corta($h['hora_inicio'])) ?></td><td data-label="Hasta"><?= e(hora_corta($h['hora_fin'])) ?></td><td data-label="Tarifa"><?= e(dinero($h['tarifa'])) ?></td>
      <td data-label="Acción"><form method="post" class="en-linea"><?= csrf_campo() ?><input type="hidden" name="inst" value="<?= $instId ?>"><input type="hidden" name="borrar" value="<?= (int) $h['id'] ?>"><button class="boton rojo chico" type="submit">Eliminar<span class="solo-lector"> horario del <?= e(NOMBRES_DIA[$h['dia_semana']]) ?> de <?= e(hora_corta($h['hora_inicio'])) ?> a <?= e(hora_corta($h['hora_fin'])) ?></span></button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$horarios): ?><tr><td colspan="5">Esta instalación aún no tiene horarios.</td></tr><?php endif; ?>
  </tbody></table></div>

<section class="pantalla-form" aria-labelledby="t-form">
  <form method="post" class="tarjeta angosta" novalidate>
    <h2 id="t-form">Agregar horario</h2>
    <?= csrf_campo() ?><input type="hidden" name="inst" value="<?= $instId ?>">
    <label for="dia">Día de la semana</label>
    <select id="dia" name="dia"<?= atrib_error($errores, 'dia') ?>><?php foreach (NOMBRES_DIA as $n => $t): ?><option value="<?= $n ?>"<?= (string) $n === $v['dia'] ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select>
    <?= campo_error($errores, 'dia') ?>
    <div class="fila">
      <div><label for="ini">Desde</label><select id="ini" name="ini"><?= opciones_hora(5, 22, $v['ini']) ?></select></div>
      <div><label for="fin">Hasta</label><select id="fin" name="fin"<?= atrib_error($errores, 'fin') ?>><?= opciones_hora(6, 24, $v['fin']) ?></select></div>
    </div>
    <?= campo_error($errores, 'fin') ?>
    <label for="tarifa">Tarifa por hora (B/.)</label>
    <input type="text" inputmode="decimal" id="tarifa" name="tarifa" value="<?= e($v['tarifa']) ?>" placeholder="25.00" required<?= atrib_error($errores, 'tarifa') ?>>
    <?= campo_error($errores, 'tarifa') ?>
    <button type="submit" class="boton">Agregar horario</button>
  </form>
</section>
<?php endif; ?>
<?php pie();
