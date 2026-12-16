<?php
/**
 * The template for displaying product category thumbnails within loops
 *
 * Port 1:1 de `woocommerce/content-product_cat.php` (2.6.1) de A.
 * WooCommerce 11 ya no envuelve thumbnail/content; A sí, y el CSS legacy
 * depende de esos wrappers.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 2.6.1
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<li <?php wc_product_cat_class('', $category); ?>>
    <?php
    /**
     * woocommerce_before_subcategory hook.
     *
     * @hooked woocommerce_template_loop_category_link_open - 10
     */
    do_action('woocommerce_before_subcategory', $category);
    ?>

    <div class="thumbnail">
        <?php
        /**
         * woocommerce_before_subcategory_title hook.
         *
         * @hooked woocommerce_subcategory_thumbnail - 10
         */
        do_action('woocommerce_before_subcategory_title', $category);
        ?>
    </div>
    <div class="content">
        <?php
        /**
         * woocommerce_shop_loop_subcategory_title hook.
         *
         * @hooked woocommerce_template_loop_category_title - 10
         */
        do_action('woocommerce_shop_loop_subcategory_title', $category);

        /**
         * woocommerce_after_subcategory_title hook.
         */
        do_action('woocommerce_after_subcategory_title', $category);
        ?>
        <img class="paypal" src="<?= get_stylesheet_directory_uri() ?>/assets/images/paypal.png" alt="PayPal">
    </div>

    <?php
    /**
     * woocommerce_after_subcategory hook.
     *
     * @hooked woocommerce_template_loop_category_link_close - 10
     */
    do_action('woocommerce_after_subcategory', $category);
    ?>
</li>
