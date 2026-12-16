<article <?php post_class(); ?>>
	<?php $featured_images = \Crayon\Utils\DynamicFeaturedImages::getFeaturedImages(); ?>
	<?php
    $img = '';
    if ($featured_images) {
        /** @var \Crayon\Utils\DynamicFeaturedImages $fim */
        $fim = array_shift($featured_images);
        $img = "style=\"background-image: url('{$fim->full()}')\"";
    }
    ?>
    <div class="featured-image" <?= $img ?>>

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
</article>
