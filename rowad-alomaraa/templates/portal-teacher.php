<?php
/**
 * Teacher Portal (`/portal/teacher/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$track             = Rowad_I18n::get_track();
$is_en             = ( 'international' === $track );
$portal_title      = Rowad_I18n::t( 'teacher_portal', $track );
$portal_role_label = $is_en ? 'Faculty Workspace' : 'هيئة التدريس';

$portal_tabs = array(
	array(
		'id'    => 'overview',
		'label' => Rowad_I18n::t( 'dashboard', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>',
	),
	array(
		'id'    => 'timetable',
		'label' => Rowad_I18n::t( 'timetable', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
	),
	array(
		'id'    => 'attendance',
		'label' => Rowad_I18n::t( 'attendance', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>',
	),
	array(
		'id'    => 'exams',
		'label' => Rowad_I18n::t( 'exam_builder', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
	),
	array(
		'id'    => 'grading',
		'label' => Rowad_I18n::t( 'grading_center', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>',
	),
);

require get_template_directory() . '/templates/partials/portal-shell-start.php';
?>

<section id="tab-overview" class="rao-tab-pane is-active">
	<div id="teacher-kpis" class="rao-kpi-grid"></div>
	<div class="rao-two-col" style="margin-bottom:var(--space-4);">
		<div class="rao-panel">
			<div class="rao-panel-header">
				<h2 id="teacher-today-title" class="rao-panel-title"><?php echo esc_html( $is_en ? "Today's Teaching Classes" : 'حصصي اليوم' ); ?></h2>
			</div>
			<div id="teacher-today-classes" class="rao-panel-body"></div>
		</div>
		<div class="rao-panel">
			<div class="rao-panel-header">
				<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Urgent Tasks' : 'المهام العاجلة' ); ?></h2>
			</div>
			<div id="teacher-urgent-tasks" class="rao-panel-body"></div>
		</div>
	</div>
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Assigned Classes & Subjects' : 'الفصول والمواد المسندة لك' ); ?></h2>
		</div>
		<div id="teacher-classes-list" class="rao-panel-body"></div>
	</div>
</section>

<section id="tab-timetable" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'My Teaching Timetable' : 'جدول حصصي الأسبوعي' ); ?></h2>
			<span class="rao-badge"><?php echo esc_html( $is_en ? 'Managed by Schedule Supervisor' : 'يُدار الجدول بواسطة مشرف الجداول' ); ?></span>
		</div>
		<div id="teacher-timetable-wrap" class="rao-panel-body"></div>
	</div>
</section>

<section id="tab-attendance" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Daily Attendance Roster' : 'تحضير الطلاب اليومي' ); ?></h2>
			<div style="display:flex;gap:0.75rem;align-items:center;flex-wrap:wrap;">
				<select id="att-class-select" class="rao-select" style="width:auto;min-width:210px;"></select>
				<input id="att-date-input" type="date" class="rao-input" style="width:auto;" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>">
				<button type="button" id="btn-save-attendance" class="rao-btn rao-btn-primary"><?php echo esc_html( $is_en ? 'Save Roster' : 'حفظ التحضير' ); ?></button>
			</div>
		</div>
		<div id="teacher-attendance-wrap" class="rao-panel-body"></div>
	</div>
</section>

<section id="tab-exams" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Online Exams & Question Bank' : 'نشر وإدارة الامتحانات الإلكترونية' ); ?></h2>
			<button type="button" id="btn-teacher-new-exam" class="rao-btn rao-btn-primary rao-btn-sm"><?php echo esc_html( $is_en ? '+ Create Exam' : '+ إنشاء امتحان جديد' ); ?></button>
		</div>
		<div id="teacher-exams-list" class="rao-panel-body"></div>
	</div>
	<div id="teacher-questions-panel" class="rao-panel" style="display:none;"></div>
</section>

<section id="tab-grading" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Exam Attempts & Essay Grading' : 'تصحيح الامتحانات والأسئلة المقالية' ); ?></h2>
			<div style="display:flex;gap:0.75rem;align-items:center;flex-wrap:wrap;">
				<select id="grading-exam-select" class="rao-select" style="width:auto;min-width:240px;"></select>
				<button type="button" id="btn-teacher-manual-grade" class="rao-btn rao-btn-gold rao-btn-sm"><?php echo esc_html( $is_en ? '+ Add Classwork Grade' : '+ رصد درجة أعمال سنة' ); ?></button>
			</div>
		</div>
		<div id="teacher-grading-wrap" class="rao-panel-body"></div>
	</div>
</section>

<?php
require get_template_directory() . '/templates/partials/portal-shell-end.php';
