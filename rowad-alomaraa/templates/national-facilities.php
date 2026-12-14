<?php
/**
 * National Page: مرافق المدرسة (`/national/facilities/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

set_query_var( Rowad_Router::QUERY_VAR, 'national-facilities' );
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
				<span>مرافق المدرسة</span>
			</div>
			<h1>مرافق مدارس رواد الأمراء الأهلية</h1>
			<p><?php echo esc_html( $data['facilities']['intro'] ); ?></p>
		</div>
	</section>

	<section class="rao-section">
		<div class="rao-container">
			<div class="rao-news-grid" style="margin-bottom:2.5rem;">
				<?php foreach ( $data['facilities']['items'] as $fac ) : ?>
					<article class="rao-news-card">
						<img src="<?php echo esc_url( $uri . '/assets/media/' . $fac['image'] ); ?>" alt="<?php echo esc_attr( $fac['title'] ); ?>">
						<div class="rao-news-card-body">
							<h2 style="font-size:1.15rem;color:var(--brand);"><?php echo esc_html( $fac['title'] ); ?></h2>
							<p style="font-size:0.9rem;color:var(--ink-secondary);"><?php echo esc_html( $fac['desc'] ); ?></p>
						</div>
					</article>
				<?php endforeach; ?>
			</div>

			<div class="rao-panel">
				<div class="rao-panel-body" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;">
					<p><strong>التزام الجودة والسلامة:</strong> <?php echo esc_html( $data['facilities']['closing'] ); ?></p>
					<a class="rao-btn rao-btn-gold" href="<?php echo esc_url( Rowad_Router::get_url( 'national-contact' ) ); ?>">احجز زيارة للمدرسة</a>
				</div>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
