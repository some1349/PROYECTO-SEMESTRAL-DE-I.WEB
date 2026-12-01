<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/plantilla.php';
$u = Sesion::requerir(['CLIENTE']);

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$r = Reserva::porId($id);
if (!$r || (int) $r['usuario_id'] !== $u['id']) { aviso('No encontramos esa reserva.', true); ir('cliente/mis_reservas.php'); }

if (es_post()) {
    csrf_validar();
    [$ok, $msg] = Reserva::cancelar($id, $u['id']);
    aviso($msg, !$ok);
    ir('cliente/mis_reservas.php');
}
if (!Reserva::puedeCambiar($r)) { aviso('Esa reserva ya no se puede cancelar.', true); ir('cliente/mis_reservas.php'); }

cabecera('Cancelar reserva');
?>
<section class="pantalla-form" aria-labelledby="titulo">
  <h1 id="titulo">Cancelar reserva</h1>
  <form method="post" class="tarjeta angosta">
    <?= csrf_campo() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <p>¿Seguro que quieres cancelar la reserva <strong><?= e($r['codigo']) ?></strong>?</p>
    <p><?= e($r['instalacion']) ?> · <?= e(fecha_larga($r['fecha'])) ?> · <?= e(hora_corta($r['hora_inicio'])) ?></p>
    <p class="ayuda">El horario quedará libre para otras personas.</p>
    <button type="submit" class="boton rojo">Sí, cancelar la reserva</button>
    <a class="boton claro enlace-boton" href="<?= e(url('cliente/mis_reservas.php')) ?>">No cancelar</a>
  </form>
</section>
<?php pie();
