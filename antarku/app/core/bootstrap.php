<?php
define('ROOT', dirname(__DIR__, 2));
define('APP_PATH', ROOT . '/app');
$GLOBALS['config'] = require ROOT . '/config/config.php';
date_default_timezone_set($GLOBALS['config']['app']['timezone']);

// BASE_URL : awalan URL aplikasi (mis. /antarku atau /antarku/public)
// ASSET_URL: lokasi folder public/ yang sebenarnya, tempat css/js/img berada.
// Dipisah agar tampilan tetap benar walau mod_rewrite belum aktif atau aplikasi dibuka lewat /public/.
$skrip = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
define('BASE_URL', $skrip);
$dirPublic = realpath(ROOT . '/public');
$dirSkrip  = realpath(dirname($_SERVER['SCRIPT_FILENAME'] ?? ''));
define('ASSET_URL', ($dirSkrip !== false && $dirSkrip === $dirPublic) ? $skrip : $skrip . '/public');

spl_autoload_register(function ($class) {
    foreach (['core', 'controllers', 'models', 'adm/controllers', 'adm/models'] as $folder) {
        $file = APP_PATH . "/$folder/$class.php";
        if (is_file($file)) { require $file; return; }
    }
});

require APP_PATH . '/core/helpers.php';

ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
session_name('antarku_sess');
session_start();
