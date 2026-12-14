<?php
/**
 * National Page: القبول والتسجيل (`/national/admissions/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

set_query_var( Rowad_Router::QUERY_VAR, 'national-admissions' );
$data = rowad_get_national_content();
get_header();
?>
<main>
	<section class="rao-page-banner">
		<div class="rao-container">
			<div class="rao-breadcrumb">
				<a href="<?php echo esc_url( Rowad_Router::get_url( 'national' ) ); ?>">الرئيسية</a>
				<span>/</span>
				<span>القبول والتسجيل</span>
			</div>
			<h1>القبول والتسجيل الإلكتروني</h1>
			<p><?php echo esc_html( $data['admissions']['intro'] ); ?></p>
		</div>
	</section>

	<section class="rao-section">
		<div class="rao-container">
			<div class="rao-two-col" style="margin-bottom:2.5rem;">
				<div class="rao-panel">
					<div class="rao-panel-header"><h2 class="rao-panel-title">شروط وإجراءات القبول والتسجيل</h2></div>
					<div class="rao-panel-body">
						<ol class="rao-policy-list">
							<?php foreach ( $data['admissions']['steps'] as $st ) : ?>
								<li><?php echo esc_html( $st ); ?></li>
							<?php endforeach; ?>
						</ol>
					</div>
				</div>

				<div class="rao-panel">
					<div class="rao-panel-header"><h2 class="rao-panel-title">المستندات المطلوبة عند الحضور</h2></div>
					<div class="rao-panel-body">
						<ol class="rao-policy-list" style="margin-bottom:1.25rem;">
							<?php foreach ( $data['admissions']['documents'] as $doc ) : ?>
								<li><?php echo esc_html( $doc ); ?></li>
							<?php endforeach; ?>
						</ol>
						<a class="rao-btn rao-btn-gold" href="<?php echo esc_url( $data['admissions']['whatsapp'] ); ?>" target="_blank" rel="noopener">
							تواصل واتساب مع القبول والتسجيل
						</a>
					</div>
				</div>
			</div>

			<div class="rao-panel">
				<div class="rao-panel-header">
					<h2 class="rao-panel-title">استمارة البيانات لتسجيل الطلاب — Rowad Al Omara National Schools</h2>
				</div>
				<div class="rao-panel-body">
					<form data-rowad-form="admission" style="display:grid;gap:1.1rem;">
						<div class="rao-form-grid">
							<div class="rao-field">
								<label class="rao-label">الاسم (ولي الأمر) *</label>
								<input class="rao-input" type="text" name="applicant_name" required>
							</div>
							<div class="rao-field">
								<label class="rao-label">الجنسية *</label>
								<input class="rao-input" type="text" name="nationality" value="السعودية" required>
							</div>
							<div class="rao-field">
								<label class="rao-label">البريد الإلكتروني *</label>
								<input class="rao-input" type="email" name="email" required>
							</div>
							<div class="rao-field">
								<label class="rao-label">رقم الجوال *</label>
								<input class="rao-input" type="tel" name="phone" required placeholder="05xxxxxxxx">
							</div>
							<div class="rao-field">
								<label class="rao-label">كيف عرفت عنا</label>
								<select class="rao-select" name="source">
									<option value="صديق مقرب">صديق مقرب</option>
									<option value="إعلان في مجموعة">إعلان في مجموعة</option>
									<option value="إعلان إلكتروني">إعلان إلكتروني</option>
									<option value="البحث في جوجل">البحث في جوجل</option>
									<option value="أخرى">أخرى</option>
								</select>
							</div>
							<div class="rao-field">
								<label class="rao-label">اسم الطالب / الطالبة *</label>
								<input class="rao-input" type="text" name="student_name" required>
							</div>
							<div class="rao-field">
								<label class="rao-label">القسم *</label>
								<select class="rao-select" name="section" required>
									<option value="بنين">بنين (Boys)</option>
									<option value="بنات">بنات (Girls)</option>
								</select>
							</div>
							<div class="rao-field">
								<label class="rao-label">المرحلة الدراسية *</label>
								<select class="rao-select" name="stage" required>
									<?php foreach ( $data['admissions']['stages'] as $st ) : ?>
										<option value="<?php echo esc_attr( $st ); ?>"><?php echo esc_html( $st ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>
						<div>
							<button type="submit" class="rao-btn rao-btn-primary rao-btn-lg">إرسال التفاصيل واستخراج رقم التسجيل</button>
						</div>
					</form>
					<div data-form-result style="display:none;margin-top:1.25rem;"></div>
				</div>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
