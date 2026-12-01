<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/plantilla.php';
$u = Sesion::requerir(['CLIENTE']);

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$r = Reserva::porId($id);
if (!$r || (int) $r['usuario_id'] !== $u['id']) { aviso('No encontramos esa reserva.', true); ir('cliente/mis_reservas.php'); }
if (!Reserva::puedeCambiar($r)) { aviso('Esa reserva ya no se puede modificar.', true); ir('cliente/mis_reservas.php'); }

$fecha = fecha_param();
if (!isset($_GET['fecha']) && !isset($_POST['fecha'])) { $fecha = max($r['fecha'], date('Y-m-d')); }
$libres = array_values(array_filter(Reserva::slots((int) $r['instalacion_id'], $fecha), fn($s) => $s['estado'] === 'libre'));
$errores = [];

if (es_post()) {
    csrf_validar();
    $hora = (string) ($_POST['hora'] ?? '');
    if (!preg_match('/^\d{2}:00$/', $hora)) { $errores['hora'] = 'Elige un horario de la lista.'; }
    else {
        [$ok, $msg] = Reserva::modificar($id, $u['id'], $fecha, $hora);
        if ($ok) { aviso($msg); ir('cliente/mis_reservas.php'); }
        $errores['hora'] = $msg;
    }
}
cabecera('Modificar reserva');
?>
<section class="pantalla-form" aria-labelledby="titulo">
  <h1 id="titulo">Modificar reserva</h1>
  <div class="tarjeta angosta">
    <p>Reserva <strong><?= e($r['codigo']) ?></strong>: <?= e($r['instalacion']) ?>, <?= e(fecha_larga($r['fecha'])) ?> a las <?= e(hora_corta($r['hora_inicio'])) ?>.</p>
    <form method="get">
      <input type="hidden" name="id" value="<?= $id ?>">
      <label for="fecha">Nueva fecha</label>
      <input type="date" id="fecha" name="fecha" value="<?= e($fecha) ?>" min="<?= e(fecha_min()) ?>" max="<?= e(fecha_max()) ?>">
      <button type="submit" class="boton claro">Ver horarios libres</button>
    </form>
  </div>
  <form method="post" class="tarjeta angosta" novalidate>
    <?= csrf_campo() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <input type="hidden" name="fecha" value="<?= e($fecha) ?>">
    <label for="hora">Nuevo horario (<?= e(fecha_larga($fecha)) ?>)</label>
    <select id="hora" name="hora"<?= atrib_error($errores, 'hora') ?>>
      <?php if (!$libres): ?><option value="">No hay horarios libres ese día</option><?php endif; ?>
      <?php foreach ($libres as $s): ?><option value="<?= e($s['hora']) ?>"><?= e($s['hora']) ?> · <?= e(dinero($s['tarifa'])) ?></option><?php endforeach; ?>
    </select>
    <?= campo_error($errores, 'hora') ?>
    <button type="submit" class="boton"<?= $libres ? '' : ' disabled' ?>>Guardar cambios</button>
    <a class="boton claro enlace-boton" href="<?= e(url('cliente/mis_reservas.php')) ?>">No modificar</a>
  </form>
</section>
<?php pie();
