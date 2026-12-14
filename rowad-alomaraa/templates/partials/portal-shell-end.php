<?php
/**
 * Shared Operational Shell End (toast stack + modal container + footer scripts).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$portal_tabs = isset( $portal_tabs ) && is_array( $portal_tabs ) ? $portal_tabs : array();
$is_en       = isset( $is_en ) ? (bool) $is_en : ( 'international' === Rowad_I18n::get_track() );
$has_more    = count( $portal_tabs ) > 5;
$mobile_tabs = $has_more ? array_slice( $portal_tabs, 0, 4 ) : $portal_tabs;
?>
		</main>
	</div>
</div>

<?php if ( ! empty( $mobile_tabs ) ) : ?>
<nav id="rao-mobile-bottom-nav" class="rao-mobile-bottom-nav" aria-label="<?php echo esc_attr( $is_en ? 'Mobile Navigation' : 'شريط التنقل السريع' ); ?>">
	<?php foreach ( $mobile_tabs as $idx => $tab ) : ?>
		<button type="button" class="rao-mobile-nav-btn<?php echo 0 === $idx ? ' is-active' : ''; ?>" data-tab-target="<?php echo esc_attr( $tab['id'] ); ?>"<?php echo 0 === $idx ? ' aria-current="page"' : ''; ?>>
			<span class="rao-mobile-nav-icon"><?php echo rowad_kses_svg( $tab['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<span class="rao-mobile-nav-label"><?php echo esc_html( $tab['label'] ); ?></span>
		</button>
	<?php endforeach; ?>
	<?php if ( $has_more ) : ?>
		<button type="button" id="rao-mobile-more-btn" class="rao-mobile-nav-btn rao-mobile-more-btn" aria-label="<?php echo esc_attr( $is_en ? 'More' : 'المزيد' ); ?>">
			<span class="rao-mobile-nav-icon">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/><circle cx="5" cy="12" r="1.5"/></svg>
			</span>
			<span class="rao-mobile-nav-label"><?php echo esc_html( $is_en ? 'More' : 'المزيد' ); ?></span>
		</button>
	<?php endif; ?>
</nav>
<?php endif; ?>

<div id="rao-toast-stack" class="rao-toast-stack" aria-live="polite"></div>

<div id="rao-modal-backdrop" class="rao-modal-backdrop" role="dialog" aria-modal="true" aria-hidden="true">
	<div class="rao-modal">
		<div class="rao-modal-head">
			<h2 id="rao-modal-title" class="rao-panel-title"></h2>
			<button type="button" id="rao-modal-close" class="rao-btn rao-btn-ghost rao-btn-sm" aria-label="Close">×</button>
		</div>
		<div id="rao-modal-body" class="rao-modal-body"></div>
	</div>
</div>

<?php wp_footer(); ?>
</body>
</html>
