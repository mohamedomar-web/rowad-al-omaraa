<?php
/**
 * Rowad Al-Omaraa Schools — Theme Bootstrap & Core Wiring.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ROWAD_THEME_VERSION', '1.0.0' );
define( 'ROWAD_THEME_DIR', get_template_directory() );
define( 'ROWAD_THEME_URI', get_template_directory_uri() );

require_once ROWAD_THEME_DIR . '/inc/class-database.php';
require_once ROWAD_THEME_DIR . '/inc/class-roles.php';
require_once ROWAD_THEME_DIR . '/inc/class-router.php';
require_once ROWAD_THEME_DIR . '/inc/class-i18n.php';
require_once ROWAD_THEME_DIR . '/inc/class-seo.php';
require_once ROWAD_THEME_DIR . '/inc/class-seeder.php';
require_once ROWAD_THEME_DIR . '/inc/data/content-national.php';
require_once ROWAD_THEME_DIR . '/inc/data/content-international.php';
require_once ROWAD_THEME_DIR . '/templates/partials/kids-decor.php';

// REST API modules.
require_once ROWAD_THEME_DIR . '/inc/api/class-rest-base.php';
require_once ROWAD_THEME_DIR . '/inc/api/class-rest-public.php';
require_once ROWAD_THEME_DIR . '/inc/api/class-rest-admin.php';
require_once ROWAD_THEME_DIR . '/inc/api/class-rest-schedule.php';
require_once ROWAD_THEME_DIR . '/inc/api/class-rest-attendance.php';
require_once ROWAD_THEME_DIR . '/inc/api/class-rest-exams.php';
require_once ROWAD_THEME_DIR . '/inc/api/class-rest-grades.php';
require_once ROWAD_THEME_DIR . '/inc/api/class-rest-bus.php';
require_once ROWAD_THEME_DIR . '/inc/api/class-rest-student-affairs.php';
require_once ROWAD_THEME_DIR . '/inc/api/class-rest-news.php';

/**
 * Theme support & navigation menus.
 */
add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );

		register_nav_menus(
			array(
				'national_menu'      => 'القائمة الرئيسية — المدارس الأهلية',
				'international_menu' => 'Main Menu — International Schools',
			)
		);
	}
);

/**
 * Provision DB schema, roles & rewrite rules upon theme activation.
 */
add_action(
	'after_switch_theme',
	function () {
		Rowad_Database::install();
		Rowad_Roles::register_roles();
		Rowad_Router::register_rewrites();
		Rowad_SEO::register_sitemap_rewrite();
		flush_rewrite_rules();
	}
);

/**
 * Ensure schema/roles remain intact on version changes.
 */
add_action(
	'init',
	function () {
		Rowad_I18n::sync_track_cookie();
		if ( get_option( 'rowad_db_version' ) !== Rowad_Database::DB_VERSION ) {
			Rowad_Database::install();
			Rowad_Roles::register_roles();
		}
	},
	5
);

Rowad_Roles::init_guards();
Rowad_Router::init();
Rowad_SEO::init();
Rowad_Seeder::init();

/**
 * Remove student profile & parent links cleanly when a WordPress user is deleted.
 * Financial invoices/payments are intentionally preserved for audit trail integrity.
 */
add_action(
	'deleted_user',
	function ( $user_id ) {
		global $wpdb;
		$uid = (int) $user_id;
		if ( $uid <= 0 ) {
			return;
		}
		$t_sp = Rowad_Database::table( 'student_profiles' );
		$t_ps = Rowad_Database::table( 'parent_students' );
		$wpdb->delete( $t_sp, array( 'user_id' => $uid ), array( '%d' ) );
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$t_ps} WHERE parent_user_id = %d OR student_user_id = %d",
				$uid,
				$uid
			)
		);
		delete_transient( Rowad_REST_Admin::ADMIN_OVERVIEW_TRANSIENT );
		delete_transient( Rowad_REST_Student_Affairs::OVERVIEW_TRANSIENT );
	}
);

/**
 * Register REST API controllers.
 */
add_action(
	'rest_api_init',
	function () {
		Rowad_REST_Public::register();
		Rowad_REST_Admin::register();
		Rowad_REST_Schedule::register();
		Rowad_REST_Attendance::register();
		Rowad_REST_Exams::register();
		Rowad_REST_Grades::register();
		Rowad_REST_Bus::register();
		Rowad_REST_Student_Affairs::register();
		Rowad_REST_News::register();
	}
);

/**
 * Strict SVG sanitizer for controlled portal/editorial SVG icons.
 */
function rowad_kses_svg( $svg ) {
	$svg_attrs = array(
		'xmlns'           => true,
		'viewbox'         => true,
		'viewBox'         => true,
		'width'           => true,
		'height'          => true,
		'fill'            => true,
		'stroke'          => true,
		'stroke-width'    => true,
		'stroke-linecap'  => true,
		'stroke-linejoin' => true,
		'class'           => true,
		'aria-hidden'     => true,
		'role'            => true,
		'focusable'       => true,
	);
	$shape_attrs = array(
		'd'               => true,
		'cx'              => true,
		'cy'              => true,
		'r'               => true,
		'rx'              => true,
		'ry'              => true,
		'x'               => true,
		'y'               => true,
		'x1'              => true,
		'y1'              => true,
		'x2'              => true,
		'y2'              => true,
		'width'           => true,
		'height'          => true,
		'points'          => true,
		'fill'            => true,
		'stroke'          => true,
		'stroke-width'    => true,
		'stroke-linecap'  => true,
		'stroke-linejoin' => true,
		'opacity'         => true,
		'transform'       => true,
	);
	return wp_kses(
		(string) $svg,
		array(
			'svg'            => $svg_attrs,
			'path'           => $shape_attrs,
			'circle'         => $shape_attrs,
			'rect'           => $shape_attrs,
			'line'           => $shape_attrs,
			'polyline'       => $shape_attrs,
			'polygon'        => $shape_attrs,
			'ellipse'        => $shape_attrs,
			'g'              => $shape_attrs,
			'defs'           => array(),
			'lineargradient' => array( 'id' => true, 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true ),
			'stop'           => array( 'offset' => true, 'stop-color' => true, 'stop-opacity' => true ),
		)
	);
}

/**
 * Send defensive HTTP security headers.
 */
add_action(
	'send_headers',
	function () {
		if ( headers_sent() ) {
			return;
		}
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'Permissions-Policy: camera=(), microphone=()' );
	}
);

/**
 * Check dual-layer login lockout (per IP+account and per IP burst).
 */
function rowad_is_login_locked( $username ) {
	$ip       = sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? 'local' ) );
	$uname    = strtolower( sanitize_user( (string) $username ) );
	$ip_fails = (int) get_transient( 'rowad_lf_ip_' . md5( $ip ) );
	if ( $ip_fails >= 25 ) {
		return true;
	}
	if ( '' !== $uname ) {
		$acct_fails = (int) get_transient( 'rowad_lf_acct_' . md5( $ip . '|' . $uname ) );
		if ( $acct_fails >= 6 ) {
			return true;
		}
	}
	return false;
}

add_action(
	'wp_login_failed',
	function ( $username ) {
		$ip       = sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? 'local' ) );
		$uname    = strtolower( sanitize_user( (string) $username ) );
		$ip_key   = 'rowad_lf_ip_' . md5( $ip );
		$acct_key = 'rowad_lf_acct_' . md5( $ip . '|' . $uname );
		set_transient( $ip_key, (int) get_transient( $ip_key ) + 1, 900 );
		if ( '' !== $uname ) {
			set_transient( $acct_key, (int) get_transient( $acct_key ) + 1, 900 );
		}
	}
);

add_action(
	'wp_login',
	function ( $user_login ) {
		$ip    = sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? 'local' ) );
		$uname = strtolower( sanitize_user( (string) $user_login ) );
		if ( '' !== $uname ) {
			delete_transient( 'rowad_lf_acct_' . md5( $ip . '|' . $uname ) );
		}
	}
);

add_filter(
	'authenticate',
	function ( $user, $username, $password ) {
		if ( '' !== (string) $username && '' !== (string) $password && rowad_is_login_locked( $username ) ) {
			return new WP_Error( 'rowad_locked', 'تم تجاوز عدد محاولات الدخول الخاطئة. يرجى الانتظار ١٥ دقيقة.' );
		}
		return $user;
	},
	30,
	3
);

/**
 * Handle front-end portal login & logout submissions cleanly.
 */
add_action(
	'init',
	function () {
		if ( isset( $_GET['rowad_logout'] ) && '1' === sanitize_key( wp_unslash( $_GET['rowad_logout'] ) ) ) {
			check_admin_referer( 'rowad_logout' );
			wp_logout();
			wp_safe_redirect( Rowad_Router::get_url( 'login', array( 'logged_out' => '1' ) ) );
			exit;
		}

		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['rowad_login_submit'] ) ) {
			if ( ! isset( $_POST['rowad_login_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rowad_login_nonce'] ) ), 'rowad_login_action' ) ) {
				set_transient( 'rowad_login_err', 'انتهت صلاحية الجلسة، يرجى إعادة المحاولة.', 30 );
				return;
			}

			$username = isset( $_POST['log'] ) ? sanitize_user( wp_unslash( $_POST['log'] ) ) : '';
			$password = isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : '';
			$remember = ! empty( $_POST['rememberme'] );

			if ( rowad_is_login_locked( $username ) ) {
				wp_safe_redirect( Rowad_Router::get_url( 'login', array( 'auth' => 'locked' ) ) );
				exit;
			}

			$user = wp_signon(
				array(
					'user_login'    => $username,
					'user_password' => $password,
					'remember'      => $remember,
				),
				is_ssl()
			);

			if ( is_wp_error( $user ) ) {
				$ip = sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? 'local' ) );
				set_transient( 'rowad_login_err_' . md5( $ip ), 'بيانات الدخول غير صحيحة. يرجى التحقق من اسم المستخدم وكلمة المرور.', 30 );
				wp_safe_redirect( Rowad_Router::get_url( 'login', array( 'auth' => 'failed' ) ) );
				exit;
			}

			wp_set_current_user( $user->ID );
			wp_safe_redirect( Rowad_Roles::get_user_portal_url( $user ) );
			exit;
		}

		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['rowad_forgot_submit'] ) ) {
			$req_track = isset( $_POST['track'] ) ? sanitize_key( wp_unslash( $_POST['track'] ) ) : Rowad_I18n::get_track();
			$req_track = in_array( $req_track, array( 'national', 'international' ), true ) ? $req_track : 'national';
			if ( ! isset( $_POST['rowad_forgot_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rowad_forgot_nonce'] ) ), 'rowad_forgot_action' ) ) {
				wp_safe_redirect( Rowad_Router::get_url( 'login', array( 'mode' => 'forgot', 'err' => 'nonce', 'track' => $req_track ) ) );
				exit;
			}

			$ip       = sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? 'local' ) );
			$fp_key   = 'rowad_fp_ip_' . md5( $ip );
			$fp_count = (int) get_transient( $fp_key );
			if ( $fp_count >= 6 ) {
				wp_safe_redirect( Rowad_Router::get_url( 'login', array( 'mode' => 'forgot', 'err' => 'rate_limit', 'track' => $req_track ) ) );
				exit;
			}
			set_transient( $fp_key, $fp_count + 1, 900 );

			$ident = isset( $_POST['user_ident'] ) ? sanitize_text_field( trim( (string) wp_unslash( $_POST['user_ident'] ) ) ) : '';
			if ( '' !== $ident ) {
				$user = is_email( $ident ) ? get_user_by( 'email', sanitize_email( $ident ) ) : get_user_by( 'login', sanitize_user( $ident ) );
				if ( $user && ! empty( $user->user_email ) ) {
					$key = get_password_reset_key( $user );
					if ( ! is_wp_error( $key ) ) {
						$reset_url = Rowad_Router::get_url(
							'login',
							array(
								'mode'  => 'reset',
								'key'   => $key,
								'login' => rawurlencode( $user->user_login ),
								'track' => $req_track,
							)
						);
						$site_name = ( 'international' === $req_track ) ? 'Rowad Al-Omaraa International Schools' : 'مدارس رواد الأمراء الأهلية';
						$subject   = ( 'international' === $req_track ) ? 'Password Reset Request — ' . $site_name : 'طلب إعادة تعيين كلمة المرور — ' . $site_name;
						$message   = ( 'international' === $req_track )
							? "Hello {$user->display_name},\n\nWe received a request to reset the password for your account ({$user->user_login}).\nOpen the link below to set a new password:\n{$reset_url}\n\nIf you did not request this, please ignore this message."
							: "مرحباً {$user->display_name}،\n\nتم استلام طلب لإعادة تعيين كلمة المرور لحسابك ({$user->user_login}).\nاضغط على الرابط التالي لتعيين كلمة مرور جديدة:\n{$reset_url}\n\nإذا لم تطلب ذلك، يمكنك تجاهل هذه الرسالة بأمان.";
						wp_mail( $user->user_email, $subject, $message );
					}
				}
			}

			wp_safe_redirect( Rowad_Router::get_url( 'login', array( 'mode' => 'forgot', 'sent' => '1', 'track' => $req_track ) ) );
			exit;
		}

		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['rowad_reset_submit'] ) ) {
			$req_track = isset( $_POST['track'] ) ? sanitize_key( wp_unslash( $_POST['track'] ) ) : Rowad_I18n::get_track();
			$req_track = in_array( $req_track, array( 'national', 'international' ), true ) ? $req_track : 'national';
			if ( ! isset( $_POST['rowad_reset_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rowad_reset_nonce'] ) ), 'rowad_reset_action' ) ) {
				wp_safe_redirect( Rowad_Router::get_url( 'login', array( 'mode' => 'reset', 'err' => 'invalid_key', 'track' => $req_track ) ) );
				exit;
			}

			$rp_key       = isset( $_POST['rp_key'] ) ? sanitize_text_field( wp_unslash( $_POST['rp_key'] ) ) : '';
			$rp_login     = isset( $_POST['rp_login'] ) ? sanitize_text_field( wp_unslash( $_POST['rp_login'] ) ) : '';
			$new_pass     = isset( $_POST['new_pass'] ) ? (string) wp_unslash( $_POST['new_pass'] ) : '';
			$confirm_pass = isset( $_POST['confirm_pass'] ) ? (string) wp_unslash( $_POST['confirm_pass'] ) : '';

			if ( strlen( $new_pass ) < 8 ) {
				wp_safe_redirect( Rowad_Router::get_url( 'login', array( 'mode' => 'reset', 'key' => $rp_key, 'login' => rawurlencode( $rp_login ), 'err' => 'weak', 'track' => $req_track ) ) );
				exit;
			}
			if ( $new_pass !== $confirm_pass ) {
				wp_safe_redirect( Rowad_Router::get_url( 'login', array( 'mode' => 'reset', 'key' => $rp_key, 'login' => rawurlencode( $rp_login ), 'err' => 'mismatch', 'track' => $req_track ) ) );
				exit;
			}

			$user = check_password_reset_key( $rp_key, $rp_login );
			if ( is_wp_error( $user ) ) {
				wp_safe_redirect( Rowad_Router::get_url( 'login', array( 'mode' => 'reset', 'err' => 'invalid_key', 'track' => $req_track ) ) );
				exit;
			}

			reset_password( $user, $new_pass );
			Rowad_REST_Student_Affairs::log_audit( 'password_reset_self', 'user', (int) $user->ID, null, array() );
			wp_safe_redirect( Rowad_Router::get_url( 'login', array( 'reset' => 'done', 'track' => $req_track ) ) );
			exit;
		}
	}
);

add_filter(
	'script_loader_tag',
	function ( $tag, $handle ) {
		if ( in_array( $handle, array( 'leaflet-js', 'chart-js' ), true ) && false === strpos( $tag, 'crossorigin' ) ) {
			$tag = str_replace( '<script ', '<script crossorigin="anonymous" referrerpolicy="no-referrer" ', $tag );
		}
		return $tag;
	},
	10,
	2
);

add_filter(
	'style_loader_tag',
	function ( $tag, $handle ) {
		if ( 'leaflet-css' === $handle && false === strpos( $tag, 'crossorigin' ) ) {
			$tag = str_replace( '<link ', '<link crossorigin="anonymous" referrerpolicy="no-referrer" ', $tag );
		}
		return $tag;
	},
	10,
	2
);

/**
 * Cache-busting asset version helper based on file modification timestamp.
 */
function rowad_asset_ver( $rel_path ) {
	$full = ROWAD_THEME_DIR . $rel_path;
	return file_exists( $full ) ? (string) filemtime( $full ) : ROWAD_THEME_VERSION;
}

/**
 * Enqueue dual-track Google Fonts, Design System CSS, and portal scripts.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$route = get_query_var( Rowad_Router::QUERY_VAR, '' );
		$track = Rowad_I18n::get_track();

		wp_enqueue_style(
			'rowad-fonts',
			'https://fonts.googleapis.com/css2?family=Nunito:wght@700;800&family=Onest:wght@400;500;600;700&family=Readex+Pro:wght@400;500;600;700&display=swap',
			array(),
			null
		);

		wp_enqueue_style( 'rowad-tokens', ROWAD_THEME_URI . '/assets/css/tokens.css', array( 'rowad-fonts' ), rowad_asset_ver( '/assets/css/tokens.css' ) );
		wp_enqueue_style( 'rowad-components', ROWAD_THEME_URI . '/assets/css/components.css', array( 'rowad-tokens' ), rowad_asset_ver( '/assets/css/components.css' ) );

		$is_portal = in_array( $route, array( 'portal-admin', 'portal-scheduler', 'portal-student-affairs', 'portal-teacher', 'portal-student', 'portal-parent', 'portal-bus' ), true );

		if ( $is_portal ) {
			wp_enqueue_style( 'rowad-portal', ROWAD_THEME_URI . '/assets/css/portal.css', array( 'rowad-components' ), rowad_asset_ver( '/assets/css/portal.css' ) );

			if ( in_array( $route, array( 'portal-parent', 'portal-bus', 'portal-admin' ), true ) ) {
				wp_enqueue_style( 'leaflet-css', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', array(), '1.9.4' );
				wp_enqueue_script( 'leaflet-js', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', array(), '1.9.4', true );
			}

			if ( in_array( $route, array( 'portal-admin', 'portal-parent', 'portal-student' ), true ) ) {
				wp_enqueue_script( 'chart-js', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js', array(), '4.4.1', true );
			}

			wp_enqueue_script( 'rowad-api', ROWAD_THEME_URI . '/assets/js/api.js', array(), rowad_asset_ver( '/assets/js/api.js' ), true );

			$user = wp_get_current_user();
			wp_localize_script(
				'rowad-api',
				'ROWAD_CONFIG',
				array(
					'restUrl'      => esc_url_raw( rest_url( 'rowad/v1' ) ),
					'nonce'        => wp_create_nonce( 'wp_rest' ),
					'track'        => $track,
					'lang'         => Rowad_I18n::get_lang(),
					'dir'          => ( 'en' === Rowad_I18n::get_lang() ) ? 'ltr' : 'rtl',
					'userId'       => (int) $user->ID,
					'userName'     => $user->display_name,
					'role'         => Rowad_Roles::get_user_primary_role( $user ),
					'themeUri'     => ROWAD_THEME_URI,
					'gatewayUrl'   => Rowad_Router::get_url( 'gateway' ),
				)
			);

			if ( 'portal-admin' === $route ) {
				wp_enqueue_script( 'rowad-portal-admin', ROWAD_THEME_URI . '/assets/js/portal-admin.js', array( 'rowad-api' ), rowad_asset_ver( '/assets/js/portal-admin.js' ), true );
			} elseif ( 'portal-scheduler' === $route ) {
				wp_enqueue_script( 'rowad-portal-scheduler', ROWAD_THEME_URI . '/assets/js/portal-scheduler.js', array( 'rowad-api' ), rowad_asset_ver( '/assets/js/portal-scheduler.js' ), true );
			} elseif ( 'portal-student-affairs' === $route ) {
				wp_enqueue_script( 'rowad-portal-student-affairs', ROWAD_THEME_URI . '/assets/js/portal-student-affairs.js', array( 'rowad-api' ), rowad_asset_ver( '/assets/js/portal-student-affairs.js' ), true );
			} elseif ( 'portal-teacher' === $route ) {
				wp_enqueue_script( 'rowad-portal-teacher', ROWAD_THEME_URI . '/assets/js/portal-teacher.js', array( 'rowad-api' ), rowad_asset_ver( '/assets/js/portal-teacher.js' ), true );
			} elseif ( 'portal-student' === $route ) {
				wp_enqueue_script( 'rowad-exam-runner', ROWAD_THEME_URI . '/assets/js/exam-runner.js', array( 'rowad-api' ), rowad_asset_ver( '/assets/js/exam-runner.js' ), true );
				wp_enqueue_script( 'rowad-portal-student', ROWAD_THEME_URI . '/assets/js/portal-student.js', array( 'rowad-api', 'rowad-exam-runner' ), rowad_asset_ver( '/assets/js/portal-student.js' ), true );
			} elseif ( 'portal-parent' === $route ) {
				wp_enqueue_script( 'rowad-bus-map', ROWAD_THEME_URI . '/assets/js/bus-map.js', array( 'rowad-api', 'leaflet-js' ), rowad_asset_ver( '/assets/js/bus-map.js' ), true );
				wp_enqueue_script( 'rowad-portal-parent', ROWAD_THEME_URI . '/assets/js/portal-parent.js', array( 'rowad-api', 'rowad-bus-map' ), rowad_asset_ver( '/assets/js/portal-parent.js' ), true );
			} elseif ( 'portal-bus' === $route ) {
				wp_enqueue_script( 'rowad-portal-bus', ROWAD_THEME_URI . '/assets/js/portal-bus.js', array( 'rowad-api', 'leaflet-js' ), rowad_asset_ver( '/assets/js/portal-bus.js' ), true );
			}
		} else {
			wp_enqueue_style( 'rowad-public', ROWAD_THEME_URI . '/assets/css/public.css', array( 'rowad-components' ), rowad_asset_ver( '/assets/css/public.css' ) );
			wp_enqueue_script( 'rowad-public-js', ROWAD_THEME_URI . '/assets/js/public.js', array(), rowad_asset_ver( '/assets/js/public.js' ), true );
			wp_localize_script(
				'rowad-public-js',
				'ROWAD_PUBLIC',
				array(
					'restUrl' => esc_url_raw( rest_url( 'rowad/v1' ) ),
					'nonce'   => wp_create_nonce( 'wp_rest' ),
					'track'   => $track,
				)
			);
		}
	}
);
