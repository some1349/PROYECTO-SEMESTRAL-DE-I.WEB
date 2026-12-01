<?php
require __DIR__ . '/includes/init.php';
if (es_post()) { csrf_validar(); Sesion::cerrar(); session_start(); aviso('Cerraste sesión.'); }
ir('login.php');
