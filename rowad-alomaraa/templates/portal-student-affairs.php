<?php
/**
 * Student Affairs & Tuition Finance Portal (`/portal/student-affairs/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$track             = Rowad_I18n::get_track();
$is_en             = ( 'en' === Rowad_I18n::get_lang() );
$portal_title      = Rowad_I18n::t( 'student_affairs_portal', $track );
$portal_role_label = $is_en ? 'Student Affairs & Finance' : 'إدارة شؤون الطلاب والرسوم';

$portal_tabs = array(
	array(
		'id'    => 'overview',
		'label' => Rowad_I18n::t( 'dashboard', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>',
	),
	array(
		'id'    => 'directory',
		'label' => Rowad_I18n::t( 'student_directory', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
	),
	array(
		'id'    => 'fees',
		'label' => Rowad_I18n::t( 'tuition_finance', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>',
	),
	array(
		'id'    => 'tariffs',
		'label' => Rowad_I18n::t( 'fee_tariffs', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/></svg>',
	),
	array(
		'id'    => 'admissions',
		'label' => Rowad_I18n::t( 'admissions_queue', $track ),
		'icon'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
	),
);

require get_template_directory() . '/templates/partials/portal-shell-start.php';
?>

<section id="tab-overview" class="rao-tab-pane is-active">
	<div id="sa-kpis" class="rao-kpi-grid"></div>

	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Quick Student Affairs Actions' : 'إجراءات سريعة لشؤون الطلاب' ); ?></h2>
		</div>
		<div class="rao-panel-body" style="display:flex;gap:0.75rem;flex-wrap:wrap;">
			<button type="button" id="btn-sa-new-student" class="rao-btn rao-btn-primary"><?php echo esc_html( $is_en ? '+ Enroll New Student' : '+ تسجيل طالب جديد' ); ?></button>
			<button type="button" id="btn-sa-new-invoice" class="rao-btn rao-btn-gold"><?php echo esc_html( $is_en ? '+ Issue Fee Invoice' : '+ إصدار فاتورة رسوم' ); ?></button>
			<button type="button" id="btn-sa-jump-search" class="rao-btn rao-btn-secondary"><?php echo esc_html( $is_en ? 'Search Any Student' : 'بحث شامل عن طالب' ); ?></button>
			<button type="button" id="btn-sa-lifecycle" class="rao-btn rao-btn-ghost"><?php echo esc_html( $is_en ? 'Promote / Graduate Class' : 'ترحيل / تخريج فصل' ); ?></button>
		</div>
	</div>

	<div class="rao-two-col">
		<div class="rao-panel">
			<div class="rao-panel-header">
				<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Students with Remaining Balances' : 'طلاب عليهم متبقي رسوم' ); ?></h2>
			</div>
			<div id="sa-debtors-wrap" class="rao-panel-body"></div>
		</div>

		<div class="rao-panel">
			<div class="rao-panel-header">
				<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Recent Payment Receipts' : 'أحدث سندات القبض والمدفوعات' ); ?></h2>
			</div>
			<div id="sa-recent-payments-wrap" class="rao-panel-body"></div>
		</div>
	</div>
</section>

<section id="tab-directory" class="rao-tab-pane">
	<div id="sa-directory-list-wrap" class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'School Student Directory & Search' : 'دليل وملفات طلاب المدرسة' ); ?></h2>
			<div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
				<button type="button" id="btn-sa-lifecycle-dir" class="rao-btn rao-btn-secondary rao-btn-sm"><?php echo esc_html( $is_en ? 'Promote / Graduate' : 'ترحيل / تخريج' ); ?></button>
				<button type="button" id="btn-sa-export-students" class="rao-btn rao-btn-ghost rao-btn-sm"><?php echo esc_html( $is_en ? 'Export Excel (CSV)' : 'تصدير Excel' ); ?></button>
				<button type="button" id="btn-sa-add-student-dir" class="rao-btn rao-btn-primary rao-btn-sm"><?php echo esc_html( $is_en ? '+ Enroll Student' : '+ تسجيل طالب جديد' ); ?></button>
			</div>
		</div>
		<div class="rao-panel-body">
			<div class="rao-filter-bar">
				<input id="sa-search-input" type="search" class="rao-input" placeholder="<?php echo esc_attr( $is_en ? 'Search by name, code, national ID, phone, parent...' : 'ابحث بالاسم أو الرقم الأكاديمي أو الهوية أو الجوال أو ولي الأمر...' ); ?>">
				<button type="button" id="btn-sa-search-now" class="rao-btn rao-btn-secondary rao-btn-sm"><?php echo esc_html( $is_en ? 'Search' : 'بحث' ); ?></button>
				<select id="sa-filter-track" class="rao-select">
					<option value=""><?php echo esc_html( $is_en ? 'All Tracks' : 'كل المسارات' ); ?></option>
					<option value="national"><?php echo esc_html( $is_en ? 'National' : 'المسار الأهلي' ); ?></option>
					<option value="international"><?php echo esc_html( $is_en ? 'International' : 'المسار الدولي' ); ?></option>
				</select>
				<select id="sa-filter-class" class="rao-select">
					<option value="0"><?php echo esc_html( $is_en ? 'All Classes' : 'كل الفصول' ); ?></option>
				</select>
				<select id="sa-filter-status" class="rao-select">
					<option value=""><?php echo esc_html( $is_en ? 'All Enrollment States' : 'كل حالات القيد' ); ?></option>
					<option value="active"><?php echo esc_html( $is_en ? 'Active' : 'منتظم / نشط' ); ?></option>
					<option value="suspended"><?php echo esc_html( $is_en ? 'Suspended' : 'موقوف مؤقتاً' ); ?></option>
					<option value="transferred"><?php echo esc_html( $is_en ? 'Transferred' : 'منقول' ); ?></option>
					<option value="withdrawn"><?php echo esc_html( $is_en ? 'Withdrawn' : 'منسحب' ); ?></option>
					<option value="graduated"><?php echo esc_html( $is_en ? 'Graduated' : 'متخرج' ); ?></option>
				</select>
				<select id="sa-filter-fee" class="rao-select">
					<option value=""><?php echo esc_html( $is_en ? 'All Fee Statuses' : 'كل حالات الرسوم' ); ?></option>
					<option value="unpaid"><?php echo esc_html( $is_en ? 'Unpaid' : 'غير مدفوعة' ); ?></option>
					<option value="partial"><?php echo esc_html( $is_en ? 'Partially Paid' : 'مدفوعة جزئياً' ); ?></option>
					<option value="overdue"><?php echo esc_html( $is_en ? 'Overdue' : 'متأخرة السداد' ); ?></option>
					<option value="paid"><?php echo esc_html( $is_en ? 'Fully Paid' : 'مسددة بالكامل' ); ?></option>
					<option value="unbilled"><?php echo esc_html( $is_en ? 'Unbilled' : 'بدون فواتير' ); ?></option>
				</select>
			</div>
			<div id="sa-search-hint" style="font-size:var(--text-xs);color:var(--ink-muted);margin-bottom:0.5rem;min-height:1.1em;"></div>
			<div id="sa-students-table-wrap"></div>
		</div>
	</div>

	<div id="sa-dossier-view" style="display:none;"></div>
</section>

<section id="tab-fees" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Tuition Invoices & Ledger' : 'إدارة الفواتير والرسوم الدراسية' ); ?></h2>
			<div style="display:flex;gap:0.65rem;flex-wrap:wrap;">
				<button type="button" id="btn-sa-export-invoices" class="rao-btn rao-btn-ghost rao-btn-sm"><?php echo esc_html( $is_en ? 'Export Excel (CSV)' : 'تصدير Excel' ); ?></button>
				<button type="button" id="btn-sa-auto-bill-class" class="rao-btn rao-btn-secondary rao-btn-sm"><?php echo esc_html( $is_en ? '⚡ Auto-Bill Class' : '⚡ فوترة تلقائية لفصل' ); ?></button>
				<button type="button" id="btn-sa-batch-invoice" class="rao-btn rao-btn-gold rao-btn-sm"><?php echo esc_html( $is_en ? '+ Batch Bill Class' : '+ إصدار رسوم لفصل كامل (جماعي)' ); ?></button>
				<button type="button" id="btn-sa-single-invoice" class="rao-btn rao-btn-primary rao-btn-sm"><?php echo esc_html( $is_en ? '+ Single Student Invoice' : '+ إصدار فاتورة لطالب' ); ?></button>
			</div>
		</div>
		<div class="rao-panel-body">
			<div class="rao-filter-bar">
				<input id="sa-inv-search" type="search" class="rao-input" placeholder="<?php echo esc_attr( $is_en ? 'Search invoice #, title, student...' : 'ابحث برقم الفاتورة أو اسم الطالب أو الكود...' ); ?>">
				<button type="button" id="btn-sa-inv-search-now" class="rao-btn rao-btn-secondary rao-btn-sm"><?php echo esc_html( $is_en ? 'Search' : 'بحث' ); ?></button>
				<select id="sa-inv-status" class="rao-select">
					<option value=""><?php echo esc_html( $is_en ? 'All Statuses' : 'كل الحالات' ); ?></option>
					<option value="unpaid"><?php echo esc_html( $is_en ? 'Unpaid' : 'غير مدفوعة' ); ?></option>
					<option value="partial"><?php echo esc_html( $is_en ? 'Partial' : 'مدفوعة جزئياً' ); ?></option>
					<option value="overdue"><?php echo esc_html( $is_en ? 'Overdue' : 'متأخرة' ); ?></option>
					<option value="paid"><?php echo esc_html( $is_en ? 'Paid' : 'مسددة' ); ?></option>
					<option value="void"><?php echo esc_html( $is_en ? 'Void' : 'ملغاة' ); ?></option>
				</select>
				<select id="sa-inv-category" class="rao-select">
					<option value=""><?php echo esc_html( $is_en ? 'All Categories' : 'كل البنود' ); ?></option>
					<option value="tuition"><?php echo esc_html( $is_en ? 'Tuition' : 'رسوم دراسية' ); ?></option>
					<option value="bus"><?php echo esc_html( $is_en ? 'School Bus' : 'نقل مدرسي' ); ?></option>
					<option value="books"><?php echo esc_html( $is_en ? 'Books' : 'كتب دراسية' ); ?></option>
					<option value="uniform"><?php echo esc_html( $is_en ? 'Uniform' : 'زي مدرسي' ); ?></option>
					<option value="activity"><?php echo esc_html( $is_en ? 'Activities' : 'أنشطة ورحلات' ); ?></option>
					<option value="other"><?php echo esc_html( $is_en ? 'Other' : 'أخرى' ); ?></option>
				</select>
				<select id="sa-inv-class" class="rao-select">
					<option value="0"><?php echo esc_html( $is_en ? 'All Classes' : 'كل الفصول' ); ?></option>
				</select>
			</div>
			<div id="sa-inv-search-hint" style="font-size:var(--text-xs);color:var(--ink-muted);margin-bottom:0.5rem;min-height:1.1em;"></div>
			<div id="sa-invoices-table-wrap"></div>
		</div>
	</div>
</section>

<section id="tab-tariffs" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<div>
				<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Automatic School Fee Tariffs & Bus Plans' : 'لائحة الرسوم المدرسية واشتراكات الحافلات التلقائية' ); ?></h2>
				<small style="color:var(--ink-muted);"><?php echo esc_html( $is_en ? 'Used automatically when enrolling students or syncing class fees based on stage, track, bus plan, and siblings.' : 'تُطبّق هذه الأسعار تلقائياً عند تسجيل الطالب أو مزامنة رسومه حسب المرحلة الدراسية، المسار، خطة الباص، وخصم الأخوة.' ); ?></small>
			</div>
			<button type="button" id="btn-sa-tariffs-batch-bill" class="rao-btn rao-btn-primary rao-btn-sm"><?php echo esc_html( $is_en ? '⚡ Auto-Bill Class Now' : '⚡ احتساب وإصدار رسوم فصل' ); ?></button>
		</div>
		<div id="sa-tariffs-wrap" class="rao-panel-body"></div>
	</div>
</section>

<section id="tab-admissions" class="rao-tab-pane">
	<div class="rao-panel">
		<div class="rao-panel-header">
			<h2 class="rao-panel-title"><?php echo esc_html( $is_en ? 'Online Admissions Applications' : 'طلبات القبول والتسجيل الواردة' ); ?></h2>
		</div>
		<div id="sa-admissions-wrap" class="rao-panel-body"></div>
	</div>
</section>

<?php
require get_template_directory() . '/templates/partials/portal-shell-end.php';
