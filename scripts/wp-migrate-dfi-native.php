<?php
/**
 * F3 / D-70 / S-01: migra `dfiFeatured` (Dynamic Featured Image) a la meta
 * nativa `_napt_featured_images` de napt-core (arreglo de IDs de adjuntos).
 * Conserva el orden: `_thumbnail_id` sigue siendo la primera imagen y las
 * demás van en `_napt_featured_images` en el orden original de `dfiFeatured`.
 *
 * Uso:
 *   docker exec -i napt-progressive-dev-php-fpm wp --allow-root \
 *     --path=/var/www/html/web/wp eval-file /dev/stdin < scripts/wp-migrate-dfi-native.php
 */
if (!defined('ABSPATH')) {
    fwrite(STDERR, "Ejecutar con wp eval-file\n");
    exit(1);
}

global $wpdb;

$post_ids = get_posts([
    'post_type'   => 'any',
    'post_status' => 'any',
    'numberposts' => -1,
    'fields'      => 'ids',
    'meta_key'    => 'dfiFeatured',
]);

$migrated = 0;

foreach ($post_ids as $post_id) {
    $dfi = get_post_meta($post_id, 'dfiFeatured', true);
    $ids = [];

    if (is_array($dfi)) {
        foreach ($dfi as $entry) {
            if (!is_string($entry) || trim($entry) === '') {
                continue;
            }
            $parts = array_map('trim', explode(',', $entry));
            $full  = ltrim((string) end($parts), '/');
            if ($full === '') {
                continue;
            }

            $id = $wpdb->get_var($wpdb->prepare(
                "SELECT post_id FROM {$wpdb->postmeta}
                 WHERE meta_key = '_wp_attached_file' AND meta_value = %s
                 LIMIT 1",
                $full
            ));

            if (!$id) {
                $id = $wpdb->get_var($wpdb->prepare(
                    "SELECT post_id FROM {$wpdb->postmeta}
                     WHERE meta_key = '_wp_attached_file' AND meta_value LIKE %s
                     ORDER BY post_id ASC LIMIT 1",
                    '%' . $wpdb->esc_like(basename($full))
                ));
            }

            if ($id) {
                $ids[] = (int) $id;
            } else {
                fwrite(STDERR, "AVISO post {$post_id}: sin adjunto para {$full}\n");
            }
        }
    }

    if ($ids) {
        update_post_meta($post_id, '_napt_featured_images', array_values(array_unique($ids)));
    }
    delete_post_meta($post_id, 'dfiFeatured');
    $migrated++;
    echo "post {$post_id}: _napt_featured_images=" . implode(',', $ids) . "\n";
}

echo "migrados={$migrated}\n";
