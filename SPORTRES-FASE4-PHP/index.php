<?php
require __DIR__ . '/includes/init.php';
$u = Sesion::usuario();
ir($u ? Sesion::inicio($u['rol']) : 'login.php');
