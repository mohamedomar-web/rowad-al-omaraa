<?php
/**
 * School Admin Portal (`/portal/admin/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$track             = Rowad_I18n::get_track();
$is_en             = ( 'international' === $track );
$portal_title      = Rowad_I18n::t( 'admin_portal', $track );
$portal_role_label = $is_en ? 'School Administration' : 'الإدارة العليا للمدارس';

$portal_tabs = array(
	array(
		'id'    => 'overview',
		'label' => Rowad_I18n::t( 'dashboard', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>',
	),
	array(
		'id'    => 'academics',
		'label' => Rowad_I18n::t( 'classes_subjects', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>',
	),
	array(
		'id'    => 'users',
		'label' => Rowad_I18n::t( 'users_links', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
	),
	array(
		'id'    => 'timetable',
		'label' => Rowad_I18n::t( 'timetable', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
	),
	array(
		'id'    => 'buses',
		'label' => Rowad_I18n::t( 'buses_fleet', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 6v6"/><path d="M15 6v6"/><path d="M2 12h19.6"/><path d="M18 18h3s.5-1.7.8-2.8c.1-.4.2-.8.2-1.2 0-.4-.1-.8-.2-1.2l-1.4-5C20.1 6.8 19.1 6 18 6H4a2 2 0 0 0-2 2v10h3"/><circle cx="7" cy="18" r="2"/><circle cx="16" cy="18" r="2"/></svg>',
	),
	array(
		'id'    => 'news',
		'label' => Rowad_I18n::t( 'news_articles', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><rect x="10" y="6" width="8" height="4"/></svg>',
	),
);

require get_template_directory() . '/templates/partials/portal-shell-start.php';
?>

<section id="tab-overview" class="rao-tab-pane is-active">
	<div id="admin-kpis" class="rao-kpi-grid"></div>
	<div class="rao-two-col">
		<div class="rao-panel">
			<div class="rao-panel-header">
				<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Students by Track' : 'توزيع الطلاب حسب المسار' ); ?></h2>
			</div>
			<div class="rao-panel-body">
				<canvas id="admin-track-chart" height="200"></canvas>
			</div>
		</div>
		<div class="rao-panel">
			<div class="rao-panel-header">
				<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Quick Portal Jump' : 'الوصول السريع للبوابات' ); ?></h2>
			</div>
			<div class="rao-panel-body" style="display:grid;gap:0.75rem;">
				<a class="rao-btn rao-btn-secondary" href="<?php echo esc_url( Rowad_Router::get_url( 'portal-student-affairs', array( 'track' => $track ) ) ); ?>"><?php echo esc_html( Rowad_I18n::t( 'student_affairs_portal', $track ) ); ?></a>
				<a class="rao-btn rao-btn-secondary" href="<?php echo esc_url( Rowad_Router::get_url( 'portal-scheduler', array( 'track' => $track ) ) ); ?>"><?php echo esc_html( Rowad_I18n::t( 'scheduler_portal', $track ) ); ?></a>
				<a class="rao-btn rao-btn-secondary" href="<?php echo esc_url( Rowad_Router::get_url( 'portal-teacher', array( 'track' => $track ) ) ); ?>"><?php echo esc_html( Rowad_I18n::t( 'teacher_portal', $track ) ); ?></a>
				<a class="rao-btn rao-btn-secondary" href="<?php echo esc_url( Rowad_Router::get_url( 'portal-bus', array( 'track' => $track ) ) ); ?>"><?php echo esc_html( Rowad_I18n::t( 'bus_portal', $track ) ); ?></a>
				<a class="rao-btn rao-btn-ghost" href="<?php echo esc_url( admin_url( 'themes.php?page=rowad-alomaraa-settings' ) ); ?>"><?php echo esc_html( $is_en ? 'WordPress Seeder & Settings' : 'إعدادات ووردبريس وتوليد البيانات' ); ?></a>
			</div>
		</div>
	</div>
</section>

<section id="tab-academics" class="rao-tab-pane">
	<div class="rao-panel" style="margin-bottom:var(--space-4);">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Academic Hierarchy Explorer (Track → Stage → Grade)' : 'مستكشف الصفوف والمناهج الدراسية (المسار ← المرحلة ← الصف)' ); ?></h2>
		</div>
		<div class="rao-panel-body" style="display:grid;gap:var(--space-4);">
			<div class="rao-filter-bar" style="margin-bottom:0;">
				<input id="admin-acad-search" type="search" class="rao-input" aria-label="<?php echo esc_attr( $is_en ? 'Search classes, subjects, or teachers' : 'ابحث في الفصول أو المواد أو المعلمين' ); ?>" placeholder="<?php echo esc_attr( $is_en ? 'Search class, subject, code, or teacher...' : 'ابحث باسم الفصل أو المادة أو الرمز أو المعلم...' ); ?>">
				<select id="admin-acad-track" class="rao-select" aria-label="<?php echo esc_attr( $is_en ? 'Filter by Track' : 'تصفية حسب المسار' ); ?>">
					<option value=""><?php echo esc_html( $is_en ? 'All Tracks' : 'كل المسارات' ); ?></option>
					<option value="national"><?php echo esc_html( $is_en ? 'National (AR)' : 'المسار الأهلي (عربي)' ); ?></option>
					<option value="international"><?php echo esc_html( $is_en ? 'International (EN)' : 'المسار الدولي (EN)' ); ?></option>
				</select>
				<select id="admin-acad-stage" class="rao-select" aria-label="<?php echo esc_attr( $is_en ? 'Filter by Stage' : 'تصفية حسب المرحلة' ); ?>">
					<option value=""><?php echo esc_html( $is_en ? 'All Stages' : 'كل المراحل' ); ?></option>
					<option value="kg"><?php echo esc_html( $is_en ? 'Kindergarten (KG)' : 'رياض الأطفال (KG)' ); ?></option>
					<option value="primary"><?php echo esc_html( $is_en ? 'Primary' : 'المرحلة الابتدائية' ); ?></option>
					<option value="intermediate"><?php echo esc_html( $is_en ? 'Intermediate' : 'المرحلة المتوسطة' ); ?></option>
					<option value="secondary"><?php echo esc_html( $is_en ? 'Secondary' : 'المرحلة الثانوية' ); ?></option>
				</select>
				<select id="admin-acad-grade" class="rao-select" aria-label="<?php echo esc_attr( $is_en ? 'Filter by Grade' : 'تصفية حسب الصف' ); ?>">
					<option value=""><?php echo esc_html( $is_en ? 'All Grades' : 'كل الصفوف الدراسية' ); ?></option>
				</select>
			</div>

			<div class="rao-subtabs" role="tablist" aria-label="<?php echo esc_attr( $is_en ? 'Academic Sections' : 'أقسام الشؤون الأكاديمية' ); ?>">
				<button type="button" id="acad-tab-classes" class="rao-subtab is-active" role="tab" aria-selected="true" aria-controls="acad-panel-classes" data-acad-subtab="classes">
					<span><?php echo esc_html( $is_en ? 'Classes' : 'الفصول الدراسية' ); ?></span>
					<span id="acad-cnt-classes" class="rao-subtab-count">0</span>
				</button>
				<button type="button" id="acad-tab-subjects" class="rao-subtab" role="tab" aria-selected="false" aria-controls="acad-panel-subjects" data-acad-subtab="subjects">
					<span><?php echo esc_html( $is_en ? 'Subjects' : 'المواد الدراسية' ); ?></span>
					<span id="acad-cnt-subjects" class="rao-subtab-count">0</span>
				</button>
				<button type="button" id="acad-tab-assigns" class="rao-subtab" role="tab" aria-selected="false" aria-controls="acad-panel-assigns" data-acad-subtab="assigns">
					<span><?php echo esc_html( $is_en ? 'Teacher Assignments' : 'إسناد المواد للمعلمين' ); ?></span>
					<span id="acad-cnt-assigns" class="rao-subtab-count">0</span>
				</button>
			</div>
		</div>
	</div>

	<div id="acad-panel-classes" class="rao-panel" role="tabpanel" aria-labelledby="acad-tab-classes">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Classes' : 'الفصول الدراسية' ); ?></h2>
			<button type="button" id="btn-open-class-modal" class="rao-btn rao-btn-primary rao-btn-sm"><?php echo esc_html( $is_en ? '+ New Class' : '+ إضافة فصل' ); ?></button>
		</div>
		<div class="rao-panel-body">
			<div id="admin-classes-table"></div>
			<div id="admin-classes-pagination"></div>
		</div>
	</div>

	<div id="acad-panel-subjects" class="rao-panel" role="tabpanel" aria-labelledby="acad-tab-subjects" hidden>
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Subjects' : 'المواد الدراسية' ); ?></h2>
			<button type="button" id="btn-open-subject-modal" class="rao-btn rao-btn-primary rao-btn-sm"><?php echo esc_html( $is_en ? '+ New Subject' : '+ إضافة مادة' ); ?></button>
		</div>
		<div class="rao-panel-body">
			<div id="admin-subjects-table"></div>
			<div id="admin-subjects-pagination"></div>
		</div>
	</div>

	<div id="acad-panel-assigns" class="rao-panel" role="tabpanel" aria-labelledby="acad-tab-assigns" hidden>
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Assign Teacher to Class & Subject' : 'إسناد المواد للمعلمين والفصول' ); ?></h2>
			<button type="button" id="btn-open-assign-modal" class="rao-btn rao-btn-gold rao-btn-sm"><?php echo esc_html( $is_en ? '+ Assign Subject' : '+ إسناد مادة لمعلم' ); ?></button>
		</div>
		<div class="rao-panel-body">
			<div id="admin-assign-table"></div>
			<div id="admin-assign-pagination"></div>
		</div>
	</div>
</section>

<section id="tab-users" class="rao-tab-pane">
	<div class="rao-subtabs" role="tablist" aria-label="<?php echo esc_attr( $is_en ? 'Students, Staff, Parents & Links' : 'الطلاب والهيئة وأولياء الأمور والربط' ); ?>" style="margin-bottom:var(--space-4);">
		<button type="button" id="users-tab-students" class="rao-subtab is-active" role="tab" aria-selected="true" aria-controls="users-panel-students" data-users-subtab="students">
			<span><?php echo esc_html( $is_en ? 'Students by Class' : 'الطلاب حسب الفصل' ); ?></span>
			<span id="users-cnt-students" class="rao-subtab-count">0</span>
		</button>
		<button type="button" id="users-tab-staff" class="rao-subtab" role="tab" aria-selected="false" aria-controls="users-panel-staff" data-users-subtab="staff">
			<span><?php echo esc_html( $is_en ? 'Staff & Teachers' : 'الهيئة التعليمية والإدارية' ); ?></span>
			<span id="users-cnt-staff" class="rao-subtab-count">0</span>
		</button>
		<button type="button" id="users-tab-parents" class="rao-subtab" role="tab" aria-selected="false" aria-controls="users-panel-parents" data-users-subtab="parents">
			<span><?php echo esc_html( $is_en ? 'Parents' : 'أولياء الأمور' ); ?></span>
			<span id="users-cnt-parents" class="rao-subtab-count">0</span>
		</button>
		<button type="button" id="users-tab-links" class="rao-subtab" role="tab" aria-selected="false" aria-controls="users-panel-links" data-users-subtab="links">
			<span><?php echo esc_html( $is_en ? 'Parent — Student Links' : 'ربط أولياء الأمور بالأبناء' ); ?></span>
			<span id="users-cnt-links" class="rao-subtab-count">0</span>
		</button>
	</div>

	<div id="users-panel-students" class="rao-panel" role="tabpanel" aria-labelledby="users-tab-students">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Students — Browse by Class' : 'الطلاب — استعراض حسب الفصل' ); ?></h2>
			<button type="button" id="btn-open-user-modal" class="rao-btn rao-btn-primary rao-btn-sm btn-open-user-modal-trigger"><?php echo esc_html( $is_en ? '+ Create Account' : '+ إنشاء حساب جديد' ); ?></button>
		</div>
		<div class="rao-panel-body">
			<div class="rao-filter-bar" style="margin-bottom:var(--space-3);">
				<input id="admin-student-search" type="search" class="rao-input" aria-label="<?php echo esc_attr( $is_en ? 'Search all students' : 'ابحث في جميع الطلاب' ); ?>" placeholder="<?php echo esc_attr( $is_en ? 'Search any student by name, academic code, ID, or username...' : 'ابحث مباشرة عن أي طالب بالاسم أو الكود الأكاديمي أو الهوية...' ); ?>">
				<select id="admin-student-track" class="rao-select" aria-label="<?php echo esc_attr( $is_en ? 'Filter classes by track' : 'تصفية الفصول حسب المسار' ); ?>">
					<option value=""><?php echo esc_html( $is_en ? 'All Tracks' : 'كل المسارات' ); ?></option>
					<option value="national"><?php echo esc_html( $is_en ? 'National (AR)' : 'المسار الأهلي (عربي)' ); ?></option>
					<option value="international"><?php echo esc_html( $is_en ? 'International (EN)' : 'المسار الدولي (EN)' ); ?></option>
				</select>
				<select id="admin-student-stage" class="rao-select" aria-label="<?php echo esc_attr( $is_en ? 'Filter classes by stage' : 'تصفية الفصول حسب المرحلة' ); ?>">
					<option value=""><?php echo esc_html( $is_en ? 'All Stages' : 'كل المراحل' ); ?></option>
					<option value="kg"><?php echo esc_html( $is_en ? 'Kindergarten (KG)' : 'رياض الأطفال (KG)' ); ?></option>
					<option value="primary"><?php echo esc_html( $is_en ? 'Primary' : 'المرحلة الابتدائية' ); ?></option>
					<option value="intermediate"><?php echo esc_html( $is_en ? 'Intermediate' : 'المرحلة المتوسطة' ); ?></option>
					<option value="secondary"><?php echo esc_html( $is_en ? 'Secondary' : 'المرحلة الثانوية' ); ?></option>
				</select>
			</div>
			<div id="admin-students-view"></div>
			<div id="admin-students-pagination"></div>
		</div>
	</div>

	<div id="users-panel-staff" class="rao-panel" role="tabpanel" aria-labelledby="users-tab-staff" hidden>
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Teaching & Administrative Staff' : 'حسابات المعلمين والإداريين والمشرفين' ); ?></h2>
			<button type="button" class="rao-btn rao-btn-primary rao-btn-sm btn-open-user-modal-trigger"><?php echo esc_html( $is_en ? '+ Create Account' : '+ إنشاء حساب جديد' ); ?></button>
		</div>
		<div class="rao-panel-body">
			<div class="rao-filter-bar" style="margin-bottom:var(--space-3);">
				<input id="admin-staff-search" type="search" class="rao-input" aria-label="<?php echo esc_attr( $is_en ? 'Search staff' : 'بحث في المنسوبين' ); ?>" placeholder="<?php echo esc_attr( $is_en ? 'Search name, username, or email...' : 'ابحث بالاسم أو اسم المستخدم أو البريد...' ); ?>">
				<select id="admin-staff-role-filter" class="rao-select" aria-label="<?php echo esc_attr( $is_en ? 'Filter by role' : 'تصفية حسب الوظيفة' ); ?>">
					<option value=""><?php echo esc_html( $is_en ? 'All Staff Roles' : 'كل الوظائف الإدارية والتعليمية' ); ?></option>
					<option value="school_teacher"><?php echo esc_html( $is_en ? 'Teachers' : 'المعلمون' ); ?></option>
					<option value="school_scheduler"><?php echo esc_html( $is_en ? 'Schedulers' : 'مشرفو الجداول' ); ?></option>
					<option value="school_student_affairs"><?php echo esc_html( $is_en ? 'Student Affairs' : 'شؤون الطلاب' ); ?></option>
					<option value="school_bus_driver"><?php echo esc_html( $is_en ? 'Bus Supervisors' : 'مشرفو الحافلات' ); ?></option>
					<option value="school_admin"><?php echo esc_html( $is_en ? 'Admins' : 'الإدارة العليا' ); ?></option>
				</select>
			</div>
			<div id="admin-staff-table"></div>
			<div id="admin-staff-pagination"></div>
		</div>
	</div>

	<div id="users-panel-parents" class="rao-panel" role="tabpanel" aria-labelledby="users-tab-parents" hidden>
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Parents Accounts' : 'حسابات أولياء الأمور' ); ?></h2>
			<button type="button" class="rao-btn rao-btn-primary rao-btn-sm btn-open-user-modal-trigger"><?php echo esc_html( $is_en ? '+ Create Account' : '+ إنشاء حساب جديد' ); ?></button>
		</div>
		<div class="rao-panel-body">
			<div class="rao-filter-bar" style="margin-bottom:var(--space-3);">
				<input id="admin-parent-search" type="search" class="rao-input" aria-label="<?php echo esc_attr( $is_en ? 'Search parents' : 'بحث في أولياء الأمور' ); ?>" placeholder="<?php echo esc_attr( $is_en ? 'Search parent name, username, or email...' : 'ابحث باسم ولي الأمر أو اسم المستخدم أو البريد...' ); ?>">
			</div>
			<div id="admin-parents-table"></div>
			<div id="admin-parents-pagination"></div>
		</div>
	</div>

	<div id="users-panel-links" class="rao-panel" role="tabpanel" aria-labelledby="users-tab-links" hidden>
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Parent — Student Links' : 'ربط أولياء الأمور بالأبناء' ); ?></h2>
			<button type="button" id="btn-open-link-modal" class="rao-btn rao-btn-gold rao-btn-sm"><?php echo esc_html( $is_en ? '+ Link Child' : '+ ربط طالب بولي أمر' ); ?></button>
		</div>
		<div class="rao-panel-body">
			<div class="rao-filter-bar" style="margin-bottom:var(--space-3);">
				<input id="admin-link-search" type="search" class="rao-input" aria-label="<?php echo esc_attr( $is_en ? 'Search parent or student' : 'بحث بولي الأمر أو الطالب' ); ?>" placeholder="<?php echo esc_attr( $is_en ? 'Search parent name, student name, or code...' : 'ابحث باسم ولي الأمر أو الطالب أو الكود...' ); ?>">
				<select id="admin-link-track" class="rao-select" aria-label="<?php echo esc_attr( $is_en ? 'Filter by track' : 'تصفية حسب المسار' ); ?>">
					<option value=""><?php echo esc_html( $is_en ? 'All Tracks' : 'كل المسارات' ); ?></option>
					<option value="national"><?php echo esc_html( $is_en ? 'National (AR)' : 'المسار الأهلي (عربي)' ); ?></option>
					<option value="international"><?php echo esc_html( $is_en ? 'International (EN)' : 'المسار الدولي (EN)' ); ?></option>
				</select>
			</div>
			<div id="admin-links-table"></div>
			<div id="admin-links-pagination"></div>
		</div>
	</div>
</section>

<section id="tab-timetable" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Master Timetable Management' : 'إدارة جداول الحصص الأسبوعية' ); ?></h2>
			<div style="display:flex;gap:0.75rem;align-items:center;flex-wrap:wrap;">
				<div class="rao-tt-mode-switch" role="tablist" aria-label="<?php echo esc_attr( $is_en ? 'Timetable View Mode' : 'وضع عرض الجدول' ); ?>">
					<button type="button" id="admin-tt-mode-class" class="rao-subtab is-active" role="tab" aria-selected="true" data-tt-mode="class"><?php echo esc_html( $is_en ? 'By Class' : 'جدول فصل' ); ?></button>
					<button type="button" id="admin-tt-mode-teacher" class="rao-subtab" role="tab" aria-selected="false" data-tt-mode="teacher"><?php echo esc_html( $is_en ? 'By Teacher' : 'جدول معلم' ); ?></button>
				</div>
				<select id="admin-tt-track-filter" class="rao-select" style="width:auto;min-width:165px;" aria-label="<?php echo esc_attr( $is_en ? 'Filter classes by track' : 'تصفية الفصول حسب المسار' ); ?>">
					<option value=""><?php echo esc_html( $is_en ? 'All Tracks' : 'كل المسارات' ); ?></option>
					<option value="national"><?php echo esc_html( $is_en ? 'National (AR)' : 'الأهلي (عربي)' ); ?></option>
					<option value="international"><?php echo esc_html( $is_en ? 'International (EN)' : 'الدولي (EN)' ); ?></option>
				</select>
				<select id="admin-tt-class-filter" class="rao-select" style="width:auto;min-width:220px;" aria-label="<?php echo esc_attr( $is_en ? 'Select Class' : 'اختر الفصل' ); ?>"></select>
				<select id="admin-tt-teacher-filter" class="rao-select" style="width:auto;min-width:220px;" aria-label="<?php echo esc_attr( $is_en ? 'Select Teacher' : 'اختر المعلم' ); ?>" hidden></select>
				<button type="button" id="btn-open-slot-modal" class="rao-btn rao-btn-primary rao-btn-sm"><?php echo esc_html( $is_en ? '+ Add Period' : '+ إضافة حصة' ); ?></button>
			</div>
		</div>
		<div id="admin-timetable-wrap" class="rao-panel-body"></div>
	</div>
</section>

<section id="tab-buses" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'School Bus Fleet & Live Status' : 'أسطول الحافلات وحالة الرحلات' ); ?></h2>
			<button type="button" id="btn-open-bus-modal" class="rao-btn rao-btn-primary rao-btn-sm"><?php echo esc_html( $is_en ? '+ Add Bus' : '+ إضافة حافلة' ); ?></button>
		</div>
		<div class="rao-panel-body">
			<div id="admin-buses-table"></div>
			<div id="admin-buses-pagination"></div>
		</div>
	</div>
</section>

<section id="tab-news" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'School News & Articles Publisher' : 'إدارة ونشر الأخبار والمقالات المدرسية' ); ?></h2>
			<button type="button" id="btn-open-news-modal" class="rao-btn rao-btn-primary rao-btn-sm"><?php echo esc_html( $is_en ? '+ Publish Article' : '+ إضافة خبر / مقال جديد' ); ?></button>
		</div>
		<div class="rao-panel-body">
			<div class="rao-filter-bar" style="margin-bottom:var(--space-3);">
				<input id="admin-news-search" type="search" class="rao-input" placeholder="<?php echo esc_attr( $is_en ? 'Search articles by title or category...' : 'ابحث بالعنوان أو التصنيف أو المحتوى...' ); ?>">
				<select id="admin-news-track" class="rao-select">
					<option value=""><?php echo esc_html( $is_en ? 'All Tracks' : 'كل المسارات' ); ?></option>
					<option value="national"><?php echo esc_html( $is_en ? 'National (AR)' : 'المسار الأهلي (عربي)' ); ?></option>
					<option value="international"><?php echo esc_html( $is_en ? 'International (EN)' : 'المسار الدولي (EN)' ); ?></option>
				</select>
				<select id="admin-news-status" class="rao-select">
					<option value=""><?php echo esc_html( $is_en ? 'All Statuses' : 'كل الحالات' ); ?></option>
					<option value="publish"><?php echo esc_html( $is_en ? 'Published' : 'منشور' ); ?></option>
					<option value="draft"><?php echo esc_html( $is_en ? 'Draft' : 'مسودة' ); ?></option>
				</select>
			</div>
			<div id="admin-news-table"></div>
			<div id="admin-news-pagination"></div>
		</div>
	</div>
</section>

<?php
require get_template_directory() . '/templates/partials/portal-shell-end.php';
