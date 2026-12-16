<?php

use Crayon\Utils\DynamicFeaturedImages;

$featured_images = DynamicFeaturedImages::getFeaturedImages(); ?>

<?php if ($featured_images) : ?>
	<?php $fimage = array_shift($featured_images); ?>
	<div class="contact-parallax" style="background-image: url('<?= $fimage->full() ?>')">
		<div class="inner">
			<h1>I am here to help you reach whatever goal you have in mind.</h1>
			<br>
			<a href="/contact" class="btn btn-warning btn-large">Contact</a>
		</div>
	</div>
<?php endif; ?>
