<?php
/**
 * National Page: أخبار الأقسام (`/national/news/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

set_query_var( Rowad_Router::QUERY_VAR, 'national-news' );
$uri        = get_template_directory_uri();
$news_items = rowad_get_news_items( 'national', 30 );
get_header();
?>
<main>
	<section class="rao-page-banner">
		<div class="rao-container">
			<div class="rao-breadcrumb">
				<a href="<?php echo esc_url( Rowad_Router::get_url( 'national' ) ); ?>">الرئيسية</a>
				<span>/</span>
				<span>أخبار الأقسام</span>
			</div>
			<h1>أخبار الأقسام والفعاليات المدرسية</h1>
			<p>تغطية كاملة لأنشطة وبطولات ومناسبات مدارس رواد الأمراء الأهلية.</p>
		</div>
	</section>

	<section class="rao-section">
		<div class="rao-container" style="display:grid;gap:2rem;">
			<?php foreach ( $news_items as $post ) : ?>
				<article id="<?php echo esc_attr( $post['id'] ); ?>" class="rao-panel">
					<div class="rao-panel-body">
						<div class="rao-illus-split">
							<div>
								<div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-bottom:0.75rem;">
									<span class="rao-badge rao-badge-brand"><?php echo esc_html( $post['category'] ); ?></span>
									<span class="rao-badge rao-badge-gold"><?php echo esc_html( $post['date'] ); ?></span>
									<span class="rao-badge"><?php echo esc_html( 'بقلم: ' . $post['author'] ); ?></span>
								</div>
								<h2 style="font-size:1.5rem;color:var(--brand);margin-bottom:1rem;"><?php echo esc_html( $post['title'] ); ?></h2>
								<?php foreach ( $post['body'] as $para ) : ?>
									<p style="margin-bottom:0.75rem;color:var(--ink-secondary);"><?php echo esc_html( $para ); ?></p>
								<?php endforeach; ?>
							</div>
							<figure class="rao-hero-media">
								<img src="<?php echo esc_url( $post['image_url'] ); ?>" alt="<?php echo esc_attr( $post['title'] ); ?>">
							</figure>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</section>
</main>
<?php get_footer(); ?>
