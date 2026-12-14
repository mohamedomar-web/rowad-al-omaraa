<?php
/**
 * Root `/` Dual-Track Entry Gateway with Modern Header,
 * Child-Friendly Illustrations, and Branch Cards (National RTL vs International LTR).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$uri      = get_template_directory_uri();
$nat_meta = Rowad_I18n::get_track_meta( 'national' );
$int_meta = Rowad_I18n::get_track_meta( 'international' );

get_header();
?>

<main>
	<!-- Child-Friendly Track Selection Gateway -->
	<section id="tracks" class="rao-section rao-has-decor rao-gateway-meadow">
		<?php
		echo rowad_decor_sun( 'is-top-right', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo rowad_decor_balloon( 'is-top-left', -18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo rowad_decor_plane( 'is-mid-right', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo rowad_decor_book( 'is-bottom-left', -14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
		<div class="rao-container">
			<div class="rao-illus-split">
				<div>
					<h1 class="rao-section-title">أهلاً بكم في بيتكم الثاني — اختر المسار المناسب</h1>
					<p class="rao-section-desc" style="margin-bottom:1.25rem;">
						صُممت بوابة مدارس رواد الأمراء لتمنح كل أسرة حرية الاختيار الفوري بين المسار الأهلي باللغة العربية أو المسار الدولي باللغة الإنجليزية، مع انتقال تلقائي للغة والألوان والبوابات التعليمية.
					</p>
					<div style="display:flex;gap:0.65rem;flex-wrap:wrap;">
						<span class="rao-badge rao-badge-brand">معتمد من وزارة التعليم</span>
						<span class="rao-badge rao-badge-gold">اعتماد كوجنيا العالمي Cognia</span>
						<span class="rao-badge rao-badge-success">من رياض الأطفال حتى الثانوي</span>
					</div>
				</div>
				<div class="rao-illus-frame">
					<img src="<?php echo esc_url( $uri . '/assets/illustrations/kids-welcome.png' ); ?>" alt="أطفال مدارس رواد الأمراء يرحبون بكم">
				</div>
			</div>

			<div class="rao-gateway-tracks">
				<!-- National Schools Card -->
				<article class="rao-track-card rao-track-card--national" lang="ar" dir="rtl">
					<div class="rao-track-card-head">
						<img src="<?php echo esc_url( $nat_meta['logo'] ); ?>" alt="شعار مدارس رواد الأمراء الأهلية">
						<div>
							<h2>مدارس رواد الأمراء الأهلية</h2>
							<p style="font-size:0.88rem;color:var(--ink-muted);">تأسست ١٤٢٩هـ · المنهج الوطني السعودي + STEM</p>
						</div>
					</div>
					<div class="rao-track-photo">
						<img src="<?php echo esc_url( $uri . '/assets/media/kg-activity.jpg' ); ?>" alt="طلاب رياض الأطفال في مدارس رواد الأمراء">
					</div>
					<p style="font-size:0.95rem;color:var(--ink-secondary);">
						تعليم وطني متكامل للطفولة المبكرة والابتدائي والمتوسط والثانوي (بنين وبنات) برسوم سنوية تبدأ من 9,500 ر.س شاملة الكتب.
					</p>
					<a class="rao-btn rao-btn-lg rao-btn-national" href="<?php echo esc_url( Rowad_Router::get_url( 'national' ) ); ?>">
						الدخول للمدارس الأهلية (عربي)
					</a>
				</article>

				<!-- International Schools Card -->
				<article class="rao-track-card rao-track-card--international" lang="en" dir="ltr">
					<div class="rao-track-card-head">
						<img src="<?php echo esc_url( $int_meta['logo'] ); ?>" alt="Rowad Al-Omaraa International Schools Logo">
						<div>
							<h2>Rowad Al-Omaraa International</h2>
							<p style="font-size:0.88rem;color:var(--ink-muted);">Opened 1445 AH · Cognia &amp; MOE Accredited</p>
						</div>
					</div>
					<div class="rao-track-photo">
						<img src="<?php echo esc_url( $uri . '/assets/media/intl-early-years.jpeg' ); ?>" alt="Rowad International Early Years Learning">
					</div>
					<p style="font-size:0.95rem;color:var(--ink-secondary);">
						Engaging international curricula for KG1–KG3 and Primary Grades 1–3 (Boys &amp; Girls) nurturing curiosity, creativity, and global readiness.
					</p>
					<a class="rao-btn rao-btn-lg rao-btn-international" href="<?php echo esc_url( Rowad_Router::get_url( 'international' ) ); ?>">
						Enter International School (English)
					</a>
				</article>
			</div>
		</div>
		<?php echo rowad_decor_meadow_wave(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</section>

	<!-- Unified 5-Portal Quick Strip -->
	<section id="portals" class="rao-portal-strip" aria-label="البوابات الرقمية | School Digital Portals">
		<div class="rao-container">
			<div class="rao-section-head" style="margin-bottom:1.25rem;">
				<div>
					<h2 style="font-size:1.4rem;">البوابات الرقمية لأسرة المدرسة</h2>
				</div>
				<a class="rao-btn rao-btn-secondary rao-btn-sm" href="<?php echo esc_url( Rowad_Router::get_url( 'login' ) ); ?>">تسجيل الدخول الموحد</a>
			</div>

			<div class="rao-portal-strip-grid">
				<a class="rao-portal-chip" href="<?php echo esc_url( Rowad_Router::get_url( 'portal-admin' ) ); ?>">
					<span class="rao-portal-chip__icon">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
					</span>
					<span>
						<span class="rao-portal-chip__title">الإدارة المدرسية · Admin</span>
						<span class="rao-portal-chip__sub">الفصول، المواد، المستخدمون</span>
					</span>
				</a>

				<a class="rao-portal-chip" href="<?php echo esc_url( Rowad_Router::get_url( 'portal-teacher' ) ); ?>">
					<span class="rao-portal-chip__icon">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
					</span>
					<span>
						<span class="rao-portal-chip__title">بوابة المعلمين · Teacher</span>
						<span class="rao-portal-chip__sub">الجداول، الامتحانات، التصحيح</span>
					</span>
				</a>

				<a class="rao-portal-chip" href="<?php echo esc_url( Rowad_Router::get_url( 'portal-student' ) ); ?>">
					<span class="rao-portal-chip__icon">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
					</span>
					<span>
						<span class="rao-portal-chip__title">بوابة الطلاب · Student</span>
						<span class="rao-portal-chip__sub">الحصص، الامتحانات، الدرجات</span>
					</span>
				</a>

				<a class="rao-portal-chip" href="<?php echo esc_url( Rowad_Router::get_url( 'portal-parent' ) ); ?>">
					<span class="rao-portal-chip__icon">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
					</span>
					<span>
						<span class="rao-portal-chip__title">أولياء الأمور · Parent</span>
						<span class="rao-portal-chip__sub">متابعة الأبناء والباص الحي</span>
					</span>
				</a>

				<a class="rao-portal-chip" href="<?php echo esc_url( Rowad_Router::get_url( 'portal-bus' ) ); ?>">
					<span class="rao-portal-chip__icon">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 6v6"/><path d="M15 6v6"/><path d="M2 12h19.6"/><path d="M18 18h3s.5-1.7.8-2.8c.1-.4.2-.8.2-1.2 0-.4-.1-.8-.2-1.2l-1.4-5C20.1 6.8 19.1 6 18 6H4a2 2 0 0 0-2 2v10h3"/><circle cx="7" cy="18" r="2"/><circle cx="16" cy="18" r="2"/></svg>
					</span>
					<span>
						<span class="rao-portal-chip__title">مشرف الباص · Bus GPS</span>
						<span class="rao-portal-chip__sub">بث المسار وصعود الطلاب</span>
					</span>
				</a>
			</div>
		</div>
	</section>
</main>

<?php get_footer(); ?>
