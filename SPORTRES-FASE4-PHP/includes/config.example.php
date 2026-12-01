<?php
// Copia este archivo como config.php y pon los datos de TU base de datos.
// En el hosting: panel > MySQL Databases te da host, usuario, contraseña y nombre.
return [
    'db_host'       => 'localhost',
    'db_user'       => 'sportres',
    'db_pass'       => 'sportres',
    'db_name'       => 'sportres',
    'zona'          => 'America/Panama',   // zona horaria de las reservas
    'horas_limite'  => 2,                  // se puede cancelar/modificar hasta 2 h antes
    'dias_adelanto' => 60,                 // hasta cuántos días antes se puede reservar
    'debug'         => false,              // true = muestra errores técnicos (solo para pruebas)
];
