<?php

/**
 * NAPT Child — funciones base del tema hijo de GeneratePress (Plan C).
 *
 * C-02-04: se neutraliza el CSS del padre y se cargan los assets legacy
 * (C-03-01). El diseño 1:1 lo aporta `assets/css/main.css`, copiado de
 * A (`themes/napt/dist/css/main.css`, Bootstrap 3.4.1 + tema + FontAwesome).
 * No se reescribe ni se rediseña: cualquier ajuste va en `style.css`.
 */

defined('ABSPATH') || exit;

define('NAPT_CHILD_VERSION', '0.2.0');
define('NAPT_LEGACY_ASSETS_VERSION', '1.0.0');

/**
 * Neutraliza los estilos del tema padre.
 *
 * Prioridad 100: se ejecuta después de que GeneratePress registre sus hojas.
 * El CSS legacy sustituye por completo al del padre (1:1 con A).
 */
add_action('wp_enqueue_scripts', function () {
    foreach ([
        'generate-style',
        'generate-style-grid',
        'generate-fonts',
        'generate-google-fonts',
        'generate-child',
    ] as $handle) {
        wp_dequeue_style($handle);
    }
}, 100);

/**
 * Carga CSS/JS legacy desde el tema hijo, con la misma dependencia que A
 * (`main.js` requiere jQuery y va en el footer).
 */
add_action('wp_enqueue_scripts', function () {
    $uri = get_stylesheet_directory_uri();

    wp_enqueue_style(
        'napt-legacy-main',
        $uri . '/assets/css/main.css',
        [],
        NAPT_LEGACY_ASSETS_VERSION
    );

    wp_enqueue_style(
        'napt-child',
        get_stylesheet_uri(),
        ['napt-legacy-main'],
        NAPT_CHILD_VERSION
    );

    wp_enqueue_script(
        'napt-legacy-main',
        $uri . '/assets/js/main.js',
        ['jquery'],
        NAPT_LEGACY_ASSETS_VERSION,
        true
    );
}, 20);

/**
 * V-03: paridad de categorías WooCommerce con A (`lib/setup.php`).
 *
 * A pinta la descripción del término y un título con la primera palabra en
 * `<span>`; WooCommerce 11 ya no lo hace por defecto.
 */
add_action('woocommerce_after_subcategory_title', function (WP_Term $category) {
    echo "<p>{$category->description}</p>";
}, 20);

remove_action('woocommerce_shop_loop_subcategory_title', 'woocommerce_template_loop_category_title');

add_action('woocommerce_shop_loop_subcategory_title', function (WP_Term $category) {
    ?>
    <h2 class="woocommerce-loop-category__title">
        <?php
        if ($title = explode(' ', $category->name)) {
            $title[0] = "<span>{$title[0]}</span>";
        }

        $title = implode(' ', $title);
        echo $title;

        if ($category->count > 0) {
            echo apply_filters('woocommerce_subcategory_count_html', ' <mark class="count">(' . $category->count . ')</mark>', $category);
        }
        ?>
    </h2>
    <?php
});

/**
 * V-11 / D-61: A usaba un thumbnail de 450×450; las meta DFI apuntan a
 * `-450x450.jpg`. Se registra el tamaño para regenerar esas derivadas.
 */
add_action('after_setup_theme', function () {
    add_image_size('450x450', 450, 450, true);
});

/**
 * C-04-03: locations de menú del legacy.
 *
 * A solo registraba `primary_navigation`; footer y redes se añaden aquí para
 * no crear contenido: la asignación de menús llega en C-08/C-09.
 */
add_action('after_setup_theme', function () {
    register_nav_menus([
        'primary_navigation' => __('Primary Navigation', 'napt-child'),
        'footer_navigation'  => __('Footer Navigation', 'napt-child'),
        'social_navigation'  => __('Social Navigation', 'napt-child'),
    ]);
});

/**
 * C-04-05: sidebars del legacy (`lib/setup.php` de A).
 */
add_action('widgets_init', function () {
    $shared = [
        'before_widget' => '<section class="widget %1$s %2$s">',
        'after_widget'  => '</section>',
        'before_title'  => '<h3>',
        'after_title'   => '</h3>',
    ];

    register_sidebar($shared + [
        'name' => __('Primary', 'napt-child'),
        'id'   => 'sidebar-primary',
    ]);

    register_sidebar($shared + [
        'name' => __('Footer', 'napt-child'),
        'id'   => 'sidebar-footer',
    ]);

    register_sidebar($shared + [
        'name' => __('Contact', 'napt-child'),
        'id'   => 'contact-region',
    ]);
});

/**
 * Construye el href de contacto del footer sin inventar valores.
 *
 * @param string $scheme `mailto` o `tel`.
 * @param string $value  Valor guardado en theme mod.
 */
function napt_footer_contact_href($scheme, $value)
{
    if (!$value) {
        return '';
    }

    if ('mailto' === $scheme) {
        return 'mailto:' . sanitize_email($value);
    }

    $digits = preg_replace('/[^0-9+]/', '', $value);

    return $digits ? 'tel:' . $digits : '';
}

/**
 * Títulos de página — port de `lib/titles.php` de A.
 */
function napt_title()
{
    if (is_home()) {
        if (get_option('page_for_posts', true)) {
            return get_the_title(get_option('page_for_posts', true));
        }

        return __('Latest Posts', 'napt-child');
    }

    if (is_archive()) {
        return get_the_archive_title();
    }

    if (is_search()) {
        return sprintf(__('Search Results for %s', 'napt-child'), get_search_query());
    }

    if (is_404()) {
        return __('Not Found', 'napt-child');
    }

    return get_the_title();
}

/**
 * V-08: determina si la vista actual lleva sidebar.
 *
 * Port de `Setup\display_sidebar()` de A (`lib/setup.php`): la sidebar solo se
 * muestra en vistas WooCommerce (shop, producto y taxonomías de producto).
 */
function napt_display_sidebar()
{
    static $display;

    isset($display) || $display = in_array(true, [
        function_exists('is_woocommerce') && is_woocommerce(),
    ], true);

    return apply_filters('sage/display_sidebar', $display);
}

/**
 * C-05-07: mismo "Continued" del listado/blog que A (`lib/extras.php`).
 */
add_filter('excerpt_more', function () {
    return ' &hellip; <a href="' . get_permalink() . '">' . __('Continued', 'napt-child') . '</a>';
}, 20); // Prioridad 20: GeneratePress registra su "Read more" en 10 al cargar el padre.

/**
 * C-05: clases de body de A (`lib/extras.php`).
 *
 * Añade el slug de la página/post. Es necesario para el CSS legacy y para que
 * `footer.php` oculte `#footer-top` en contact, videos, blog y single-post.
 */
add_filter('body_class', function ($classes) {
    if (is_single() || (is_page() && !is_front_page())) {
        $slug = basename(get_permalink());

        if ($slug && !in_array($slug, $classes, true)) {
            $classes[] = $slug;
        }
    }

    if (napt_display_sidebar() && !in_array('sidebar-primary', $classes, true)) {
        $classes[] = 'sidebar-primary';
    }

    return $classes;
});

/**
 * D-04/D-09: aviso bilingüe de moneda visible solo donde hay precio visible.
 */
function napt_currency_notice_text()
{
    $lang = function_exists('pll_current_language') ? pll_current_language() : '';

    if ($lang === 'es') {
        return 'Precios en USD';
    }

    if ($lang === '' && strpos(get_locale(), 'es') === 0) {
        return 'Precios en USD';
    }

    return 'Prices are in USD';
}

function napt_currency_notice_html()
{
    return '<p class="napt-usd-notice">' . esc_html(napt_currency_notice_text()) . '</p>';
}

function napt_product_has_visible_price($product)
{
    if (!$product instanceof WC_Product) {
        return false;
    }

    if (get_post_meta($product->get_id(), '_napt_enquire_text', true) !== '') {
        return false;
    }

    $price = $product->get_price();

    return $price !== '' && $price !== null;
}

add_action('woocommerce_before_shop_loop', function () {
    if (!function_exists('is_shop') || (!is_shop() && !is_product_taxonomy())) {
        return;
    }

    // Services/Shop en modo solo subcategorías: no hay precios visibles.
    if (function_exists('woocommerce_get_loop_display_mode') && woocommerce_get_loop_display_mode() === 'subcategories') {
        return;
    }

    global $wp_query;

    if (empty($wp_query->posts)) {
        return;
    }

    foreach ($wp_query->posts as $post) {
        $post_id = is_object($post) && isset($post->ID) ? $post->ID : (int) $post;
        if (napt_product_has_visible_price(wc_get_product($post_id))) {
            echo napt_currency_notice_html();
            return;
        }
    }
}, 16);

add_action('woocommerce_single_product_summary', function () {
    global $product;

    if (napt_product_has_visible_price($product)) {
        echo napt_currency_notice_html();
    }
}, 15);

add_action('woocommerce_before_cart', function () {
    if (function_exists('WC') && WC()->cart && !WC()->cart->is_empty()) {
        echo napt_currency_notice_html();
    }
}, 15);

add_action('woocommerce_before_checkout_form', function ($checkout = null) {
    if (function_exists('WC') && WC()->cart && !WC()->cart->is_empty()) {
        echo napt_currency_notice_html();
    }
}, 15);

/**
 * F-07/D-06: servicios sin precio muestran «Enquire for more information and price».
 */
add_filter('woocommerce_get_price_html', function ($price_html, $product) {
    if ($product instanceof WC_Product) {
        $enquire = get_post_meta($product->get_id(), '_napt_enquire_text', true);
        if ($enquire !== '') {
            return '<span class="napt-enquire-text">' . esc_html($enquire) . '</span>';
        }
    }

    return $price_html;
}, 20, 2);
