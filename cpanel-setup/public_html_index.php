<?php
// Sesuaikan path ini dengan lokasi folder project di server
define('LARAVEL_PATH', dirname(__DIR__).'/e-administrasi');

// Forward ke Laravel public/index.php
$_SERVER['DOCUMENT_ROOT'] = LARAVEL_PATH.'/public';
chdir(LARAVEL_PATH.'/public');
require LARAVEL_PATH.'/public/index.php';
