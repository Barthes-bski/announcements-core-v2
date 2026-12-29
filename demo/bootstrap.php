<?php

/** Detecta si la demo se sirve en la raíz o bajo /demo (sitio lerd). */
function demo_base()
{
    static $base = null;

    if ($base !== null) {
        return $base;
    }

    $uri = isset($_SERVER['REQUEST_URI']) ? (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '/';
    $script = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', (string) $_SERVER['SCRIPT_NAME']) : '';

    if ($uri === '/demo' || strpos($uri, '/demo/') === 0) {
        return $base = '/demo';
    }

    if ($script === '/demo/api.php' || strpos($script, '/demo/') === 0) {
        return $base = '/demo';
    }

    return $base = '';
}
