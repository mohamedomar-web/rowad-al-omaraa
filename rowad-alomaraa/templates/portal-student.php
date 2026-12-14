<?php
/**
 * Student Portal (`/portal/student/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$track             = Rowad_I18n::get_track();
$is_en             = ( 'international' === $track );
$portal_title      = Rowad_I18n::t( 'student_portal', $track );
$portal_role_label = $is_en ? 'Student Workspace' : 'بوابة الطالب';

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
		'id'    => 'subjects',
		'label' => Rowad_I18n::t( 'my_subjects', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>',
	),
	array(
		'id'    => 'exams',
		'label' => Rowad_I18n::t( 'online_exams', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/></svg>',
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
);

require get_template_directory() . '/templates/partials/portal-shell-start.php';

$student_card = Rowad_REST_Base::get_student_full_profile( get_current_user_id() );
?>

<section id="tab-overview" class="rao-tab-pane is-active">
	<?php if ( ! empty( $student_card ) ) : ?>
		<?php
		$sc_name        = (string) ( $student_card['display_name'] ?: wp_get_current_user()->display_name );
		$sc_initial     = function_exists( 'mb_substr' ) ? mb_substr( trim( $sc_name ), 0, 1, 'UTF-8' ) : substr( trim( $sc_name ), 0, 1 );
		$sc_track       = ( 'international' === $student_card['track'] )
			? ( $is_en ? 'International Track' : 'المسار الدولي' )
			: ( $is_en ? 'National Track' : 'المسار الأهلي' );
		$sc_sec         = '';
		if ( 'girls' === ( $student_card['section_gender'] ?? '' ) ) {
			$sc_sec = $is_en ? 'Girls' : 'بنات';
		} elseif ( 'boys' === ( $student_card['section_gender'] ?? '' ) ) {
			$sc_sec = $is_en ? 'Boys' : 'بنين';
		}
		$sc_track_label = $sc_sec ? "{$sc_track} ({$sc_sec})" : $sc_track;
		$sc_status      = (string) ( $student_card['enrollment_status'] ?: 'active' );
		$sc_status_text = ( 'active' === $sc_status ) ? ( $is_en ? 'Active Student' : 'طالب منتظم' ) : $sc_status;

		$low_priority_fields = array(
			array( $is_en ? 'Academic Year' : 'العام الدراسي', $student_card['academic_year'] ?: '—', true ),
			array( $is_en ? 'Track & Section' : 'المسار والقسم', $sc_track_label, false ),
			array( $is_en ? 'Email' : 'البريد الإلكتروني', $student_card['user_email'] ?: '—', false ),
		);
		if ( ! empty( $student_card['national_id'] ) ) {
			$low_priority_fields[] = array( $is_en ? 'National ID' : 'رقم الهوية', $student_card['national_id'], true );
		}
		if ( ! empty( $student_card['parent_name'] ) ) {
			$low_priority_fields[] = array( $is_en ? 'Parent / Guardian' : 'ولي الأمر', $student_card['parent_name'], false );
		}
		if ( ! empty( $student_card['bus_number'] ) ) {
			$bus_val               = trim( $student_card['bus_number'] . ( ! empty( $student_card['bus_stop_name'] ) ? ' · ' . $student_card['bus_stop_name'] : '' ) );
			$low_priority_fields[] = array( $is_en ? 'School Bus' : 'الحافلة المدرسية', $bus_val, false );
		}
		?>
		<!-- Tier 1: Hero Identity & Priority Spotlight -->
		<div class="rao-student-hero">
			<div class="rao-student-hero-id">
				<div class="rao-student-avatar" aria-hidden="true"><?php echo esc_html( $sc_initial ?: 'ط' ); ?></div>
				<div>
					<div class="rao-student-hero-eyebrow">
						<span><?php echo esc_html( $is_en ? 'Welcome back' : 'مرحباً بعودتك' ); ?></span>
						<span class="rao-badge rao-badge-success"><?php echo esc_html( $sc_status_text ); ?></span>
					</div>
					<h2 class="rao-student-hero-name"><?php echo esc_html( $sc_name ); ?></h2>
					<div class="rao-student-hero-meta tabular-nums">
						<?php if ( ! empty( $student_card['class_name'] ) ) : ?>
							<span><?php echo esc_html( $student_card['class_name'] ); ?></span>
						<?php endif; ?>
						<?php if ( ! empty( $student_card['grade_level'] ) ) : ?>
							<span>· <?php echo esc_html( $student_card['grade_level'] ); ?></span>
						<?php endif; ?>
						<?php if ( ! empty( $student_card['student_code'] ) ) : ?>
							<span>· <code><?php echo esc_html( $student_card['student_code'] ); ?></code></span>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<div id="student-hero-spotlight" class="rao-student-hero-spotlight">
				<span style="font-size:0.82rem;opacity:0.88;"><?php echo esc_html( Rowad_I18n::t( 'loading', $track ) ); ?></span>
			</div>
		</div>
	<?php endif; ?>

	<!-- Tier 2: Key Performance Indicators -->
	<div id="student-kpis" class="rao-kpi-grid"></div>

	<!-- Tier 3: Primary Workspace (Exams & Today's Schedule) + Subject Grades Chart -->
	<div class="rao-student-main-grid">
		<div class="rao-student-primary-col">
			<div class="rao-panel">
				<div class="rao-panel-header">
					<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Upcoming & Open Exams' : 'الامتحانات القادمة والمتاحة' ); ?></h2>
					<button type="button" class="rao-btn rao-btn-ghost rao-btn-sm" data-jump-tab="exams"><?php echo esc_html( $is_en ? 'All Exams' : 'كل الامتحانات' ); ?></button>
				</div>
				<div id="student-upcoming-exams" class="rao-panel-body"></div>
			</div>

			<div class="rao-panel">
				<div class="rao-panel-header">
					<h2 id="student-today-title" class="rao-panel-title"><?php echo esc_html( $is_en ? "Today's Classes" : 'حصص اليوم' ); ?></h2>
					<button type="button" class="rao-btn rao-btn-ghost rao-btn-sm" data-jump-tab="timetable"><?php echo esc_html( $is_en ? 'Full Timetable' : 'الجدول الكامل' ); ?></button>
				</div>
				<div id="student-today-classes" class="rao-panel-body"></div>
			</div>
		</div>

		<div class="rao-student-secondary-col">
			<div class="rao-panel">
				<div class="rao-panel-header">
					<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Grade Breakdown by Subject' : 'ملخص الدرجات حسب المادة' ); ?></h2>
					<button type="button" class="rao-btn rao-btn-ghost rao-btn-sm" data-jump-tab="grades"><?php echo esc_html( $is_en ? 'Transcript' : 'كشف الدرجات' ); ?></button>
				</div>
				<div class="rao-panel-body">
					<canvas id="student-grades-chart" height="220"></canvas>
				</div>
			</div>
		</div>
	</div>

	<!-- Tier 4: Low-Priority Reference Details -->
	<?php if ( ! empty( $student_card ) ) : ?>
		<details class="rao-panel rao-student-secondary-card">
			<summary class="rao-student-secondary-summary">
				<div>
					<strong><?php echo esc_html( $is_en ? 'Personal, Guardian & Bus Details' : 'البيانات الشخصية وولي الأمر والحافلة' ); ?></strong>
					<span class="rao-student-summary-chips">
						<?php if ( ! empty( $student_card['parent_name'] ) ) : ?>
							<span class="rao-badge"><?php echo esc_html( $student_card['parent_name'] ); ?></span>
						<?php endif; ?>
						<?php if ( ! empty( $student_card['bus_number'] ) ) : ?>
							<span class="rao-badge rao-badge-info"><?php echo esc_html( $student_card['bus_number'] ); ?></span>
						<?php endif; ?>
					</span>
				</div>
				<span class="rao-student-expand-hint"><?php echo esc_html( $is_en ? 'Show / Hide' : 'عرض التفاصيل' ); ?></span>
			</summary>
			<div class="rao-panel-body" style="padding-top:0.5rem;">
				<div class="rao-student-meta-list">
					<?php foreach ( $low_priority_fields as $cf ) : ?>
						<div class="rao-student-info-item">
							<span class="rao-student-info-label"><?php echo esc_html( $cf[0] ); ?></span>
							<strong class="rao-student-info-value<?php echo $cf[2] ? ' tabular-nums' : ''; ?>"><?php echo esc_html( $cf[1] ); ?></strong>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</details>
	<?php endif; ?>
</section>

<section id="tab-timetable" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'My Weekly Class Schedule' : 'جدول الحصص الأسبوعي' ); ?></h2>
		</div>
		<div id="student-timetable-wrap" class="rao-panel-body"></div>
	</div>
</section>

<section id="tab-subjects" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'My Grade Subjects & Teachers' : 'موادي الدراسية والمعلمون' ); ?></h2>
		</div>
		<div id="student-subjects-grid" class="rao-panel-body"></div>
	</div>
</section>

<section id="tab-exams" class="rao-tab-pane">
	<div id="student-exam-schedule-panel" class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Exam Schedule & Online Testing' : 'جدول الامتحانات والاختبار الإلكتروني' ); ?></h2>
		</div>
		<div id="student-exams-wrap" class="rao-panel-body"></div>
	</div>

	<div id="student-exam-runner-wrap" style="display:none;"></div>
</section>

<section id="tab-grades" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Official Grades Transcript' : 'كشف الدرجات والتقويم' ); ?></h2>
		</div>
		<div id="student-grades-wrap" class="rao-panel-body"></div>
	</div>
</section>

<section id="tab-attendance" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Attendance & Absence Record' : 'سجل الحضور والغياب اليومي' ); ?></h2>
		</div>
		<div id="student-attendance-wrap" class="rao-panel-body"></div>
	</div>
</section>

<?php
require get_template_directory() . '/templates/partials/portal-shell-end.php';
