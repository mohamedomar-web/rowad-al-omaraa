<?php
/**
 * Parent Portal (`/portal/parent/`) with Child Switcher & Live Leaflet Bus Tracker.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$track             = Rowad_I18n::get_track();
$is_en             = ( 'international' === $track );
$portal_title      = Rowad_I18n::t( 'parent_portal', $track );
$portal_role_label = $is_en ? 'Parent & Guardian' : 'متابعة ولي الأمر';

$children = Rowad_REST_Base::get_parent_children( get_current_user_id() );
if ( empty( $children ) && Rowad_Roles::ROLE_ADMIN === Rowad_Roles::get_user_primary_role() ) {
	// Allow admin preview when seeded.
	$demo_parent = get_user_by( 'login', 'parent_rowad' );
	if ( $demo_parent ) {
		$children = Rowad_REST_Base::get_parent_children( $demo_parent->ID );
	}
}

$portal_tabs = array(
	array(
		'id'    => 'overview',
		'label' => Rowad_I18n::t( 'dashboard', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>',
	),
	array(
		'id'    => 'bus',
		'label' => Rowad_I18n::t( 'bus_tracking', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/></svg>',
	),
	array(
		'id'    => 'grades',
		'label' => Rowad_I18n::t( 'grades', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>',
	),
	array(
		'id'    => 'attendance',
		'label' => Rowad_I18n::t( 'attendance', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>',
	),
	array(
		'id'    => 'fees',
		'label' => Rowad_I18n::t( 'fees_payments', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>',
	),
	array(
		'id'    => 'schedules',
		'label' => $is_en ? 'Timetable & Exams' : 'الحصص والامتحانات',
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
	),
);

require get_template_directory() . '/templates/partials/portal-shell-start.php';
?>

<div class="rao-child-bar" id="parent-child-bar" data-children="<?php echo esc_attr( wp_json_encode( $children ) ); ?>">
	<strong style="font-size:0.85rem;color:var(--ink-secondary);"><?php echo esc_html( $is_en ? 'Select Student:' : 'متابعة الطالب:' ); ?></strong>
	<div id="parent-child-pills" style="display:flex;gap:0.5rem;flex-wrap:wrap;"></div>
</div>

<section id="tab-overview" class="rao-tab-pane is-active">
	<div id="parent-child-card" style="margin-bottom:1rem;"></div>
	<div id="parent-kpis" class="rao-kpi-grid"></div>
	<div class="rao-panel" style="margin-bottom:var(--space-4);">
		<div class="rao-panel-header">
			<h2 id="parent-today-title" class="rao-panel-title"><?php echo esc_html( $is_en ? "Today's Snapshot" : 'حصص اليوم' ); ?></h2>
			<button type="button" class="rao-btn rao-btn-ghost rao-btn-sm" data-jump-tab="schedules"><?php echo esc_html( $is_en ? 'Full Timetable' : 'الجدول الكامل' ); ?></button>
		</div>
		<div id="parent-today-classes" class="rao-panel-body"></div>
	</div>
	<div class="rao-two-col">
		<div class="rao-panel">
			<div class="rao-panel-header">
				<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Upcoming Exams' : 'الامتحانات القادمة' ); ?></h2>
			</div>
			<div id="parent-overview-exams" class="rao-panel-body"></div>
		</div>
		<div class="rao-panel">
			<div class="rao-panel-header">
				<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Recent Attendance' : 'آخر سجلات الحضور' ); ?></h2>
			</div>
			<div id="parent-overview-att" class="rao-panel-body"></div>
		</div>
	</div>
</section>

<section id="tab-bus" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Live School Bus GPS Location' : 'تتبع الحافلة المدرسية لحظياً على الخريطة' ); ?></h2>
			<span id="parent-bus-live-badge" class="rao-badge rao-badge-info"><?php echo esc_html( $is_en ? 'Polling every 5s' : 'تحديث تلقائي كل ٥ ثوانٍ' ); ?></span>
		</div>
		<div class="rao-panel-body">
			<div class="rao-bus-layout">
				<div id="parent-bus-map" class="rao-map-canvas"></div>
				<div id="parent-bus-hud" style="display:grid;gap:0.75rem;align-content:start;"></div>
			</div>
		</div>
	</div>
</section>

<section id="tab-grades" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Student Grades & Transcript' : 'سجل الدرجات والنتائج' ); ?></h2>
		</div>
		<div id="parent-grades-wrap" class="rao-panel-body"></div>
	</div>
</section>

<section id="tab-attendance" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Full Attendance History' : 'سجل الحضور والغياب الكامل' ); ?></h2>
		</div>
		<div id="parent-attendance-wrap" class="rao-panel-body"></div>
	</div>
</section>

<section id="tab-fees" class="rao-tab-pane">
	<div id="parent-fees-kpis" class="rao-kpi-grid"></div>
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Tuition Invoices & Payment Receipts' : 'تفاصيل الرسوم الدراسية وسندات السداد' ); ?></h2>
		</div>
		<div id="parent-fees-wrap" class="rao-panel-body"></div>
	</div>
</section>

<section id="tab-schedules" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Class Timetable' : 'جدول الحصص الأسبوعي' ); ?></h2>
		</div>
		<div id="parent-timetable-wrap" class="rao-panel-body"></div>
	</div>
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Exam Schedule' : 'جدول ومواعيد الامتحانات' ); ?></h2>
		</div>
		<div id="parent-exams-wrap" class="rao-panel-body"></div>
	</div>
</section>

<?php
require get_template_directory() . '/templates/partials/portal-shell-end.php';
