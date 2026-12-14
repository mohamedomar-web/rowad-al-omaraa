<?php
/**
 * International Page: Studies Programs (`/international/programs/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

set_query_var( Rowad_Router::QUERY_VAR, 'international-programs' );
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
				<span>Studies Programs</span>
			</div>
			<h1>Studies Programs &amp; Academic Curricula</h1>
			<p><?php echo esc_html( $data['programs']['intro'] ); ?></p>
		</div>
	</section>

	<section class="rao-section">
		<div class="rao-container" style="display:grid;gap:2.5rem;">
			<div class="rao-panel">
				<div class="rao-panel-header"><h2 class="rao-panel-title">Curriculum Selection Criteria</h2></div>
				<div class="rao-panel-body">
					<ol class="rao-policy-list">
						<?php foreach ( $data['programs']['criteria'] as $c ) : ?>
							<li><?php echo esc_html( $c ); ?></li>
						<?php endforeach; ?>
					</ol>
				</div>
			</div>

			<div>
				<h2 class="rao-section-title" style="margin-bottom:0.5rem;">Educational Programs</h2>
				<p class="rao-section-desc" style="margin-bottom:1.5rem;"><?php echo esc_html( $data['programs']['sub_intro'] ); ?></p>
				<div class="rao-feature-grid">
					<?php foreach ( $data['programs']['cards'] as $card ) : ?>
						<article class="rao-feature-box rao-feature-box--media">
							<figure class="rao-feature-box-media">
								<img src="<?php echo esc_url( $uri . '/assets/media/' . $card['image'] ); ?>" alt="<?php echo esc_attr( $card['title'] ); ?>" loading="lazy">
							</figure>
							<div class="rao-feature-box-body">
								<h3><?php echo esc_html( $card['title'] ); ?></h3>
								<p>Aligned with Saudi Ministry of Education requirements and Cognia international standards.</p>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="rao-panel">
				<div class="rao-panel-body" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;">
					<p style="color:var(--ink-secondary);"><?php echo esc_html( $data['programs']['closing'] ); ?></p>
					<a class="rao-btn rao-btn-primary" href="<?php echo esc_url( Rowad_Router::get_url( 'international-applications' ) ); ?>">Apply Now</a>
				</div>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
