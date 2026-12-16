<div class="container">
	<?php while (have_posts()) : the_post(); ?>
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
            <header>
                <h1 class="entry-title"><?php the_title(); ?></h1>
				<?php get_template_part('templates/entry-meta'); ?>
            </header>
            <div class="entry-content">
				<?php the_content(); ?>
            </div>
            <footer>
				<?php wp_link_pages(['before' => '<nav class="page-nav"><p>' . __('Pages:', 'napt-child'), 'after' => '</p></nav>']); ?>
            </footer>
			<?php comments_template('/templates/comments.php'); ?>
        </article>
	<?php endwhile; ?>
</div>
