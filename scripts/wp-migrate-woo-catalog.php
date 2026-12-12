<?php
/**
 * NAPT — Migración del catálogo WooCommerce de A a B (Ola 3, fases 2–3).
 *
 * Uso (dentro de B, con WP-CLI en el contenedor):
 *
 *   docker compose exec -T -u www-data php-fpm wp --path=/var/www/html/web/wp \
 *     eval-file /ruta/wp-migrate-woo-catalog.php /ruta/napt-products.json
 *
 * El segundo argumento es el inventario JSON de A (productos, categorías y
 * pares EN/ES). Si se omite, se usa la variable `NAPT_WOO_INVENTORY` o, por
 * defecto, `/tmp/napt-products.json`. El script es idempotente por slug: crea o
 * actualiza términos y productos, y no borra contenido.
 *
 * Requisitos y límites:
 * - Ejecutar solo en B. No toca A.
 * - Los IDs de páginas (6, 26, 27) y el mapa de adjuntos corresponden al estado
 *   verificado el 2026-12-12; en una BD nueva hay que revisarlos.
 * - No contiene credenciales, rutas personales ni PII.
 * - Los productos sin `_price` en A se crean sin precio; el ES asistido 151 se
 *   marca `assisted_pending_editorial` para revisión editorial.
 */
if (!defined('WP_CLI') || !WP_CLI) { fwrite(STDERR, "Solo WP-CLI\n"); exit(1); }

$inventory = $args[0] ?? (getenv('NAPT_WOO_INVENTORY') ?: '/tmp/napt-products.json');
if (!is_readable($inventory)) {
    fwrite(STDERR, "No se puede leer el inventario: $inventory\n");
    exit(1);
}
$data = json_decode(file_get_contents($inventory), true);
if (!is_array($data)) {
    fwrite(STDERR, "Inventario JSON inválido: $inventory\n");
    exit(1);
}
$report = ['pages' => [], 'categories' => [], 'products' => [], 'pairs' => [], 'errors' => []];

$img_map = [
    '216' => 99, '181' => 100, '180' => 101, '182' => 102, '184' => 103,
    '183' => 104, '185' => 105, '50' => 106, '172' => 107, '179' => 108,
    '175' => 109, '176' => 110, '174' => 111, '51' => 112, '110' => 113,
];

/* ---------- 1. Páginas, rutas y Polylang ---------- */
// Estado verificado: 26 Services EN (shop page) <-> 27 Servicios ES; 6 Shop EN
// como página separada vacía (equivalente a la 126 de A).
foreach ([6, 26, 27] as $id) {
    if (!get_post($id)) { $report['errors'][] = "Falta la página $id"; }
}

// 26: shop archive EN en /services/ (la shop page de WooCommerce).
wp_update_post(['ID' => 26, 'post_title' => 'Services', 'post_name' => 'services', 'post_status' => 'publish', 'post_content' => '']);
// 27: traducción ES de la shop page en /es/servicios/.
wp_update_post(['ID' => 27, 'post_title' => 'Servicios', 'post_name' => 'servicios', 'post_status' => 'publish', 'post_content' => '']);
// 6: /shop/ página separada vacía (como A 126).
wp_update_post(['ID' => 6, 'post_title' => 'Shop', 'post_name' => 'shop', 'post_status' => 'publish', 'post_content' => '']);

pll_set_post_language(6, 'en');
pll_set_post_language(26, 'en');
pll_set_post_language(27, 'es');

// 6 queda sin traducción; 26 <-> 27 son el par de la shop page.
pll_save_post_translations(['en' => 6]);
pll_save_post_translations(['en' => 26, 'es' => 27]);

update_option('woocommerce_shop_page_id', 26);

$report['pages'] = [
    'shop_page_id' => get_option('woocommerce_shop_page_id'),
    '26' => ['slug' => get_post_field('post_name', 26), 'title' => get_post_field('post_title', 26), 'lang' => pll_get_post_language(26), 'tr' => pll_get_post_translations(26), 'permalink' => get_permalink(26)],
    '27' => ['slug' => get_post_field('post_name', 27), 'title' => get_post_field('post_title', 27), 'lang' => pll_get_post_language(27), 'tr' => pll_get_post_translations(27), 'permalink' => get_permalink(27)],
    '6'  => ['slug' => get_post_field('post_name', 6),  'title' => get_post_field('post_title', 6),  'lang' => pll_get_post_language(6),  'tr' => pll_get_post_translations(6),  'permalink' => get_permalink(6)],
];

/* ---------- 2. Categorías ---------- */
$cat_img = [
    'entrenamiento-personal' => 111,
    'personal-training' => 111,
    'coaching-de-running' => 109,
    'running' => 109,
    'consulta-de-nutricion' => 107,
    'nutrition-coaching' => 107,
    'otros-servicios' => 108,
    'other-services' => 108,
];
$cat_id = [];
$cat_by_slug = [];
foreach ($data['categories'] as $term) {
    $slug = $term['slug'];
    if (in_array($slug, ['uncategorized', 'sin-categoria'], true)) { continue; }
    $desc = trim(str_replace('carreara', 'carrera', $term['description']));
    $existing = get_term_by('slug', $slug, 'product_cat');
    if ($existing) {
        wp_update_term($existing->term_id, 'product_cat', ['name' => $term['name'], 'description' => $desc, 'slug' => $slug]);
        $tid = (int) $existing->term_id;
    } else {
        $res = wp_insert_term($term['name'], 'product_cat', ['slug' => $slug, 'description' => $desc, 'parent' => 0]);
        if (is_wp_error($res)) { $report['errors'][] = "cat $slug: " . $res->get_error_message(); continue; }
        $tid = (int) $res['term_id'];
    }
    update_term_meta($tid, 'thumbnail_id', $cat_img[$slug] ?? 0);
    update_term_meta($tid, 'display_type', '');
    $lang = (str_starts_with($slug, 'personal-training') || $slug === 'running' || $slug === 'nutrition-coaching' || $slug === 'other-services') ? 'en' : 'es';
    pll_set_term_language($tid, $lang);
    $cat_by_slug[$slug] = $tid;
    $report['categories'][$slug] = ['term_id' => $tid, 'lang' => $lang, 'image' => $cat_img[$slug] ?? 0];
}

// Enlazar pares de categorías
$cat_pairs = [
    ['personal-training', 'entrenamiento-personal'],
    ['running', 'coaching-de-running'],
    ['nutrition-coaching', 'consulta-de-nutricion'],
    ['other-services', 'otros-servicios'],
];
foreach ($cat_pairs as [$en, $es]) {
    if (isset($cat_by_slug[$en], $cat_by_slug[$es])) {
        $r = pll_save_term_translations(['en' => $cat_by_slug[$en], 'es' => $cat_by_slug[$es]]);
        $report['pairs']['cat'][] = [$en => $cat_by_slug[$en], $es => $cat_by_slug[$es], 'ok' => (bool) $r];
    } else {
        $report['errors'][] = "par de categorías incompleto: $en / $es";
    }
}

/* ---------- 3. Productos ---------- */
$fix_text = function ($t) {
    $t = str_replace('loosing', 'losing', $t);
    $t = str_replace('carreara', 'carrera', $t);
    $t = str_replace('http://local.nutritionandpersonaltraining.com/contact', '/contact/', $t);
    $t = str_replace('http://local.nutritionandpersonaltraining.com/es/contacto', '/es/contacto/', $t);
    $t = str_replace('http://nutritionandpersonaltraining.com/contact', '/contact/', $t);
    return $t;
};

$created = []; // a_id => wc id
$by_a = [];
foreach ($data['products'] as $prod) {
    $title = $fix_text($prod['title']);
    if ($prod['a_id'] === 249) { $title = str_replace('Montly', 'Monthly', $title); }
    $slug = $prod['slug'];
    $existing = get_page_by_path($slug, OBJECT, 'product');
    if ($existing) {
        $wc = wc_get_product($existing->ID);
        if (!$wc) { $report['errors'][] = "producto existente inválido: $slug"; continue; }
    } else {
        $wc = new WC_Product_Simple();
    }
    $wc->set_name($title);
    $wc->set_slug($slug);
    $wc->set_status('publish');
    $wc->set_catalog_visibility('visible');
    if ($prod['sku'] !== '') { $wc->set_sku($prod['sku']); }
    if ($prod['regular'] !== '') { $wc->set_regular_price($prod['regular']); }
    if ($prod['sale'] !== '') { $wc->set_sale_price($prod['sale']); }
    $wc->set_virtual(true);
    $wc->set_downloadable(false);
    $wc->set_tax_status('taxable');
    $wc->set_tax_class('');
    $wc->set_manage_stock(false);
    $wc->set_stock_status($prod['stock'] ?: 'instock');
    $wc->set_description($fix_text($prod['content']));
    $wc->set_short_description($fix_text($prod['excerpt']));
    $cats = [];
    foreach ($prod['cat'] as $cslug) { if (isset($cat_by_slug[$cslug])) { $cats[] = $cat_by_slug[$cslug]; } }
    if ($cats) { $wc->set_category_ids($cats); }
    if (!empty($img_map[$prod['thumb']])) { $wc->set_image_id($img_map[$prod['thumb']]); }
    $id = $wc->save();
    if (!$id) { $report['errors'][] = "no se pudo guardar producto {$prod['slug']}"; continue; }
    pll_set_post_language($id, $prod['lang']);
    $created[$prod['a_id']] = $id;
    $by_a[$prod['a_id']] = $id;
    $report['products'][$prod['a_id']] = ['id' => $id, 'slug' => $prod['slug'], 'lang' => $prod['lang'], 'sku' => $prod['sku'], 'price' => $prod['sale'] ?: $prod['regular']];
}

/* ---------- 4. Traducción ES asistida del huérfano 256 ---------- */
$orphan_es_title = 'Charlas de nutrición y educación para grupos';
$orphan_es_slug  = 'charlas-de-nutricion-y-educacion-para-grupos';
$orphan_es_excerpt = '<p><b>Charlas de nutrición y educación para grupos</b></p>';
$orphan_es_content = "<!-- wp:paragraph -->\n<p>Charlas de nutrición y educación para grupos</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:paragraph -->\n<p><a href=\"/es/contacto/\">Llame o envíe un correo electrónico para obtener información adicional</a> <br></p>\n<!-- /wp:paragraph -->";

$existing_es = get_page_by_path($orphan_es_slug, OBJECT, 'product');
$es = $existing_es ? wc_get_product($existing_es->ID) : new WC_Product_Simple();
$es->set_name($orphan_es_title);
$es->set_slug($orphan_es_slug);
$es->set_status('publish');
$es->set_catalog_visibility('visible');
$es->set_virtual(true);
$es->set_downloadable(false);
$es->set_tax_status('taxable');
$es->set_tax_class('');
$es->set_manage_stock(false);
$es->set_stock_status('outofstock');
$es->set_description($orphan_es_content);
$es->set_short_description($orphan_es_excerpt);
$es->set_category_ids([$cat_by_slug['otros-servicios']]);
$es->set_image_id($img_map['50']);
$es_id = $es->save();
if ($es_id) {
    pll_set_post_language($es_id, 'es');
    update_post_meta($es_id, '_napt_translation_status', 'assisted_pending_editorial');
    update_post_meta($es_id, '_napt_translation_source', 'A:256');
    $created['256_es'] = $es_id;
    $report['products']['256_es'] = ['id' => $es_id, 'slug' => $orphan_es_slug, 'lang' => 'es', 'assisted' => true];
} else {
    $report['errors'][] = 'no se pudo crear la traducción ES de 256';
}

/* ---------- 5. Enlaces de productos (17 pares) ---------- */
foreach ($data['pairs'] as $en_a => $es_a) {
    if (isset($created[$en_a], $created[$es_a])) {
        $r = pll_save_post_translations(['en' => $created[$en_a], 'es' => $created[$es_a]]);
        $report['pairs']['product'][] = [$en_a => $created[$en_a], $es_a => $created[$es_a], 'ok' => (bool) $r];
    } else {
        $report['errors'][] = "par de productos incompleto: $en_a / $es_a";
    }
}
if (isset($created['256'], $created['256_es'])) {
    $r = pll_save_post_translations(['en' => $created['256'], 'es' => $created['256_es']]);
    $report['pairs']['product'][] = ['256' => $created['256'], '256_es' => $created['256_es'], 'ok' => (bool) $r];
}

/* ---------- 6. Resumen ---------- */
$report['counts'] = [
    'products_total' => (int) wp_count_posts('product')->publish,
    'cats_total' => count(get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false])),
    'shop_page_id' => (int) get_option('woocommerce_shop_page_id'),
];
echo json_encode($report, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
