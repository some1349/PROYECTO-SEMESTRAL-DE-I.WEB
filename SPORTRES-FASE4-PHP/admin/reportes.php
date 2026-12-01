<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/plantilla.php';
Sesion::requerir(['ADMINISTRADOR']);

$desde = $_GET['desde'] ?? date('Y-m-01'); $hasta = $_GET['hasta'] ?? date('Y-m-t');
$instId = (int) ($_GET['inst'] ?? 0); $deporte = (string) ($_GET['deporte'] ?? '');
$errores = [];
if (!fecha_valida($desde)) { $errores['desde'] = 'Fecha de inicio no válida.'; $desde = date('Y-m-01'); }
if (!fecha_valida($hasta)) { $errores['hasta'] = 'Fecha de fin no válida.'; $hasta = date('Y-m-t'); }
if (!$errores && $hasta < $desde) { $errores['hasta'] = 'La fecha final no puede ser anterior a la inicial.'; }
$deportes = array_column(Db::filas('SELECT DISTINCT deporte FROM instalaciones ORDER BY deporte'), 'deporte');
if (!in_array($deporte, $deportes, true)) $deporte = '';
$filas = $errores ? [] : Reserva::reporte($desde, $hasta, $instId ?: null, $deporte ?: null);
$tot = ['reservas' => 0, 'asistidas' => 0, 'canceladas' => 0, 'ingresos' => 0.0];
foreach ($filas as $f) { foreach ($tot as $k => $_) { $tot[$k] += $f[$k]; } }
cabecera('Reportes');
?>
<h1 id="titulo">Reportes</h1>
<p class="sub">Reservas e ingresos por instalación. Los ingresos cuentan solo las reservas con asistencia registrada.</p>
<form method="get" class="tarjeta" novalidate>
  <div class="fila">
    <div><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="<?= e($desde) ?>"<?= atrib_error($errores, 'desde') ?>><?= campo_error($errores, 'desde') ?></div>
    <div><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="<?= e($hasta) ?>"<?= atrib_error($errores, 'hasta') ?>><?= campo_error($errores, 'hasta') ?></div>
    <div><label for="inst">Instalación</label><select id="inst" name="inst"><option value="0">Todas</option><?php foreach (Instalacion::listar(false) as $i): ?><option value="<?= (int) $i['id'] ?>"<?= (int) $i['id'] === $instId ? ' selected' : '' ?>><?= e($i['nombre']) ?></option><?php endforeach; ?></select></div>
    <div><label for="deporte">Deporte</label><select id="deporte" name="deporte"><option value="">Todos</option><?php foreach ($deportes as $d): ?><option<?= $d === $deporte ? ' selected' : '' ?>><?= e($d) ?></option><?php endforeach; ?></select></div>
  </div>
  <button type="submit" class="boton">Generar reporte</button>
</form>
<?php if (!$errores): ?>
  <?php if (!$filas): ?><p class="aviso">No hay reservas en ese periodo.</p><?php else: ?>
  <div class="tabla-caja"><table>
    <caption class="solo-lector">Reporte del <?= e($desde) ?> al <?= e($hasta) ?></caption>
    <thead><tr><th scope="col">Instalación</th><th scope="col">Deporte</th><th scope="col">Reservas</th><th scope="col">Asistidas</th><th scope="col">Canceladas</th><th scope="col">Ingresos</th></tr></thead>
    <tbody>
    <?php foreach ($filas as $f): ?>
      <tr><td data-label="Instalación"><?= e($f['nombre']) ?></td><td data-label="Deporte"><?= e($f['deporte']) ?></td><td data-label="Reservas"><?= (int) $f['reservas'] ?></td><td data-label="Asistidas"><?= (int) $f['asistidas'] ?></td><td data-label="Canceladas"><?= (int) $f['canceladas'] ?></td><td data-label="Ingresos"><?= e(dinero($f['ingresos'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th scope="row" colspan="2">Total</th><td data-label="Reservas"><?= (int) $tot['reservas'] ?></td><td data-label="Asistidas"><?= (int) $tot['asistidas'] ?></td><td data-label="Canceladas"><?= (int) $tot['canceladas'] ?></td><td data-label="Ingresos"><strong><?= e(dinero($tot['ingresos'])) ?></strong></td></tr></tfoot>
  </table></div>
  <?php endif; ?>
<?php endif; ?>
<?php pie();
