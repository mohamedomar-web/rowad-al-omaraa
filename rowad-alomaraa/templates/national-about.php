<?php
/**
 * National Page: من نحن (`/national/about-us/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

set_query_var( Rowad_Router::QUERY_VAR, 'national-about' );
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
				<span>من نحن</span>
			</div>
			<h1>من نحن — مدارس رواد الأمراء الأهلية</h1>
			<p>تأسست عام ١٤٢٩هـ بالرياض لإثراء خبرات طلابنا بأحدث الأساليب العلمية والتكنولوجية.</p>
		</div>
	</section>

	<section class="rao-section">
		<div class="rao-container">
			<div class="rao-illus-split" style="margin-bottom:2.5rem;">
				<div>
					<h2 class="rao-section-title" style="margin-bottom:1rem;">التأسيس والرسالة التعليمية</h2>
					<?php foreach ( $data['about']['paragraphs'] as $p ) : ?>
						<p style="margin-bottom:1rem;color:var(--ink-secondary);"><?php echo esc_html( $p ); ?></p>
					<?php endforeach; ?>
					<p style="color:var(--ink-secondary);"><strong>وحدة تدريب المدرسة:</strong> <?php echo esc_html( $data['about']['training_unit'] ); ?></p>
				</div>
				<div class="rao-illus-frame">
					<img src="<?php echo esc_url( $uri . '/assets/illustrations/kids-learning.png' ); ?>" alt="طلاب مدارس رواد الأمراء الأهلية">
				</div>
			</div>

			<div class="rao-folio-grid" style="margin-bottom:2.5rem;">
				<div class="rao-folio-cell">
					<h3>رؤيتنا</h3>
					<p><?php echo esc_html( $data['about']['vision'] ); ?></p>
				</div>
				<div class="rao-folio-cell">
					<h3>رسالتنا</h3>
					<p><?php echo esc_html( $data['about']['mission'] ); ?></p>
				</div>
			</div>

			<div class="rao-section-head">
				<h2 class="rao-section-title">آخر الأخبار</h2>
				<a class="rao-btn rao-btn-secondary" href="<?php echo esc_url( Rowad_Router::get_url( 'national-news' ) ); ?>">صفحة الأخبار الكاملة</a>
			</div>
			<div class="rao-news-grid">
				<?php foreach ( $data['news'] as $post ) : ?>
					<article class="rao-news-card">
						<img src="<?php echo esc_url( $uri . '/assets/media/' . $post['image'] ); ?>" alt="<?php echo esc_attr( $post['title'] ); ?>">
						<div class="rao-news-card-body">
							<span class="rao-badge rao-badge-brand" style="align-self:flex-start;"><?php echo esc_html( $post['date'] ); ?></span>
							<h3 style="font-size:1.05rem;"><?php echo esc_html( $post['title'] ); ?></h3>
							<p style="font-size:0.88rem;color:var(--ink-muted);"><?php echo esc_html( $post['excerpt'] ); ?></p>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
