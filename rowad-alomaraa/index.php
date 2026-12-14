<?php
/**
 * Fallback index template.
 *
 * @package Rowad_AlOmaraa
 */

get_header();
?>
<main class="rao-section">
	<div class="rao-container">
		<?php if ( have_posts() ) : ?>
			<div style="display:grid;gap:1.5rem;">
				<?php while ( have_posts() ) : the_post(); ?>
					<article class="rao-panel">
						<div class="rao-panel-header">
							<h2 class="rao-panel-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<span class="rao-badge"><?php echo esc_html( get_the_date() ); ?></span>
						</div>
						<div class="rao-panel-body"><?php the_excerpt(); ?></div>
					</article>
				<?php endwhile; ?>
			</div>
		<?php else : ?>
			<div class="rao-empty">لا توجد مقالات منشورة حالياً.</div>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
