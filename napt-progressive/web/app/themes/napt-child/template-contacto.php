<?php get_header(); ?>
<?php
/**
 * Template Name: Contact
 */
use Crayon\Utils\DynamicFeaturedImages;

?>

<?php while (have_posts()) : the_post(); ?>
	<?php get_template_part('templates/page', 'header'); ?>
    <div class="container">
        <div class="col-xs-12 col-sm-6 left">
			<?php $content = \Crayon\Utils\ContentSplitter::get_the_content(); ?>
			<?php while ($content) : ?>
				<?= array_shift($content) ?>
			<?php endwhile; ?>
			<?php dynamic_sidebar('contact-region'); ?>
        </div>
        <div class="col-xs-12 col-sm-6 right">
        <?php if (function_exists('pll_current_language') && pll_current_language() == 'en') : ?>
          <?= do_shortcode('[ninja_form id=1]') ?>
          <?php else : ?>
          <?= do_shortcode('[ninja_form id=2]') ?>
        <?php endif; ?>
        </div>
    </div>
	<?php $featured_images = DynamicFeaturedImages::getFeaturedImages(); ?>
	<?php if ($featured_images) : ?>
		<?php $fimage = array_shift($featured_images); ?>
        <div class="contact-parallax" style="background-image: url('<?= $fimage->full() ?>')">
            <div class="inner">
                <h1><?= __('contact us', 'napt-child') ?></h1>
                <h2><?= __("I'd love to be able to help you", 'napt-child') ?></h2>
            </div>
        </div>
	<?php endif ?>
<?php endwhile; ?>
<?php get_footer(); ?>
