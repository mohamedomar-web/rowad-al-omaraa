<?php
/**
 * Unified Dual-Track Portal Login (`/login/`).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( is_user_logged_in() ) {
	wp_safe_redirect( Rowad_Roles::get_user_portal_url() );
	exit;
}

$track    = Rowad_I18n::get_track();
$meta     = Rowad_I18n::get_track_meta( $track );
$is_en    = ( 'international' === $track );
$uri      = get_template_directory_uri();
$login_slides = $is_en
	? array( 'intl-early-years.jpeg', 'intl-classroom.jpeg', 'classroom-smart.jpg' )
	: array( 'classroom-smart.jpg', 'kg-activity.jpg', 'football-pitch.jpeg' );
$login_highlights = $is_en
	? array( 'Online Exams', 'Live Bus GPS', 'Grades & Tuition' )
	: array( 'الامتحانات الإلكترونية', 'تتبع الحافلة المباشر', 'الدرجات والرسوم' );
$auth_param  = isset( $_GET['auth'] ) ? sanitize_key( wp_unslash( $_GET['auth'] ) ) : '';
$auth_err    = ( 'failed' === $auth_param );
$auth_locked = ( 'locked' === $auth_param );
$logged_out  = isset( $_GET['logged_out'] ) && '1' === sanitize_key( wp_unslash( $_GET['logged_out'] ) );
$mode        = isset( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : 'login';
$mode        = in_array( $mode, array( 'login', 'forgot', 'reset' ), true ) ? $mode : 'login';
$forgot_sent = isset( $_GET['sent'] ) && '1' === sanitize_key( wp_unslash( $_GET['sent'] ) );
$reset_done  = isset( $_GET['reset'] ) && 'done' === sanitize_key( wp_unslash( $_GET['reset'] ) );
$err_param   = isset( $_GET['err'] ) ? sanitize_key( wp_unslash( $_GET['err'] ) ) : '';
$rp_key      = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
$rp_login    = isset( $_GET['login'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['login'] ) ) ) : '';
$rp_valid    = ( 'reset' === $mode && '' !== $rp_key && '' !== $rp_login && ! is_wp_error( check_password_reset_key( $rp_key, $rp_login ) ) );

get_header();
?>

<main class="rao-login-wrap">
	<aside class="rao-login-aside">
		<div class="rao-login-aside-photo" aria-hidden="true">
			<?php foreach ( $login_slides as $idx => $slide_file ) : ?>
				<img
					class="rao-login-slide rao-login-slide-<?php echo (int) ( $idx + 1 ); ?>"
					src="<?php echo esc_url( $uri . '/assets/media/' . $slide_file ); ?>"
					alt=""
					loading="<?php echo 0 === $idx ? 'eager' : 'lazy'; ?>"
				>
			<?php endforeach; ?>
		</div>

		<div class="rao-login-brand-bar">
			<a href="<?php echo esc_url( $meta['home_url'] ); ?>" class="rao-login-brand-pill">
				<img src="<?php echo esc_url( $meta['logo'] ); ?>" alt="<?php echo esc_attr( $meta['name'] ); ?>" style="width:44px;height:40px;object-fit:contain;background:#FFFFFF;padding:4px;border-radius:6px;">
				<span><?php echo esc_html( $meta['name'] ); ?></span>
			</a>
		</div>

		<div class="rao-login-aside-content">
			<h1><?php echo esc_html( $is_en ? 'Unified School Portals' : 'البوابة الموحدة لمنسوبي المدرسة' ); ?></h1>
			<p>
				<?php
				echo esc_html(
					$is_en
						? 'Sign in with your school account to automatically open your Admin, Student Affairs, Scheduler, Teacher, Student, Parent, or Bus Supervisor workspace.'
						: 'سجّل الدخول بحسابك المدرسي ليتم توجيهك تلقائياً إلى بوابة الإدارة، شؤون الطلاب، مشرف الجداول، المعلم، الطالب، ولي الأمر، أو مشرف الحافلة.'
				);
				?>
			</p>
			<div class="rao-login-highlights">
				<?php foreach ( $login_highlights as $hl ) : ?>
					<span class="rao-login-chip"><?php echo esc_html( $hl ); ?></span>
				<?php endforeach; ?>
			</div>
		</div>
	</aside>

	<section class="rao-login-card-area">
		<div class="rao-login-card">
			<?php if ( 'forgot' === $mode ) : ?>
				<h2 style="font-size:1.5rem;margin-bottom:0.4rem;">
					<?php echo esc_html( $is_en ? 'Reset Your Password' : 'استعادة كلمة المرور' ); ?>
				</h2>
				<p style="font-size:0.875rem;color:var(--ink-muted);margin-bottom:1.5rem;">
					<?php echo esc_html( $is_en ? 'Enter your username or recovery email to receive a reset link.' : 'أدخل اسم المستخدم أو البريد الإلكتروني المسجل لاستلام رابط تعيين كلمة مرور جديدة.' ); ?>
				</p>

				<?php if ( 'rate_limit' === $err_param ) : ?>
					<div class="rao-badge rao-badge-danger" style="width:100%;padding:0.75rem 1rem;margin-bottom:1rem;">
						<?php echo esc_html( $is_en ? 'Too many reset requests. Please wait 15 minutes.' : 'تم تجاوز عدد طلبات الاستعادة المسموح بها. يرجى الانتظار ١٥ دقيقة.' ); ?>
					</div>
				<?php elseif ( 'nonce' === $err_param ) : ?>
					<div class="rao-badge rao-badge-danger" style="width:100%;padding:0.75rem 1rem;margin-bottom:1rem;">
						<?php echo esc_html( $is_en ? 'Session expired. Please try again.' : 'انتهت صلاحية الجلسة، يرجى إعادة المحاولة.' ); ?>
					</div>
				<?php elseif ( $forgot_sent ) : ?>
					<div class="rao-badge rao-badge-success" style="width:100%;padding:0.75rem 1rem;margin-bottom:1rem;white-space:normal;line-height:1.6;">
						<?php echo esc_html( $is_en ? 'If an account with a recovery email exists, we sent a password reset link. If your account has no email, please contact Student Affairs or Administration.' : 'إذا كان الحساب مسجلاً ولديه بريد إلكتروني للاستعادة، فقد تم إرسال رابط التعيين. وفي حال عدم توفر بريد إلكتروني يرجى مراجعة الإدارة أو شؤون الطلاب لإعادة التعيين.' ); ?>
					</div>
				<?php endif; ?>

				<form method="post" action="<?php echo esc_url( Rowad_Router::get_url( 'login', array( 'track' => $track ) ) ); ?>" style="display:grid;gap:1rem;">
					<?php wp_nonce_field( 'rowad_forgot_action', 'rowad_forgot_nonce' ); ?>
					<input type="hidden" name="track" value="<?php echo esc_attr( $track ); ?>">
					<div class="rao-field">
						<label class="rao-label" for="rowad-forgot-ident"><?php echo esc_html( $is_en ? 'Username or Recovery Email' : 'اسم المستخدم أو البريد الإلكتروني' ); ?></label>
						<input id="rowad-forgot-ident" class="rao-input" type="text" name="user_ident" required autocomplete="email" placeholder="<?php echo esc_attr( $is_en ? 'name@example.com or student_intl' : 'name@example.com أو student_rowad' ); ?>">
					</div>
					<button class="rao-btn rao-btn-primary rao-btn-lg" type="submit" name="rowad_forgot_submit" value="1" style="width:100%;">
						<?php echo esc_html( $is_en ? 'Send Reset Link' : 'إرسال رابط استعادة كلمة المرور' ); ?>
					</button>
				</form>

				<div style="margin-top:1.25rem;text-align:center;">
					<a href="<?php echo esc_url( Rowad_Router::get_url( 'login', array( 'track' => $track ) ) ); ?>" style="font-size:0.875rem;font-weight:600;color:var(--brand);text-decoration:none;">
						<?php echo esc_html( $is_en ? '← Back to Sign In' : 'العودة إلى تسجيل الدخول ←' ); ?>
					</a>
				</div>
			<?php elseif ( 'reset' === $mode ) : ?>
				<h2 style="font-size:1.5rem;margin-bottom:0.4rem;">
					<?php echo esc_html( $is_en ? 'Choose a New Password' : 'تعيين كلمة مرور جديدة' ); ?>
				</h2>
				<p style="font-size:0.875rem;color:var(--ink-muted);margin-bottom:1.5rem;">
					<?php echo esc_html( $is_en ? 'Enter a new password of at least 8 characters.' : 'أدخل كلمة مرور جديدة من 8 أحرف على الأقل.' ); ?>
				</p>

				<?php if ( 'weak' === $err_param ) : ?>
					<div class="rao-badge rao-badge-danger" style="width:100%;padding:0.75rem 1rem;margin-bottom:1rem;">
						<?php echo esc_html( $is_en ? 'Password must be at least 8 characters.' : 'كلمة المرور يجب أن لا تقل عن 8 أحرف.' ); ?>
					</div>
				<?php elseif ( 'mismatch' === $err_param ) : ?>
					<div class="rao-badge rao-badge-danger" style="width:100%;padding:0.75rem 1rem;margin-bottom:1rem;">
						<?php echo esc_html( $is_en ? 'Passwords do not match.' : 'كلمتا المرور غير متطابقتين.' ); ?>
					</div>
				<?php endif; ?>

				<?php if ( ! $rp_valid || 'invalid_key' === $err_param ) : ?>
					<div class="rao-badge rao-badge-danger" style="width:100%;padding:0.75rem 1rem;margin-bottom:1rem;white-space:normal;line-height:1.6;">
						<?php echo esc_html( $is_en ? 'This password reset link is invalid or has expired. Please request a new one.' : 'رابط إعادة تعيين كلمة المرور غير صالح أو منتهي الصلاحية. يرجى طلب رابط جديد.' ); ?>
					</div>
					<a class="rao-btn rao-btn-primary rao-btn-lg" style="width:100%;" href="<?php echo esc_url( Rowad_Router::get_url( 'login', array( 'mode' => 'forgot', 'track' => $track ) ) ); ?>">
						<?php echo esc_html( $is_en ? 'Request New Reset Link' : 'طلب رابط استعادة جديد' ); ?>
					</a>
				<?php else : ?>
					<form method="post" action="<?php echo esc_url( Rowad_Router::get_url( 'login', array( 'track' => $track ) ) ); ?>" style="display:grid;gap:1rem;">
						<?php wp_nonce_field( 'rowad_reset_action', 'rowad_reset_nonce' ); ?>
						<input type="hidden" name="track" value="<?php echo esc_attr( $track ); ?>">
						<input type="hidden" name="rp_key" value="<?php echo esc_attr( $rp_key ); ?>">
						<input type="hidden" name="rp_login" value="<?php echo esc_attr( $rp_login ); ?>">
						<div class="rao-field">
							<label class="rao-label" for="rowad-new-pass"><?php echo esc_html( $is_en ? 'New Password (min 8 chars)' : 'كلمة المرور الجديدة (8 أحرف على الأقل)' ); ?></label>
							<input id="rowad-new-pass" class="rao-input" type="password" name="new_pass" required minlength="8" autocomplete="new-password">
						</div>
						<div class="rao-field">
							<label class="rao-label" for="rowad-confirm-pass"><?php echo esc_html( $is_en ? 'Confirm New Password' : 'تأكيد كلمة المرور الجديدة' ); ?></label>
							<input id="rowad-confirm-pass" class="rao-input" type="password" name="confirm_pass" required minlength="8" autocomplete="new-password">
						</div>
						<button class="rao-btn rao-btn-primary rao-btn-lg" type="submit" name="rowad_reset_submit" value="1" style="width:100%;">
							<?php echo esc_html( $is_en ? 'Save New Password' : 'حفظ كلمة المرور الجديدة' ); ?>
						</button>
					</form>
				<?php endif; ?>
			<?php else : ?>
				<h2 style="font-size:1.5rem;margin-bottom:0.4rem;">
					<?php echo esc_html( $is_en ? 'Sign In to Your Portal' : 'تسجيل الدخول إلى البوابة' ); ?>
				</h2>
				<p style="font-size:0.875rem;color:var(--ink-muted);margin-bottom:1.5rem;">
					<?php echo esc_html( $is_en ? 'Enter your username and password.' : 'أدخل اسم المستخدم وكلمة المرور الخاصة بحسابك.' ); ?>
				</p>

				<?php if ( $auth_locked ) : ?>
					<div class="rao-badge rao-badge-danger" style="width:100%;padding:0.75rem 1rem;margin-bottom:1rem;">
						<?php echo esc_html( $is_en ? 'Too many failed login attempts. Please wait 15 minutes before trying again.' : 'تم تجاوز عدد محاولات الدخول الخاطئة. يرجى الانتظار ١٥ دقيقة والمحاولة لاحقاً.' ); ?>
					</div>
				<?php elseif ( $auth_err ) : ?>
					<div class="rao-badge rao-badge-danger" style="width:100%;padding:0.75rem 1rem;margin-bottom:1rem;">
						<?php echo esc_html( $is_en ? 'Invalid username or password. Please try again.' : 'اسم المستخدم أو كلمة المرور غير صحيحة. يرجى التحقق والمحاولة مرة أخرى.' ); ?>
					</div>
				<?php elseif ( $reset_done ) : ?>
					<div class="rao-badge rao-badge-success" style="width:100%;padding:0.75rem 1rem;margin-bottom:1rem;">
						<?php echo esc_html( $is_en ? 'Your password has been updated. You can sign in now.' : 'تم تحديث كلمة المرور بنجاح. يمكنك تسجيل الدخول الآن.' ); ?>
					</div>
				<?php elseif ( $logged_out ) : ?>
					<div class="rao-badge rao-badge-success" style="width:100%;padding:0.75rem 1rem;margin-bottom:1rem;">
						<?php echo esc_html( $is_en ? 'You have signed out safely.' : 'تم تسجيل خروجك بنجاح.' ); ?>
					</div>
				<?php endif; ?>

				<form method="post" action="<?php echo esc_url( Rowad_Router::get_url( 'login', array( 'track' => $track ) ) ); ?>" style="display:grid;gap:1rem;">
					<?php wp_nonce_field( 'rowad_login_action', 'rowad_login_nonce' ); ?>
					<div class="rao-field">
						<label class="rao-label" for="rowad-login-user"><?php echo esc_html( $is_en ? 'Username or Email' : 'اسم المستخدم أو البريد الإلكتروني' ); ?></label>
						<input id="rowad-login-user" class="rao-input" type="text" name="log" required autocomplete="username" placeholder="<?php echo esc_attr( $is_en ? 'e.g. student_intl' : 'مثال: student_rowad' ); ?>">
					</div>

					<div class="rao-field">
						<label class="rao-label" for="rowad-login-pass"><?php echo esc_html( $is_en ? 'Password' : 'كلمة المرور' ); ?></label>
						<input id="rowad-login-pass" class="rao-input" type="password" name="pwd" required autocomplete="current-password">
					</div>

					<div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;">
						<label style="display:inline-flex;align-items:center;gap:0.5rem;font-size:0.85rem;color:var(--ink-secondary);cursor:pointer;">
							<input type="checkbox" name="rememberme" value="1">
							<?php echo esc_html( $is_en ? 'Keep me signed in' : 'تذكر دخولي على هذا الجهاز' ); ?>
						</label>
						<a href="<?php echo esc_url( Rowad_Router::get_url( 'login', array( 'mode' => 'forgot', 'track' => $track ) ) ); ?>" style="font-size:0.85rem;font-weight:600;color:var(--brand);text-decoration:none;">
							<?php echo esc_html( $is_en ? 'Forgot password?' : 'نسيت كلمة المرور؟' ); ?>
						</a>
					</div>

					<button class="rao-btn rao-btn-primary rao-btn-lg" type="submit" name="rowad_login_submit" value="1" style="width:100%;">
						<?php echo esc_html( $is_en ? 'Enter School Portal' : 'دخول البوابة' ); ?>
					</button>
				</form>
			<?php endif; ?>

			<?php if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ( ! function_exists( 'wp_get_environment_type' ) || in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) ) && get_user_by( 'login', 'student_rowad' ) ) : ?>
				<details style="margin-top:1.5rem;border:1px solid var(--gold-border);border-radius:4px;padding:0.75rem 1rem;background:var(--ground);">
					<summary style="cursor:pointer;font-size:0.82rem;font-weight:700;color:var(--brand);">
						<?php echo esc_html( $is_en ? 'Demo Accounts (Synthetic Test Data)' : 'حسابات التجربة المتاحة (بيانات تجريبية)' ); ?>
					</summary>
					<div style="margin-top:0.75rem;font-size:0.78rem;display:grid;gap:0.35rem;" class="tabular-nums">
						<div><strong>Admin:</strong> <code>admin_rowad</code> / <code><?php echo esc_html( Rowad_Seeder::DEMO_PASS ); ?></code></div>
						<div><strong>Student Affairs:</strong> <code>affairs_rowad</code> / <code><?php echo esc_html( Rowad_Seeder::DEMO_PASS ); ?></code></div>
						<div><strong>Scheduler:</strong> <code>scheduler_rowad</code> / <code><?php echo esc_html( Rowad_Seeder::DEMO_PASS ); ?></code></div>
						<div><strong>Teacher (Math & Arabic):</strong> <code>teacher_rowad</code> / <code><?php echo esc_html( Rowad_Seeder::DEMO_PASS ); ?></code></div>
						<div><strong>Teacher (Science):</strong> <code>teacher_science</code> / <code><?php echo esc_html( Rowad_Seeder::DEMO_PASS ); ?></code></div>
						<div><strong>Student (National):</strong> <code>student_rowad</code> / <code><?php echo esc_html( Rowad_Seeder::DEMO_PASS ); ?></code></div>
						<div><strong>Student (Intl):</strong> <code>student_intl</code> / <code><?php echo esc_html( Rowad_Seeder::DEMO_PASS ); ?></code></div>
						<div><strong>Parent (Both Children):</strong> <code>parent_rowad</code> / <code><?php echo esc_html( Rowad_Seeder::DEMO_PASS ); ?></code></div>
						<div><strong>Bus Driver:</strong> <code>driver_rowad</code> / <code><?php echo esc_html( Rowad_Seeder::DEMO_PASS ); ?></code></div>
					</div>
				</details>
			<?php endif; ?>
		</div>
	</section>
</main>

<?php wp_footer(); ?>
</body>
</html>
