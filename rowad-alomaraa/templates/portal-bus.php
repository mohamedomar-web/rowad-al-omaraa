<?php
/**
 * Mobile-First Bus Supervisor / Driver Portal (`/portal/bus/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$track             = Rowad_I18n::get_track();
$is_en             = ( 'international' === $track );
$portal_title      = Rowad_I18n::t( 'bus_portal', $track );
$portal_role_label = $is_en ? 'Transport & GPS Broadcast' : 'مشرف النقل المدرسي';

$portal_tabs = array(
	array(
		'id'    => 'trip',
		'label' => $is_en ? 'Active Trip & Students' : 'الرحلة وصعود الطلاب',
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 6v6"/><path d="M15 6v6"/><path d="M2 12h19.6"/><path d="M18 18h3s.5-1.7.8-2.8c.1-.4.2-.8.2-1.2 0-.4-.1-.8-.2-1.2l-1.4-5C20.1 6.8 19.1 6 18 6H4a2 2 0 0 0-2 2v10h3"/><circle cx="7" cy="18" r="2"/><circle cx="16" cy="18" r="2"/></svg>',
	),
	array(
		'id'    => 'map',
		'label' => $is_en ? 'Route Map' : 'خريطة المسار',
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/></svg>',
	),
);

require get_template_directory() . '/templates/partials/portal-shell-start.php';
?>

<section id="tab-trip" class="rao-tab-pane is-active">
	<div id="bus-driver-header" class="rao-kpi-grid"></div>

	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Trip & GPS Broadcast Controls' : 'إدارة الرحلة وبث الموقع الحي' ); ?></h2>
			<span id="bus-gps-state" class="rao-badge"><?php echo esc_html( $is_en ? 'GPS Ready' : 'جاهز للبث' ); ?></span>
		</div>
		<div class="rao-panel-body">
			<div class="rao-driver-actions">
				<button type="button" id="btn-start-morning" class="rao-btn rao-btn-primary rao-driver-btn"><?php echo esc_html( $is_en ? 'Start Morning Trip' : 'بدء الرحلة الصباحية' ); ?></button>
				<button type="button" id="btn-start-afternoon" class="rao-btn rao-btn-secondary rao-driver-btn"><?php echo esc_html( $is_en ? 'Start Afternoon Trip' : 'بدء رحلة العودة' ); ?></button>
				<button type="button" id="btn-toggle-gps" class="rao-btn rao-btn-gold rao-driver-btn"><?php echo esc_html( $is_en ? 'Broadcast Real GPS' : 'بث GPS الحقيقي' ); ?></button>
				<button type="button" id="btn-end-trip" class="rao-btn rao-btn-ghost rao-driver-btn"><?php echo esc_html( $is_en ? 'End Trip' : 'إنهاء الرحلة' ); ?></button>
			</div>
			<details style="margin-top:0.85rem;">
				<summary style="cursor:pointer;font-size:0.82rem;color:var(--ink-muted);font-weight:600;"><?php echo esc_html( $is_en ? 'Demo Tools (Route Simulator)' : 'أدوات التجربة (محاكاة المسار)' ); ?></summary>
				<div style="margin-top:0.65rem;">
					<button type="button" id="btn-toggle-sim" class="rao-btn rao-btn-secondary rao-btn-sm"><?php echo esc_html( $is_en ? 'Run Route Simulator' : 'تشغيل محاكاة المسار' ); ?></button>
				</div>
			</details>
		</div>
	</div>

	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Student Boarding Checklist' : 'كشف صعود ونزول الطلاب' ); ?></h2>
			<span id="bus-boarded-counter" class="rao-badge rao-badge-brand"></span>
		</div>
		<div id="bus-passengers-list" class="rao-panel-body"></div>
	</div>
</section>

<section id="tab-map" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Live Route Telemetry' : 'خريطة المسار المباشرة' ); ?></h2>
		</div>
		<div class="rao-panel-body">
			<div id="driver-bus-map" class="rao-map-canvas"></div>
		</div>
	</div>
</section>

<?php
require get_template_directory() . '/templates/partials/portal-shell-end.php';
