<?php
/**
 * International Page: Contact Us (`/international/contact/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

set_query_var( Rowad_Router::QUERY_VAR, 'international-contact' );
$data = rowad_get_international_content();
$c    = $data['contact'];

$admissions_nums = preg_split( '/[\s\-\x{00B7}]+/u', (string) $c['admissions'], -1, PREG_SPLIT_NO_EMPTY );
$clean_tel       = function ( $num ) {
	return preg_replace( '/[^0-9+]/', '', (string) $num );
};
$map_lat         = rawurlencode( (string) $c['map_lat'] );
$map_lng         = rawurlencode( (string) $c['map_lng'] );
$gmaps_embed_url = "https://maps.google.com/maps?q={$map_lat},{$map_lng}&hl=en&z=16&output=embed";
$gmaps_link_url  = "https://www.google.com/maps?q={$map_lat},{$map_lng}";

get_header();
?>
<main>
	<section class="rao-page-banner">
		<div class="rao-container">
			<div class="rao-breadcrumb">
				<a href="<?php echo esc_url( Rowad_Router::get_url( 'international' ) ); ?>">Home</a>
				<span>/</span>
				<span>Contact</span>
			</div>
			<h1>Contact Rowad Al-Omaraa International Schools</h1>
			<p><?php echo esc_html( $c['address'] ); ?></p>
		</div>
	</section>

	<section class="rao-section">
		<div class="rao-container">
			<div class="rao-contact-cards">
				<div class="rao-contact-card">
					<span class="rao-contact-card-label">Call Center</span>
					<div class="rao-contact-list">
						<div class="rao-contact-row">
							<span class="rao-contact-row-label">Direct Line</span>
							<a class="rao-contact-num is-lg" href="<?php echo esc_url( 'tel:' . $clean_tel( $c['call_center'] ) ); ?>" dir="ltr"><?php echo esc_html( $c['call_center'] ); ?></a>
						</div>
					</div>
				</div>

				<div class="rao-contact-card">
					<span class="rao-contact-card-label">Registration &amp; Admission</span>
					<div class="rao-contact-list">
						<?php foreach ( (array) $admissions_nums as $idx => $num ) : ?>
							<div class="rao-contact-row">
								<span class="rao-contact-row-label"><?php echo esc_html( 'Admission Line ' . ( $idx + 1 ) ); ?></span>
								<a class="rao-contact-num is-md" href="<?php echo esc_url( 'tel:' . $clean_tel( $num ) ); ?>" dir="ltr"><?php echo esc_html( $num ); ?></a>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="rao-contact-card">
					<span class="rao-contact-card-label">Email &amp; WhatsApp</span>
					<div class="rao-contact-list">
						<div class="rao-contact-row">
							<span class="rao-contact-row-label">Email</span>
							<a class="rao-contact-num is-email" href="<?php echo esc_url( 'mailto:' . $c['email'] ); ?>" dir="ltr"><?php echo esc_html( $c['email'] ); ?></a>
						</div>
						<?php if ( ! empty( $c['whatsapp'] ) ) : ?>
							<div class="rao-contact-row">
								<span class="rao-contact-row-label">WhatsApp</span>
								<a class="rao-contact-num is-md" href="<?php echo esc_url( $c['whatsapp'] ); ?>" target="_blank" rel="noopener noreferrer">Chat on WhatsApp</a>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<div class="rao-contact-stack">
				<div class="rao-panel">
					<div class="rao-panel-header">
						<h2 class="rao-panel-title">Campus Map — Google Maps (Ishbiliyah District, Exit 9)</h2>
						<a class="rao-btn rao-btn-ghost rao-btn-sm" href="<?php echo esc_url( $gmaps_link_url ); ?>" target="_blank" rel="noopener noreferrer">Open in Google Maps</a>
					</div>
					<div class="rao-panel-body" style="padding:0;">
						<iframe
							class="rao-contact-map-frame"
							title="Rowad Al-Omaraa Riyadh Campus on Google Maps"
							src="<?php echo esc_url( $gmaps_embed_url ); ?>"
							loading="lazy"
							referrerpolicy="no-referrer-when-downgrade"
							allowfullscreen>
						</iframe>
					</div>
				</div>

				<div class="rao-panel">
					<div class="rao-panel-header"><h2 class="rao-panel-title">Send To Us</h2></div>
					<div class="rao-panel-body">
						<form data-rowad-form="contact" style="display:grid;gap:1rem;">
							<div class="rao-field"><label class="rao-label">Name *</label><input class="rao-input" type="text" name="applicant_name" required></div>
							<div class="rao-contact-form-grid">
								<div class="rao-field"><label class="rao-label">Email *</label><input class="rao-input" type="email" name="email" required></div>
								<div class="rao-field"><label class="rao-label">Phone *</label><input class="rao-input" type="tel" name="phone" required></div>
							</div>
							<div class="rao-field"><label class="rao-label">Message Content *</label><textarea class="rao-textarea" name="message" required></textarea></div>
							<div>
								<button type="submit" class="rao-btn rao-btn-primary">Submit Message</button>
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
