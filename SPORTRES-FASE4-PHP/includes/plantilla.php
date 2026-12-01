<?php
// Encabezado y pie comunes a todas las páginas (HTML semántico y accesible).

function menu_rol(string $rol): array
{
    return [
        'CLIENTE' => [['cliente/buscar.php', 'Buscar instalaciones'], ['cliente/mis_reservas.php', 'Mis reservas'], ['cliente/perfil.php', 'Mi perfil']],
        'PERSONAL_OPERATIVO' => [['operativo/dia.php', 'Reservas del día'], ['operativo/presencial.php', 'Reserva presencial'], ['operativo/disponibilidad.php', 'Disponibilidad']],
        'ADMINISTRADOR' => [['admin/panel.php', 'Panel']],
    ][$rol] ?? [];
}

function menu_admin(): array
{
    return [
        'Gestión'   => [['admin/instalaciones.php', 'Instalaciones'], ['admin/horarios.php', 'Horarios y tarifas'], ['admin/bloqueos.php', 'Bloqueos']],
        'Análisis'  => [['admin/panel.php', 'Panel'], ['admin/reportes.php', 'Reportes']],
        'Seguridad' => [['admin/usuarios.php', 'Usuarios y roles']],
    ];
}

function cabecera(string $titulo, array $opciones = []): void
{
    $u = Sesion::usuario();
    $actual = basename($_SERVER['SCRIPT_NAME']);
    $esAdmin = $u && $u['rol'] === 'ADMINISTRADOR';
    $aviso = $_SESSION['aviso'] ?? null;
    unset($_SESSION['aviso']);
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="SportRes: reserva de canchas deportivas en pocos pasos.">
  <title><?= e($titulo) ?> · SportRes</title>
  <script>
    /* Aplica tema y tamaño de texto guardados antes de pintar la página (evita parpadeo) */
    try {
      var t = localStorage.getItem('sr-tema'); if (t === 'claro' || t === 'oscuro') document.documentElement.dataset.tema = t;
      var z = localStorage.getItem('sr-texto'); if (z) document.documentElement.style.fontSize = z + '%';
    } catch (e) {}
  </script>
  <link rel="stylesheet" href="<?= e(url('assets/estilos.css')) ?>">
</head>
<body>
  <a class="saltar" href="#contenido">Saltar al contenido</a>
  <div id="anuncio" class="solo-lector" role="status" aria-live="polite"></div>

  <header>
    <div class="barra">
      <span class="logo"><span aria-hidden="true">⚽</span> SportRes</span>
      <?php if ($u): ?>
      <nav id="menu" aria-label="Menú principal">
        <?php foreach (menu_rol($u['rol']) as [$ruta, $texto]): ?>
          <a href="<?= e(url($ruta)) ?>"<?= $actual === basename($ruta) ? ' aria-current="page"' : '' ?>><?= e($texto) ?></a>
        <?php endforeach; ?>
      </nav>
      <?php endif; ?>
      <div class="herramientas" role="group" aria-label="Opciones de accesibilidad">
        <button type="button" id="btn-tema">Tema: Automático</button>
        <button type="button" id="btn-menos">Texto menor</button>
        <button type="button" id="btn-mas">Texto mayor</button>
      </div>
      <?php if ($u): ?>
      <div id="usuario">
        <span><?= e($u['nombre']) ?> (<?= e(NOMBRES_ROL[$u['rol']]) ?>)</span>
        <form method="post" action="<?= e(url('salir.php')) ?>"><?= csrf_campo() ?><button type="submit">Cerrar sesión</button></form>
      </div>
      <?php endif; ?>
    </div>
  </header>

  <div class="contenedor">
    <?php if ($esAdmin): ?>
    <nav class="lateral" aria-label="Menú de administración">
      <?php foreach (menu_admin() as $grupo => $items): ?>
        <div class="grupo">
          <h2><?= e($grupo) ?></h2>
          <?php foreach ($items as [$ruta, $texto]): ?>
            <a href="<?= e(url($ruta)) ?>"<?= $actual === basename($ruta) ? ' aria-current="page"' : '' ?>><?= e($texto) ?></a>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </nav>
    <?php endif; ?>

    <main id="contenido" tabindex="-1">
      <?php if ($aviso): ?>
        <p id="mensaje" class="mensaje<?= $aviso[1] ? ' error-msg' : '' ?>" tabindex="-1" role="<?= $aviso[1] ? 'alert' : 'status' ?>"><?= e($aviso[0]) ?></p>
      <?php endif; ?>
<?php
}

function pie(): void
{
    ?>
    </main>
  </div>
  <footer>SportRes · Ingeniería Web (1SF133) · Grupo 2 · UTP</footer>
  <script src="<?= e(url('assets/app.js')) ?>"></script>
</body>
</html>
<?php
}
