<?php
/**
 * Single Post template.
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
					<span class="rao-badge"><?php echo esc_html( get_the_date() ); ?></span>
				</div>
				<div class="rao-panel-body">
					<?php
					if ( has_post_thumbnail() ) {
						the_post_thumbnail( 'large', array( 'style' => 'border-radius:4px;margin-bottom:1.5rem;' ) );
					}
					the_content();
					?>
				</div>
			</article>
		<?php endwhile; ?>
	</div>
</main>
<?php
get_footer();
