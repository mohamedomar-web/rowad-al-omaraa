<?php
/**
 * International Page: School Facilities (`/international/facilities/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

set_query_var( Rowad_Router::QUERY_VAR, 'international-facilities' );
$uri  = get_template_directory_uri();
$data = rowad_get_international_content();
get_header();
?>
<main>
	<section class="rao-page-banner">
		<div class="rao-container">
			<div class="rao-breadcrumb">
				<a href="<?php echo esc_url( Rowad_Router::get_url( 'international' ) ); ?>">Home</a>
				<span>/</span>
				<span>School Facilities</span>
			</div>
			<h1>School Facilities</h1>
			<p><?php echo esc_html( $data['facilities']['intro'] ); ?></p>
		</div>
	</section>

	<section class="rao-section">
		<div class="rao-container">
			<div class="rao-news-grid">
				<?php foreach ( $data['facilities']['items'] as $fac ) : ?>
					<article class="rao-news-card">
						<img src="<?php echo esc_url( $uri . '/assets/media/' . $fac['image'] ); ?>" alt="<?php echo esc_attr( $fac['title'] ); ?>">
						<div class="rao-news-card-body">
							<h2 style="font-size:1.15rem;color:var(--brand);"><?php echo esc_html( $fac['title'] ); ?></h2>
							<?php if ( ! empty( $fac['desc'] ) ) : ?>
								<p style="font-size:0.9rem;color:var(--ink-secondary);"><?php echo esc_html( $fac['desc'] ); ?></p>
							<?php endif; ?>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
