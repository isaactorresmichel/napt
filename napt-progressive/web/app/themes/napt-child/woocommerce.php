<?php
/**
 * Port de `woocommerce.php` de A. WooCommerce se instala en C-07; sin plugin
 * este template no imprime nada (no se inventa markup de tienda).
 */

get_header();

if (function_exists('woocommerce_content')) {
    woocommerce_content();
}

get_footer();
