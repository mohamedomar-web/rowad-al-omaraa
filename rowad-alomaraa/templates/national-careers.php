<?php
/**
 * National Page: التقديم للوظائف (`/national/careers/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

set_query_var( Rowad_Router::QUERY_VAR, 'national-careers' );
$data = rowad_get_national_content();
get_header();
?>
<main>
	<section class="rao-page-banner">
		<div class="rao-container">
			<div class="rao-breadcrumb">
				<a href="<?php echo esc_url( Rowad_Router::get_url( 'national' ) ); ?>">الرئيسية</a>
				<span>/</span>
				<span>التوظيف</span>
			</div>
			<h1>التقديم للوظائف — البيانات الشخصية والمهنية</h1>
			<p>انضم إلى الكادر التعليمي والإداري بمدارس رواد الأمراء بالرياض.</p>
		</div>
	</section>

	<section class="rao-section">
		<div class="rao-container" style="max-width:960px;">
			<div class="rao-panel">
				<div class="rao-panel-header"><h2 class="rao-panel-title">نموذج التقديم الوظيفي</h2></div>
				<div class="rao-panel-body">
					<form data-rowad-form="employment" style="display:grid;gap:1.1rem;">
						<div class="rao-form-grid">
							<div class="rao-field"><label class="rao-label">الاسم رباعي (باللغة العربية) *</label><input class="rao-input" type="text" name="applicant_name" required></div>
							<div class="rao-field"><label class="rao-label">الاسم رباعي (باللغة الإنجليزية) *</label><input class="rao-input" type="text" name="name_en" required></div>
							<div class="rao-field"><label class="rao-label">الديانة *</label><select class="rao-select" name="religion" required><option value="مسلم">مسلم</option><option value="غير مسلم">غير مسلم</option></select></div>
							<div class="rao-field"><label class="rao-label">الجنس *</label><select class="rao-select" name="gender" required><option value="ذكر">ذكر</option><option value="أنثى">أنثى</option></select></div>
							<div class="rao-field"><label class="rao-label">الجنسية *</label><input class="rao-input" type="text" name="nationality" value="السعودية" required></div>
							<div class="rao-field"><label class="rao-label">مقيم في *</label><input class="rao-input" type="text" name="country" value="السعودية" required></div>
							<div class="rao-field"><label class="rao-label">المدينة *</label><input class="rao-input" type="text" name="city" value="الرياض" required></div>
							<div class="rao-field"><label class="rao-label">العنوان *</label><input class="rao-input" type="text" name="address" required></div>
							<div class="rao-field"><label class="rao-label">تاريخ الميلاد *</label><input class="rao-input" type="date" name="dob" required></div>
							<div class="rao-field"><label class="rao-label">الحالة الاجتماعية *</label><select class="rao-select" name="marital" required><option value="أعزب">أعزب</option><option value="متزوج">متزوج</option><option value="أرمل">أرمل</option><option value="مطلق">مطلق</option></select></div>
							<div class="rao-field"><label class="rao-label">عرفت المدارس عن طريق *</label><select class="rao-select" name="source" required><option value="صديق - قريب">صديق - قريب</option><option value="إعلان عبر الإنترنت">إعلان عبر الإنترنت</option><option value="البحث في جوجل">البحث في جوجل</option><option value="أخرى">أخرى</option></select></div>
							<div class="rao-field">
								<label class="rao-label">الوظيفة المتقدم لها *</label>
								<select class="rao-select" name="job_title" required>
									<?php foreach ( $data['careers_jobs'] as $job ) : ?>
										<option value="<?php echo esc_attr( $job ); ?>"><?php echo esc_html( $job ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="rao-field"><label class="rao-label">المؤهل العلمي *</label><input class="rao-input" type="text" name="qualification" required></div>
							<div class="rao-field"><label class="rao-label">التخصص الرئيسي *</label><input class="rao-input" type="text" name="major" required></div>
							<div class="rao-field"><label class="rao-label">سنوات الخبرة *</label><input class="rao-input" type="number" name="experience_years" min="0" max="40" value="2" required></div>
							<div class="rao-field"><label class="rao-label">رقم الجوال *</label><input class="rao-input" type="tel" name="phone" required></div>
							<div class="rao-field"><label class="rao-label">البريد الإلكتروني *</label><input class="rao-input" type="email" name="email" required></div>
							<div class="rao-field"><label class="rao-label">رابط السيرة الذاتية (اختياري)</label><input class="rao-input" type="url" name="cv_url" placeholder="https://..."></div>
						</div>
						<label style="display:inline-flex;align-items:center;gap:0.5rem;font-size:0.9rem;">
							<input type="checkbox" name="worked_before" value="yes">
							سبق لي العمل لديكم بمدارس رواد الأمراء
						</label>
						<div>
							<button type="submit" class="rao-btn rao-btn-primary rao-btn-lg">إرسال الطلب</button>
						</div>
					</form>
					<div data-form-result style="display:none;margin-top:1.25rem;"></div>
				</div>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
