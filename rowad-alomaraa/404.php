<?php
/**
 * Branded 404 Page.
 *
 * @package Rowad_AlOmaraa
 */

$track = Rowad_I18n::get_track();
$is_en = ( 'international' === $track );
get_header();
?>
<main class="rao-section">
	<div class="rao-container" style="max-width:640px;text-align:center;">
		<div class="rao-panel">
			<div class="rao-panel-body" style="padding:3rem 2rem;">
				<h1 style="font-size:3rem;color:var(--brand);margin-bottom:0.75rem;">404</h1>
				<h2 style="margin-bottom:0.75rem;"><?php echo esc_html( $is_en ? 'Page Not Found' : 'الصفحة غير موجودة' ); ?></h2>
				<p style="margin-inline:auto;color:var(--ink-muted);margin-bottom:1.75rem;">
					<?php echo esc_html( $is_en ? 'You can return to the Dual-Track Gateway or open your school portal directly.' : 'يمكنك العودة إلى بوابة اختيار المسار أو الدخول إلى بوابتك المدرسية مباشرة.' ); ?>
				</p>
				<div style="display:flex;justify-content:center;gap:0.75rem;flex-wrap:wrap;">
					<a class="rao-btn rao-btn-primary" href="<?php echo esc_url( Rowad_Router::get_url( 'gateway' ) ); ?>"><?php echo esc_html( Rowad_I18n::t( 'gateway_home', $track ) ); ?></a>
					<a class="rao-btn rao-btn-secondary" href="<?php echo esc_url( Rowad_Router::get_url( 'login', array( 'track' => $track ) ) ); ?>"><?php echo esc_html( Rowad_I18n::t( 'portal_login', $track ) ); ?></a>
				</div>
			</div>
		</div>
	</div>
</main>
<?php
get_footer();
