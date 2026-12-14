<?php
/**
 * Dual-track institutional footer.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$track = Rowad_I18n::get_track();
$meta  = Rowad_I18n::get_track_meta( $track );
$is_en = ( 'en' === $meta['lang'] );
$uri   = get_template_directory_uri();
?>

<footer id="contact" class="rao-site-footer">
	<div class="rao-container">
		<div class="rao-footer-grid">
			<div class="rao-footer-col">
				<img src="<?php echo esc_url( $meta['logo'] ); ?>" alt="<?php echo esc_attr( $meta['name'] ); ?>" style="height:64px;width:auto;background:#FFFFFF;padding:6px;border-radius:4px;margin-bottom:14px;">
				<p style="font-size:0.88rem;color:var(--brand-tint-text);margin-bottom:14px;">
					<?php echo esc_html( $meta['founded'] ); ?>
				</p>
				<img class="rao-vision-badge" src="<?php echo esc_url( $uri . '/assets/media/vision2030.png' ); ?>" alt="Saudi Vision 2030">
			</div>

			<div class="rao-footer-col">
				<h4><?php echo esc_html( $is_en ? 'School Pages' : 'أقسام الموقع' ); ?></h4>
				<ul class="rao-footer-links">
					<?php if ( $is_en ) : ?>
						<li><a href="<?php echo esc_url( Rowad_Router::get_url( 'international-about' ) ); ?>">Who Are We</a></li>
						<li><a href="<?php echo esc_url( Rowad_Router::get_url( 'international-facilities' ) ); ?>">School Facilities</a></li>
						<li><a href="<?php echo esc_url( Rowad_Router::get_url( 'international-programs' ) ); ?>">Studies Programs</a></li>
						<li><a href="<?php echo esc_url( Rowad_Router::get_url( 'international-behaviours' ) ); ?>">Behaviours Basics</a></li>
						<li><a href="<?php echo esc_url( Rowad_Router::get_url( 'international-applications' ) ); ?>">Applications</a></li>
						<li><a href="<?php echo esc_url( Rowad_Router::get_url( 'international-contact' ) ); ?>">Contact</a></li>
					<?php else : ?>
						<li><a href="<?php echo esc_url( Rowad_Router::get_url( 'national-about' ) ); ?>">من نحن</a></li>
						<li><a href="<?php echo esc_url( Rowad_Router::get_url( 'national-curriculum' ) ); ?>">المناهج التعليمية</a></li>
						<li><a href="<?php echo esc_url( Rowad_Router::get_url( 'national-facilities' ) ); ?>">مرافق المدرسة</a></li>
						<li><a href="<?php echo esc_url( Rowad_Router::get_url( 'national-news' ) ); ?>">أخبار الأقسام</a></li>
						<li><a href="<?php echo esc_url( Rowad_Router::get_url( 'national-admissions' ) ); ?>">التسجيل والقبول</a></li>
						<li><a href="<?php echo esc_url( Rowad_Router::get_url( 'national-tuition' ) ); ?>">الرسوم الدراسية</a></li>
						<li><a href="<?php echo esc_url( Rowad_Router::get_url( 'national-careers' ) ); ?>">التوظيف</a></li>
						<li><a href="<?php echo esc_url( Rowad_Router::get_url( 'national-contact' ) ); ?>">تواصل معنا</a></li>
					<?php endif; ?>
				</ul>
			</div>

			<div class="rao-footer-col">
				<h4><?php echo esc_html( $is_en ? 'Account Access' : 'تسجيل الدخول' ); ?></h4>
				<p style="font-size:0.86rem;color:var(--brand-tint-text);margin-bottom:0.85rem;">
					<?php echo esc_html( $is_en ? 'Unified sign-in for students, parents, teachers, and school staff.' : 'الدخول الموحد للطلاب وأولياء الأمور والمعلمين والإدارة بحسابك المدرسي.' ); ?>
				</p>
				<div style="margin-bottom:0.9rem;">
					<a class="rao-btn rao-btn-gold rao-btn-sm" href="<?php echo esc_url( is_user_logged_in() ? Rowad_Roles::get_user_portal_url() : Rowad_Router::get_url( 'login', array( 'track' => $track ) ) ); ?>">
						<?php echo esc_html( is_user_logged_in() ? ( $is_en ? 'My Portal' : 'بوابتي' ) : ( $is_en ? 'Sign In' : 'تسجيل الدخول' ) ); ?>
					</a>
				</div>
				<ul class="rao-footer-links">
					<li><a href="<?php echo esc_url( Rowad_Router::get_url( 'login', array( 'mode' => 'forgot', 'track' => $track ) ) ); ?>"><?php echo esc_html( $is_en ? 'Forgot Password?' : 'نسيت كلمة المرور؟' ); ?></a></li>
					<li><a href="<?php echo esc_url( Rowad_Router::get_url( 'gateway' ) ); ?>"><?php echo esc_html( $is_en ? 'Switch School Track' : 'اختيار المسار (أهلي / دولي)' ); ?></a></li>
				</ul>
			</div>

			<div class="rao-footer-col">
				<h4><?php echo esc_html( $is_en ? 'Campus Contact' : 'التواصل والموقع' ); ?></h4>
				<ul class="rao-footer-links tabular-nums">
					<li><?php echo esc_html( $meta['address'] ); ?></li>
					<li><a href="tel:<?php echo esc_attr( $meta['phone'] ); ?>"><?php echo esc_html( $meta['phone_label'] . ': ' . $meta['phone'] ); ?></a></li>
					<li><?php echo esc_html( ( $is_en ? 'Admissions: ' : 'القبول والتسجيل: ' ) . $meta['admissions'] ); ?></li>
					<li><a href="mailto:<?php echo esc_attr( $meta['email'] ); ?>"><?php echo esc_html( $meta['email'] ); ?></a></li>
				</ul>
				<?php $social = isset( $meta['social'] ) ? $meta['social'] : array(); ?>
				<div class="rao-footer-social" aria-label="<?php echo esc_attr( $is_en ? 'Social Media Links' : 'روابط التواصل الاجتماعي' ); ?>">
					<?php if ( ! empty( $social['facebook'] ) ) : ?>
						<a class="rao-social-btn" href="<?php echo esc_url( $social['facebook'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook" title="Facebook">
							<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 22v-8h2.7l.4-3h-3.1V9.1c0-.87.24-1.46 1.5-1.46H16.7V4.95A23 23 0 0 0 14.3 4.8c-2.38 0-4 1.45-4 4.12V11H7.6v3h2.7v8h3.2z"/></svg>
						</a>
					<?php endif; ?>
					<?php if ( ! empty( $social['twitter'] ) ) : ?>
						<a class="rao-social-btn" href="<?php echo esc_url( $social['twitter'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="X / Twitter" title="X / Twitter">
							<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
						</a>
					<?php endif; ?>
					<?php if ( ! empty( $social['instagram'] ) ) : ?>
						<a class="rao-social-btn" href="<?php echo esc_url( $social['instagram'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram" title="Instagram">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
						</a>
					<?php endif; ?>
					<?php if ( ! empty( $social['youtube'] ) ) : ?>
						<a class="rao-social-btn" href="<?php echo esc_url( $social['youtube'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="YouTube" title="YouTube">
							<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.58 7.19a2.5 2.5 0 0 0-1.76-1.77C18.25 5 12 5 12 5s-6.25 0-7.82.42A2.5 2.5 0 0 0 2.42 7.2 26.2 26.2 0 0 0 2 12a26.2 26.2 0 0 0 .42 4.81 2.5 2.5 0 0 0 1.76 1.77C5.75 19 12 19 12 19s6.25 0 7.82-.42a2.5 2.5 0 0 0 1.76-1.77A26.2 26.2 0 0 0 22 12a26.2 26.2 0 0 0-.42-4.81zM10 15V9l5.2 3-5.2 3z"/></svg>
						</a>
					<?php endif; ?>
					<?php if ( ! empty( $social['whatsapp'] ) ) : ?>
						<a class="rao-social-btn" href="<?php echo esc_url( $social['whatsapp'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp" title="WhatsApp">
							<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm5.77 14.08c-.24.68-1.42 1.3-1.97 1.38-.5.08-1.15.11-1.85-.11-.43-.14-.98-.32-1.69-.63-2.97-1.28-4.91-4.27-5.06-4.47-.15-.2-1.21-1.61-1.21-3.07s.77-2.18 1.04-2.48c.27-.3.6-.37.8-.37.2 0 .4 0 .57.01.18.01.43-.07.67.51.24.59.84 2.04.91 2.19.07.15.12.33.02.53-.1.2-.15.33-.3.5-.15.17-.31.38-.44.51-.15.15-.3.31-.13.61.17.3.77 1.27 1.65 2.06 1.14 1.01 2.09 1.33 2.39 1.48.3.15.48.13.66-.08.18-.21.75-.87.95-1.17.2-.3.4-.25.67-.15.27.1 1.73.82 2.03.97.3.15.5.22.57.34.07.12.07.7-.17 1.38z"/></svg>
						</a>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<div class="rao-footer-bottom">
			<span>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( $is_en ? 'Rowad Al-Omaraa Schools for Training & Education' : 'شركة رواد الأمراء للتدريب والتعليم' ); ?></span>
			<span><?php echo esc_html( $is_en ? 'Ministry of Education & Cognia Accredited' : 'معتمد من وزارة التعليم ومنظمة كوجنيا العالمية' ); ?></span>
		</div>
	</div>
</footer>

<?php if ( ! empty( $meta['whatsapp'] ) ) : ?>
	<a class="rao-whatsapp-fab rao-no-print"
		href="<?php echo esc_url( $meta['whatsapp'] ); ?>"
		target="_blank"
		rel="noopener noreferrer"
		aria-label="<?php echo esc_attr( $is_en ? 'Chat with us on WhatsApp' : 'تواصل معنا عبر واتساب' ); ?>"
		title="<?php echo esc_attr( $is_en ? 'Chat with us on WhatsApp' : 'تواصل معنا عبر واتساب' ); ?>">
		<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
			<path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm5.77 14.08c-.24.68-1.42 1.3-1.97 1.38-.5.08-1.15.11-1.85-.11-.43-.14-.98-.32-1.69-.63-2.97-1.28-4.91-4.27-5.06-4.47-.15-.2-1.21-1.61-1.21-3.07s.77-2.18 1.04-2.48c.27-.3.6-.37.8-.37.2 0 .4 0 .57.01.18.01.43-.07.67.51.24.59.84 2.04.91 2.19.07.15.12.33.02.53-.1.2-.15.33-.3.5-.15.17-.31.38-.44.51-.15.15-.3.31-.13.61.17.3.77 1.27 1.65 2.06 1.14 1.01 2.09 1.33 2.39 1.48.3.15.48.13.66-.08.18-.21.75-.87.95-1.17.2-.3.4-.25.67-.15.27.1 1.73.82 2.03.97.3.15.5.22.57.34.07.12.07.7-.17 1.38z"/>
		</svg>
		<span class="rao-whatsapp-fab-label"><?php echo esc_html( $is_en ? 'WhatsApp' : 'واتساب' ); ?></span>
	</a>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
