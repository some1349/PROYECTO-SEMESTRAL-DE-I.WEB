<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/plantilla.php';
Sesion::requerir(['PERSONAL_OPERATIVO']);

if (es_post()) {
    csrf_validar();
    [$ok, $msg] = Reserva::checkin((int) ($_POST['id'] ?? 0));
    aviso($msg, !$ok);
    ir('operativo/dia.php?fecha=' . urlencode(fecha_param('fecha', true)));
}
$fecha = fecha_param('fecha', true);
$lista = Reserva::delDia($fecha);
cabecera('Reservas del día');
?>
<h1 id="titulo">Reservas del día</h1>
<p class="sub">Registra la llegada de los clientes (check-in). Solo se puede hacer el mismo día de la reserva.</p>
<form method="get" class="tarjeta">
  <label for="fecha">Fecha</label>
  <input type="date" id="fecha" name="fecha" value="<?= e($fecha) ?>" max="<?= e(fecha_max()) ?>">
  <button type="submit" class="boton claro">Ver esa fecha</button>
</form>
<h2><?= e(fecha_larga($fecha)) ?></h2>
<?php if (!$lista): ?>
  <p class="aviso">No hay reservas para esta fecha.</p>
<?php else: ?>
<div class="tabla-caja">
  <table>
    <caption class="solo-lector">Reservas del <?= e(fecha_larga($fecha)) ?></caption>
    <thead><tr><th scope="col">Hora</th><th scope="col">Instalación</th><th scope="col">Cliente</th><th scope="col">Teléfono</th><th scope="col">Origen</th><th scope="col">Estado</th><th scope="col">Acción</th></tr></thead>
    <tbody>
    <?php foreach ($lista as $r): ?>
      <tr>
        <td data-label="Hora"><?= e(hora_corta($r['hora_inicio'])) ?></td>
        <td data-label="Instalación"><?= e($r['instalacion']) ?></td>
        <td data-label="Cliente"><?= e($r['cliente']) ?></td>
        <td data-label="Teléfono"><?= e($r['tel'] ?: '—') ?></td>
        <td data-label="Origen"><?= $r['origen'] === 'WEB' ? 'En línea' : 'Presencial' ?></td>
        <td data-label="Estado"><?= etiqueta_estado($r['estado']) ?></td>
        <td data-label="Acción">
          <?php if ($r['estado'] === 'ACTIVA' && $r['fecha'] === date('Y-m-d')): ?>
          <form method="post" class="en-linea">
            <?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="fecha" value="<?= e($fecha) ?>">
            <button type="submit" class="boton chico">Registrar llegada<span class="solo-lector"> de <?= e($r['cliente']) ?>, reserva <?= e($r['codigo']) ?></span></button>
          </form>
          <?php else: ?>—<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php pie();
