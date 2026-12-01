<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/plantilla.php';
$u = Sesion::requerir(['CLIENTE']);
$lista = Reserva::delUsuario($u['id']);
cabecera('Mis reservas');
?>
<h1 id="titulo">Mis reservas</h1>
<p class="sub">Puedes modificar o cancelar las reservas confirmadas hasta <?= (int) $CONFIG['horas_limite'] ?> horas antes.</p>
<?php if (!$lista): ?>
  <p class="aviso">Aún no tienes reservas. Elige una cancha para empezar.</p>
<?php else: ?>
<div class="tabla-caja">
  <table>
    <caption class="solo-lector">Lista de mis reservas</caption>
    <thead><tr><th scope="col">Código</th><th scope="col">Instalación</th><th scope="col">Fecha</th><th scope="col">Hora</th><th scope="col">Monto</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
    <tbody>
    <?php foreach ($lista as $r): $cambia = Reserva::puedeCambiar($r); ?>
      <tr>
        <td data-label="Código"><?= e($r['codigo']) ?></td>
        <td data-label="Instalación"><?= e($r['instalacion']) ?></td>
        <td data-label="Fecha"><?= e((new DateTime($r['fecha']))->format('d/m/Y')) ?></td>
        <td data-label="Hora"><?= e(hora_corta($r['hora_inicio'])) ?></td>
        <td data-label="Monto"><?= e(dinero($r['monto'])) ?></td>
        <td data-label="Estado"><?= etiqueta_estado($r['estado']) ?></td>
        <td data-label="Acciones">
          <?php if ($cambia): ?>
            <a class="boton claro chico enlace-boton" href="<?= e(url('cliente/modificar.php?id=' . $r['id'])) ?>">Modificar<span class="solo-lector"> la reserva <?= e($r['codigo']) ?></span></a>
            <a class="boton rojo chico enlace-boton" href="<?= e(url('cliente/cancelar.php?id=' . $r['id'])) ?>">Cancelar<span class="solo-lector"> la reserva <?= e($r['codigo']) ?></span></a>
          <?php else: ?>—<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<a class="boton enlace-boton" href="<?= e(url('cliente/buscar.php')) ?>">Nueva reserva</a>
<?php pie();
