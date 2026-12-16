<?php

/**
 * Configuración de producción — Plan C (napt-progressive).
 *
 * Errores apagados, edición/instalación desde el admin bloqueada y sin debug.
 * La caché se activa con WP_CACHE; el plugin de caché se instala en C-12/C-13.
 * No define DISALLOW_INDEXING: el sitemap debe servirse en producción (D-47).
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

// Caché de página (el drop-in lo aporta el plugin de caché).
Config::define('WP_CACHE', true);

ini_set('display_errors', '0');
