<?php

/**
 * Plugin Name:  NAPT cache policy (WP Super Cache + Autoptimize)
 * Description:  Configuración por código de la caché del Plan C. Autoptimize
 *               solo minifica CSS (sin agregar/combinar, sin defer/async, sin
 *               tocar JS/HTML). Refuerza DONOTCACHEPAGE en carrito, checkout,
 *               mi cuenta, AJAX/WooCommerce y REST (defensa en profundidad;
 *               WP Super Cache ya los excluye por URI/cookie/config).
 * Version:      1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Configuración forzada de Autoptimize (se aplica aunque la BD tenga otros
 * valores). Valores 'on' = activado; '0' = desactivado (falsy y !== 'on').
 *
 * Solo "Optimize CSS files?" activado: Autoptimize minifica cada hoja de
 * estilos por separado y guarda el resultado en
 * web/app/cache/autoptimize/css/ (volumen de caché). No agrega ni combina
 * CSS/JS, no aplica defer/async, no inline, no toca JS ni HTML.
 *
 * @return array<string, string>
 */
function napt_cache_autoptimize_config(): array {
	return array(
		// HTML: no optimizar.
		'autoptimize_html'                    => '0',
		'autoptimize_html_keepcomments'       => '0',
		'autoptimize_html_minify_inline'      => '0',
		// JS: no optimizar (ni agregar, ni defer/async, ni inline).
		'autoptimize_js'                      => '0',
		'autoptimize_js_aggregate'            => '0',
		'autoptimize_js_defer_not_aggregate'  => '0',
		'autoptimize_js_defer_inline'         => '0',
		'autoptimize_js_include_inline'       => '0',
		'autoptimize_js_forcehead'            => '0',
		'autoptimize_js_justhead'             => '0',
		'autoptimize_js_exclude'              => '',
		// CSS: SOLO minificar (optimize on; agregar/defer/inline off).
		'autoptimize_css'                     => 'on',
		'autoptimize_css_aggregate'           => '0',
		'autoptimize_css_defer'               => '0',
		'autoptimize_css_defer_inline'        => '',
		'autoptimize_css_inline'              => '0',
		'autoptimize_css_include_inline'      => '0',
		'autoptimize_css_datauris'            => '0',
		'autoptimize_css_justhead'            => '0',
		'autoptimize_css_exclude'             => '',
		'autoptimize_minify_excluded'         => 'on',
		// Caché en archivos estáticos .css (nginx los sirve; sin PHP en caché).
		'autoptimize_cache_nogzip'            => 'on',
		'autoptimize_cache_fallback'          => 'on',
		// No optimizar carrito/checkout/mi cuenta; logueados sí (frontend).
		'autoptimize_optimize_logged'         => 'on',
		'autoptimize_optimize_checkout'       => '0',
		'autoptimize_enable_meta_ao_settings' => '0',
		'autoptimize_enable_site_config'      => 'on',
		'autoptimize_cdn_url'                 => '',
	);
}

// 1) Autoptimize: configuración efectiva (array que usa autoptimizeConfig).
add_filter(
	'autoptimize_filter_get_config',
	static function ( $config ) {
		if ( ! is_array( $config ) ) {
			$config = array();
		}

		return array_merge( $config, napt_cache_autoptimize_config() );
	}
);

// 2) Autoptimize: lecturas directas de get_option() (setup/should_buffer/etc.).
foreach ( napt_cache_autoptimize_config() as $napt_ao_option => $napt_ao_value ) {
	add_filter(
		"pre_option_{$napt_ao_option}",
		static function () use ( $napt_ao_value ) {
			return $napt_ao_value;
		}
	);
}

/**
 * Refuerzo DONOTCACHEPAGE (WP Super Cache) para peticiones que nunca deben
 * entrar en caché aunque fallara una regla de URI/cookie:
 *  - AJAX de WordPress, wc-ajax de WooCommerce y REST.
 *  - Carrito, checkout y mi cuenta de WooCommerce (EN y ES por traducción).
 */
add_action(
	'init',
	static function () {
		if ( defined( 'DONOTCACHEPAGE' ) ) {
			return;
		}

		$is_ajax = ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo se comprueba la presencia del parámetro.
		$is_wc_ajax = isset( $_GET['wc-ajax'] );
		$is_rest    = ( defined( 'REST_REQUEST' ) && REST_REQUEST );

		if ( $is_ajax || $is_wc_ajax || $is_rest ) {
			define( 'DONOTCACHEPAGE', true );
		}
	},
	0
);

add_action(
	'template_redirect',
	static function () {
		if ( defined( 'DONOTCACHEPAGE' ) ) {
			return;
		}

		$excluded = false;
		foreach ( array( 'is_cart', 'is_checkout', 'is_account_page' ) as $napt_cond ) {
			if ( function_exists( $napt_cond ) && $napt_cond() ) {
				$excluded = true;
				break;
			}
		}

		if ( $excluded ) {
			define( 'DONOTCACHEPAGE', true );
		}
	},
	0
);
