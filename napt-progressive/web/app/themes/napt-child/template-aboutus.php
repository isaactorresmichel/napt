<?php get_header(); ?>
<?php
/**
 * Template Name: About us
 */
use Crayon\Utils\DynamicFeaturedImages;

?>

<?php while (have_posts()) : the_post(); ?>
	<?php get_template_part('templates/page', 'header'); ?>
	<?php $content = \Crayon\Utils\ContentSplitter::get_the_content(); ?>
	<?php $featured_images = DynamicFeaturedImages::getFeaturedImages(); ?>

	<?php if ($content) : ?>
		<section id="content-top">
			<div class="left">
				<?php if ($featured_images) : ?>
					<?php $fimage = array_shift($featured_images); ?>
					<div class="inner" style="background-image: url('<?= $fimage->full() ?>')"></div>
				<?php endif; ?>
			</div>
			<div class="right"><?= array_shift($content); ?></div>
		</section>
	<?php endif; ?>

	<?php if ($content) : ?>
		<?php $fimage = ($featured_images) ? array_shift($featured_images) : new DynamicFeaturedImages([]); ?>
		<section id="image-top" style="background-image: url('<?= $fimage->full() ?>')">
			<div class="inner">
				<?= array_shift($content); ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ($content) : ?>
		<section id="content-bottom">
			<div class="left">
				<?php if ($featured_images) : ?>
					<?php $fimage = array_shift($featured_images); ?>
					<div class="inner" style="background-image: url('<?= $fimage->full() ?>')"></div>
				<?php endif; ?>
			</div>
			<div class="right">
				<?= array_shift($content); ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ($content) : ?>
		<?php $fimage = ($featured_images) ? array_shift($featured_images) : new DynamicFeaturedImages([]); ?>
		<section id="image-bottom" style="background-image: url('<?= $fimage->full() ?>')">
			<div class="inner">
				<?= array_shift($content); ?>
			</div>
		</section>
	<?php endif; ?>

	<?php wp_link_pages([
        'before' => '<nav class="page-nav"><p>' . __('Pages:', 'napt-child'),
        'after'  => '</p></nav>',
    ]); ?>
<?php endwhile; ?>
<?php get_footer(); ?>
