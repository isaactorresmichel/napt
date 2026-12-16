<?php

namespace Crayon\Utils;

use WP_Post;

/**
 * Class DynamicFeaturedImages
 * @package Crayon\Utils
 *
 * @method string full Full URL de imagen
 * @method string thumb URL de thumb de imagen
 * @method int attachmentId Attachment id de imagen
 *
 * Desde F3 (D-70/S-01) no depende de Dynamic Featured Image: las imágenes
 * adicionales se guardan en la meta nativa `_napt_featured_images` como
 * arreglo de IDs de adjuntos de WordPress (`_thumbnail_id` sigue siendo la
 * primera imagen). El orden devuelto se conserva: miniatura destacada primero
 * y luego las de `_napt_featured_images`.
 */
class DynamicFeaturedImages {
    private $featured_image = [];

    public function __construct(array $array) {
        $this->featured_image = $array;
    }

    public function __call($name, $args) {
        if (isset($this->featured_image[$name])) {
            return $this->featured_image[$name];
        }

        return false;
    }

    /**
     * Retorna arreglo con imagenes featured.
     * @return DynamicFeaturedImages[]
     */
    public static function getFeaturedImages() {
        $featured_images = [];

        /** @var WP_Post $post */
        $post_id = get_the_ID();

        $attachment_ids = [];

        $thumb_id = (int) get_post_thumbnail_id($post_id);
        if ($thumb_id > 0) {
            $attachment_ids[] = $thumb_id;
        }

        $extra_ids = get_post_meta($post_id, '_napt_featured_images', true);
        if (is_array($extra_ids)) {
            foreach ($extra_ids as $extra_id) {
                $extra_id = (int) $extra_id;
                if ($extra_id > 0 && !in_array($extra_id, $attachment_ids, true)) {
                    $attachment_ids[] = $extra_id;
                }
            }
        }

        foreach ($attachment_ids as $attachment_id) {
            $image = [];

            $_image                 = wp_get_attachment_image_src($attachment_id, 'thumbnail', true);
            $image['thumb']         = (isset($_image[0])) ? $_image[0] : '';
            $_image                 = wp_get_attachment_image_src($attachment_id, 'full', true);
            $image['full']          = (isset($_image[0])) ? $_image[0] : '';
            $image['attachment_id'] = $attachment_id;

            $featured_images[] = new DynamicFeaturedImages($image);
        }

        return $featured_images;
    }
}
