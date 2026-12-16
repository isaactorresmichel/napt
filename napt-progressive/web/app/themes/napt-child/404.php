<?php get_header(); ?>
<div class="container">
	<?php get_template_part('templates/page', 'header'); ?>

    <div class="alert alert-warning">
		<?php _e('Sorry, but the page you were trying to view does not exist.', 'napt-child'); ?>
    </div>

	<?php get_search_form(); ?>
</div>
<?php get_footer(); ?>
