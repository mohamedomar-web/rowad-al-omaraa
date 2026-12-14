<?php
/**
 * National Page: المناهج التعليمية (`/national/curriculum/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

set_query_var( Rowad_Router::QUERY_VAR, 'national-curriculum' );
$uri  = get_template_directory_uri();
$data = rowad_get_national_content();
get_header();
?>
<main>
	<section class="rao-page-banner">
		<div class="rao-container">
			<div class="rao-breadcrumb">
				<a href="<?php echo esc_url( Rowad_Router::get_url( 'national' ) ); ?>">الرئيسية</a>
				<span>/</span>
				<span>المناهج التعليمية</span>
			</div>
			<h1>المناهج التعليمية</h1>
			<p><?php echo esc_html( $data['curriculum']['intro'] ); ?></p>
		</div>
	</section>

	<section class="rao-section">
		<div class="rao-container">
			<div class="rao-two-col" style="margin-bottom:2.5rem;">
				<div class="rao-panel">
					<div class="rao-panel-header"><h2 class="rao-panel-title">معايير اختيار المناهج التعليمية</h2></div>
					<div class="rao-panel-body">
						<ol class="rao-policy-list">
							<?php foreach ( $data['curriculum']['criteria'] as $c ) : ?>
								<li><?php echo esc_html( $c ); ?></li>
							<?php endforeach; ?>
						</ol>
					</div>
				</div>

				<div class="rao-panel">
					<div class="rao-panel-header"><h2 class="rao-panel-title">المناهج الدراسية المعتمدة من وزارة التعليم</h2></div>
					<div class="rao-panel-body">
						<ol class="rao-policy-list" style="margin-bottom:1rem;">
							<?php foreach ( $data['curriculum']['approved'] as $a ) : ?>
								<li><?php echo esc_html( $a ); ?></li>
							<?php endforeach; ?>
						</ol>
						<p style="font-size:0.9rem;color:var(--ink-secondary);"><?php echo esc_html( $data['curriculum']['approved_note'] ); ?></p>
					</div>
				</div>
			</div>

			<h2 class="rao-section-title" style="margin-bottom:1.25rem;">المناهج الحديثة والتعلم النشط</h2>
			<div class="rao-feature-grid" style="margin-bottom:2.5rem;">
				<?php foreach ( $data['curriculum']['modern'] as $m ) : ?>
					<article class="rao-feature-box rao-feature-box--media">
						<figure class="rao-feature-box-media">
							<img src="<?php echo esc_url( $uri . '/assets/media/' . $m['image'] ); ?>" alt="<?php echo esc_attr( $m['title'] ); ?>" loading="lazy">
						</figure>
						<div class="rao-feature-box-body">
							<h3><?php echo esc_html( $m['title'] ); ?></h3>
							<p><?php echo esc_html( $m['desc'] ); ?></p>
						</div>
					</article>
				<?php endforeach; ?>
			</div>

			<h2 class="rao-section-title" style="margin-bottom:1.25rem;">البرامج المساندة والأنشطة التعليمية</h2>
			<div class="rao-feature-grid" style="margin-bottom:2rem;">
				<?php foreach ( $data['curriculum']['home_cards'] as $card ) : ?>
					<article class="rao-feature-box rao-feature-box--media">
						<figure class="rao-feature-box-media">
							<img src="<?php echo esc_url( $uri . '/assets/media/' . $card['image'] ); ?>" alt="<?php echo esc_attr( $card['title'] ); ?>" loading="lazy">
						</figure>
						<div class="rao-feature-box-body">
							<h3><?php echo esc_html( $card['title'] ); ?></h3>
							<p><?php echo esc_html( $card['desc'] ); ?></p>
						</div>
					</article>
				<?php endforeach; ?>
			</div>

			<div class="rao-panel">
				<div class="rao-panel-body" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;">
					<p style="color:var(--ink-secondary);"><?php echo esc_html( $data['curriculum']['closing'] ); ?></p>
					<a class="rao-btn rao-btn-primary" href="<?php echo esc_url( Rowad_Router::get_url( 'national-admissions' ) ); ?>">التسجيل والقبول</a>
				</div>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
