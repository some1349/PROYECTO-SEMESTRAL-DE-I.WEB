<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/plantilla.php';
Sesion::requerir(['CLIENTE']);

$inst = Instalacion::porId((int) ($_GET['inst'] ?? 0));
if (!$inst || !(int) $inst['activa']) { aviso('Esa instalación no está disponible.', true); ir('cliente/buscar.php'); }
$fecha = fecha_param();
$slots = Reserva::slots((int) $inst['id'], $fecha);
$texto = ['ocupada' => 'Ocupada', 'bloqueada' => 'Bloqueada', 'pasada' => 'Ya pasó'];

cabecera('Horarios de ' . $inst['nombre']);
?>
<h1 id="titulo"><?= e($inst['nombre']) ?></h1>
<?= pasos(2) ?>
<div class="tarjeta">
  <p><?= e($inst['deporte']) ?> · <?= (int) $inst['capacidad'] ?> jugadores</p>
  <p><?= e($inst['descripcion']) ?></p>
  <form method="get">
    <input type="hidden" name="inst" value="<?= (int) $inst['id'] ?>">
    <label for="fecha">Fecha</label>
    <input type="date" id="fecha" name="fecha" value="<?= e($fecha) ?>" min="<?= e(fecha_min()) ?>" max="<?= e(fecha_max()) ?>">
    <button type="submit" class="boton claro">Ver esa fecha</button>
  </form>
</div>
<div class="tarjeta">
  <h2>Horarios del <?= e(fecha_larga($fecha)) ?></h2>
  <?php if (!$slots): ?>
    <p class="aviso">La instalación no atiende ese día.</p>
  <?php else: ?>
  <ul class="horarios" style="list-style:none;padding:0">
    <?php foreach ($slots as $s): ?>
      <li>
      <?php if ($s['estado'] === 'libre'): ?>
        <a href="<?= e(url('cliente/confirmar.php?inst=' . $inst['id'] . '&fecha=' . $fecha . '&hora=' . $s['hora'])) ?>"><?= e($s['hora']) ?><span class="solo-lector"> disponible, <?= e(dinero($s['tarifa'])) ?></span></a>
      <?php else: ?>
        <span class="no"><span><?= e($s['hora']) ?><span class="nota"><?= e($texto[$s['estado']]) ?></span></span></span>
      <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <p class="leyenda"><span><span class="estado libre">Disponible</span> enlace: se puede elegir</span> <span><span class="estado ocupada">No disponible</span> tachado: ocupado, bloqueado o ya pasó</span></p>
  <p class="ayuda">Tarifa: <?= e(dinero($slots[0]['tarifa'])) ?> por hora<?= count(array_unique(array_column($slots, 'tarifa'))) > 1 ? ' (varía según el horario)' : '' ?>.</p>
  <?php endif; ?>
</div>
<a class="boton claro enlace-boton" href="<?= e(url('cliente/buscar.php?fecha=' . $fecha)) ?>">Volver a instalaciones</a>
<?php pie();
