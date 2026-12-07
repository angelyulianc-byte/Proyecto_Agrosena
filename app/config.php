<?php
declare(strict_types=1);

// Se mantienen los nombres de la Guía 2: NO crear otra base.
const APP_NOMBRE = 'AgroSena | Agrotienda';
const BASE_DATOS = 'crud';
const ROL_PROPIETARIO_BD = 'adminadso';
const ZONA_HORARIA = 'America/Bogota';
const BD_HOST = '127.0.0.1';
const BD_PUERTO = 5432;

// Dirección con la que se abre el sistema. Se usa para armar el enlace del código QR
// de las facturas. Para probar el QR desde un celular en la misma red, cámbiela por
// la IP del computador (ejemplo: 'http://192.168.1.20:8000') e inicie el servidor con
// php -S 0.0.0.0:8000 -t public  (solo en la red del ambiente de formación).
const URL_PUBLICA = 'http://10.5.138.187:8000';

date_default_timezone_set(ZONA_HORARIA);