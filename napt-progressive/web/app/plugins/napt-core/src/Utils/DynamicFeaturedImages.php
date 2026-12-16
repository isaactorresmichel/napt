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

        $image    = [];
        $thumb_id = get_post_thumbnail_id($post_id);

        if (!empty($thumb_id)) {
            $_image                 = wp_get_attachment_image_src($thumb_id, 'thumbnail', true);
            $image['thumb']         = (isset($_image[0])) ? $_image[0] : '';
            $_image                 = wp_get_attachment_image_src($thumb_id, 'full', true);
            $image['full']          = (isset($_image[0])) ? $_image[0] : '';
            $image['attachment_id'] = $thumb_id;

            $featured_images[] = new DynamicFeaturedImages($image);
        }

        if (class_exists('Dynamic_Featured_Image')) {
            global $dynamic_featured_image;
            /** @var \Dynamic_Featured_Image $dynamic_featured_image */
            $_featured_images = $dynamic_featured_image->get_featured_images();

            foreach ($_featured_images as $featured_image) {
                $featured_images[] = new DynamicFeaturedImages($featured_image);
            }
        }

        return $featured_images;
    }
}
