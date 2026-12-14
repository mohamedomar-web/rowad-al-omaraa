<?php
/**
 * National Schools Public Homepage (Arabic RTL — #0C7177 + Sunshine #F4B942).
 * Populated 100% from verbatim rowadalomaraa.edu.sa data.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

set_query_var( Rowad_Router::QUERY_VAR, 'national' );
$uri  = get_template_directory_uri();
$data = rowad_get_national_content();

get_header();
?>

<main>
	<!-- Interactive Hero Slider -->
	<section class="rao-hero-slider" data-hero-slider aria-label="عرض شرائح المدارس الأهلية">
		<?php echo rowad_decor_hero_sparkles(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<div class="rao-hero-slides">
			<?php foreach ( $data['hero_slides'] as $idx => $slide ) : ?>
				<article class="rao-hero-slide <?php echo 0 === $idx ? 'is-active' : ''; ?>" aria-hidden="<?php echo 0 === $idx ? 'false' : 'true'; ?>">
					<img class="rao-hero-slide-img" src="<?php echo esc_url( $uri . '/assets/media/' . $slide['image'] ); ?>" alt="<?php echo esc_attr( $slide['title'] ); ?>">
					<div class="rao-hero-scrim" aria-hidden="true"></div>
					<div class="rao-hero-slide-content">
						<div class="rao-container">
							<div class="rao-hero-slide-box">
								<?php if ( 0 === $idx ) : ?>
									<h1><?php echo esc_html( $slide['title'] ); ?></h1>
								<?php else : ?>
									<h2><?php echo esc_html( $slide['title'] ); ?></h2>
								<?php endif; ?>
								<p><?php echo esc_html( $slide['subtitle'] ); ?></p>
								<div class="rao-hero-slide-actions">
									<a class="rao-btn rao-btn-gold rao-btn-lg" href="<?php echo esc_url( Rowad_Router::get_url( $slide['cta_route'] ) ); ?>"><?php echo esc_html( $slide['cta_text'] ); ?></a>
									<a class="rao-btn rao-btn-ghost rao-btn-lg" href="<?php echo esc_url( Rowad_Router::get_url( $slide['alt_route'] ) ); ?>"><?php echo esc_html( $slide['alt_text'] ); ?></a>
								</div>
							</div>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>

		<div class="rao-slider-controls">
			<div class="rao-container rao-slider-controls-inner">
				<div class="rao-slider-dots" role="tablist" aria-label="شرائح الصفحة الرئيسية">
					<?php foreach ( $data['hero_slides'] as $idx => $s ) : ?>
						<button type="button" class="rao-slider-dot <?php echo 0 === $idx ? 'is-active' : ''; ?>" aria-label="<?php echo esc_attr( 'الشريحة ' . ( $idx + 1 ) ); ?>" aria-current="<?php echo 0 === $idx ? 'true' : 'false'; ?>"></button>
					<?php endforeach; ?>
				</div>
				<div class="rao-slider-arrows">
					<button type="button" class="rao-slider-arrow" data-slider-prev aria-label="الشريحة السابقة">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="9 18 15 12 9 6"/></svg>
					</button>
					<button type="button" class="rao-slider-arrow" data-slider-next aria-label="الشريحة التالية">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="15 18 9 12 15 6"/></svg>
					</button>
				</div>
			</div>
		</div>
	</section>

	<!-- 4 Core Pillars -->
	<section class="rao-section rao-section--surface">
		<div class="rao-container">
			<div class="rao-feature-grid rao-pillars-grid" data-pillar-stagger>
				<?php foreach ( $data['features'] as $idx => $feat ) : ?>
					<article class="rao-feature-box rao-pillar-card" style="--pillar-i:<?php echo (int) $idx; ?>;">
						<span class="rao-pillar-rule" aria-hidden="true"></span>
						<h3><?php echo esc_html( $feat['title'] ); ?></h3>
						<p><?php echo esc_html( $feat['desc'] ); ?></p>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- About Us + Kids Learning Illustration + Vision & Mission -->
	<section class="rao-section rao-has-decor">
		<?php
		echo rowad_decor_sun( 'is-top-right', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo rowad_decor_plane( 'is-bottom-left', -15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
		<div class="rao-container">
			<div class="rao-illus-split" style="margin-bottom:3rem;">
				<div>
					<h2 class="rao-section-title">من نحن</h2>
					<?php foreach ( $data['about']['paragraphs'] as $p ) : ?>
						<p style="margin-bottom:0.9rem;color:var(--ink-secondary);"><?php echo esc_html( $p ); ?></p>
					<?php endforeach; ?>
					<div style="display:flex;gap:0.75rem;flex-wrap:wrap;margin-top:1.25rem;">
						<a class="rao-btn rao-btn-primary" href="<?php echo esc_url( Rowad_Router::get_url( 'national-about' ) ); ?>">تعرف علينا</a>
						<a class="rao-btn rao-btn-secondary" href="<?php echo esc_url( Rowad_Router::get_url( 'national-tuition' ) ); ?>">الرسوم الدراسية</a>
					</div>
				</div>
				<div class="rao-illus-frame">
					<img src="<?php echo esc_url( $uri . '/assets/illustrations/kids-learning.png' ); ?>" alt="طلاب مدارس رواد الأمراء الأهلية">
				</div>
			</div>

			<div class="rao-kpi-grid" style="margin-bottom:2.5rem;">
				<?php foreach ( $data['counters'] as $c ) : ?>
					<div class="rao-kpi">
						<strong class="rao-kpi-value"><?php echo esc_html( $c['value'] ); ?></strong>
						<span class="rao-kpi-label"><?php echo esc_html( $c['label'] ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="rao-folio-grid">
				<div class="rao-folio-cell">
					<h3>رؤيتنا</h3>
					<p><?php echo esc_html( $data['about']['vision'] ); ?></p>
				</div>
				<div class="rao-folio-cell">
					<h3>رسالتنا</h3>
					<p><?php echo esc_html( $data['about']['mission'] ); ?></p>
				</div>
			</div>
		</div>
	</section>

	<!-- Educational Curricula & Training Unit -->
	<section class="rao-section rao-section--surface rao-has-decor rao-section--clouds">
		<?php
		echo rowad_decor_rocket( 'is-top-left', -18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo rowad_decor_book( 'is-bottom-right', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
		<div class="rao-container">
			<div class="rao-section-head">
				<div>
					<h2 class="rao-section-title">مناهجنا التعليمية</h2>
					<p class="rao-section-desc"><?php echo esc_html( $data['curriculum']['intro'] ); ?></p>
				</div>
				<a class="rao-btn rao-btn-primary" href="<?php echo esc_url( Rowad_Router::get_url( 'national-curriculum' ) ); ?>">عرض التفاصيل</a>
			</div>

			<div class="rao-feature-grid" style="margin-bottom:2rem;">
				<?php foreach ( $data['curriculum']['home_cards'] as $card ) : ?>
					<article class="rao-feature-box rao-feature-box--media" style="background:var(--ground);">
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
				<div class="rao-panel-header">
					<h3 class="rao-panel-title">وحدة تدريب المدرسة</h3>
					<a class="rao-btn rao-btn-secondary rao-btn-sm" href="<?php echo esc_url( Rowad_Router::get_url( 'national-facilities' ) ); ?>">مرافق المدرسة</a>
				</div>
				<div class="rao-panel-body">
					<p><?php echo esc_html( $data['about']['training_unit'] ); ?></p>
				</div>
			</div>
		</div>
	</section>

	<!-- Facilities Photo Mosaic -->
	<section class="rao-section rao-has-decor">
		<?php
		echo rowad_decor_balloon( 'is-top-left', -16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo rowad_decor_rainbow( 'is-bottom-right', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
		<div class="rao-container">
			<div class="rao-section-head">
				<div>
					<h2 class="rao-section-title">معرض المرافق والحياة المدرسية</h2>
					<p class="rao-section-desc"><?php echo esc_html( $data['facilities']['intro'] ); ?></p>
				</div>
				<a class="rao-btn rao-btn-secondary" href="<?php echo esc_url( Rowad_Router::get_url( 'national-facilities' ) ); ?>">المزيد من الصور والمرافق</a>
			</div>

			<div class="rao-gallery-mosaic">
				<figure class="rao-gallery-tile rao-gallery-tile--tall">
					<img src="<?php echo esc_url( $uri . '/assets/media/classroom-active.jpg' ); ?>" alt="التعلم النشط داخل الفصول">
					<figcaption>فصول التعلم النشط والعروض الطلابية</figcaption>
				</figure>
				<figure class="rao-gallery-tile">
					<img src="<?php echo esc_url( $uri . '/assets/media/science-lab.jpeg' ); ?>" alt="المختبرات العلمية">
					<figcaption>المختبرات العلمية ومعامل الحاسب</figcaption>
				</figure>
				<figure class="rao-gallery-tile">
					<img src="<?php echo esc_url( $uri . '/assets/media/classroom-smart.jpg' ); ?>" alt="الفصول الذكية">
					<figcaption>مركز مصادر التعلم والفصول الذكية</figcaption>
				</figure>
				<figure class="rao-gallery-tile">
					<img src="<?php echo esc_url( $uri . '/assets/media/football-pitch.jpeg' ); ?>" alt="الملاعب الرياضية">
					<figcaption>الملاعب الرياضية والساحات الخارجية</figcaption>
				</figure>
				<figure class="rao-gallery-tile">
					<img src="<?php echo esc_url( $uri . '/assets/media/kg-activity.jpg' ); ?>" alt="أنشطة رياض الأطفال">
					<figcaption>أركان رياض الأطفال والأنشطة الفنية</figcaption>
				</figure>
			</div>
		</div>
	</section>

	<!-- Real School News Section -->
	<section class="rao-section rao-section--surface">
		<div class="rao-container">
			<div class="rao-section-head">
				<div>
					<h2 class="rao-section-title">أخبار الأقسام</h2>
					<p class="rao-section-desc">أحدث الفعاليات والبطولات والأنشطة الطلابية في مدارس رواد الأمراء الأهلية.</p>
				</div>
				<a class="rao-btn rao-btn-secondary" href="<?php echo esc_url( Rowad_Router::get_url( 'national-news' ) ); ?>">جميع الأخبار</a>
			</div>

			<div class="rao-news-grid">
				<?php foreach ( rowad_get_news_items( 'national', 6 ) as $post ) : ?>
					<article class="rao-news-card">
						<img src="<?php echo esc_url( $post['image_url'] ); ?>" alt="<?php echo esc_attr( $post['title'] ); ?>">
						<div class="rao-news-card-body">
							<span class="rao-badge rao-badge-brand" style="align-self:flex-start;"><?php echo esc_html( $post['category'] . ' · ' . $post['date'] ); ?></span>
							<h3 style="font-size:1.1rem;"><?php echo esc_html( $post['title'] ); ?></h3>
							<p style="font-size:0.88rem;color:var(--ink-muted);"><?php echo esc_html( $post['excerpt'] ); ?></p>
							<a class="rao-btn rao-btn-ghost rao-btn-sm rao-news-card-link" style="align-self:flex-start;margin-top:auto;" href="<?php echo esc_url( Rowad_Router::get_url( 'national-news' ) . '#' . $post['id'] ); ?>">قراءة الخبر كاملاً</a>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- Live Bus & 5-Portal Spotlight -->
	<section class="rao-section rao-section--brand">
		<div class="rao-container rao-spotlight-split">
			<div>
				<h2 class="rao-section-title" style="margin-bottom:0.75rem;">القبول والتسجيل وبوابات المدرسة الذكية</h2>
				<p style="margin-bottom:1.5rem;">
					<?php echo esc_html( $data['admissions']['intro'] ); ?>
				</p>
				<div style="display:flex;gap:0.75rem;flex-wrap:wrap;margin-bottom:1.5rem;">
					<a class="rao-btn rao-btn-gold btn-lg" href="<?php echo esc_url( Rowad_Router::get_url( 'national-admissions' ) ); ?>">سجّل الآن إلكترونياً</a>
					<a class="rao-btn rao-btn-ghost" href="<?php echo esc_url( Rowad_Router::get_url( 'national-tuition' ) ); ?>">الرسوم الدراسية</a>
				</div>
				<div class="rao-portal-list">
					<a class="rao-portal-row" href="<?php echo esc_url( Rowad_Router::get_url( 'portal-student', array( 'track' => 'national' ) ) ); ?>">
						<div><strong>بوابة الطالب</strong><span>جدول الحصص، مواعيد الامتحانات، الاختبارات الإلكترونية، والدرجات</span></div>
						<span>دخول ←</span>
					</a>
					<a class="rao-portal-row" href="<?php echo esc_url( Rowad_Router::get_url( 'portal-parent', array( 'track' => 'national' ) ) ); ?>">
						<div><strong>بوابة ولي الأمر وتتبع الباص الحي</strong><span>متابعة الأبناء، الحضور، الدرجات، وموقع الحافلة على الخريطة</span></div>
						<span>دخول ←</span>
					</a>
					<a class="rao-portal-row" href="<?php echo esc_url( Rowad_Router::get_url( 'portal-teacher', array( 'track' => 'national' ) ) ); ?>">
						<div><strong>بوابة المعلمين والإدارة</strong><span>إدارة الجداول، التحضير، بناء الامتحانات، وتصحيح المقالي</span></div>
						<span>دخول ←</span>
					</a>
				</div>
			</div>

			<div style="display:grid;gap:1rem;">
				<div class="rao-illus-frame" style="padding:1rem;">
					<img src="<?php echo esc_url( $uri . '/assets/illustrations/kids-bus.png' ); ?>" alt="حافلة مدارس رواد الأمراء مع تتبع GPS" style="max-height:240px;">
				</div>
				<figure class="rao-hero-media" style="background:rgba(255,255,255,0.1);padding:0.5rem;">
					<img src="<?php echo esc_url( $uri . '/assets/media/bus-fleet.jpeg' ); ?>" alt="أسطول حافلات مدارس رواد الأمراء" style="aspect-ratio:16/8;">
				</figure>
			</div>
		</div>
	</section>

	<!-- Inquiry Strip -->
	<section class="rao-inquiry-strip">
		<div class="rao-container" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
			<div>
				<h2 style="font-size:1.35rem;">للطلبات والاستفسارات — لا تتردد بالتواصل معنا</h2>
				<p style="font-size:0.9rem;color:var(--ink-secondary);" class="tabular-nums">
					الرقم الموحد: <strong><?php echo esc_html( $data['contact']['unified'] ); ?></strong> · الهاتف الثابت: <strong><?php echo esc_html( $data['contact']['landline'] ); ?></strong>
				</p>
			</div>
			<div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
				<a class="rao-btn rao-btn-primary" href="<?php echo esc_url( Rowad_Router::get_url( 'national-admissions' ) ); ?>">التسجيل والقبول</a>
				<a class="rao-btn rao-btn-ghost" href="<?php echo esc_url( Rowad_Router::get_url( 'national-contact' ) ); ?>">تواصل معنا</a>
			</div>
		</div>
	</section>
</main>

<?php get_footer(); ?>
