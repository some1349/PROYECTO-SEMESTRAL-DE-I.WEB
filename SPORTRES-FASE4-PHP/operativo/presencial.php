<?php
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/plantilla.php';
$u = Sesion::requerir(['PERSONAL_OPERATIVO']);

$instalaciones = Instalacion::listar(true);
$instId = (int) ($_GET['inst'] ?? $_POST['inst'] ?? ($instalaciones[0]['id'] ?? 0));
$fecha = fecha_param();
$errores = []; $nombre = ''; $tel = '';

if (es_post()) {
    csrf_validar();
    $nombre = trim($_POST['nombre'] ?? ''); $tel = trim($_POST['telefono'] ?? '');
    $hora = (string) ($_POST['hora'] ?? '');
    if (mb_strlen($nombre) < 3) $errores['nombre'] = 'Escribe el nombre del cliente (mínimo 3 letras).';
    if ($tel === '') $errores['telefono'] = 'Escribe un teléfono de contacto.';
    elseif (!telefono_valido($tel)) $errores['telefono'] = MSG_TELEFONO;
    if (!preg_match('/^\d{2}:00$/', $hora)) $errores['hora'] = 'Elige un horario de la lista.';
    if (!$errores) {
        [$ok, $r] = Reserva::crear($instId, $fecha, $hora, null, $nombre, $tel, 'PRESENCIAL', $u['id']);
        if ($ok) { aviso('Reserva presencial registrada. Código ' . $r . '.'); ir('operativo/dia.php?fecha=' . $fecha); }
        $errores['hora'] = $r;
    }
}
$libres = $instId ? array_values(array_filter(Reserva::slots($instId, $fecha, true), fn($s) => $s['estado'] === 'libre')) : [];
cabecera('Reserva presencial');
?>
<section class="pantalla-form" aria-labelledby="titulo">
  <h1 id="titulo">Reserva presencial</h1>
  <p class="sub">Para clientes que llegan al local sin reserva.</p>
  <form method="get" class="tarjeta angosta">
    <label for="inst">Instalación</label>
    <select id="inst" name="inst">
      <?php foreach ($instalaciones as $i): ?><option value="<?= (int) $i['id'] ?>"<?= (int) $i['id'] === $instId ? ' selected' : '' ?>><?= e($i['nombre']) ?></option><?php endforeach; ?>
    </select>
    <label for="fecha">Fecha</label>
    <input type="date" id="fecha" name="fecha" value="<?= e($fecha) ?>" min="<?= e(fecha_min()) ?>" max="<?= e(fecha_max()) ?>">
    <button type="submit" class="boton claro">Ver horarios libres</button>
  </form>
  <form method="post" class="tarjeta angosta" novalidate>
    <?= csrf_campo() ?>
    <input type="hidden" name="inst" value="<?= $instId ?>"><input type="hidden" name="fecha" value="<?= e($fecha) ?>">
    <label for="hora">Horario libre (<?= e(fecha_larga($fecha)) ?>)</label>
    <select id="hora" name="hora"<?= atrib_error($errores, 'hora') ?>>
      <?php if (!$libres): ?><option value="">No hay horarios libres</option><?php endif; ?>
      <?php foreach ($libres as $s): ?><option value="<?= e($s['hora']) ?>"><?= e($s['hora']) ?> · <?= e(dinero($s['tarifa'])) ?></option><?php endforeach; ?>
    </select>
    <?= campo_error($errores, 'hora') ?>
    <label for="nombre">Nombre del cliente *</label>
    <input type="text" id="nombre" name="nombre" value="<?= e($nombre) ?>" required<?= atrib_error($errores, 'nombre') ?>>
    <?= campo_error($errores, 'nombre') ?>
    <label for="telefono">Teléfono *</label>
    <input type="tel" id="telefono" name="telefono" value="<?= e($tel) ?>" required<?= atrib_error($errores, 'telefono') ?>>
    <?= campo_error($errores, 'telefono') ?>
    <button type="submit" class="boton"<?= $libres ? '' : ' disabled' ?>>Registrar reserva</button>
  </form>
</section>
<?php pie();
