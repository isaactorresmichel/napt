<?php
/**
 * Integra de forma idempotente las 12 fotos RV (lote 2026-12) en la biblioteca
 * de medios local de C y las asigna a productos/categorías (imágenes destacadas
 * y thumbnails de categoría).
 *
 * Uso (local, sin bind mounts): lo invoca apply-photos-2026-12.sh, que copia
 * los JPG preparados desde napt-progressive/content/media/2026/12/ al
 * contenedor y ejecuta este archivo con wp eval-file como www-data.
 *
 * No modifica textos, precios, A, archived/ ni archivos originales.
 */

if (!defined('ABSPATH')) {
    fwrite(STDERR, "Ejecutar con wp eval-file\n");
    exit(1);
}

if (!function_exists('wc_get_product') || !function_exists('pll_get_post_language')) {
    fwrite(STDERR, "ERROR: WooCommerce y Polylang deben estar activos.\n");
    exit(1);
}

wp_set_current_user(1);

$napt_ph_src_dir = getenv('NAPT_PHOTOS_SRC_DIR') ?: '/tmp/napt-photos-2026-12';
$napt_ph_errors = [];

function napt_ph_out($msg)
{
    echo $msg . "\n";
}

function napt_ph_err($msg)
{
    global $napt_ph_errors;
    $napt_ph_errors[] = $msg;
    echo "  ! ERROR: " . $msg . "\n";
}

function napt_ph_find_post($post_type, $slug, $lang = null)
{
    global $wpdb;
    $ids = $wpdb->get_col($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_name = %s AND post_status NOT IN ('auto-draft','inherit','trash') ORDER BY ID",
        $post_type,
        $slug
    ));
    foreach ($ids as $id) {
        $id = (int) $id;
        if ($lang === null || pll_get_post_language($id) === $lang) {
            return $id;
        }
    }

    return 0;
}

function napt_ph_find_term($slug, $lang = null)
{
    $terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
    if (is_wp_error($terms)) {
        return 0;
    }
    foreach ($terms as $term) {
        if ($term->slug !== $slug) {
            continue;
        }
        if ($lang === null || pll_get_term_language($term->term_id) === $lang) {
            return (int) $term->term_id;
        }
    }

    return 0;
}

function napt_ph_find_attachment($slug)
{
    $ids = get_posts([
        'post_type'      => 'attachment',
        'post_status'    => 'inherit',
        'posts_per_page' => 1,
        'orderby'        => 'ID',
        'order'          => 'ASC',
        'fields'         => 'ids',
        'meta_key'       => '_napt_photo_slug',
        'meta_value'     => $slug,
    ]);

    return $ids ? (int) $ids[0] : 0;
}

/**
 * Copia el archivo al volumen de uploads, crea/actualiza el attachment y
 * devuelve el ID (0 si hay error).
 */
function napt_ph_upsert_attachment($photo, $src_dir)
{
    $slug = $photo['slug'];
    $file = $photo['file'];
    $src  = trailingslashit($src_dir) . $file;
    if (!is_readable($src)) {
        napt_ph_err("No existe el archivo preparado: {$src}");
        return 0;
    }

    $upload = wp_upload_dir();
    if (!empty($upload['error'])) {
        napt_ph_err("wp_upload_dir: " . $upload['error']);
        return 0;
    }

    $rel  = '2026/12/' . $file;
    $dest = trailingslashit($upload['basedir']) . $rel;
    wp_mkdir_p(dirname($dest));

    $src_md5 = md5_file($src);
    $changed = !file_exists($dest) || md5_file($dest) !== $src_md5;
    if ($changed) {
        if (!copy($src, $dest)) {
            napt_ph_err("No se pudo copiar {$file} a uploads");
            return 0;
        }
        @chmod($dest, 0644);
    }

    $att_id = napt_ph_find_attachment($slug);
    if (!$att_id) {
        $args = [
            'post_title'     => $photo['title'],
            'post_name'      => sanitize_title($photo['name']),
            'post_mime_type' => 'image/jpeg',
            'post_status'    => 'inherit',
            'post_content'   => '',
            'post_excerpt'   => '',
        ];
        $att_id = wp_insert_attachment($args, $dest, 0, true);
        if (is_wp_error($att_id)) {
            napt_ph_err("wp_insert_attachment {$file}: " . $att_id->get_error_message());
            return 0;
        }
        $att_id = (int) $att_id;
        update_post_meta($att_id, '_wp_attached_file', $rel);
        napt_ph_out("  + attachment creado: #{$att_id} {$rel}");
    } else {
        napt_ph_out("  = attachment existente: #{$att_id} {$rel}");
    }

    require_once ABSPATH . 'wp-admin/includes/image.php';
    $meta = wp_get_attachment_metadata($att_id);
    $needs_meta = $changed
        || empty($meta['sizes']['woocommerce_thumbnail'])
        || empty($meta['sizes']['woocommerce_single'])
        || empty($meta['sizes']['woocommerce_gallery_thumbnail']);
    if ($needs_meta) {
        $generated = wp_generate_attachment_metadata($att_id, $dest);
        if (is_wp_error($generated) || empty($generated)) {
            napt_ph_err("No se generó metadata para {$file}");
        } else {
            wp_update_attachment_metadata($att_id, $generated);
            napt_ph_out("    ✓ derivadas generadas ({$generated['width']}x{$generated['height']})");
        }
    }

    update_post_meta($att_id, '_napt_photo_slug', $slug);
    update_post_meta($att_id, '_napt_photo_rv', $photo['rv']);
    update_post_meta($att_id, '_napt_photos_2026_12', '1');
    update_post_meta($att_id, '_napt_photos_source_md5', $src_md5);
    update_post_meta($att_id, '_wp_attachment_image_alt', $photo['alt']);

    return $att_id;
}

function napt_ph_assign_product($slug, $lang, $att_id, $rv)
{
    $post_id = napt_ph_find_post('product', $slug, $lang);
    if (!$post_id) {
        napt_ph_err("Producto no encontrado: {$slug} ({$lang})");
        return;
    }
    $old = (int) get_post_thumbnail_id($post_id);
    if ($old === $att_id) {
        napt_ph_out("    = producto #{$post_id} {$slug} ({$lang}) ya usa #{$att_id}");
    } else {
        set_post_thumbnail($post_id, $att_id);
        if ((int) get_post_thumbnail_id($post_id) !== $att_id) {
            update_post_meta($post_id, '_thumbnail_id', $att_id);
        }
        napt_ph_out("    ✓ producto #{$post_id} {$slug} ({$lang}): imagen #{$old} -> #{$att_id}");
    }
    update_post_meta($post_id, '_napt_photo_rv', $rv);
    if (function_exists('wc_delete_product_transients')) {
        wc_delete_product_transients($post_id);
    }
}

function napt_ph_assign_term($slug, $lang, $att_id, $rv)
{
    $term_id = napt_ph_find_term($slug, $lang);
    if (!$term_id) {
        napt_ph_err("Término no encontrado: {$slug} ({$lang})");
        return;
    }
    $old = (int) get_term_meta($term_id, 'thumbnail_id', true);
    if ($old === $att_id) {
        napt_ph_out("    = término #{$term_id} {$slug} ({$lang}) ya usa #{$att_id}");
    } else {
        update_term_meta($term_id, 'thumbnail_id', $att_id);
        napt_ph_out("    ✓ término #{$term_id} {$slug} ({$lang}): thumbnail #{$old} -> #{$att_id}");
    }
    update_term_meta($term_id, '_napt_photo_rv', $rv);
}

$napt_ph_photos = [
    [
        'rv'      => 'RV-01',
        'file'    => 'carla-multisport-running-event.jpg',
        'slug'    => 'carla-multisport-running-event',
        'name'    => 'carla multisport running event',
        'title'   => 'Carla running at a multisport event',
        'alt'     => 'Carla running at a multisport event on a blue carpet course',
        'products' => [
            ['monthly-fee-multisport-coaching-paired-with-strength-training', 'en'],
        ],
        'terms'    => [],
    ],
    [
        'rv'      => 'RV-02',
        'file'    => 'carla-running-road-blue-kit.jpg',
        'slug'    => 'carla-running-road-blue-kit',
        'name'    => 'carla running road blue kit',
        'title'   => 'Carla running on a road in a blue kit',
        'alt'     => 'Carla running on a tree-lined road in a blue racing kit',
        'products' => [
            ['monthly-fee-for-more-than-1-race-program-all-online', 'en'],
            ['programa-mensual-running', 'es'],
        ],
        'terms'    => [
            ['running', 'en'],
            ['coaching-de-running', 'es'],
        ],
    ],
    [
        'rv'      => 'RV-03',
        'file'    => 'open-water-swimmer-exiting-lake.jpg',
        'slug'    => 'open-water-swimmer-exiting-lake',
        'name'    => 'open water swimmer exiting lake',
        'title'   => 'Open water swimmer exiting the water',
        'alt'     => 'Swimmer in a yellow cap exiting open water during a triathlon',
        'products' => [
            ['one-on-one-swimming-coaching-10-sessions', 'en'],
            ['sesion-personalizada-de-natacion-10-sesiones', 'es'],
        ],
        'terms'    => [],
    ],
    [
        'rv'      => 'RV-04',
        'file'    => 'women-running-group-park.jpg',
        'slug'    => 'women-running-group-park',
        'name'    => 'women running group park',
        'title'   => 'Group of women running in a park',
        'alt'     => 'Group of women running together in a park',
        'products' => [
            ['monthly-fee-running-coaching-complete-bundle-running-strength-nutrition', 'en'],
            ['programa-mensual-paquete-completo-running', 'es'],
        ],
        'terms'    => [],
    ],
    [
        'rv'      => 'RV-05',
        'file'    => 'trail-runner-snowy-forest.jpg',
        'slug'    => 'trail-runner-snowy-forest',
        'name'    => 'trail runner snowy forest',
        'title'   => 'Trail runner on a snowy forest path',
        'alt'     => 'Trail runner on a snowy forest path',
        'products' => [
            ['running-analysis-55-minutes', 'en'],
            ['analisis-de-tecnica-de-carrera-55-minutos', 'es'],
        ],
        'terms'    => [],
    ],
    [
        'rv'      => 'RV-06',
        'file'    => 'runners-sunrise-grass-field.jpg',
        'slug'    => 'runners-sunrise-grass-field',
        'name'    => 'runners sunrise grass field',
        'title'   => 'Two runners training at sunrise',
        'alt'     => 'Two runners training on a grass field at sunrise',
        'products' => [
            ['monthly-fee-running-coaching-paired-with-strength-training', 'en'],
        ],
        'terms'    => [],
    ],
    [
        'rv'      => 'RV-07',
        'file'    => 'runner-blue-track.jpg',
        'slug'    => 'runner-blue-track',
        'name'    => 'runner blue track',
        'title'   => 'Runner on a blue track',
        'alt'     => 'Runner on a blue athletics track',
        'products' => [
            ['monthly-fee-running-coaching-paired-with-nutrition', 'en'],
            ['programa-mensual-running-acompanado-de-nutricion', 'es'],
        ],
        'terms'    => [],
    ],
    [
        'rv'      => 'RV-08',
        'file'    => 'swimmer-wetsuit-open-water.jpg',
        'slug'    => 'swimmer-wetsuit-open-water',
        'name'    => 'swimmer wetsuit open water',
        'title'   => 'Swimmer in a wetsuit leaving open water',
        'alt'     => 'Swimmer in a wetsuit running out of open water',
        'products' => [],
        'terms'    => [
            ['multisport-coaching', 'en'],
            ['coaching-de-multisport', 'es'],
        ],
    ],
    [
        'rv'      => 'RV-09',
        'file'    => 'carla-team-canada-bridge.jpg',
        'slug'    => 'carla-team-canada-bridge',
        'name'    => 'carla team canada bridge',
        'title'   => 'Carla in Team Canada kit on a bridge',
        'alt'     => 'Carla in Team Canada racing kit running across a bridge',
        'products' => [
            ['monthly-fee-multisport-coaching', 'en'],
            ['programa-mensual-multisport', 'es'],
        ],
        'terms'    => [],
    ],
    [
        'rv'      => 'RV-10',
        'file'    => 'carla-team-canada-bridge-portrait.jpg',
        'slug'    => 'carla-team-canada-bridge-portrait',
        'name'    => 'carla team canada bridge portrait',
        'title'   => 'Carla in Team Canada kit racing on a bridge',
        'alt'     => 'Carla in Team Canada racing kit running on a bridge',
        'products' => [
            ['monthly-fee-multisport-coaching-complete-bundle', 'en'],
            ['programa-mensual-paquete-completo-multisport', 'es'],
        ],
        'terms'    => [],
    ],
    [
        'rv'      => 'RV-11',
        'file'    => 'indoor-swimming-pool-lanes.jpg',
        'slug'    => 'indoor-swimming-pool-lanes',
        'name'    => 'indoor swimming pool lanes',
        'title'   => 'Indoor swimming pool lanes',
        'alt'     => 'Indoor swimming pool with marked training lanes',
        'products' => [
            ['swimming-coaching-1-session', 'en'],
            ['sesion-personalizada-de-natacion', 'es'],
        ],
        'terms'    => [],
    ],
    [
        'rv'      => 'RV-12',
        'file'    => 'carla-team-canada-waterfront.jpg',
        'slug'    => 'carla-team-canada-waterfront',
        'name'    => 'carla team canada waterfront',
        'title'   => 'Carla in Team Canada kit on the waterfront',
        'alt'     => 'Carla in Team Canada racing kit running along the waterfront',
        'products' => [
            ['monthly-fee-multisport-coaching-paired-with-nutrition', 'en'],
            ['programa-mensual-multisport-acompanado-de-nutricion', 'es'],
        ],
        'terms'    => [],
    ],
];

napt_ph_out('== Fotos RV 2026-12 -> medios locales C ==');
$napt_ph_done = 0;

foreach ($napt_ph_photos as $photo) {
    napt_ph_out("· {$photo['rv']} {$photo['file']}");
    $att_id = napt_ph_upsert_attachment($photo, $napt_ph_src_dir);
    if (!$att_id) {
        continue;
    }
    foreach ($photo['products'] as $target) {
        napt_ph_assign_product($target[0], $target[1], $att_id, $photo['rv']);
    }
    foreach ($photo['terms'] as $target) {
        napt_ph_assign_term($target[0], $target[1], $att_id, $photo['rv']);
    }
    $napt_ph_done++;
}

if ($napt_ph_errors) {
    echo "\n== RESULTADO: {$napt_ph_done} fotos procesadas, " . count($napt_ph_errors) . " error(es) ==\n";
    foreach ($napt_ph_errors as $error) {
        echo " - {$error}\n";
    }
    exit(1);
}

echo "\n== OK: {$napt_ph_done}/12 fotos integradas de forma idempotente ==\n";
