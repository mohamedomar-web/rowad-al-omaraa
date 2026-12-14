<?php
/**
 * International Page: Behaviours Basics (`/international/behaviours/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

set_query_var( Rowad_Router::QUERY_VAR, 'international-behaviours' );
$data = rowad_get_international_content();
get_header();
?>
<main>
	<section class="rao-page-banner">
		<div class="rao-container">
			<div class="rao-breadcrumb">
				<a href="<?php echo esc_url( Rowad_Router::get_url( 'international' ) ); ?>">Home</a>
				<span>/</span>
				<span>Behaviours Basics</span>
			</div>
			<h1>Behaviours Basics &amp; Student Conduct</h1>
			<p><?php echo esc_html( $data['behaviours']['intro'] ); ?></p>
		</div>
	</section>

	<section class="rao-section">
		<div class="rao-container" style="max-width:960px;">
			<div class="rao-panel">
				<div class="rao-panel-header">
					<h2 class="rao-panel-title">10 Core Student Conduct Principles</h2>
					<a class="rao-btn rao-btn-secondary rao-btn-sm" href="<?php echo esc_url( Rowad_Router::get_url( 'international-contact' ) ); ?>">Contact Us</a>
				</div>
				<div class="rao-panel-body">
					<ol class="rao-policy-list">
						<?php foreach ( $data['behaviours']['rules'] as $rule ) : ?>
							<li><?php echo esc_html( $rule ); ?></li>
						<?php endforeach; ?>
					</ol>
				</div>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
