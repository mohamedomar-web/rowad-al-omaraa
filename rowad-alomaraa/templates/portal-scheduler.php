<?php
/**
 * Schedule Supervisor Portal (`/portal/scheduler/`).
 * Exclusively manages subject-to-teacher assignments and student class timetables.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$track             = Rowad_I18n::get_track();
$is_en             = ( 'en' === Rowad_I18n::get_lang() );
$portal_title      = Rowad_I18n::t( 'scheduler_portal', $track );
$portal_role_label = $is_en ? 'Timetable & Subject Allocation' : 'مشرف الجداول وتوزيع المواد';

$portal_tabs = array(
	array(
		'id'    => 'overview',
		'label' => Rowad_I18n::t( 'dashboard', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>',
	),
	array(
		'id'    => 'assignments',
		'label' => Rowad_I18n::t( 'subject_assignments', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg>',
	),
	array(
		'id'    => 'timetable',
		'label' => Rowad_I18n::t( 'timetable', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
	),
);

require get_template_directory() . '/templates/partials/portal-shell-start.php';
?>

<section id="tab-overview" class="rao-tab-pane is-active">
	<div id="scheduler-kpis" class="rao-kpi-grid"></div>
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Schedule Supervisor Responsibilities' : 'صلاحيات مشرف الجداول' ); ?></h2>
		</div>
		<div class="rao-panel-body" style="display:grid;gap:0.75rem;">
			<p style="color:var(--ink-secondary);">
				<?php
				echo esc_html(
					$is_en
						? 'Assign each subject in a class to its designated teacher, then build conflict-free weekly timetables for students. Teachers automatically receive control only over their assigned subjects.'
						: 'تُدار من هنا كافة إسنادات المواد للمعلمين وبناء جداول الحصص الأسبوعية مع كشف تعارض الأوقات تلقائياً. يظهر لكل معلم المواد المسندة له فقط داخل بوابته.'
				);
				?>
			</p>
			<div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
				<button type="button" class="rao-btn rao-btn-primary" id="btn-jump-assignments"><?php echo esc_html( $is_en ? 'Manage Subject Assignments' : 'إسناد المواد للمعلمين' ); ?></button>
				<button type="button" class="rao-btn rao-btn-gold" id="btn-jump-timetable"><?php echo esc_html( $is_en ? 'Build Class Timetables' : 'بناء جداول الحصص' ); ?></button>
			</div>
		</div>
	</div>

	<div class="rao-two-col">
		<div class="rao-panel">
			<div class="rao-panel-header">
				<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Class Subject Coverage' : 'تغطية مواد الفصول (إسناد المعلمين)' ); ?></h2>
			</div>
			<div class="rao-panel-body">
				<input id="sched-cov-search" type="search" class="rao-input" style="margin-bottom:var(--space-3);" aria-label="<?php echo esc_attr( $is_en ? 'Filter classes' : 'تصفية الفصول' ); ?>" placeholder="<?php echo esc_attr( $is_en ? 'Filter by class or grade...' : 'ابحث باسم الفصل أو الصف...' ); ?>">
				<div id="scheduler-missing-wrap"></div>
				<div id="scheduler-missing-pagination"></div>
			</div>
		</div>
		<div class="rao-panel">
			<div class="rao-panel-header">
				<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Teacher Weekly Workload' : 'نصاب الحصص الأسبوعي للمعلمين' ); ?></h2>
			</div>
			<div class="rao-panel-body">
				<input id="sched-work-search" type="search" class="rao-input" style="margin-bottom:var(--space-3);" aria-label="<?php echo esc_attr( $is_en ? 'Filter teachers' : 'تصفية المعلمين' ); ?>" placeholder="<?php echo esc_attr( $is_en ? 'Filter by teacher name...' : 'ابحث باسم المعلم...' ); ?>">
				<div id="scheduler-workload-wrap"></div>
				<div id="scheduler-workload-pagination"></div>
			</div>
		</div>
	</div>
</section>

<section id="tab-assignments" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Subject-to-Teacher Assignments' : 'جدول إسناد المواد للمعلمين' ); ?></h2>
			<button type="button" id="btn-sched-assign" class="rao-btn rao-btn-primary btn-sm"><?php echo esc_html( $is_en ? '+ Assign Subject to Teacher' : '+ إسناد مادة لمعلم' ); ?></button>
		</div>
		<div class="rao-panel-body">
			<div class="rao-filter-bar" style="margin-bottom:var(--space-3);">
				<input id="sched-assign-search" type="search" class="rao-input" aria-label="<?php echo esc_attr( $is_en ? 'Search assignments' : 'بحث في الإسنادات' ); ?>" placeholder="<?php echo esc_attr( $is_en ? 'Search class, subject, or teacher...' : 'ابحث بالفصل أو المادة أو المعلم...' ); ?>">
				<select id="sched-filter-assign-class" class="rao-select" aria-label="<?php echo esc_attr( $is_en ? 'Filter by class' : 'تصفية حسب الفصل' ); ?>">
					<option value=""><?php echo esc_html( $is_en ? 'All Classes' : 'كل الفصول الدراسية' ); ?></option>
				</select>
			</div>
			<div id="scheduler-assignments-wrap"></div>
			<div id="scheduler-assignments-pagination"></div>
		</div>
	</div>
</section>

<section id="tab-timetable" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Class Timetable Builder' : 'بناء جداول الحصص الأسبوعية' ); ?></h2>
			<div style="display:flex;gap:0.75rem;align-items:center;flex-wrap:wrap;">
				<div class="rao-tt-mode-switch" role="tablist" aria-label="<?php echo esc_attr( $is_en ? 'Timetable View Mode' : 'وضع عرض الجدول' ); ?>">
					<button type="button" id="sched-tt-mode-class" class="rao-subtab is-active" role="tab" aria-selected="true" data-sched-tt-mode="class"><?php echo esc_html( $is_en ? 'By Class' : 'جدول فصل' ); ?></button>
					<button type="button" id="sched-tt-mode-teacher" class="rao-subtab" role="tab" aria-selected="false" data-sched-tt-mode="teacher"><?php echo esc_html( $is_en ? 'By Teacher' : 'جدول معلم' ); ?></button>
				</div>
				<select id="scheduler-class-filter" class="rao-select" style="width:auto;min-width:220px;" aria-label="<?php echo esc_attr( $is_en ? 'Select Class' : 'اختر الفصل' ); ?>"></select>
				<select id="scheduler-teacher-filter" class="rao-select" style="width:auto;min-width:220px;" aria-label="<?php echo esc_attr( $is_en ? 'Select Teacher' : 'اختر المعلم' ); ?>" hidden></select>
				<button type="button" id="btn-sched-add-slot" class="rao-btn rao-btn-primary rao-btn-sm"><?php echo esc_html( $is_en ? '+ Add Period' : '+ إضافة حصة للجدول' ); ?></button>
			</div>
		</div>
		<div id="scheduler-timetable-wrap" class="rao-panel-body"></div>
	</div>
</section>

<?php
require get_template_directory() . '/templates/partials/portal-shell-end.php';
