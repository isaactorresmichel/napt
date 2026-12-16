<?php
/**
 * Footer global NAPT — port 1:1 de A (`templates/footer.php`).
 *
 * Contacto y firma salen de theme mods (`napt_footer_email`,
 * `napt_footer_phone`, `napt_footer_signature`). Si no hay valor, el bloque no
 * se imprime: no se inventan datos.
 *
 * @package napt-child
 */

if (!defined('ABSPATH')) {
    exit;
}

$napt_email     = get_theme_mod('napt_footer_email', '');
$napt_phone     = get_theme_mod('napt_footer_phone', '');
$napt_signature = get_theme_mod('napt_footer_signature', '');

// A oculta #footer-top en contact, videos, error404, search, blog y single-post.
$napt_body_classes = get_body_class();
$napt_hide_top     = (bool) array_intersect(
    ['contact', 'videos', 'error404', 'search', 'blog', 'single-post'],
    $napt_body_classes
);
?>
</main><!-- /.main -->
<?php if (napt_display_sidebar()) : ?>
    <aside class="sidebar">
        <?php get_template_part('templates/sidebar'); ?>
    </aside><!-- /.sidebar -->
<?php endif; ?>
</div><!-- /.main-wrapper -->
<footer id="main-footer">
    <?php if (!$napt_hide_top) : ?>
        <div id="footer-top" class="container">
            <a class="brand" href="<?php echo esc_url(home_url('/')); ?>">
                <img src="<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/images/logo-full.png'); ?>" alt="<?php echo esc_attr('Nutrition & Personal Training'); ?>">
            </a>
            <h2><?php esc_html_e('Thanks for contacting me!', 'napt-child'); ?></h2>
            <p><?php esc_html_e('Call or e-mail for additional information', 'napt-child'); ?></p>
            <a href="<?php echo esc_url(home_url('/blog/')); ?>" class="blog" title="Blog">Blog</a>
        </div>
    <?php endif; ?>
    <div id="footer-bottom">
        <div class="container">
            <div class="col-xs-12 col-sm-4 reference">
                <?php if ($napt_email || $napt_phone) : ?>
                    <p>
                        <?php if ($napt_email) : ?>
                            E-mail: <a href="<?php echo esc_url(napt_footer_contact_href('mailto', $napt_email)); ?>"><?php echo esc_html($napt_email); ?></a>
                        <?php endif; ?>
                        <?php if ($napt_email && $napt_phone) : ?><br><?php endif; ?>
                        <?php if ($napt_phone) : ?>
                            CAN: <a href="<?php echo esc_url(napt_footer_contact_href('tel', $napt_phone)); ?>"><?php echo esc_html($napt_phone); ?></a>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </div>
            <div class="col-xs-12 col-sm-4">
                <?php dynamic_sidebar('sidebar-footer'); ?>
            </div>
            <div class="col-xs-12 col-sm-4 copyleft">
                <p>
                    <?php if ($napt_signature) : ?>
                        <?php echo esc_html($napt_signature); ?><br>
                    <?php endif; ?>
                    <strong>NUTRITION &amp; PERSONAL TRAINING</strong>
                </p>
            </div>
        </div>
    </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
