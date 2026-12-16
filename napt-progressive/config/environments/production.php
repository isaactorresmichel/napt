<?php

/**
 * Configuración de producción — Plan C (napt-progressive).
 *
 * Errores apagados, edición/instalación desde el admin bloqueada y sin debug.
 * WP_CACHE=true: WP Super Cache 3.1.7 en modo simple (drop-in y config
 * horneados en web/app; caché en volumen crayon-napt-cache). Autoptimize
 * solo minifica CSS (config forzada en mu-plugins/napt-cache.php).
 * Indexación permitida (sin noindex): el sitemap debe servirse en producción (D-47).
 */

use Roots\WPConfig\Config;

Config::define('SAVEQUERIES', false);
Config::define('WP_DEBUG', false);
Config::define('WP_DEBUG_DISPLAY', false);
Config::define('WP_DEBUG_LOG', false);
Config::define('SCRIPT_DEBUG', false);
Config::define('WP_DISABLE_FATAL_ERROR_HANDLER', false);

// Sin editor de plugins/temas ni instalaciones desde el admin.
Config::define('DISALLOW_FILE_EDIT', true);
Config::define('DISALLOW_FILE_MODS', true);

// Caché de página activada: WP Super Cache modo simple (volumen crayon-napt-cache).
Config::define('WP_CACHE', true);

ini_set('display_errors', '0');
