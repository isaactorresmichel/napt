<?php

/**
 * Configuración de producción — Plan C (napt-progressive).
 *
 * Errores apagados, edición/instalación desde el admin bloqueada y sin debug.
 * WP_CACHE=false: no se instala plugin de caché (decisión C-12; caché off).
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

// Caché de página desactivada: sin plugin de caché en producción (C-12).
Config::define('WP_CACHE', false);

ini_set('display_errors', '0');
