<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/plantilla.php';
Sesion::requerir(['PERSONAL_OPERATIVO', 'ADMINISTRADOR']);
$fecha = fecha_param();
$texto = ['libre' => 'Libre', 'ocupada' => 'Ocupada', 'bloqueada' => 'Bloqueada', 'pasada' => 'Ya pasó'];
$clase = ['libre' => 'libre', 'ocupada' => 'ocupada', 'bloqueada' => 'bloqueada', 'pasada' => 'bloqueada'];
cabecera('Disponibilidad');
?>
<h1 id="titulo">Disponibilidad</h1>
<form method="get" class="tarjeta">
  <label for="fecha">Fecha</label>
  <input type="date" id="fecha" name="fecha" value="<?= e($fecha) ?>" min="<?= e(fecha_min()) ?>" max="<?= e(fecha_max()) ?>">
  <button type="submit" class="boton claro">Ver esa fecha</button>
</form>
<h2><?= e(fecha_larga($fecha)) ?></h2>
<?php foreach (Instalacion::listar(true) as $i): $slots = Reserva::slots((int) $i['id'], $fecha, true); ?>
<section class="tarjeta" aria-labelledby="i<?= (int) $i['id'] ?>">
  <h3 id="i<?= (int) $i['id'] ?>" style="margin:0 0 .5rem"><?= e($i['nombre']) ?> <small>(<?= e($i['deporte']) ?>)</small></h3>
  <?php if (!$slots): ?><p>No atiende este día.</p><?php else: ?>
  <ul class="fila-botones" style="list-style:none;padding:0;margin:0">
    <?php foreach ($slots as $s): ?>
      <li><?= e($s['hora']) ?> <span class="estado <?= $clase[$s['estado']] ?>"><?= e($texto[$s['estado']]) ?></span>&nbsp;&nbsp;</li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>
<?php endforeach; ?>
<?php pie();
