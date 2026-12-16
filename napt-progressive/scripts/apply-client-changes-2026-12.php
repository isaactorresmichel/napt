<?php
/**
 * Aplica de forma idempotente los cambios aprobados en docs/21-plan-cambios-cliente.html
 * (F-01..F-13, decisiones D-01..D-15) sobre la BD de napt-progressive (C).
 *
 * Uso (local o preview; sin bind mounts):
 *   docker exec -i <php-container> wp --path=/var/www/html/web/wp --allow-root \
 *     eval-file /dev/stdin < scripts/apply-client-changes-2026-12.php
 *
 * No toca A, archived/, DNS ni archivos dentro del contenedor.
 */

if (!defined('ABSPATH')) {
    fwrite(STDERR, "Ejecutar con wp eval-file\n");
    exit(1);
}

if (!class_exists('WC_Product_Simple') || !function_exists('pll_set_post_language')) {
    fwrite(STDERR, "ERROR: WooCommerce y Polylang deben estar activos.\n");
    exit(1);
}

$napt_cc_user = get_userdata(1);
if ($napt_cc_user) {
    wp_set_current_user(1);
}

$napt_cc_errors = [];

function napt_cc_out($msg)
{
    echo $msg . "\n";
}

function napt_cc_err($msg)
{
    global $napt_cc_errors;
    $napt_cc_errors[] = $msg;
    echo "  ! ERROR: " . $msg . "\n";
}

function napt_cc_esc($s)
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function napt_cc_list_html($heading, $items)
{
    $html = '';
    if ($heading !== null && $heading !== '') {
        $html .= '<p><strong>' . napt_cc_esc($heading) . '</strong></p>';
    }
    $html .= '<ul>';
    foreach ($items as $item) {
        $html .= '<li>' . napt_cc_esc($item) . '</li>';
    }
    $html .= '</ul>';

    return $html;
}

function napt_cc_find_posts($post_type, $slug)
{
    global $wpdb;
    $ids = $wpdb->get_col($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_name = %s AND post_status NOT IN ('auto-draft','inherit') ORDER BY ID",
        $post_type,
        $slug
    ));

    return array_map('intval', $ids);
}

function napt_cc_find_post($post_type, $slug, $lang = null)
{
    foreach (napt_cc_find_posts($post_type, $slug) as $id) {
        if ($lang === null || pll_get_post_language($id) === $lang) {
            return $id;
        }
    }

    return 0;
}

function napt_cc_all_terms()
{
    $terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
    return is_wp_error($terms) ? [] : $terms;
}

function napt_cc_find_term($slug, $lang = null)
{
    foreach (napt_cc_all_terms() as $term) {
        if ($term->slug !== $slug) {
            continue;
        }
        if ($lang === null || pll_get_term_language($term->term_id) === $lang) {
            return (int) $term->term_id;
        }
    }

    return 0;
}

function napt_cc_upsert_term($spec)
{
    $id = napt_cc_find_term($spec['slug'], $spec['lang']);
    if (!$id) {
        if (empty($spec['create'])) {
            napt_cc_err("Término no encontrado: {$spec['slug']} ({$spec['lang']})");
            return 0;
        }
        $res = wp_insert_term($spec['name'], 'product_cat', [
            'slug'        => $spec['slug'],
            'description' => $spec['description'] ?? '',
        ]);
        if (is_wp_error($res)) {
            napt_cc_err("No se pudo crear término {$spec['slug']}: " . $res->get_error_message());
            return 0;
        }
        $id = (int) $res['term_id'];
        pll_set_term_language($id, $spec['lang']);
        napt_cc_out("  + término creado: {$spec['slug']} ({$spec['lang']}) #{$id}");
    }

    $update = [];
    if (isset($spec['name']) && wc_clean($spec['name'])) {
        $term = get_term($id, 'product_cat');
        if ($term && !is_wp_error($term) && $term->name !== $spec['name']) {
            $update['name'] = $spec['name'];
        }
    }
    if (array_key_exists('description', $spec)) {
        $term = get_term($id, 'product_cat');
        if ($term && !is_wp_error($term) && $term->description !== $spec['description']) {
            $update['description'] = $spec['description'];
        }
    }
    if ($update) {
        $res = wp_update_term($id, 'product_cat', $update);
        if (is_wp_error($res)) {
            napt_cc_err("No se pudo actualizar término {$spec['slug']}: " . $res->get_error_message());
        } else {
            napt_cc_out("  ✓ término actualizado: {$spec['slug']} (" . implode(',', array_keys($update)) . ")");
        }
    }

    return $id;
}

function napt_cc_upsert_product($spec)
{
    $id = napt_cc_find_post('product', $spec['slug'], $spec['lang']);
    $is_new = false;

    if ($id) {
        $product = wc_get_product($id);
        if (!$product) {
            napt_cc_err("Producto existe pero wc_get_product falló: {$spec['slug']}");
            return 0;
        }
        if (pll_get_post_language($id) !== $spec['lang']) {
            napt_cc_err("Idioma inesperado en {$spec['slug']}: " . pll_get_post_language($id));
            return 0;
        }
    } else {
        if (empty($spec['create'])) {
            napt_cc_err("Producto no encontrado: {$spec['slug']} ({$spec['lang']})");
            return 0;
        }
        $product = new WC_Product_Simple();
        $is_new = true;
    }

    if ($is_new || array_key_exists('title', $spec)) {
        $product->set_name($spec['title']);
    }
    if ($is_new) {
        $product->set_slug($spec['slug']);
        $product->set_status('publish');
        $product->set_catalog_visibility('visible');
        $product->set_virtual(true);
        $product->set_tax_status('taxable');
        $product->set_manage_stock(false);
    }
    if (array_key_exists('description', $spec)) {
        $product->set_description($spec['description']);
    }
    if (array_key_exists('short_description', $spec)) {
        $product->set_short_description($spec['short_description']);
    }
    if (array_key_exists('price', $spec)) {
        if ($spec['price'] !== null && $spec['price'] !== '') {
            $product->set_regular_price((string) $spec['price']);
            $product->set_sale_price('');
            $product->set_price((string) $spec['price']);
            $product->set_stock_status('instock');
        } else {
            $product->set_regular_price('');
            $product->set_sale_price('');
            $product->set_price('');
            $product->set_stock_status('outofstock');
        }
    }
    if (!empty($spec['category_slug'])) {
        $term_id = napt_cc_find_term($spec['category_slug'], $spec['lang']);
        if (!$term_id) {
            napt_cc_err("Categoría no encontrada para {$spec['slug']}: {$spec['category_slug']} ({$spec['lang']})");
        } else {
            $product->set_category_ids([$term_id]);
        }
    }

    $saved_id = $product->save();
    if (!$saved_id) {
        napt_cc_err("No se pudo guardar producto {$spec['slug']}");
        return 0;
    }
    $id = (int) $saved_id;

    if ($is_new) {
        pll_set_post_language($id, $spec['lang']);
        // Reasignar categoría tras fijar el idioma: evita que Polylang/Woo
        // traduzca el término al idioma por defecto durante el primer save.
        if (!empty($spec['category_slug'])) {
            $term_id = napt_cc_find_term($spec['category_slug'], $spec['lang']);
            if ($term_id) {
                $product->set_category_ids([$term_id]);
                $product->save();
            }
        }
    }

    if (array_key_exists('enquire_text', $spec) && $spec['enquire_text'] !== '') {
        update_post_meta($id, '_napt_enquire_text', $spec['enquire_text']);
    } elseif ($is_new) {
        delete_post_meta($id, '_napt_enquire_text');
    }
    update_post_meta($id, '_napt_client_change', '2026-12');

    napt_cc_out(($is_new ? '  + producto creado: ' : '  ✓ producto actualizado: ') . "{$spec['slug']} ({$spec['lang']}) #{$id}");

    return $id;
}

function napt_cc_save_translations($en_id, $es_id, $label)
{
    if (!$en_id || !$es_id) {
        napt_cc_err("Traducción incompleta para {$label}");
        return;
    }
    pll_save_post_translations(['en' => $en_id, 'es' => $es_id]);
    napt_cc_out("  ✓ traducción guardada: {$label} (en #{$en_id} ↔ es #{$es_id})");
}

function napt_cc_save_term_translations($en_id, $es_id, $label)
{
    if (!$en_id || !$es_id) {
        napt_cc_err("Traducción de término incompleta para {$label}");
        return;
    }
    pll_save_term_translations(['en' => $en_id, 'es' => $es_id]);
    napt_cc_out("  ✓ traducción de término guardada: {$label} (en #{$en_id} ↔ es #{$es_id})");
}

function napt_cc_delete_product($slug, $label)
{
    $ids = napt_cc_find_posts('product', $slug);
    if (!$ids) {
        napt_cc_out("  = ya ausente: {$label} ({$slug})");
        return;
    }
    foreach ($ids as $id) {
        $product = wc_get_product($id);
        if ($product) {
            $product->delete(true);
        } else {
            wp_delete_post($id, true);
        }
        napt_cc_out("  - producto eliminado: {$label} ({$slug}) #{$id}");
    }
}

function napt_cc_replace_content($content, $replacements)
{
    foreach ($replacements as $r) {
        $label = $r[0];
        $old = $r[1];
        $new = $r[2];

        if (strpos($content, $new) !== false) {
            napt_cc_out("  = ya aplicado: {$label}");
            continue;
        }
        if (strpos($content, $old) === false) {
            napt_cc_err("Texto esperado no encontrado: {$label}");
            continue;
        }
        $count = 0;
        $content = str_replace($old, $new, $content, $count);
        if ($count > 0) {
            napt_cc_out("  ✓ aplicado: {$label} ({$count})");
        } else {
            napt_cc_err("No se aplicó: {$label}");
        }
    }

    return $content;
}

function napt_cc_update_page($slug, $lang, $replacements)
{
    $id = napt_cc_find_post('page', $slug, $lang);
    if (!$id) {
        napt_cc_err("Página no encontrada: {$slug} ({$lang})");
        return;
    }
    napt_cc_out("· Página {$slug} ({$lang}) #{$id}");
    $content = get_post_field('post_content', $id);
    $updated = napt_cc_replace_content($content, $replacements);
    if ($updated !== $content) {
        $res = wp_update_post(wp_slash(['ID' => $id, 'post_content' => $updated]), true);
        if (is_wp_error($res)) {
            napt_cc_err("No se pudo actualizar página {$slug}: " . $res->get_error_message());
        } else {
            napt_cc_out("  → página actualizada");
        }
    }
}

/* --------------------------------------------------------------------------
 * 1) Términos de categoría de producto
 * ------------------------------------------------------------------------ */

napt_cc_out('== Términos de categoría ==');

$napt_cc_terms_existing = [
    [
        'slug'        => 'running',
        'lang'        => 'en',
        'description' => 'Whether you are looking to complete your first 5km, set a new PB or run an ultramarathon, my running coaching plan will help you to reach your goal.',
    ],
    [
        'slug'        => 'coaching-de-running',
        'lang'        => 'es',
        'description' => 'Ya sea que quieras completar tus primeros 5km, establecer tu mejor marca o correr un ultra maratón, mi plan de entrenamiento diseñado específicamente a tus necesidades y objetivos te ayudará a lograr tu meta.',
    ],
    [
        'slug'        => 'entrenamiento-personal',
        'lang'        => 'es',
        'description' => 'Sin importar cuáles sean tus objetivos, ya sea que te quieras poner en forma, quieras perder un poco de peso, tonificar, fortalecer o estés entrenando para tu siguiente carrera; estoy aquí para ayudarte a que tengas el mayor de los éxitos',
    ],
];

foreach ($napt_cc_terms_existing as $spec) {
    napt_cc_upsert_term($spec + ['create' => false]);
}

$napt_cc_multi_en_desc = 'Triathlon, duathlon or aquathlon? This is the right option for you. We will plan and design a strategy based on your strengths and weaknesses.';
$napt_cc_multi_es_desc = '¿Entrenas más de un deporte? Esta es la opción perfecta para ti. La estrategia de entrenamiento dependerá de tus fortalezas y debilidades en cada deporte';

$napt_cc_multi_en = napt_cc_upsert_term([
    'slug'        => 'multisport-coaching',
    'lang'        => 'en',
    'name'        => 'Multisport coaching',
    'description' => $napt_cc_multi_en_desc,
    'create'      => true,
]);
$napt_cc_multi_es = napt_cc_upsert_term([
    'slug'        => 'coaching-de-multisport',
    'lang'        => 'es',
    'name'        => 'Multisport coaching (triatlón, duatlón, acuatlón, etc)',
    'description' => $napt_cc_multi_es_desc,
    'create'      => true,
]);
napt_cc_save_term_translations($napt_cc_multi_en, $napt_cc_multi_es, 'multisport');

/* --------------------------------------------------------------------------
 * 2) Páginas: Home EN/ES y About EN/ES
 * ------------------------------------------------------------------------ */

napt_cc_out('== Páginas ==');

napt_cc_update_page('home', 'en', [
    [
        'F-01 P-006: corregir "an help..." y "yo have"',
        'an help you to reach whatever goal yo have in mind.',
        'and help you to reach whatever goal you have in mind.',
    ],
    [
        'F-01 P-010: agregar Swimming one on one coaching',
        "<p>Personal training (one on one, group and online training)</p>",
        "<p>Personal training (one on one, group and online training)</p>\r\n<p>Swimming one on one coaching</p>",
    ],
    [
        'F-01 P-016: agregar Online educational courses',
        "<p>Nutrition and training bundles</p>",
        "<p>Nutrition and training bundles</p>\r\n<p>Online educational courses</p>",
    ],
]);

napt_cc_update_page('inicio', 'es', [
    [
        'F-08 P-148: corrección D-14',
        '<p><strong>Nutrition and Personal training</strong> POR <strong>Carla Rodríguez Dimitrescu</strong> Se especializa en entrenamiento personalizado y eficaz, así como una alimentación saludable para ayudarte a mejorar tu desempeño.</p>',
        '<p><strong>Nutrition and Personal Training</strong> por <strong>Carla Rodríguez Dimitrescu</strong>. Se especializa en entrenamiento personalizado y eficaz, así como en una alimentación saludable para ayudarte a mejorar tu desempeño.</p>',
    ],
    [
        'F-08 P-159: agregar Cursos educativos (online) sin enlace (D-15)',
        '<p>Paquetes de nutrición y entrenamiento</p>',
        "<p>Paquetes de nutrición y entrenamiento</p>\r\n<p>Cursos educativos (online)</p>",
    ],
]);

napt_cc_update_page('about-us', 'en', [
    [
        'F-02 P-021: 15 años en biografía',
        'Professionally, I have over 10 years of experience',
        'Professionally, I have over 15 years of experience',
    ],
    [
        'F-02 P-023: Brief Athletic Resume',
        '<strong>Athletic Resume</strong>',
        '<strong>Brief Athletic Resume</strong>',
    ],
    [
        'F-02 P-024',
        '<li>Mexican National Team member- 24hr World Championships 2019</li>',
        '<li>2nd-24h Canadian National championship-2026</li>',
    ],
    [
        'F-02 P-025',
        '<li>National Champion (Mexico)-100Km road-2018</li>',
        '<li>Canadian AG team in multisport disciplines-2023, 2025.</li>',
    ],
    [
        'F-02 P-026',
        '<li>3rd-50km Canadian National Trail Championships-2017</li>',
        '<li>Mexican National Team member-2019, 2022</li>',
    ],
    [
        'F-02 P-027',
        '<li>2nd - Blackfoot Ultra 50 mile-2015</li>',
        '<li>6h &amp; 12h overall Mexican record holder.</li>',
    ],
    [
        'F-02 P-028',
        '<li>2nd - Blackfoot Ultra 50 mile-2014</li>',
        '<li>National Champion (Mexico)-100Km road-2018.</li>',
    ],
    [
        'F-02 P-029',
        '<li>1st - Blackfoot Ultra 50km-2012</li>',
        '<li>3rd-50km Canadian National Trail Championships-2017</li>',
    ],
    [
        'F-02 P-036: agregar UESCA',
        '<li>Personal Trainer Specialist with several years of experience and specializations (CAN/USA)</li>',
        "<li>Personal Trainer Specialist with several years of experience and specializations (CAN/USA)</li>\n \t<li>Certified running and swimming coach (UESCA)</li>",
    ],
    [
        'F-02 P-038: 15 años en certificaciones',
        '<li>Over 10 years of experience in Sports &amp; Clinical Nutrition</li>',
        '<li>Over 15 years of experience in Sports &amp; Clinical Nutrition</li>',
    ],
]);

$napt_cc_about_es_bio_old = 'Profesionalmente, tengo más de 10 años de experiencia en el campo de la nutrición humana. Tengo un doctorado en nutrición y metabolismo (CAN), soy nutriólogo deportivo certificado (EUA) y Licenciado en Nutrición (MEX). Aunado a lo anterior soy especialista en entrenamiento personalizado (CAN) con numerosas especialidades. He trabajado en hospitales, clínicas y en múltiples centros atléticos y de alto rendimiento. Por último, soy un atleta competitivo. Pocos en la industria del fitness y nutrición pueden igual mi educación y experiencia tanto aplicada como profesional.';
$napt_cc_about_es_bio_new = 'Profesionalmente, tengo más de 15 años de experiencia en el campo de la nutrición humana. Tengo un doctorado en nutrición y metabolismo (CAN), soy nutrióloga deportiva certificada (EUA) y Licenciada en Nutrición (MEX). Aunado a lo anterior soy especialista en entrenamiento personalizado (CAN) con numerosas especialidades. He trabajado en hospitales, clínicas y en múltiples centros atléticos y de alto rendimiento. Por último, soy una atleta competitiva. Pocos en la industria del fitness y nutrición pueden igual mi educación y experiencia tanto aplicada como profesional.';

napt_cc_update_page('nosotros', 'es', [
    [
        'F-09 P-164/P-165: Quién soy? + biografía con D-14',
        $napt_cc_about_es_bio_old,
        "<strong>Quién soy?</strong>\r\n\r\n" . $napt_cc_about_es_bio_new,
    ],
    [
        'F-09 P-167: Logros más destacados',
        '<strong>Logros destacados</strong>',
        '<strong>Logros más destacados</strong>',
    ],
    [
        'F-09 P-168',
        '<li>Miembro del equipo nacional mexicano-Campeonato Mundial de 24 horas 2019</li>',
        '<li>2do -Nacional Canadiense de 24 horas-2026</li>',
    ],
    [
        'F-09 P-169',
        '<li>Campeón nacional (México)-100Km pavimento-2018</li>',
        '<li>Miembro del equipo nacional canadiense (grupos de edad) en multisports</li>',
    ],
    [
        'F-09 P-170',
        '<li>3er-50KM Campeonato Nacional Canadiense de Trail-2017</li>',
        '<li>Miembro del equipo nacional mexicano-2019, 2022</li>',
    ],
    [
        'F-09 P-171',
        '<li>2do -Blackfoot ultra 50 milla-2015 (Canadá)</li>',
        '<li>Poseedora del récord nacional de 6h &amp; 12 h</li>',
    ],
    [
        'F-09 P-172: Campeona nacional (D-14)',
        '<li>2do -Blackfoot ultra 50 milla-2014 (Canadá)</li>',
        '<li>Campeona nacional (México)-100Km pavimento-2018</li>',
    ],
    [
        'F-09 P-173',
        '<li>1er -Blackfoot ultra 50KM-2012 (Canadá)</li>',
        '<li>3er-50KM Campeonato Nacional Canadiense de Trail-2017</li>',
    ],
    [
        'F-09 P-180: agregar entrenador certificado',
        '<li>Especialista en entrenamiento personalizado con múltiples años de experiencia y diversas especializaciones (CAN/USA)</li>',
        "<li>Especialista en entrenamiento personalizado con múltiples años de experiencia y diversas especializaciones (CAN/USA)</li>\r\n \t<li>Entrenador certificado en atletismo y natación.</li>",
    ],
    [
        'F-09 P-182: 15 años',
        '<li>Más de 10 años de experiencia en nutrición deportiva y clínica</li>',
        '<li>Más de 15 años de experiencia en nutrición deportiva y clínica</li>',
    ],
]);

/* --------------------------------------------------------------------------
 * 3) Productos: bajas (F-04, F-05, F-10, F-11)
 * ------------------------------------------------------------------------ */

napt_cc_out('== Bajas de productos ==');

foreach ([
    ['personal-training-online-training-6-weeks', 'EN Online training (6 weeks)'],
    ['online-training-8-weeks', 'EN Online 8-week program'],
    ['running-inperson-1-race', 'EN In person (1 race program)'],
    ['online-1-race', 'EN Online (1 race program)'],
    ['en-linea-6-semanas', 'ES En línea (6 semanas)'],
    ['programa-enlinea-8-semanas', 'ES Programa en línea de 8 semanas'],
    ['en-persona-1-carrera', 'ES En persona (plan para 1 carrera)'],
    ['enlinea-1-carrera', 'ES En línea (plan para 1 carrera)'],
] as $del) {
    napt_cc_delete_product($del[0], $del[1]);
}

/* --------------------------------------------------------------------------
 * 4) Productos: precios/títulos/descripciones existentes
 * ------------------------------------------------------------------------ */

napt_cc_out('== Actualizaciones de productos existentes ==');

$napt_cc_running_en_short = 'Whether you are looking to complete your first 5km, set a new PB or run an ultramarathon, my running coaching plan will help you to reach your goal.';
$napt_cc_running_es_short = 'Ya sea que quieras completar tus primeros 5km, establecer tu mejor marca o correr un ultra maratón, mi plan de entrenamiento diseñado específicamente a tus necesidades y objetivos te ayudará a lograr tu meta.';

$napt_cc_running_en_inc_base = napt_cc_list_html('Includes:', [
    'Initial consultation (phone call, face time or similar)',
    'Running program tailored towards your goals',
    'Basic strength routine exercises',
    'Adjustments of your training program as needed (follow ups-phone call, email, face time, etc.)',
]);
$napt_cc_running_en_inc_nutrition = napt_cc_list_html('Includes:', [
    'Initial consultation (phone call, face time or similar)',
    'Running program tailored towards your goal race',
    'Basic strength routine exercises',
    'Sports nutrition coaching',
    'Adjustments of your training program as needed (follow ups-phone call, email, face time, etc.)',
]);
$napt_cc_running_en_inc_strength = napt_cc_list_html('Includes:', [
    'Initial consultation (phone call, face time or similar)',
    'Running program tailored towards your goal race',
    'Specific strength routine exercises',
    'Adjustments of your training program as needed (follow ups-phone call, email, face time, etc.)',
]);
$napt_cc_running_en_inc_complete = napt_cc_list_html('Includes:', [
    'Initial consultation (phone call, face time or similar)',
    'Running program tailored towards your goal race',
    'Specific strength routine exercises',
    'Sports nutrition coaching',
    'Adjustments of your training program as needed (follow ups-phone call, email, face time, etc.)',
]);

$napt_cc_running_es_inc_base = napt_cc_list_html('Incluye:', [
    'Consulta inicial (llamada telefónica, Face time o similar)',
    'Programa de entrenamiento adaptado a tus objetivos, requerimientos y especificaciones',
    'Ejercicios básicos de rutina de fuerza',
    'Ajustes a tu programa de entrenamiento según sea necesario (seguimiento de llamadas telefónicas, correo electrónico, Face time, etc.)',
]);
$napt_cc_running_es_inc_nutrition = napt_cc_list_html('Incluye:', [
    'Consulta inicial (llamada telefónica, Face time o similar)',
    'Programa de entrenamiento adaptado a tus objetivos, requerimientos y especificaciones',
    'Ejercicios básicos de rutina de fuerza',
    'Nutrición deportiva (especifica)',
    'Ajustes a tu programa de entrenamiento según sea necesario (seguimiento de llamadas telefónicas, correo electrónico, Face time, etc.)',
]);
$napt_cc_running_es_inc_complete = napt_cc_list_html('Incluye:', [
    'Consulta inicial (llamada telefónica, Face time o similar)',
    'Programa de entrenamiento adaptado a tus objetivos, requerimientos y especificaciones',
    'Ejercicios específicos de rutina de fuerza',
    'Nutrición deportiva (especifica)',
    'Ajustes a tu programa de entrenamiento según sea necesario (seguimiento de llamadas telefónicas, correo electrónico, Face time, etc.)',
]);

$napt_cc_multi_en_inc_base = napt_cc_list_html('Includes:', [
    'Initial consultation (phone call, face time or similar)',
    'Program tailored towards your goals',
    'Basic strength routine exercises',
    'Adjustments of your training program as needed (follow ups-phone call, email, face time, etc.)',
]);
$napt_cc_multi_en_inc_nutrition = napt_cc_list_html('Includes:', [
    'Initial consultation (phone call, face time or similar)',
    'Program tailored towards your goal race',
    'Basic strength routine exercises',
    'Sports nutrition coaching',
    'Adjustments of your training program as needed (follow ups-phone call, email, face time, etc.)',
]);
$napt_cc_multi_en_inc_strength = napt_cc_list_html(null, [
    'Initial consultation (phone call, face time or similar)',
    'Program tailored towards your goal race',
    'Specific strength routine exercises',
    'Adjustments of your training program as needed (follow ups-phone call, email, face time, etc.)',
]);
$napt_cc_multi_en_inc_complete = napt_cc_list_html('Includes:', [
    'Initial consultation (phone call, face time or similar)',
    'Program tailored towards your goal race',
    'Specific strength routine exercises',
    'Sports nutrition coaching',
    'Adjustments of your training program as needed (follow ups-phone call, email, face time, etc.)',
]);

$napt_cc_multi_es_inc_base = napt_cc_list_html('Incluye:', [
    'Consulta inicial (llamada telefónica, Face time o similar)',
    'Programa de entrenamiento adaptado a tus objetivos, requerimientos y especificaciones',
    'Ejercicios básicos de rutina de fuerza',
    'Ajustes a tu programa de entrenamiento según sea necesario (seguimiento de llamadas telefónicas, correo electrónico, Face time, etc.)',
]);
$napt_cc_multi_es_inc_nutrition = napt_cc_list_html('Incluye:', [
    'Consulta inicial (llamada telefónica, Face time o similar)',
    'Programa de entrenamiento adaptado a tus objetivos, requerimientos y especificaciones',
    'Ejercicios básicos de rutina de fuerza',
    'Nutrición deportiva (especifica)',
    'Ajustes a tu programa de entrenamiento según sea necesario (seguimiento de llamadas telefónicas, correo electrónico, Face time, etc.)',
]);
$napt_cc_multi_es_inc_complete = napt_cc_list_html('Incluye:', [
    'Consulta inicial (llamada telefónica, Face time o similar)',
    'Programa de entrenamiento adaptado a tus objetivos, requerimientos y especificaciones',
    'Ejercicios específicos de rutina de fuerza',
    'Nutrición deportiva (especifica)',
    'Ajustes a tu programa de entrenamiento según sea necesario (seguimiento de llamadas telefónicas, correo electrónico, Face time, etc.)',
]);

$napt_cc_running_en_analysis = '<p>Includes: suggested exercises and drills. Coaching NOT included.</p>';
$napt_cc_running_es_analysis = '<p>Incluye ejercicios de fuerza y técnica. El entrenamiento NO está incluido.</p>';

$napt_cc_metabolic_es_desc = '<p>Chequeo a profundidad de análisis de laboratorio y sugerencia de futuros análisis para que tengas una conversación con tu médico o tengas una idea muy certera de como sentirte mejor.</p>' . "\n"
    . '<p>La idea es guiarte hacia tu optimización metabólica y no solamente sentirte “NORMAL”</p>' . "\n"
    . '<p>Duración: 60 min.</p>';

$napt_cc_expres_es_desc = '<p>45 minutos de consulta<br>Folletos, material educativo y mucho más<br>NO incluye plan de alimentación, pero sí recomendaciones.</p>' . "\n"
    . '<p>En este paquete, se discutirán tus principales preocupaciones y objetivos y/o metas.</p>' . "\n"
    . '<p>Con la información obtenida desarrollo tu plan de acción. NO hay seguimiento</p>';

/* Precios personal training (F-04 / F-10) */
foreach ([
    ['personal-training-one-on-one-10-sessions', 'en', '420'],
    ['personal-training-group-2-people-10-sessions', 'en', '350'],
    ['personal-training-group-2-people-single-session', 'en', '38'],
    ['personal-training-one-on-one-1-session', 'en', '50'],
    ['una-persona', 'es', '420'],
    ['grupo-max-2-personas-10-sesiones', 'es', '350'],
    ['grupo-max-2-personas-sesion-unica', 'es', '38'],
    ['una-persona-1-sesion', 'es', '50'],
] as $p) {
    napt_cc_upsert_product([
        'slug'   => $p[0],
        'lang'   => $p[1],
        'create' => false,
        'price'  => $p[2],
    ]);
}

/* Running existente: base mensual EN/ES (F-05 / F-11) */
$napt_cc_running_en_base = napt_cc_upsert_product([
    'slug'              => 'monthly-fee-for-more-than-1-race-program-all-online',
    'lang'              => 'en',
    'create'            => false,
    'title'             => 'Monthly fee running coaching',
    'price'             => '55',
    'description'       => $napt_cc_running_en_inc_base,
    'short_description' => $napt_cc_running_en_short,
]);
$napt_cc_running_es_base = napt_cc_upsert_product([
    'slug'              => 'programa-mensual-running',
    'lang'              => 'es',
    'create'            => false,
    'title'             => 'Programa mensual',
    'price'             => '55',
    'description'       => $napt_cc_running_es_inc_base,
    'short_description' => $napt_cc_running_es_short,
]);

/* --------------------------------------------------------------------------
 * 5) Altas: Personal training (F-04/F-10)
 * ------------------------------------------------------------------------ */

napt_cc_out('== Altas Personal training ==');

$napt_cc_strength_en = napt_cc_upsert_product([
    'slug'          => 'monthly-online-strength-training',
    'lang'          => 'en',
    'create'        => true,
    'title'         => 'Monthly online strength training',
    'price'         => '50',
    'description'   => '',
    'category_slug' => 'personal-training',
]);
$napt_cc_strength_es = napt_cc_upsert_product([
    'slug'          => 'entrenamiento-mensual-de-fuerza',
    'lang'          => 'es',
    'create'        => true,
    'title'         => 'Entrenamiento mensual de fuerza',
    'price'         => '50',
    'description'   => '',
    'category_slug' => 'entrenamiento-personal',
]);
napt_cc_save_translations($napt_cc_strength_en, $napt_cc_strength_es, 'strength monthly');

$napt_cc_swim1_en = napt_cc_upsert_product([
    'slug'          => 'swimming-coaching-1-session',
    'lang'          => 'en',
    'create'        => true,
    'title'         => 'Swimming coaching: 1 session',
    'price'         => '50',
    'description'   => '',
    'category_slug' => 'personal-training',
]);
$napt_cc_swim1_es = napt_cc_upsert_product([
    'slug'          => 'sesion-personalizada-de-natacion',
    'lang'          => 'es',
    'create'        => true,
    'title'         => 'Sesión personalizada de natación',
    'price'         => '55',
    'description'   => '',
    'category_slug' => 'entrenamiento-personal',
]);
napt_cc_save_translations($napt_cc_swim1_en, $napt_cc_swim1_es, 'swimming 1 session');

$napt_cc_swim10_en = napt_cc_upsert_product([
    'slug'          => 'one-on-one-swimming-coaching-10-sessions',
    'lang'          => 'en',
    'create'        => true,
    'title'         => 'One on one swimming coaching (10 sessions)',
    'price'         => '420',
    'description'   => '',
    'category_slug' => 'personal-training',
]);
$napt_cc_swim10_es = napt_cc_upsert_product([
    'slug'          => 'sesion-personalizada-de-natacion-10-sesiones',
    'lang'          => 'es',
    'create'        => true,
    'title'         => 'Sesión personalizada de natación-10 sesiones',
    'price'         => '450',
    'description'   => '',
    'category_slug' => 'entrenamiento-personal',
]);
napt_cc_save_translations($napt_cc_swim10_en, $napt_cc_swim10_es, 'swimming 10 sessions');

/* --------------------------------------------------------------------------
 * 6) Altas: Running (F-05/F-11)
 * ------------------------------------------------------------------------ */

napt_cc_out('== Altas Running ==');

$napt_cc_run_nut_en = napt_cc_upsert_product([
    'slug'              => 'monthly-fee-running-coaching-paired-with-nutrition',
    'lang'              => 'en',
    'create'            => true,
    'title'             => 'Monthly fee running coaching paired with nutrition',
    'price'             => '90',
    'description'       => $napt_cc_running_en_inc_nutrition,
    'short_description' => $napt_cc_running_en_short,
    'category_slug'     => 'running',
]);
$napt_cc_run_nut_es = napt_cc_upsert_product([
    'slug'              => 'programa-mensual-running-acompanado-de-nutricion',
    'lang'              => 'es',
    'create'            => true,
    'title'             => 'Programa mensual acompañado de nutrición',
    'price'             => '90',
    'description'       => $napt_cc_running_es_inc_nutrition,
    'short_description' => $napt_cc_running_es_short,
    'category_slug'     => 'coaching-de-running',
]);
napt_cc_save_translations($napt_cc_run_nut_en, $napt_cc_run_nut_es, 'running + nutrition');

$napt_cc_run_str_en = napt_cc_upsert_product([
    'slug'              => 'monthly-fee-running-coaching-paired-with-strength-training',
    'lang'              => 'en',
    'create'            => true,
    'title'             => 'Monthly fee running coaching paired with strength training',
    'price'             => '90',
    'description'       => $napt_cc_running_en_inc_strength,
    'short_description' => $napt_cc_running_en_short,
    'category_slug'     => 'running',
]);

$napt_cc_run_complete_en = napt_cc_upsert_product([
    'slug'              => 'monthly-fee-running-coaching-complete-bundle-running-strength-nutrition',
    'lang'              => 'en',
    'create'            => true,
    'title'             => 'Monthly fee running coaching complete bundle (running, strength & nutrition)',
    'price'             => '130',
    'description'       => $napt_cc_running_en_inc_complete,
    'short_description' => $napt_cc_running_en_short,
    'category_slug'     => 'running',
]);
$napt_cc_run_complete_es = napt_cc_upsert_product([
    'slug'              => 'programa-mensual-paquete-completo-running',
    'lang'              => 'es',
    'create'            => true,
    'title'             => 'Programa mensual paquete completo (entrenamiento, ejercicios fuerza específicos y nutrición)',
    'price'             => '130',
    'description'       => $napt_cc_running_es_inc_complete,
    'short_description' => $napt_cc_running_es_short,
    'category_slug'     => 'coaching-de-running',
]);
napt_cc_save_translations($napt_cc_run_complete_en, $napt_cc_run_complete_es, 'running complete bundle');

$napt_cc_run_analysis_en = napt_cc_upsert_product([
    'slug'          => 'running-analysis-55-minutes',
    'lang'          => 'en',
    'create'        => true,
    'title'         => 'Running analysis (55 minutes)',
    'price'         => '60',
    'description'   => $napt_cc_running_en_analysis,
    'category_slug' => 'running',
]);
$napt_cc_run_analysis_es = napt_cc_upsert_product([
    'slug'          => 'analisis-de-tecnica-de-carrera-55-minutos',
    'lang'          => 'es',
    'create'        => true,
    'title'         => 'Análisis de técnica de carrera (55 minutos)',
    'price'         => '60',
    'description'   => $napt_cc_running_es_analysis,
    'category_slug' => 'coaching-de-running',
]);
napt_cc_save_translations($napt_cc_run_analysis_en, $napt_cc_run_analysis_es, 'running analysis');

/* --------------------------------------------------------------------------
 * 7) Altas: Multisport (F-06/F-12)
 * ------------------------------------------------------------------------ */

napt_cc_out('== Altas Multisport ==');

$napt_cc_multi_base_en = napt_cc_upsert_product([
    'slug'              => 'monthly-fee-multisport-coaching',
    'lang'              => 'en',
    'create'            => true,
    'title'             => 'Monthly fee multisport coaching',
    'price'             => '60',
    'description'       => $napt_cc_multi_en_inc_base,
    'short_description' => $napt_cc_multi_en_desc,
    'category_slug'     => 'multisport-coaching',
]);
$napt_cc_multi_base_es = napt_cc_upsert_product([
    'slug'              => 'programa-mensual-multisport',
    'lang'              => 'es',
    'create'            => true,
    'title'             => 'Programa mensual',
    'price'             => '60',
    'description'       => $napt_cc_multi_es_inc_base,
    'short_description' => $napt_cc_multi_es_desc,
    'category_slug'     => 'coaching-de-multisport',
]);
napt_cc_save_translations($napt_cc_multi_base_en, $napt_cc_multi_base_es, 'multisport base');

$napt_cc_multi_nut_en = napt_cc_upsert_product([
    'slug'              => 'monthly-fee-multisport-coaching-paired-with-nutrition',
    'lang'              => 'en',
    'create'            => true,
    'title'             => 'Monthly fee multisport coaching paired with nutrition',
    'price'             => '95',
    'description'       => $napt_cc_multi_en_inc_nutrition,
    'short_description' => $napt_cc_multi_en_desc,
    'category_slug'     => 'multisport-coaching',
]);
$napt_cc_multi_nut_es = napt_cc_upsert_product([
    'slug'              => 'programa-mensual-multisport-acompanado-de-nutricion',
    'lang'              => 'es',
    'create'            => true,
    'title'             => 'Programa mensual acompañado de nutrición',
    'price'             => '95',
    'description'       => $napt_cc_multi_es_inc_nutrition,
    'short_description' => $napt_cc_multi_es_desc,
    'category_slug'     => 'coaching-de-multisport',
]);
napt_cc_save_translations($napt_cc_multi_nut_en, $napt_cc_multi_nut_es, 'multisport + nutrition');

$napt_cc_multi_str_en = napt_cc_upsert_product([
    'slug'              => 'monthly-fee-multisport-coaching-paired-with-strength-training',
    'lang'              => 'en',
    'create'            => true,
    'title'             => 'Monthly fee multisport coaching paired with strength training',
    'price'             => '95',
    'description'       => $napt_cc_multi_en_inc_strength,
    'short_description' => $napt_cc_multi_en_desc,
    'category_slug'     => 'multisport-coaching',
]);

$napt_cc_multi_complete_en = napt_cc_upsert_product([
    'slug'              => 'monthly-fee-multisport-coaching-complete-bundle',
    'lang'              => 'en',
    'create'            => true,
    'title'             => 'Monthly fee multisport coaching complete bundle',
    'price'             => '135',
    'description'       => $napt_cc_multi_en_inc_complete,
    'short_description' => $napt_cc_multi_en_desc,
    'category_slug'     => 'multisport-coaching',
]);
$napt_cc_multi_complete_es = napt_cc_upsert_product([
    'slug'              => 'programa-mensual-paquete-completo-multisport',
    'lang'              => 'es',
    'create'            => true,
    'title'             => 'Programa mensual paquete completo (carrera, ejercicios fuerza específicos y nutrición)',
    'price'             => '135',
    'description'       => $napt_cc_multi_es_inc_complete,
    'short_description' => $napt_cc_multi_es_desc,
    'category_slug'     => 'coaching-de-multisport',
]);
napt_cc_save_translations($napt_cc_multi_complete_en, $napt_cc_multi_complete_es, 'multisport complete bundle');

/* --------------------------------------------------------------------------
 * 8) Altas: Nutrición EN/ES (F-07/F-13)
 * ------------------------------------------------------------------------ */

napt_cc_out('== Altas Nutrición ==');

napt_cc_upsert_product([
    'slug'          => 'metabolic-consultation',
    'lang'          => 'en',
    'create'        => true,
    'title'         => 'Metabolic consultation',
    'price'         => null,
    'description'   => '',
    'category_slug' => 'nutrition-coaching',
    'enquire_text'  => 'Enquire for more information and price',
]);

napt_cc_upsert_product([
    'slug'          => 'consulta-metabolica-optimizacion',
    'lang'          => 'es',
    'create'        => true,
    'title'         => 'Consulta metabólica (optimización)',
    'price'         => '50',
    'description'   => $napt_cc_metabolic_es_desc,
    'category_slug' => 'consulta-de-nutricion',
]);

napt_cc_upsert_product([
    'slug'          => 'consulta-expres-de-nutricion',
    'lang'          => 'es',
    'create'        => true,
    'title'         => 'Consulta exprés de nutrición',
    'price'         => '40',
    'description'   => $napt_cc_expres_es_desc,
    'category_slug' => 'consulta-de-nutricion',
]);

/* --------------------------------------------------------------------------
 * Resultado
 * ------------------------------------------------------------------------ */

if ($napt_cc_errors) {
    echo "\n== RESULTADO: " . count($napt_cc_errors) . " error(es) ==\n";
    foreach ($napt_cc_errors as $error) {
        echo " - {$error}\n";
    }
    exit(1);
}

echo "\n== OK: cambios aplicados de forma idempotente ==\n";
