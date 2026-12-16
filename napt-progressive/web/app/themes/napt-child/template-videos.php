<?php get_header(); ?>
<?php
/**
 * Template Name: Videos
 *
 * Port de `template-videos.php` de A. El render de cada video replica el Twig
 * `videos.html.twig` (`video-type-N` + `.video` + `.title`) sin dependencia de Twig.
 */

?>

<?php while (have_posts()) : the_post(); ?>
	<?php get_template_part('templates/page', 'header'); ?>
	<?php get_template_part('templates/content', 'page'); ?>
<?php endwhile; ?>

<?php wp_reset_query(); ?>

<?php $query = \Crayon\Entity\Videos::getVideosQueryWithPagination(6); ?>

<?php if ($query->have_posts()) : ?>
	<?php
    $counter = 0;
    $out     = '';
    ?>

	<?php while ($query->have_posts()) : $query->the_post(); ?>
		<?php
        $video    = $query->post;
        $template = 'videos' . $counter % 6;

        if (empty($video->post_content)) {
            continue;
        }

        $counter++;

        switch ($template) {
            case 'videos0':
            case 'videos3':
                $type = 1;
                break;
            case 'videos1':
            case 'videos5':
                $type = 2;
                break;
            case 'videos2':
            case 'videos4':
                $type = 3;
                break;
        }

        // Mismo whitespace que `twig_templates/videos.html.twig` de A para que
        // `wpautop` genere el `<p>` alrededor de `<small>` igual que en A.
        $out .= '<div class="video-type-' . $type . '">' . "\n"
            . '    <div class="video">' . $video->post_content . '</div>' . "\n"
            . '    <div class="title">' . "\n"
            . '        <h2>' . esc_html($video->post_title) . '</h2>' . "\n"
            . '        <small>' . esc_html($video->post_date) . '</small>' . "\n"
            . '    </div>' . "\n"
            . '</div>' . "\n";
        ?>
	<?php endwhile; ?>
    <div id="videos" class="container">
		<?= apply_filters('the_content', $out) ?>
    </div>

	<?php if ($query->max_num_pages > 1) : ?>
        <div class="container pagination-container">

			<?php
            $navigation = '';

            $args = wp_parse_args([], [
                'prev_text'          => __('Older posts', 'napt-child'),
                'next_text'          => __('Newer posts', 'napt-child'),
                'screen_reader_text' => __('Posts navigation', 'napt-child'),
            ]);

            $prev_link = get_next_posts_link($args['prev_text'], $query->max_num_pages);
            $next_link = get_previous_posts_link($args['next_text']);

            $navigation .= '<div class="nav-previous">';
            if ($prev_link) {
                $navigation .= $prev_link;
            }
            $navigation .= '</div>';

            $navigation .= '<div class="nav-next">';
            if ($next_link) {
                $navigation .= $next_link;
            }
            $navigation .= '</div>';
            ?>
			<?= _navigation_markup($navigation, 'posts-navigation', $args['screen_reader_text']) ?>
        </div>
	<?php endif; ?>
<?php endif; ?>

<?php get_template_part('templates/footer', 'video'); ?>
<?php get_footer(); ?>
