<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/plantilla.php';
$u = Sesion::requerir(['CLIENTE']);

$inst = Instalacion::porId((int) ($_GET['inst'] ?? $_POST['inst'] ?? 0));
$fecha = fecha_param();
$hora = (string) ($_GET['hora'] ?? $_POST['hora'] ?? '');
if (!$inst || !preg_match('/^\d{2}:00$/', $hora)) { aviso('Elige una instalación y un horario.', true); ir('cliente/buscar.php'); }

if (es_post()) {
    csrf_validar();
    [$ok, $r] = Reserva::crear((int) $inst['id'], $fecha, $hora, $u['id'], null, null, 'WEB', null);
    if ($ok) { aviso('¡Reserva confirmada! Tu código es ' . $r . '. Preséntalo al llegar.'); ir('cliente/mis_reservas.php'); }
    aviso($r, true);
    ir('cliente/disponibilidad.php?inst=' . $inst['id'] . '&fecha=' . $fecha);
}
$s = Reserva::slot((int) $inst['id'], $fecha, $hora);
if (!$s || $s['estado'] !== 'libre') { aviso('Ese horario ya no está disponible. Elige otro.', true); ir('cliente/disponibilidad.php?inst=' . $inst['id'] . '&fecha=' . $fecha); }

cabecera('Confirmar reserva');
?>
<h1 id="titulo">Confirmar reserva</h1>
<?= pasos(3) ?>
<div class="tarjeta">
  <p class="sub">Revisa los datos antes de confirmar.</p>
  <div class="tabla-caja">
    <table>
      <caption class="solo-lector">Resumen de la reserva</caption>
      <tbody>
        <tr><th scope="row">Instalación</th><td><?= e($inst['nombre']) ?></td></tr>
        <tr><th scope="row">Deporte</th><td><?= e($inst['deporte']) ?></td></tr>
        <tr><th scope="row">Fecha</th><td><?= e(fecha_larga($fecha)) ?></td></tr>
        <tr><th scope="row">Hora</th><td><?= e($hora) ?> (1 hora)</td></tr>
        <tr><th scope="row">Total a pagar en el local</th><td><?= e(dinero($s['tarifa'])) ?></td></tr>
      </tbody>
    </table>
  </div>
  <p class="ayuda">Puedes cancelar o modificar hasta <?= (int) $CONFIG['horas_limite'] ?> horas antes del inicio.</p>
  <form method="post">
    <?= csrf_campo() ?>
    <input type="hidden" name="inst" value="<?= (int) $inst['id'] ?>">
    <input type="hidden" name="fecha" value="<?= e($fecha) ?>">
    <input type="hidden" name="hora" value="<?= e($hora) ?>">
    <button type="submit" class="boton">Confirmar reserva</button>
    <a class="boton claro enlace-boton" href="<?= e(url('cliente/disponibilidad.php?inst=' . $inst['id'] . '&fecha=' . $fecha)) ?>">Cambiar horario</a>
  </form>
</div>
<?php pie();
