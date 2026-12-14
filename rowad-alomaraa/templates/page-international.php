<?php
/**
 * International Schools Public Homepage (English LTR — #74256D + Sunshine #F4B942).
 * Populated 100% from verbatim int.rowadalomaraa.edu.sa data.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

set_query_var( Rowad_Router::QUERY_VAR, 'international' );
$uri  = get_template_directory_uri();
$data = rowad_get_international_content();

get_header();
?>

<main>
	<!-- Interactive Hero Slider -->
	<section class="rao-hero-slider" data-hero-slider aria-label="Rowad Al-Omaraa International Showcase">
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
				<div class="rao-slider-dots" role="tablist" aria-label="Slide selector">
					<?php foreach ( $data['hero_slides'] as $idx => $s ) : ?>
						<button type="button" class="rao-slider-dot <?php echo 0 === $idx ? 'is-active' : ''; ?>" aria-label="<?php echo esc_attr( 'Slide ' . ( $idx + 1 ) ); ?>" aria-current="<?php echo 0 === $idx ? 'true' : 'false'; ?>"></button>
					<?php endforeach; ?>
				</div>
				<div class="rao-slider-arrows">
					<button type="button" class="rao-slider-arrow" data-slider-prev aria-label="Previous slide">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="15 18 9 12 15 6"/></svg>
					</button>
					<button type="button" class="rao-slider-arrow" data-slider-next aria-label="Next slide">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="9 18 15 12 9 6"/></svg>
					</button>
				</div>
			</div>
		</div>
	</section>

	<!-- 4 Core Feature Pillars -->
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

	<!-- Who Are We + Kids Learning Illustration + Vision & Mission -->
	<section class="rao-section rao-has-decor">
		<?php
		echo rowad_decor_sun( 'is-top-right', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo rowad_decor_plane( 'is-bottom-left', -15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
		<div class="rao-container">
			<div class="rao-illus-split" style="margin-bottom:3rem;">
				<div>
					<h2 class="rao-section-title">Who Are We</h2>
					<p style="margin-bottom:0.9rem;color:var(--ink-secondary);"><?php echo esc_html( $data['who_are_we']['paragraphs'][0] ); ?></p>
					<p style="margin-bottom:1.25rem;color:var(--ink-secondary);"><?php echo esc_html( $data['who_are_we']['paragraphs'][4] ); ?></p>
					<div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
						<a class="rao-btn rao-btn-primary" href="<?php echo esc_url( Rowad_Router::get_url( 'international-about' ) ); ?>">Read Our Full Story</a>
						<a class="rao-btn rao-btn-secondary" href="<?php echo esc_url( Rowad_Router::get_url( 'international-behaviours' ) ); ?>">Behaviours Basics</a>
					</div>
				</div>
				<div class="rao-illus-frame">
					<img src="<?php echo esc_url( $uri . '/assets/illustrations/kids-learning.png' ); ?>" alt="Young students learning together">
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
					<h3>Our Vision</h3>
					<p><?php echo esc_html( $data['who_are_we']['vision'] ); ?></p>
				</div>
				<div class="rao-folio-cell">
					<h3>Our Mission</h3>
					<ul style="margin:0;padding-inline-start:1.2rem;display:grid;gap:0.5rem;">
						<?php foreach ( $data['who_are_we']['mission_items'] as $m ) : ?>
							<li><?php echo esc_html( $m ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>
		</div>
	</section>

	<!-- Educational Programs (9 Cards) -->
	<section class="rao-section rao-section--surface rao-has-decor rao-section--clouds">
		<?php
		echo rowad_decor_rocket( 'is-top-left', -18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo rowad_decor_book( 'is-bottom-right', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
		<div class="rao-container">
			<div class="rao-section-head">
				<div>
					<h2 class="rao-section-title">Educational Programs</h2>
					<p class="rao-section-desc"><?php echo esc_html( $data['programs']['sub_intro'] ); ?></p>
				</div>
				<a class="rao-btn rao-btn-primary" href="<?php echo esc_url( Rowad_Router::get_url( 'international-programs' ) ); ?>">Full Studies Programs</a>
			</div>

			<div class="rao-feature-grid">
				<?php foreach ( $data['programs']['cards'] as $card ) : ?>
					<article class="rao-feature-box rao-feature-box--media" style="background:var(--ground);">
						<figure class="rao-feature-box-media">
							<img src="<?php echo esc_url( $uri . '/assets/media/' . $card['image'] ); ?>" alt="<?php echo esc_attr( $card['title'] ); ?>" loading="lazy">
						</figure>
						<div class="rao-feature-box-body">
							<h3 style="margin-bottom:0.25rem;"><?php echo esc_html( $card['title'] ); ?></h3>
							<p>Accredited international standards paired with active student engagement.</p>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- Campus Facilities & Departments' News -->
	<section class="rao-section rao-has-decor">
		<?php
		echo rowad_decor_balloon( 'is-top-left', -16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo rowad_decor_rainbow( 'is-bottom-right', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
		<div class="rao-container">
			<div class="rao-section-head">
				<div>
					<h2 class="rao-section-title">School Facilities &amp; Departments</h2>
					<p class="rao-section-desc"><?php echo esc_html( $data['facilities']['intro'] ); ?></p>
				</div>
				<a class="rao-btn rao-btn-secondary" href="<?php echo esc_url( Rowad_Router::get_url( 'international-facilities' ) ); ?>">All 12 Facilities</a>
			</div>

			<div class="rao-gallery-mosaic" style="margin-bottom:2.5rem;">
				<figure class="rao-gallery-tile rao-gallery-tile--tall">
					<img src="<?php echo esc_url( $uri . '/assets/media/intl-early-years.jpeg' ); ?>" alt="Early Years Students">
					<figcaption>Early-Years Creative Activity Rooms</figcaption>
				</figure>
				<figure class="rao-gallery-tile">
					<img src="<?php echo esc_url( $uri . '/assets/media/science-lab.jpeg' ); ?>" alt="Science Lab">
					<figcaption>Science, Chemistry &amp; Physics Labs</figcaption>
				</figure>
				<figure class="rao-gallery-tile">
					<img src="<?php echo esc_url( $uri . '/assets/media/intl-graduation.webp' ); ?>" alt="Academic Milestones">
					<figcaption>Theater Hall &amp; Academic Ceremonies</figcaption>
				</figure>
				<figure class="rao-gallery-tile">
					<img src="<?php echo esc_url( $uri . '/assets/media/football-pitch.jpeg' ); ?>" alt="Sports Field">
					<figcaption>Large Outdoor Sports Field</figcaption>
				</figure>
				<figure class="rao-gallery-tile">
					<img src="<?php echo esc_url( $uri . '/assets/media/campus-exterior.jpeg' ); ?>" alt="Riyadh Campus">
					<figcaption>Riyadh Ishbiliyah Campus</figcaption>
				</figure>
			</div>

			<div class="rao-panel">
				<div class="rao-panel-header">
					<h3 class="rao-panel-title">Departments' News &amp; Academic Divisions</h3>
					<a class="rao-btn rao-btn-gold btn-sm" href="<?php echo esc_url( Rowad_Router::get_url( 'international-applications' ) ); ?>">Apply Now</a>
				</div>
				<div class="rao-panel-body">
					<p style="margin-bottom:1.25rem;color:var(--ink-secondary);"><?php echo esc_html( $data['departments_news']['intro'] ); ?></p>
					<div class="rao-two-col">
						<div>
							<h4 style="color:var(--brand);margin-bottom:0.5rem;">Girls Section</h4>
							<ul style="margin:0;padding-inline-start:1.2rem;"><?php foreach ( $data['departments_news']['girls'] as $g ) : ?><li><?php echo esc_html( $g ); ?></li><?php endforeach; ?></ul>
						</div>
						<div>
							<h4 style="color:var(--brand);margin-bottom:0.5rem;">Boys Section</h4>
							<ul style="margin:0;padding-inline-start:1.2rem;"><?php foreach ( $data['departments_news']['boys'] as $b ) : ?><li><?php echo esc_html( $b ); ?></li><?php endforeach; ?></ul>
						</div>
					</div>
				</div>
			</div>

			<?php
			$intl_news = rowad_get_news_items( 'international', 6 );
			if ( ! empty( $intl_news ) ) :
			?>
				<div class="rao-news-grid" style="margin-top:2rem;">
					<?php foreach ( $intl_news as $post ) : ?>
						<article id="<?php echo esc_attr( $post['id'] ); ?>" class="rao-news-card">
							<img src="<?php echo esc_url( $post['image_url'] ); ?>" alt="<?php echo esc_attr( $post['title'] ); ?>">
							<div class="rao-news-card-body">
								<span class="rao-badge rao-badge-brand" style="align-self:flex-start;"><?php echo esc_html( $post['category'] . ' · ' . $post['date'] ); ?></span>
								<h3 style="font-size:1.1rem;"><?php echo esc_html( $post['title'] ); ?></h3>
								<p style="font-size:0.88rem;color:var(--ink-muted);"><?php echo esc_html( $post['excerpt'] ); ?></p>
								<a class="rao-btn rao-btn-ghost rao-btn-sm rao-news-card-link" style="align-self:flex-start;margin-top:auto;" href="<?php echo esc_url( ! empty( $post['wp_id'] ) ? get_permalink( (int) $post['wp_id'] ) : '#' . $post['id'] ); ?>">Read Full Story</a>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<!-- Live Bus & 5-Portal Spotlight -->
	<section class="rao-section rao-section--brand">
		<div class="rao-container rao-spotlight-split">
			<div>
				<h2 class="rao-section-title" style="margin-bottom:0.75rem;">Applications &amp; Unified Digital Portals</h2>
				<p style="margin-bottom:1.5rem;"><?php echo esc_html( $data['applications']['intro'] ); ?></p>
				<div style="display:flex;gap:0.75rem;flex-wrap:wrap;margin-bottom:1.5rem;">
					<a class="rao-btn rao-btn-gold btn-lg" href="<?php echo esc_url( Rowad_Router::get_url( 'international-applications' ) ); ?>">Apply Online Now</a>
					<a class="rao-btn rao-btn-ghost" href="<?php echo esc_url( Rowad_Router::get_url( 'international-contact' ) ); ?>">Contact Admissions</a>
				</div>
				<div class="rao-portal-list">
					<a class="rao-portal-row" href="<?php echo esc_url( Rowad_Router::get_url( 'portal-student', array( 'track' => 'international' ) ) ); ?>">
						<div><strong>Student Portal</strong><span>Timetable, exam schedule, timed online tests, and grades</span></div>
						<span>Open →</span>
					</a>
					<a class="rao-portal-row" href="<?php echo esc_url( Rowad_Router::get_url( 'portal-parent', array( 'track' => 'international' ) ) ); ?>">
						<div><strong>Parent Portal &amp; Live Bus GPS</strong><span>Child switcher, academic progress, attendance, and live bus map</span></div>
						<span>Open →</span>
					</a>
					<a class="rao-portal-row" href="<?php echo esc_url( Rowad_Router::get_url( 'portal-teacher', array( 'track' => 'international' ) ) ); ?>">
						<div><strong>Teacher &amp; Admin Portals</strong><span>Schedules, daily attendance, exam builder, and essay grading</span></div>
						<span>Open →</span>
					</a>
				</div>
			</div>

			<div style="display:grid;gap:1rem;">
				<div class="rao-illus-frame" style="padding:1rem;">
					<img src="<?php echo esc_url( $uri . '/assets/illustrations/kids-bus.png' ); ?>" alt="School Bus with GPS Tracking" style="max-height:240px;">
				</div>
				<figure class="rao-hero-media" style="background:rgba(255,255,255,0.1);padding:0.5rem;">
					<img src="<?php echo esc_url( $uri . '/assets/media/bus-fleet.jpeg' ); ?>" alt="School Bus Fleet" style="aspect-ratio:16/8;">
				</figure>
			</div>
		</div>
	</section>

	<!-- Inquiry Strip -->
	<section class="rao-inquiry-strip">
		<div class="rao-container" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
			<div>
				<h2 style="font-size:1.35rem;">For Questions and Inquiries — Contact Us Now</h2>
				<p style="font-size:0.9rem;color:var(--ink-secondary);" class="tabular-nums">
					Call Center: <strong><?php echo esc_html( $data['contact']['call_center'] ); ?></strong> · Registration &amp; Admission: <strong><?php echo esc_html( $data['contact']['admissions'] ); ?></strong>
				</p>
			</div>
			<div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
				<a class="rao-btn rao-btn-primary" href="<?php echo esc_url( Rowad_Router::get_url( 'international-applications' ) ); ?>">Registration</a>
				<a class="rao-btn rao-btn-ghost" href="<?php echo esc_url( Rowad_Router::get_url( 'international-contact' ) ); ?>">Contact Us</a>
			</div>
		</div>
	</section>
</main>

<?php get_footer(); ?>
