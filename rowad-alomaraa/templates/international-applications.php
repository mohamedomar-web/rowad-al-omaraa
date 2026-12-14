<?php
/**
 * International Page: Applications & Student Registration (`/international/applications/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

set_query_var( Rowad_Router::QUERY_VAR, 'international-applications' );
$data = rowad_get_international_content();
get_header();
?>
<main>
	<section class="rao-page-banner">
		<div class="rao-container">
			<div class="rao-breadcrumb">
				<a href="<?php echo esc_url( Rowad_Router::get_url( 'international' ) ); ?>">Home</a>
				<span>/</span>
				<span>Applications</span>
			</div>
			<h1>Student Registration &amp; Admission Conditions</h1>
			<p><?php echo esc_html( $data['applications']['intro'] ); ?></p>
		</div>
	</section>

	<section class="rao-section">
		<div class="rao-container">
			<div class="rao-two-col" style="margin-bottom:2.5rem;">
				<div class="rao-panel">
					<div class="rao-panel-header"><h2 class="rao-panel-title">The Conditions</h2></div>
					<div class="rao-panel-body">
						<ol class="rao-policy-list">
							<?php foreach ( $data['applications']['conditions'] as $cond ) : ?>
								<li><?php echo esc_html( $cond ); ?></li>
							<?php endforeach; ?>
						</ol>
					</div>
				</div>

				<div class="rao-panel">
					<div class="rao-panel-header"><h2 class="rao-panel-title">Required Documents</h2></div>
					<div class="rao-panel-body">
						<ol class="rao-policy-list" style="margin-bottom:1.25rem;">
							<?php foreach ( $data['applications']['documents'] as $doc ) : ?>
								<li><?php echo esc_html( $doc ); ?></li>
							<?php endforeach; ?>
						</ol>
						<a class="rao-btn rao-btn-gold" href="<?php echo esc_url( $data['applications']['whatsapp'] ); ?>" target="_blank" rel="noopener">
							Admissions WhatsApp (+966 555 772 361)
						</a>
					</div>
				</div>
			</div>

			<div class="rao-panel">
				<div class="rao-panel-header">
					<h2 class="rao-panel-title">Data for Student Registration — Rowad Al-Omaraa International Schools</h2>
				</div>
				<div class="rao-panel-body">
					<form data-rowad-form="admission" style="display:grid;gap:1.1rem;">
						<div class="rao-form-grid">
							<div class="rao-field"><label class="rao-label">Name (Parent/Guardian) *</label><input class="rao-input" type="text" name="applicant_name" required></div>
							<div class="rao-field"><label class="rao-label">Nationality *</label><input class="rao-input" type="text" name="nationality" value="Saudi Arabia" required></div>
							<div class="rao-field"><label class="rao-label">Email *</label><input class="rao-input" type="email" name="email" required></div>
							<div class="rao-field"><label class="rao-label">Phone *</label><input class="rao-input" type="tel" name="phone" required placeholder="05xxxxxxxx"></div>
							<div class="rao-field">
								<label class="rao-label">How did you know us?</label>
								<select class="rao-select" name="source">
									<option value="Close friend">Close friend</option>
									<option value="Advertisement in a group">Advertisement in a group</option>
									<option value="Online advertising">Online advertising</option>
									<option value="Search on Google">Search on Google</option>
									<option value="Other">Other</option>
								</select>
							</div>
							<div class="rao-field"><label class="rao-label">Student's Name *</label><input class="rao-input" type="text" name="student_name" required></div>
							<div class="rao-field">
								<label class="rao-label">Section *</label>
								<select class="rao-select" name="section" required>
									<option value="Boys">Boys</option>
									<option value="Girls">Girls</option>
								</select>
							</div>
							<div class="rao-field">
								<label class="rao-label">Stage *</label>
								<select class="rao-select" name="stage" required>
									<?php foreach ( $data['applications']['stages'] as $st ) : ?>
										<option value="<?php echo esc_attr( $st ); ?>"><?php echo esc_html( $st ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>
						<div>
							<button type="submit" class="rao-btn rao-btn-primary rao-btn-lg">Submit Registration &amp; Get Reference Number</button>
						</div>
					</form>
					<div data-form-result style="display:none;margin-top:1.25rem;"></div>
				</div>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
