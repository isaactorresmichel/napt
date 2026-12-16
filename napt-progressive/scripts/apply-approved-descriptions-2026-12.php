<?php
/**
 * Aplica de forma idempotente las descripciones aprobadas (2026-12) de los 6
 * productos nuevos de fuerza y natación (EN/ES) en la BD local de C.
 *
 * - Localiza cada producto por slug + idioma y comprueba que el ID coincide.
 * - Guarda el texto en 2 párrafos (<p>…</p>) sin tocar precios ni otros campos.
 * - #187 (metabolic-consultation EN) NO se modifica y debe quedar vacío.
 * - No toca A, archived/, droplet/preview ni archivos originales.
 *
 * Uso (local, sin bind mounts):
 *   docker exec -i -u www-data napt-progressive-dev-php-fpm \
 *     wp --path=/var/www/html/web/wp eval-file /dev/stdin \
 *     < napt-progressive/scripts/apply-approved-descriptions-2026-12.php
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

$napt_ad_errors = [];

function napt_ad_out($msg)
{
    echo $msg . "\n";
}

function napt_ad_err($msg)
{
    global $napt_ad_errors;
    $napt_ad_errors[] = $msg;
    echo "  ! ERROR: " . $msg . "\n";
}

function napt_ad_find_post_by_slug($slug, $lang)
{
    global $wpdb;
    $ids = $wpdb->get_col($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_name = %s AND post_status NOT IN ('auto-draft','inherit','trash') ORDER BY ID",
        $slug
    ));
    foreach ($ids as $id) {
        $id = (int) $id;
        if (pll_get_post_language($id) === $lang) {
            return $id;
        }
    }

    return 0;
}

/**
 * Construye el HTML de 2 párrafos a partir de los dos párrafos en texto plano.
 */
function napt_ad_html($p1, $p2)
{
    return '<p>' . htmlspecialchars($p1, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>' . "\n"
        . '<p>' . htmlspecialchars($p2, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
}

$napt_ad_specs = [
    [
        'id'   => 167,
        'slug' => 'monthly-online-strength-training',
        'lang' => 'en',
        'p1'   => 'A monthly online strength training program designed to help you get stronger, whether your goal is getting in shape, toning up or preparing for your next race.',
        'p2'   => 'The program is adapted to your level and goals, and I am here to help you succeed!',
    ],
    [
        'id'   => 168,
        'slug' => 'entrenamiento-mensual-de-fuerza',
        'lang' => 'es',
        'p1'   => 'Entrenamiento mensual de fuerza en línea diseñado para ayudarte a fortalecer tu cuerpo, ya sea que quieras ponerte en forma, tonificar o prepararte para tu siguiente carrera.',
        'p2'   => 'El programa se adapta a tu nivel y objetivos, y estoy aquí para ayudarte a que tengas el mayor de los éxitos.',
    ],
    [
        'id'   => 169,
        'slug' => 'swimming-coaching-1-session',
        'lang' => 'en',
        'p1'   => 'One on one swimming coaching focused on improving your technique and working towards your goals in the water, adapted to your level and needs.',
        'p2'   => 'Whether you are just starting out or preparing for your next race, I am here to help you succeed!',
    ],
    [
        'id'   => 170,
        'slug' => 'sesion-personalizada-de-natacion',
        'lang' => 'es',
        'p1'   => 'Sesión personalizada de natación enfocada en mejorar tu técnica y trabajar hacia tus objetivos en el agua, adaptada a tu nivel y necesidades.',
        'p2'   => 'Ya sea que estés empezando o preparándote para tu siguiente competencia, estoy aquí para ayudarte a que tengas el mayor de los éxitos.',
    ],
    [
        'id'   => 171,
        'slug' => 'one-on-one-swimming-coaching-10-sessions',
        'lang' => 'en',
        'p1'   => 'Ten one-on-one swimming coaching sessions to work consistently on your technique and build towards your goals in the water, at your own level and pace.',
        'p2'   => 'Each session is tailored to you, whether you are just starting out or preparing for your next race. I am here to help you succeed!',
    ],
    [
        'id'   => 172,
        'slug' => 'sesion-personalizada-de-natacion-10-sesiones',
        'lang' => 'es',
        'p1'   => 'Diez sesiones personalizadas de natación para trabajar de forma constante tu técnica y avanzar hacia tus objetivos en el agua, a tu propio nivel y ritmo.',
        'p2'   => 'Cada sesión está adaptada a ti, ya sea que estés empezando o preparándote para tu siguiente competencia. Estoy aquí para ayudarte a que tengas el mayor de los éxitos.',
    ],
];

napt_ad_out('== Descripciones aprobadas 2026-12 -> productos locales C ==');

foreach ($napt_ad_specs as $spec) {
    $id = napt_ad_find_post_by_slug($spec['slug'], $spec['lang']);
    if (!$id) {
        napt_ad_err("Producto no encontrado por slug/idioma: {$spec['slug']} ({$spec['lang']})");
        continue;
    }
    if ($id !== (int) $spec['id']) {
        napt_ad_err("ID inesperado para {$spec['slug']} ({$spec['lang']}): encontrado #{$id}, esperado #{$spec['id']}");
        continue;
    }

    $target = napt_ad_html($spec['p1'], $spec['p2']);
    $current = (string) get_post_field('post_content', $id);

    if (trim($current) === trim($target)) {
        napt_ad_out("  = producto #{$id} {$spec['slug']} ({$spec['lang']}) ya tiene la descripción aprobada");
    } else {
        // Actualización directa de post_content: evita hooks de guardado que
        // sincronizan metadatos (p. ej. precios EN↔ES de Polylang-WooCommerce).
        global $wpdb;
        $res = $wpdb->update(
            $wpdb->posts,
            ['post_content' => $target, 'post_modified' => current_time('mysql')],
            ['ID' => $id],
            ['%s', '%s'],
            ['%d']
        );
        if ($res === false) {
            napt_ad_err("No se pudo actualizar #{$id} {$spec['slug']}: " . $wpdb->last_error);
            continue;
        }
        if (function_exists('wc_delete_product_transients')) {
            wc_delete_product_transients($id);
        }
        if (function_exists('clean_post_cache')) {
            clean_post_cache($id);
        }
        napt_ad_out("  ✓ producto #{$id} {$spec['slug']} ({$spec['lang']}): descripción aplicada");
    }

    // Verificación inmediata tras guardar.
    $saved = (string) get_post_field('post_content', $id);
    if (trim($saved) !== trim($target)) {
        napt_ad_err("Verificación fallida en #{$id} {$spec['slug']} tras guardar");
    }
}

// #187 debe permanecer vacío (no se aplica la descripción de Metabolic consultation EN).
$id_187 = napt_ad_find_post_by_slug('metabolic-consultation', 'en');
if (!$id_187) {
    napt_ad_err('No se encontró metabolic-consultation (en) para comprobar #187');
} else {
    if ($id_187 !== 187) {
        napt_ad_err("ID inesperado para metabolic-consultation (en): #{$id_187}");
    }
    $desc_187 = (string) get_post_field('post_content', $id_187);
    if (trim($desc_187) !== '') {
        napt_ad_err("metabolic-consultation EN (#{$id_187}) no está vacío; no se modifica en este script");
    } else {
        napt_ad_out("  = #{$id_187} metabolic-consultation (en) permanece vacío");
    }
}

if ($napt_ad_errors) {
    echo "\n== RESULTADO: " . count($napt_ad_errors) . " error(es) ==\n";
    foreach ($napt_ad_errors as $error) {
        echo " - {$error}\n";
    }
    exit(1);
}

echo "\n== OK: 6/6 descripciones aprobadas aplicadas de forma idempotente ==\n";
