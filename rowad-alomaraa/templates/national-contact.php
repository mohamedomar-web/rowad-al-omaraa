<?php
/**
 * National Page: تواصل معنا (`/national/contact/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

set_query_var( Rowad_Router::QUERY_VAR, 'national-contact' );
$data = rowad_get_national_content();
$c    = $data['contact'];

$admissions_nums = preg_split( '/[\s\-\x{00B7}]+/u', (string) $c['admissions'], -1, PREG_SPLIT_NO_EMPTY );
$clean_tel       = function ( $num ) {
	return preg_replace( '/[^0-9+]/', '', (string) $num );
};
$map_lat         = rawurlencode( (string) $c['map_lat'] );
$map_lng         = rawurlencode( (string) $c['map_lng'] );
$gmaps_embed_url = "https://maps.google.com/maps?q={$map_lat},{$map_lng}&hl=ar&z=16&output=embed";
$gmaps_link_url  = "https://www.google.com/maps?q={$map_lat},{$map_lng}";

get_header();
?>
<main>
	<section class="rao-page-banner">
		<div class="rao-container">
			<div class="rao-breadcrumb">
				<a href="<?php echo esc_url( Rowad_Router::get_url( 'national' ) ); ?>">الرئيسية</a>
				<span>/</span>
				<span>تواصل معنا</span>
			</div>
			<h1>تواصل معنا — مدارس رواد الأمراء الأهلية</h1>
			<p><?php echo esc_html( $c['address'] ); ?></p>
		</div>
	</section>

	<section class="rao-section">
		<div class="rao-container">
			<div class="rao-contact-cards">
				<div class="rao-contact-card">
					<span class="rao-contact-card-label">الرقم الموحد</span>
					<div class="rao-contact-list">
						<div class="rao-contact-row">
							<span class="rao-contact-row-label">خدمة المراجعين</span>
							<a class="rao-contact-num is-lg" href="<?php echo esc_url( 'tel:' . $clean_tel( $c['unified'] ) ); ?>" dir="ltr"><?php echo esc_html( $c['unified'] ); ?></a>
						</div>
					</div>
				</div>

				<div class="rao-contact-card">
					<span class="rao-contact-card-label">الهاتف الثابت والفاكس</span>
					<div class="rao-contact-list">
						<div class="rao-contact-row">
							<span class="rao-contact-row-label">الهاتف الثابت</span>
							<a class="rao-contact-num is-md" href="<?php echo esc_url( 'tel:' . $clean_tel( $c['landline'] ) ); ?>" dir="ltr"><?php echo esc_html( $c['landline'] ); ?></a>
						</div>
						<div class="rao-contact-row">
							<span class="rao-contact-row-label">الفاكس</span>
							<span class="rao-contact-num is-md" dir="ltr"><?php echo esc_html( $c['fax'] ); ?></span>
						</div>
					</div>
				</div>

				<div class="rao-contact-card">
					<span class="rao-contact-card-label">التسجيل والقبول</span>
					<div class="rao-contact-list">
						<?php foreach ( (array) $admissions_nums as $idx => $num ) : ?>
							<div class="rao-contact-row">
								<span class="rao-contact-row-label"><?php echo esc_html( 'التسجيل (' . ( $idx + 1 ) . ')' ); ?></span>
								<a class="rao-contact-num is-md" href="<?php echo esc_url( 'tel:' . $clean_tel( $num ) ); ?>" dir="ltr"><?php echo esc_html( $num ); ?></a>
							</div>
						<?php endforeach; ?>
						<div class="rao-contact-row">
							<span class="rao-contact-row-label">قسم البنات</span>
							<a class="rao-contact-num is-md" href="<?php echo esc_url( 'tel:' . $clean_tel( $c['girls'] ) ); ?>" dir="ltr"><?php echo esc_html( $c['girls'] ); ?></a>
						</div>
					</div>
				</div>

				<div class="rao-contact-card">
					<span class="rao-contact-card-label">البريد الإلكتروني</span>
					<div class="rao-contact-list">
						<div class="rao-contact-row">
							<span class="rao-contact-row-label">الإدارة</span>
							<a class="rao-contact-num is-email" href="<?php echo esc_url( 'mailto:' . $c['email'] ); ?>" dir="ltr"><?php echo esc_html( $c['email'] ); ?></a>
						</div>
					</div>
				</div>
			</div>

			<div class="rao-contact-stack">
				<div class="rao-panel">
					<div class="rao-panel-header">
						<h2 class="rao-panel-title">موقع المدارس على خرائط جوجل (الرياض — حي إشبيلية)</h2>
						<a class="rao-btn rao-btn-ghost rao-btn-sm" href="<?php echo esc_url( $gmaps_link_url ); ?>" target="_blank" rel="noopener noreferrer">فتح في خرائط جوجل</a>
					</div>
					<div class="rao-panel-body" style="padding:0;">
						<iframe
							class="rao-contact-map-frame"
							title="موقع مدارس رواد الأمراء بالرياض على خرائط جوجل"
							src="<?php echo esc_url( $gmaps_embed_url ); ?>"
							loading="lazy"
							referrerpolicy="no-referrer-when-downgrade"
							allowfullscreen>
						</iframe>
					</div>
				</div>

				<div class="rao-panel">
					<div class="rao-panel-header"><h2 class="rao-panel-title">أرسل رسالتك لإدارة المدارس</h2></div>
					<div class="rao-panel-body">
						<form data-rowad-form="contact" style="display:grid;gap:1rem;">
							<div class="rao-field"><label class="rao-label">الاسم *</label><input class="rao-input" type="text" name="applicant_name" required></div>
							<div class="rao-contact-form-grid">
								<div class="rao-field"><label class="rao-label">البريد الإلكتروني *</label><input class="rao-input" type="email" name="email" required></div>
								<div class="rao-field"><label class="rao-label">رقم التواصل *</label><input class="rao-input" type="tel" name="phone" required></div>
							</div>
							<div class="rao-field"><label class="rao-label">محتوى الرسالة *</label><textarea class="rao-textarea" name="message" required></textarea></div>
							<div>
								<button type="submit" class="rao-btn rao-btn-primary">إرسال الرسالة</button>
							</div>
						</form>
						<div data-form-result style="display:none;margin-top:1rem;"></div>
					</div>
				</div>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
