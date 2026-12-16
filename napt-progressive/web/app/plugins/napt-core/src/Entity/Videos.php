<?php

namespace Crayon\Entity;

use WP_Query;

class Videos implements DataType {

    /**
     * Get a WP_Query for Videos
     *
     * @param int $posts_per_page
     * @param string $order
     *
     * @return \WP_Query
     */
    public static function getVideosQueryWithPagination($posts_per_page = -1, $order = 'DESC') {
        $paged = (get_query_var('paged')) ? get_query_var('paged') : 1;

        $args = array(
            'post_type'              => array(static::getDataTypeId()),
            'posts_per_page'         => $posts_per_page,
            'order'                  => $order,
            'cache_results'          => true,
            'update_post_meta_cache' => true,
            'update_post_term_cache' => true,
            'paged'                  => $paged,
        );

        return new WP_Query($args);
    }

    /**
     * Get a defined number of posts
     *
     * @param int $posts_per_page
     * @param string $order
     * @param bool $random
     *
     * @return \WP_Post[]
     */
    public static function getPostItems($posts_per_page = -1, $order = 'DESC', $random = false) {
        $args = array(
            'post_type'              => array(static::getDataTypeId()),
            'posts_per_page'         => $posts_per_page,
            'order'                  => $order,
            'cache_results'          => true,
            'update_post_meta_cache' => true,
            'update_post_term_cache' => true,
        );

        if ($random) {
            $args['orderby'] = 'rand';
        }

        $query  = new WP_Query($args);
        $result = array();

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $result[] = $query->post;
            }
        }

        wp_reset_postdata();

        return $result;
    }

    /**
     * @inheritdoc
     */
    public static function registerDataType() {
        $labels = array(
            'name'                  => 'Videos',
            'singular_name'         => 'Video',
            'menu_name'             => 'Videos',
            'name_admin_bar'        => 'Videos',
            'archives'              => 'Archived videos',
            'parent_item_colon'     => 'Parent item',
            'all_items'             => 'All items',
            'add_new_item'          => 'Add new video',
            'add_new'               => 'Add new',
            'new_item'              => 'New video',
            'edit_item'             => 'Edit video',
            'update_item'           => 'Update video',
            'view_item'             => 'View item',
            'search_items'          => 'Search items',
            'not_found'             => 'Item not found',
            'not_found_in_trash'    => 'Item not found in trash',
            'featured_image'        => 'Featured image',
            'set_featured_image'    => 'Set featured image',
            'remove_featured_image' => 'Remove featured image',
            'use_featured_image'    => 'Use featured image',
            'insert_into_item'      => 'Insert into item',
            'uploaded_to_this_item' => 'Uploaded to this item',
            'items_list'            => 'Services list',
            'items_list_navigation' => 'Services list',
            'filter_items_list'     => 'Filter items',
        );

        $args = array(
            'label'               => 'Videos',
            'description'         => 'Videos shown in the video section.',
            'labels'              => $labels,
            'supports'            => array('title', 'editor'),
            'hierarchical'        => false,
            'public'              => false,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'menu_position'       => 5,
            'menu_icon'           => 'dashicons-format-video',
            'show_in_admin_bar'   => false,
            'show_in_nav_menus'   => false,
            'can_export'          => false,
            'has_archive'         => false,
            'exclude_from_search' => true,
            'publicly_queryable'  => false,
            'rewrite'             => false,
            'capability_type'     => 'page',
        );

        register_post_type(static::getDataTypeId(), $args);

        add_filter('dfi_post_types', [static::class, 'dynamicFeatureImageFilter'], 0);
    }

    /**
     * Quita el CPT de la lista de tipos con Dynamic Featured Images.
     * @param array $post_types
     *
     * @return mixed
     */
    public static function dynamicFeatureImageFilter($post_types) {
        if (isset($post_types[static::getDataTypeId()])) {
            unset($post_types[static::getDataTypeId()]);
        }

        return $post_types;
    }

    /**
     * @inheritdoc
     * @return string
     */
    public static function getDataTypeId() {
        return 'videos';
    }
}
