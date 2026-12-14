<?php
/**
 * International Page: Who Are We (`/international/who-are-we/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

set_query_var( Rowad_Router::QUERY_VAR, 'international-about' );
$uri  = get_template_directory_uri();
$data = rowad_get_international_content();
$w    = $data['who_are_we'];
get_header();
?>
<main>
	<section class="rao-page-banner">
		<div class="rao-container">
			<div class="rao-breadcrumb">
				<a href="<?php echo esc_url( Rowad_Router::get_url( 'international' ) ); ?>">Home</a>
				<span>/</span>
				<span>Who Are We</span>
			</div>
			<h1>Who Are We — Rowad Al-Omaraa International</h1>
			<p>Parent schools established 1429 AH; International Department opened 1445 AH in Riyadh.</p>
		</div>
	</section>

	<section class="rao-section">
		<div class="rao-container" style="display:grid;gap:2.5rem;">
			<div class="rao-illus-split">
				<div>
					<h2 class="rao-section-title" style="margin-bottom:1rem;">Our Story &amp; Philosophy</h2>
					<?php foreach ( $w['paragraphs'] as $p ) : ?>
						<p style="margin-bottom:0.9rem;color:var(--ink-secondary);"><?php echo esc_html( $p ); ?></p>
					<?php endforeach; ?>
				</div>
				<div class="rao-illus-frame">
					<img src="<?php echo esc_url( $uri . '/assets/illustrations/kids-learning.png' ); ?>" alt="Students exploring and learning">
				</div>
			</div>

			<div class="rao-folio-grid">
				<div class="rao-folio-cell">
					<h3>Our Vision</h3>
					<p><?php echo esc_html( $w['vision'] ); ?></p>
				</div>
				<div class="rao-folio-cell">
					<h3>Our Mission</h3>
					<ul style="margin:0;padding-inline-start:1.2rem;display:grid;gap:0.5rem;">
						<?php foreach ( $w['mission_items'] as $m ) : ?>
							<li><?php echo esc_html( $m ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>

			<div>
				<h2 class="rao-section-title" style="margin-bottom:0.5rem;">Our Core Values</h2>
				<p class="rao-section-desc" style="margin-bottom:1.5rem;"><?php echo esc_html( $w['values_intro'] ); ?></p>
				<div class="rao-feature-grid">
					<?php foreach ( $w['values'] as $val ) : ?>
						<article class="rao-feature-box">
							<h3><?php echo esc_html( $val['title'] ); ?></h3>
							<p><?php echo esc_html( $val['desc'] ); ?></p>
						</article>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="rao-panel">
				<div class="rao-panel-header"><h2 class="rao-panel-title">Learning Outcomes Upon Graduation</h2></div>
				<div class="rao-panel-body">
					<ol class="rao-policy-list">
						<?php foreach ( $w['outcomes'] as $out ) : ?>
							<li><?php echo esc_html( $out ); ?></li>
						<?php endforeach; ?>
					</ol>
				</div>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
