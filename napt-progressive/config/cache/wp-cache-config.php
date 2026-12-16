<?php
/**
 * WP Super Cache 3.1.7 — configuración gestionada por código (NAPT Plan C).
 *
 * Se hornea en la imagen como /var/www/html/web/app/wp-cache-config.php
 * (WPCACHECONFIGPATH = WP_CONTENT_DIR) porque el código es read-only.
 *
 * Modo simple (sin mod_rewrite, válido con nginx): PHP sirve la caché
 * (wp-cache + supercache) y los archivos viven en web/app/cache
 * (volumen nombrado: crayon-napt-cache en prod, napt_progressive_dev_cache
 * en local). La única ruta escribible es ese volumen.
 *
 * No editar desde el admin de WordPress: cualquier cambio de configuración
 * se hace en este archivo + rebuild de imagen.
 */

if ( ! defined( 'WPCACHEHOME' ) ) {
	define( 'WPCACHEHOME', WP_CONTENT_DIR . '/plugins/wp-super-cache/' );
}

// --- Modo simple: PHP sirve la caché; nginx no necesita reglas mod_rewrite ---
$cache_compression = 0; // La compresión la hace nginx en producción (gzip).
$cache_enabled = true;
$super_cache_enabled = true;
$wp_cache_mod_rewrite = 0; // 0 = Simple (PHP sirve los archivos de caché).
$wp_super_cache_late_init = 0;
// Permalinks de C terminan en "/": sin esto WP Super Cache no sirve los
// archivos supercache de URLs con barra final (salvo la portada). WPSC lo
// fija a 1 en admin-ui cuando el permalink acaba en "/".
$wp_cache_slash_check = 1;
$wp_cache_home_path = '/';

// --- Directorio de caché: volumen nombrado, único destino escribible ---
$cache_path = WP_CONTENT_DIR . '/cache/';
$file_prefix = 'wp-cache-';
$ossdlcdn = 0;


// --- TTL / garbage collection ---
$cache_max_time = 1800;
$cache_time_interval = 600;
$cache_schedule_type = 'interval';
$cache_schedule_interval = 'daily';
$cache_scheduled_time = '00:00';
$wp_cache_shutdown_gc = 0;
$wp_cache_cron_check = 0;
$cache_gc_email_me = 0;

// --- Rebuild y limpieza al editar contenido ---
$cache_rebuild_files = 1;
$wp_cache_clear_on_post_edit = 1;
$wp_cache_refresh_single_only = 0;
$wp_cache_mutex_disabled = 1;
$sem_id = 20261216; // Distinto del 5419 del sample: evita escrituras en config.

// --- Exclusiones de URI (regex sin delimitadores; se evalúan con ~...~) ---
// Default de WP Super Cache + carrito/checkout/mi cuenta EN y ES + wc-ajax.
$cache_rejected_uri = array(
	'wp-.*\.php',
	'index\.php',
	'^/cart(/|$)',
	'^/checkout(/|$)',
	'^/my-account(/|$)',
	'^/es/carrito-de-compras(/|$)',
	'^/es/caja(/|$)',
	'^/es/mi-cuenta(/|$)',
	'wc-ajax=',
);

$cache_acceptable_files = array( 'wp-comments-popup.php', 'wp-links-opml.php', 'wp-locations.php' );
$cache_rejected_user_agent = array();

// --- Exclusiones por cookie ---
// Matchea nombres de cookie (fragmento/regex): WooCommerce, sesión Woo y
// Polylang (evita mezclar idioma por cookie). Usuarios logueados: abajo.
$wpsc_rejected_cookies = array(
	'woocommerce_',
	'wp_woocommerce_session_',
	'pll_language',
);

// --- Usuarios logueados y query strings ---
// 2 = no cachear ni servir caché a usuarios logueados (cookies de auth).
$wp_cache_not_logged_in = 2;
$wp_cache_make_known_anon = 0;
$wp_cache_anon_only = 0;
// No cachear ni servir peticiones con query string (?add-to-cart, wc-ajax...).
$wp_cache_no_cache_for_get = 1;
// No cachear páginas de los tipos habituales solo por tipo (los filtros de
// URI/cookie y DONOTCACHEPAGE del mu-plugin napt-cache.php hacen el resto).
$wp_cache_pages['search'] = 0;
$wp_cache_pages['feed'] = 0;
$wp_cache_pages['category'] = 0;
$wp_cache_pages['home'] = 0;
$wp_cache_pages['frontpage'] = 0;
$wp_cache_pages['tag'] = 0;
$wp_cache_pages['archives'] = 0;
$wp_cache_pages['pages'] = 0;
$wp_cache_pages['single'] = 0;
$wp_cache_pages['author'] = 0;

// --- Cabeceras y comentarios de diagnóstico ---
$wpsc_served_header = true; // X-WP-Super-Cache: Served ... from PHP
$wp_super_cache_comments = 1;
$wp_supercache_304 = 0;
$wp_supercache_cache_list = 0;
$wpsc_save_headers = 0;
$cache_page_secret = 'napt-wpsc-2026';

// --- Sin depuración persistente (no escribe config ni logs) ---
$wp_super_cache_debug = 0;
$wp_super_cache_advanced_debug = 0;
$wp_cache_debug_level = 5;
$wp_cache_debug_to_file = 0;
$wp_cache_debug_ip = '';
$wp_cache_debug_log = 'napt-cache-debug.log';
$wp_cache_debug_username = '';
$wp_cache_debug_email = '';
$wp_cache_hide_donation = 0;
$wp_cache_hello_world = 0;
$wp_cache_clear_donation = 0;

// --- Mobile / utils (desactivado) ---
$wp_cache_mobile = 0;
$wp_cache_mobile_enabled = 0;
$wp_cache_mobile_whitelist = 'Stand Alone/QNws';
$wp_cache_mobile_browsers = '';
$wp_cache_mobile_prefixes = '';
$wp_cache_plugins_dir = WPCACHEHOME . 'plugins';
$wp_cache_mfunc_enabled = 0;
$wp_cache_front_page_checks = 0;
$wp_cache_front_page_text = '';
$wp_cache_front_page_clear = 0;
$wp_cache_front_page_check = 0;
$wp_cache_front_page_notification = '0';
$wp_cache_disable_utf8 = 0;
$cached_direct_pages = array();
$wp_cache_preload_interval = 600;
$wp_cache_preload_posts = 0;
$wp_cache_preload_on = 0;
$wp_cache_preload_taxonomies = 0;
$wp_cache_preload_email_me = 0;
$wp_cache_preload_email_volume = 'none';
$wpsc_version = 169;
