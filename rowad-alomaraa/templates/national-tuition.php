<?php
/**
 * National Page: الرسوم الدراسية والسياسة المالية (`/national/tuition/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

set_query_var( Rowad_Router::QUERY_VAR, 'national-tuition' );
$data = rowad_get_national_content();
get_header();
?>
<main>
	<section class="rao-page-banner">
		<div class="rao-container">
			<div class="rao-breadcrumb">
				<a href="<?php echo esc_url( Rowad_Router::get_url( 'national' ) ); ?>">الرئيسية</a>
				<span>/</span>
				<span>الرسوم الدراسية</span>
			</div>
			<h1>الرسوم الدراسية والسياسة المالية</h1>
			<p>بيان رسوم المراحل الدراسية والنقل المدرسي وضوابط السداد المعتمدة.</p>
		</div>
	</section>

	<section class="rao-section">
		<div class="rao-container" style="display:grid;gap:2.5rem;">
			<div class="rao-panel">
				<div class="rao-panel-header"><h2 class="rao-panel-title">السياسة المالية المعتمدة</h2></div>
				<div class="rao-panel-body">
					<ol class="rao-policy-list">
						<?php foreach ( $data['fees']['policies'] as $pol ) : ?>
							<li><?php echo esc_html( $pol ); ?></li>
						<?php endforeach; ?>
					</ol>
				</div>
			</div>

			<div class="rao-two-col">
				<div>
					<h2 class="rao-section-title" style="font-size:1.5rem;margin-bottom:1rem;">رسوم المراحل الدراسية</h2>
					<div class="rao-table-wrap">
						<table class="rao-table">
							<thead><tr><th>القسم</th><th>المرحلة</th><th>الرسم الدراسي السنوي</th></tr></thead>
							<tbody>
								<?php foreach ( $data['fees']['tuition'] as $row ) : ?>
									<tr>
										<td><?php echo esc_html( $row['section'] ); ?></td>
										<td><strong><?php echo esc_html( $row['stage'] ); ?></strong></td>
										<td><strong><?php echo esc_html( $row['fee'] ); ?></strong></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>

				<div>
					<h2 class="rao-section-title" style="font-size:1.5rem;margin-bottom:1rem;">رسوم المواصلات والنقل المدرسي</h2>
					<div class="rao-table-wrap">
						<table class="rao-table">
							<thead><tr><th>الفترة</th><th>مسار واحد</th><th>مسارين (ذهاب وعودة)</th></tr></thead>
							<tbody>
								<?php foreach ( $data['fees']['transport'] as $tr ) : ?>
									<tr>
										<td><strong><?php echo esc_html( $tr['period'] ); ?></strong></td>
										<td><?php echo esc_html( $tr['one_way'] ); ?></td>
										<td><strong><?php echo esc_html( $tr['two_way'] ); ?></strong></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
