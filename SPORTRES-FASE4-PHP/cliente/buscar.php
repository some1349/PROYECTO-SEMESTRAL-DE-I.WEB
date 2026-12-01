<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/plantilla.php';
Sesion::requerir(['CLIENTE']);

$fecha = fecha_param();
$deporte = $_GET['deporte'] ?? '';
$deportes = Instalacion::deportes();
if (!in_array($deporte, $deportes, true)) $deporte = '';
$lista = Instalacion::listar(true, $deporte ?: null);

cabecera('Buscar instalaciones');
?>
<h1 id="titulo">Buscar instalaciones</h1>
<?= pasos(1) ?>
<form method="get" class="tarjeta" aria-label="Filtros de búsqueda">
  <div class="fila">
    <div>
      <label for="deporte">Deporte</label>
      <select id="deporte" name="deporte">
        <option value="">Todos</option>
        <?php foreach ($deportes as $d): ?><option<?= $d === $deporte ? ' selected' : '' ?>><?= e($d) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="fecha">Fecha</label>
      <input type="date" id="fecha" name="fecha" value="<?= e($fecha) ?>" min="<?= e(fecha_min()) ?>" max="<?= e(fecha_max()) ?>">
    </div>
  </div>
  <button type="submit" class="boton">Buscar</button>
</form>

<?php if (!$lista): ?>
  <p class="aviso">No hay instalaciones para ese deporte.</p>
<?php else: ?>
<div class="cuadricula">
  <?php foreach ($lista as $i):
      $libres = Reserva::contarLibres((int) $i['id'], $fecha);
      $tarifas = array_column(Reserva::slots((int) $i['id'], $fecha), 'tarifa');
      $desde = $tarifas ? min($tarifas) : null; ?>
  <article class="tarjeta foto">
    <div class="imagen <?= e(Instalacion::claseImagen($i['deporte'])) ?>" aria-hidden="true"><?= Instalacion::icono($i['deporte']) ?></div>
    <div class="cuerpo">
      <h2><?= e($i['nombre']) ?></h2>
      <p><?= e($i['deporte']) ?> · <?= (int) $i['capacidad'] ?> jugadores</p>
      <?php if ($desde !== null): ?><p class="precio">Desde <?= e(dinero($desde)) ?> / hora</p><?php endif; ?>
      <p class="libres"><?= $libres ?> horario<?= $libres === 1 ? '' : 's' ?> libre<?= $libres === 1 ? '' : 's' ?> el <?= e((new DateTime($fecha))->format('d/m/Y')) ?></p>
      <a class="boton enlace-boton" href="<?= e(url('cliente/disponibilidad.php?inst=' . $i['id'] . '&fecha=' . $fecha)) ?>">Ver horarios<span class="solo-lector"> de <?= e($i['nombre']) ?></span></a>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php pie();
