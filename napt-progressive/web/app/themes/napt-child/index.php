<?php get_header(); ?>
<?php get_template_part('templates/page', 'header'); ?>

<div class="container">
	<?php if (!have_posts()) : ?>
		<div class="alert alert-warning">
			<?php _e('Sorry, no results were found.', 'napt-child'); ?>
		</div>
		<?php get_search_form(); ?>
	<?php endif; ?>

	<?php $iterator = true; ?>
	<?php while (have_posts()) : the_post(); ?>
		<article <?php post_class($iterator ? 'odd' : 'even'); ?>>
			<?php $featured_images = \Crayon\Utils\DynamicFeaturedImages::getFeaturedImages(); ?>
			<?php
            $img = '';
            if ($featured_images) {
                /** @var \Crayon\Utils\DynamicFeaturedImages $fim */
                $fim = array_shift($featured_images);
                $img = "style=\"background-image: url('{$fim->full()}')\"";
            }
            ?>
			<div class="featured-image top" <?= $img ?>>
			</div>
			<div class="content">
				<header>
					<h2 class="entry-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<?php get_template_part('templates/entry-meta'); ?>
				</header>
				<div class="entry-summary">
					<?php the_excerpt(); ?>
				</div>
			</div>
			<div class="featured-image bottom" <?= $img ?>>
			</div>
			<?php $iterator = !$iterator; ?>
		</article>

	<?php endwhile; ?>

	<?php the_posts_navigation(); ?>
</div>
<?php get_footer(); ?>
