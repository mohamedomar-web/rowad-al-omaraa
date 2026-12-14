<?php
/**
 * Standard WordPress Page template.
 *
 * @package Rowad_AlOmaraa
 */

get_header();
?>
<main class="rao-section">
	<div class="rao-container" style="max-width:900px;">
		<?php while ( have_posts() ) : the_post(); ?>
			<article class="rao-panel">
				<div class="rao-panel-header">
					<h1 class="rao-panel-title"><?php the_title(); ?></h1>
				</div>
				<div class="rao-panel-body">
					<?php the_content(); ?>
				</div>
			</article>
		<?php endwhile; ?>
	</div>
</main>
<?php
get_footer();
