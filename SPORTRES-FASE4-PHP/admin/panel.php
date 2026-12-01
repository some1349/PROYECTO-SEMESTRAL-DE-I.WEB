<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/plantilla.php';
Sesion::requerir(['ADMINISTRADOR']);
$r = Reserva::resumen();
$proximas = Db::filas("SELECT r.*, i.nombre AS instalacion, COALESCE(u.nombre, r.nombre_cliente) AS cliente FROM reservas r JOIN instalaciones i ON i.id=r.instalacion_id LEFT JOIN usuarios u ON u.id=r.usuario_id WHERE r.fecha >= CURDATE() AND r.estado='ACTIVA' ORDER BY r.fecha, r.hora_inicio LIMIT 8");
cabecera('Panel del administrador');
?>
<h1 id="titulo">Panel del administrador</h1>
<p class="sub">Resumen del día y acceso rápido a la gestión.</p>
<div class="tarjetas-numeros">
  <div class="tarjeta"><div class="numero"><?= $r['hoy'] ?></div>Reservas de hoy</div>
  <div class="tarjeta"><div class="numero"><?= e(dinero($r['ingresos'])) ?></div>Ingresos del mes</div>
  <div class="tarjeta"><div class="numero"><?= $r['instalac'] ?></div>Instalaciones activas</div>
  <div class="tarjeta"><div class="numero"><?= $r['usuarios'] ?></div>Usuarios activos</div>
</div>
<h2>Próximas reservas</h2>
<?php if (!$proximas): ?><p class="aviso">No hay reservas próximas.</p><?php else: ?>
<div class="tabla-caja"><table>
  <caption class="solo-lector">Próximas reservas confirmadas</caption>
  <thead><tr><th scope="col">Fecha</th><th scope="col">Hora</th><th scope="col">Instalación</th><th scope="col">Cliente</th><th scope="col">Código</th></tr></thead>
  <tbody>
  <?php foreach ($proximas as $p): ?>
    <tr><td data-label="Fecha"><?= e((new DateTime($p['fecha']))->format('d/m/Y')) ?></td><td data-label="Hora"><?= e(hora_corta($p['hora_inicio'])) ?></td><td data-label="Instalación"><?= e($p['instalacion']) ?></td><td data-label="Cliente"><?= e($p['cliente']) ?></td><td data-label="Código"><?= e($p['codigo']) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
<?php pie();
