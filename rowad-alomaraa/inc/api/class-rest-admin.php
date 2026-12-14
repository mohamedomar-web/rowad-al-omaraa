<?php
/**
 * Admin REST API: Overview KPIs, Classes, Subjects, Users, Parent Links, Buses.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rowad_REST_Admin extends Rowad_REST_Base {

	const ADMIN_OVERVIEW_TRANSIENT  = 'rowad_admin_overview_v1';
	const GRADES_CATALOG_TRANSIENT  = 'rowad_grades_catalog_v1';
	const CATALOG_VERIFIED_TRANSIENT = 'rowad_catalog_verified_v1';
	const META_TEACHER_SPECIALTIES   = '_rowad_teacher_specialties';
	const META_TEACHER_TRACK         = '_rowad_teacher_track';

	/**
	 * Canonical teaching specializations (matched between teachers and subjects).
	 */
	public static function get_specialties_catalog() {
		return array(
			array( 'key' => 'math', 'label_ar' => 'الرياضيات', 'label_en' => 'Mathematics' ),
			array( 'key' => 'science', 'label_ar' => 'العلوم والفيزياء والكيمياء', 'label_en' => 'Science & STEM' ),
			array( 'key' => 'arabic', 'label_ar' => 'اللغة العربية', 'label_en' => 'Arabic Language' ),
			array( 'key' => 'english', 'label_ar' => 'اللغة الإنجليزية', 'label_en' => 'English Language' ),
			array( 'key' => 'islamic', 'label_ar' => 'الدراسات الإسلامية', 'label_en' => 'Islamic Studies' ),
			array( 'key' => 'social', 'label_ar' => 'الدراسات الاجتماعية', 'label_en' => 'Social Studies' ),
			array( 'key' => 'computer', 'label_ar' => 'الحاسب وتقنية المعلومات', 'label_en' => 'Computer & Digital Skills' ),
			array( 'key' => 'art_pe', 'label_ar' => 'التربية الفنية والبدنية', 'label_en' => 'Art & Physical Education' ),
			array( 'key' => 'kg', 'label_ar' => 'رياض الأطفال', 'label_en' => 'Early Childhood (KG)' ),
		);
	}

	public static function get_specialty_map() {
		$map = array();
		foreach ( self::get_specialties_catalog() as $item ) {
			$map[ $item['key'] ] = $item;
		}
		return $map;
	}

	public static function sanitize_specialties( $raw ) {
		if ( is_string( $raw ) ) {
			$raw = array_filter( array_map( 'trim', explode( ',', $raw ) ) );
		}
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$valid = self::get_specialty_map();
		$out   = array();
		foreach ( $raw as $item ) {
			$key = sanitize_key( (string) $item );
			if ( isset( $valid[ $key ] ) && ! in_array( $key, $out, true ) ) {
				$out[] = $key;
			}
		}
		return $out;
	}

	public static function infer_subject_specialty( $name, $code = '', $grade_code = '' ) {
		$hay = mb_strtolower( trim( (string) $name . ' ' . (string) $code ), 'UTF-8' );
		if ( preg_match( '/math|imath|رياضيات|جبر|هندسة|حساب\s*مثلثات|تفاضل/u', $hay ) ) {
			return 'math';
		}
		if ( preg_match( '/\bsci|\bisci|science|stem|phys|chem|bio|علوم|فيزياء|كيمياء|أحياء|احياء/u', $hay ) ) {
			return 'science';
		}
		if ( preg_match( '/\barb|arabic|لغتي|عرب|نحو|بلاغة|قراءة|إملاء/u', $hay ) ) {
			return 'arabic';
		}
		if ( preg_match( '/\beng|\bieng|english|إنجليز|انجليز/u', $hay ) ) {
			return 'english';
		}
		if ( preg_match( '/\bisl|\bqur|islamic|إسلام|اسلام|قرآن|توحيد|فقه|حديث|تفسير/u', $hay ) ) {
			return 'islamic';
		}
		if ( preg_match( '/\bsoc|social|اجتماع|تاريخ|جغرافيا|وطنية|مواطنة/u', $hay ) ) {
			return 'social';
		}
		if ( preg_match( '/\bcs|\bict|comp|حاسب|تقنية\s*المعلومات|مهارات\s*رقمية|رقمية|برمجة/u', $hay ) ) {
			return 'computer';
		}
		if ( preg_match( '/\bart|\bpe\b|فنية|بدنية|رياضة|رسم/u', $hay ) ) {
			return 'art_pe';
		}
		if ( false !== stripos( (string) $grade_code, 'KG' ) ) {
			return 'kg';
		}
		return 'general';
	}

	public static function get_teacher_specialties( $user_id ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 ) {
			return array();
		}
		$saved = self::sanitize_specialties( get_user_meta( $user_id, self::META_TEACHER_SPECIALTIES, true ) );
		if ( ! empty( $saved ) ) {
			return $saved;
		}

		global $wpdb;
		$user     = get_userdata( $user_id );
		$inferred = array();
		if ( $user ) {
			$name_spec = self::infer_subject_specialty( $user->display_name );
			if ( 'general' !== $name_spec ) {
				$inferred[] = $name_spec;
			}
		}

		$t_cs  = Rowad_Database::table( 'class_subjects' );
		$t_sub = Rowad_Database::table( 'subjects' );
		$subs  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT s.name, s.code, s.grade_code
				 FROM {$t_cs} cs
				 INNER JOIN {$t_sub} s ON s.id = cs.subject_id
				 WHERE cs.teacher_id = %d",
				$user_id
			),
			ARRAY_A
		);
		foreach ( (array) $subs as $s ) {
			$sp = self::infer_subject_specialty( $s['name'] ?? '', $s['code'] ?? '', $s['grade_code'] ?? '' );
			if ( 'general' !== $sp && ! in_array( $sp, $inferred, true ) ) {
				$inferred[] = $sp;
			}
		}

		if ( empty( $inferred ) ) {
			$catalog  = self::get_specialties_catalog();
			$inferred = array( $catalog[ $user_id % count( $catalog ) ]['key'] );
		}

		update_user_meta( $user_id, self::META_TEACHER_SPECIALTIES, $inferred );
		return $inferred;
	}

	public static function get_teacher_track( $user_id ) {
		$saved = sanitize_key( (string) get_user_meta( (int) $user_id, self::META_TEACHER_TRACK, true ) );
		if ( in_array( $saved, array( 'national', 'international', 'both' ), true ) ) {
			return $saved;
		}
		return 'both';
	}

	public static function register() {
		$admin_perm = function () {
			return self::check_roles( array( Rowad_Roles::ROLE_ADMIN ) );
		};
		$scheduler_perm = function () {
			return self::check_roles( array( Rowad_Roles::ROLE_ADMIN, Rowad_Roles::ROLE_SCHEDULER ) );
		};
		$staff_perm = function () {
			return self::check_roles( array( Rowad_Roles::ROLE_ADMIN, Rowad_Roles::ROLE_SCHEDULER, Rowad_Roles::ROLE_TEACHER ) );
		};
		$catalog_perm = function () {
			return self::check_roles( array( Rowad_Roles::ROLE_ADMIN, Rowad_Roles::ROLE_SCHEDULER, Rowad_Roles::ROLE_STUDENT_AFFAIRS, Rowad_Roles::ROLE_TEACHER ) );
		};

		register_rest_route( self::NS, '/grades-catalog', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_grades_catalog' ),
			'permission_callback' => $catalog_perm,
		) );

		register_rest_route( self::NS, '/specialties', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_specialties' ),
			'permission_callback' => $scheduler_perm,
		) );

		register_rest_route( self::NS, '/admin/overview', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_overview' ),
			'permission_callback' => $admin_perm,
		) );

		register_rest_route( self::NS, '/classes', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_classes' ),
				'permission_callback' => $staff_perm,
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_class' ),
				'permission_callback' => $admin_perm,
			),
		) );

		register_rest_route( self::NS, '/classes/(?P<id>\d+)', array(
			'methods'             => 'DELETE',
			'callback'            => array( __CLASS__, 'delete_class' ),
			'permission_callback' => $admin_perm,
		) );

		register_rest_route( self::NS, '/subjects', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_subjects' ),
				'permission_callback' => $staff_perm,
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_subject' ),
				'permission_callback' => $admin_perm,
			),
		) );

		register_rest_route( self::NS, '/subjects/(?P<id>\d+)', array(
			'methods'             => 'DELETE',
			'callback'            => array( __CLASS__, 'delete_subject' ),
			'permission_callback' => $admin_perm,
		) );

		register_rest_route( self::NS, '/class-subjects', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_class_subjects' ),
				'permission_callback' => $staff_perm,
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'assign_class_subject' ),
				'permission_callback' => $scheduler_perm,
			),
		) );

		register_rest_route( self::NS, '/class-subjects/(?P<id>\d+)', array(
			'methods'             => 'DELETE',
			'callback'            => array( __CLASS__, 'delete_class_subject' ),
			'permission_callback' => $scheduler_perm,
		) );

		$users_get_perm = function () {
			return self::check_roles( array( Rowad_Roles::ROLE_ADMIN, Rowad_Roles::ROLE_SCHEDULER, Rowad_Roles::ROLE_STUDENT_AFFAIRS ) );
		};

		register_rest_route( self::NS, '/users', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_users' ),
				'permission_callback' => $users_get_perm,
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_user' ),
				'permission_callback' => $admin_perm,
			),
		) );

		register_rest_route( self::NS, '/parent-links', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_parent_links' ),
				'permission_callback' => $admin_perm,
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_parent_link' ),
				'permission_callback' => $admin_perm,
			),
		) );

		register_rest_route( self::NS, '/parent-links/(?P<id>\d+)', array(
			'methods'             => 'DELETE',
			'callback'            => array( __CLASS__, 'delete_parent_link' ),
			'permission_callback' => $admin_perm,
		) );

		register_rest_route( self::NS, '/buses', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_buses' ),
				'permission_callback' => $admin_perm,
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_bus' ),
				'permission_callback' => $admin_perm,
			),
		) );

		register_rest_route( self::NS, '/buses/(?P<id>\d+)', array(
			'methods'             => 'DELETE',
			'callback'            => array( __CLASS__, 'delete_bus' ),
			'permission_callback' => $admin_perm,
		) );

		register_rest_route( self::NS, '/account/me', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_my_account' ),
				'permission_callback' => function () {
					return is_user_logged_in();
				},
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'update_my_account' ),
				'permission_callback' => function () {
					return is_user_logged_in();
				},
			),
		) );

		$creds_perm = function () {
			return self::check_roles( array( Rowad_Roles::ROLE_ADMIN, Rowad_Roles::ROLE_STUDENT_AFFAIRS ) );
		};
		register_rest_route( self::NS, '/users/(?P<id>\d+)/credentials', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'update_user_credentials' ),
			'permission_callback' => $creds_perm,
		) );

		register_rest_route( self::NS, '/users/(?P<id>\d+)/specialty', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'update_teacher_specialty' ),
			'permission_callback' => $admin_perm,
		) );
	}

	public static function get_specialties() {
		return rest_ensure_response( self::get_specialties_catalog() );
	}

	public static function update_teacher_specialty( WP_REST_Request $req ) {
		$user_id = (int) $req['id'];
		$user    = get_userdata( $user_id );
		if ( ! $user ) {
			return new WP_Error( 'not_found', 'المعلم غير موجود.', array( 'status' => 404 ) );
		}
		if ( Rowad_Roles::ROLE_TEACHER !== Rowad_Roles::get_user_primary_role( $user ) ) {
			return new WP_Error( 'not_teacher', 'هذا الحساب ليس حساب معلم.', array( 'status' => 400 ) );
		}
		$specs = self::sanitize_specialties( $req->get_param( 'specialties' ) );
		if ( empty( $specs ) ) {
			return new WP_Error( 'invalid_specialty', 'يرجى تحديد تخصص واحد على الأقل للمعلم.', array( 'status' => 400 ) );
		}
		$trk = sanitize_key( (string) $req->get_param( 'teacher_track' ) );
		if ( ! in_array( $trk, array( 'national', 'international', 'both' ), true ) ) {
			$trk = 'both';
		}

		update_user_meta( $user_id, self::META_TEACHER_SPECIALTIES, $specs );
		update_user_meta( $user_id, self::META_TEACHER_TRACK, $trk );

		$map       = self::get_specialty_map();
		$labels_ar = array();
		$labels_en = array();
		foreach ( $specs as $k ) {
			if ( isset( $map[ $k ] ) ) {
				$labels_ar[] = $map[ $k ]['label_ar'];
				$labels_en[] = $map[ $k ]['label_en'];
			}
		}

		return rest_ensure_response(
			array(
				'saved'               => true,
				'specialties'         => $specs,
				'teacher_track'       => $trk,
				'specialty_labels_ar' => $labels_ar,
				'specialty_labels_en' => $labels_en,
			)
		);
	}

	public static function get_overview() {
		$cached = get_transient( self::ADMIN_OVERVIEW_TRANSIENT );
		if ( false !== $cached && is_array( $cached ) ) {
			return rest_ensure_response( $cached );
		}

		global $wpdb;
		$t_classes = Rowad_Database::table( 'classes' );
		$t_sp      = Rowad_Database::table( 'student_profiles' );
		$t_ps      = Rowad_Database::table( 'parent_students' );
		$t_exams   = Rowad_Database::table( 'exams' );
		$t_buses   = Rowad_Database::table( 'buses' );
		$t_att     = Rowad_Database::table( 'attendance' );
		$cap_key   = $wpdb->get_blog_prefix() . 'capabilities';

		$today         = current_time( 'Y-m-d' );
		$students      = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_sp} sp INNER JOIN {$wpdb->users} u ON u.ID = sp.user_id" );
		$classes       = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_classes}" );
		$teachers      = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT user_id) FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value LIKE %s",
				$cap_key,
				'%"' . $wpdb->esc_like( Rowad_Roles::ROLE_TEACHER ) . '"%'
			)
		);
		$parents       = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT user_id) FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value LIKE %s",
				$cap_key,
				'%"' . $wpdb->esc_like( Rowad_Roles::ROLE_PARENT ) . '"%'
			)
		);
		$staff_roles   = array(
			Rowad_Roles::ROLE_ADMIN,
			Rowad_Roles::ROLE_SCHEDULER,
			Rowad_Roles::ROLE_STUDENT_AFFAIRS,
			Rowad_Roles::ROLE_TEACHER,
			Rowad_Roles::ROLE_BUS_DRIVER,
		);
		$staff_clauses = array();
		$staff_params  = array( $cap_key );
		foreach ( $staff_roles as $sr ) {
			$staff_clauses[] = 'meta_value LIKE %s';
			$staff_params[]  = '%"' . $wpdb->esc_like( $sr ) . '"%';
		}
		$staff_count   = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT user_id) FROM {$wpdb->usermeta} WHERE meta_key = %s AND (" . implode( ' OR ', $staff_clauses ) . ')',
				$staff_params
			)
		);
		$links_count   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_ps}" );
		$exams_count   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_exams}" );
		$active_buses  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_buses} WHERE status != %s", 'idle' ) );
		$total_buses   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_buses}" );

		$att_today = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS total,
				        SUM(CASE WHEN status IN ('present','late') THEN 1 ELSE 0 END) AS attended
				 FROM {$t_att} WHERE attendance_date = %s",
				$today
			),
			ARRAY_A
		);
		$att_rate = ( ! empty( $att_today['total'] ) )
			? round( ( (int) $att_today['attended'] / (int) $att_today['total'] ) * 100, 1 )
			: 0;

		$track_split = $wpdb->get_results(
			"SELECT track, COUNT(*) AS cnt FROM {$t_sp} GROUP BY track",
			ARRAY_A
		);

		$data = array(
			'students'     => $students,
			'classes'      => $classes,
			'teachers'     => $teachers,
			'parents'      => $parents,
			'staff'        => $staff_count,
			'links'        => $links_count,
			'exams'        => $exams_count,
			'active_buses' => $active_buses,
			'total_buses'  => $total_buses,
			'att_rate'     => $att_rate,
			'track_split'  => $track_split ? $track_split : array(),
		);
		set_transient( self::ADMIN_OVERVIEW_TRANSIENT, $data, 60 );
		return rest_ensure_response( $data );
	}

	/**
	 * Infer canonical grade_code (`NAT-G5`, `INT-G3`, etc.) from existing free-text names.
	 */
	public static function infer_grade_code( $track, $stage_key, $text ) {
		$track  = self::sanitize_track( $track );
		$prefix = ( 'international' === $track ) ? 'INT' : 'NAT';
		$raw    = strtolower( (string) $text );

		if ( preg_match( '/(?:kg\s*3|تمهيدي|مستوى\s*ثالث)/u', $raw ) ) {
			return $prefix . '-KG3';
		}
		if ( preg_match( '/(?:kg\s*2|روضة.*ثان|مستوى\s*ثان)/u', $raw ) ) {
			return $prefix . '-KG2';
		}
		if ( preg_match( '/(?:kg\s*1|روضة.*أول|مستوى\s*أول|\bkg\b|روضة)/u', $raw ) ) {
			return $prefix . '-KG1';
		}

		$is_inter = ( 'intermediate' === $stage_key || preg_match( '/متوسط|intermediate|middle/u', $raw ) );
		$is_sec   = ( 'secondary' === $stage_key || preg_match( '/ثانوي|secondary|high/u', $raw ) );

		if ( preg_match( '/\b12\b|grade\s*12/u', $raw ) ) {
			return $prefix . '-G12';
		}
		if ( preg_match( '/\b11\b|grade\s*11/u', $raw ) ) {
			return $prefix . '-G11';
		}
		if ( preg_match( '/\b10\b|grade\s*10/u', $raw ) ) {
			return $prefix . '-G10';
		}
		if ( preg_match( '/\b9\b|grade\s*9/u', $raw ) ) {
			return $prefix . '-G9';
		}
		if ( preg_match( '/\b8\b|grade\s*8/u', $raw ) ) {
			return $prefix . '-G8';
		}
		if ( preg_match( '/\b7\b|grade\s*7/u', $raw ) ) {
			return $prefix . '-G7';
		}

		$ord = 0;
		if ( preg_match( '/أول|1|one|\bgrade\s*1\b/u', $raw ) ) {
			$ord = 1;
		} elseif ( preg_match( '/ثاني|2|two|\bgrade\s*2\b/u', $raw ) ) {
			$ord = 2;
		} elseif ( preg_match( '/ثالث|3|three|\bgrade\s*3\b/u', $raw ) ) {
			$ord = 3;
		} elseif ( preg_match( '/رابع|4|four|\bgrade\s*4\b/u', $raw ) ) {
			$ord = 4;
		} elseif ( preg_match( '/خامس|5|five|\bgrade\s*5\b/u', $raw ) ) {
			$ord = 5;
		} elseif ( preg_match( '/سادس|6|six|\bgrade\s*6\b/u', $raw ) ) {
			$ord = 6;
		}

		if ( $is_sec ) {
			$num = ( $ord >= 1 && $ord <= 3 ) ? ( 9 + $ord ) : 10;
			return $prefix . '-G' . $num;
		}
		if ( $is_inter ) {
			$num = ( $ord >= 1 && $ord <= 3 ) ? ( 6 + $ord ) : 7;
			return $prefix . '-G' . $num;
		}
		if ( 'kg' === $stage_key ) {
			return $prefix . '-KG1';
		}
		if ( $ord >= 1 && $ord <= 6 ) {
			return $prefix . '-G' . $ord;
		}
		return $prefix . '-G1';
	}

	/**
	 * Ensure the 30 canonical grades (15 National + 15 International) exist & backfill legacy classes/subjects.
	 */
	public static function ensure_default_grades_catalog( $force = false ) {
		if ( ! $force && false !== get_transient( self::CATALOG_VERIFIED_TRANSIENT ) ) {
			return;
		}
		global $wpdb;
		$t_gc  = Rowad_Database::table( 'grade_catalog' );
		$t_cl  = Rowad_Database::table( 'classes' );
		$t_sub = Rowad_Database::table( 'subjects' );

		$cnt = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_gc}" );
		if ( 0 === $cnt ) {
			$rows = array(
				array( 'national', 'kg', 'NAT-KG1', 'الروضة الأولى (KG1)', 'National KG1', 1 ),
				array( 'national', 'kg', 'NAT-KG2', 'الروضة الثانية (KG2)', 'National KG2', 2 ),
				array( 'national', 'kg', 'NAT-KG3', 'التمهيدي (KG3)', 'National KG3', 3 ),
				array( 'national', 'primary', 'NAT-G1', 'الأول الابتدائي', 'Grade 1 (National)', 4 ),
				array( 'national', 'primary', 'NAT-G2', 'الثاني الابتدائي', 'Grade 2 (National)', 5 ),
				array( 'national', 'primary', 'NAT-G3', 'الثالث الابتدائي', 'Grade 3 (National)', 6 ),
				array( 'national', 'primary', 'NAT-G4', 'الرابع الابتدائي', 'Grade 4 (National)', 7 ),
				array( 'national', 'primary', 'NAT-G5', 'الخامس الابتدائي', 'Grade 5 (National)', 8 ),
				array( 'national', 'primary', 'NAT-G6', 'السادس الابتدائي', 'Grade 6 (National)', 9 ),
				array( 'national', 'intermediate', 'NAT-G7', 'الأول المتوسط', 'Grade 7 (National)', 10 ),
				array( 'national', 'intermediate', 'NAT-G8', 'الثاني المتوسط', 'Grade 8 (National)', 11 ),
				array( 'national', 'intermediate', 'NAT-G9', 'الثالث المتوسط', 'Grade 9 (National)', 12 ),
				array( 'national', 'secondary', 'NAT-G10', 'الأول الثانوي', 'Grade 10 (National)', 13 ),
				array( 'national', 'secondary', 'NAT-G11', 'الثاني الثانوي', 'Grade 11 (National)', 14 ),
				array( 'national', 'secondary', 'NAT-G12', 'الثالث الثانوي', 'Grade 12 (National)', 15 ),
				array( 'international', 'kg', 'INT-KG1', 'KG1 (الدولي)', 'Kindergarten 1 (KG1)', 1 ),
				array( 'international', 'kg', 'INT-KG2', 'KG2 (الدولي)', 'Kindergarten 2 (KG2)', 2 ),
				array( 'international', 'kg', 'INT-KG3', 'KG3 (الدولي)', 'Kindergarten 3 (KG3)', 3 ),
				array( 'international', 'primary', 'INT-G1', 'Grade 1 (الدولي)', 'Grade 1', 4 ),
				array( 'international', 'primary', 'INT-G2', 'Grade 2 (الدولي)', 'Grade 2', 5 ),
				array( 'international', 'primary', 'INT-G3', 'Grade 3 (الدولي)', 'Grade 3', 6 ),
				array( 'international', 'primary', 'INT-G4', 'Grade 4 (الدولي)', 'Grade 4', 7 ),
				array( 'international', 'primary', 'INT-G5', 'Grade 5 (الدولي)', 'Grade 5', 8 ),
				array( 'international', 'primary', 'INT-G6', 'Grade 6 (الدولي)', 'Grade 6', 9 ),
				array( 'international', 'intermediate', 'INT-G7', 'Grade 7 (الدولي)', 'Grade 7', 10 ),
				array( 'international', 'intermediate', 'INT-G8', 'Grade 8 (الدولي)', 'Grade 8', 11 ),
				array( 'international', 'intermediate', 'INT-G9', 'Grade 9 (الدولي)', 'Grade 9', 12 ),
				array( 'international', 'secondary', 'INT-G10', 'Grade 10 (الدولي)', 'Grade 10', 13 ),
				array( 'international', 'secondary', 'INT-G11', 'Grade 11 (الدولي)', 'Grade 11', 14 ),
				array( 'international', 'secondary', 'INT-G12', 'Grade 12 (الدولي)', 'Grade 12', 15 ),
			);
			foreach ( $rows as $r ) {
				$wpdb->insert(
					$t_gc,
					array(
						'track'      => $r[0],
						'stage_key'  => $r[1],
						'grade_code' => $r[2],
						'name_ar'    => $r[3],
						'name_en'    => $r[4],
						'sort_order' => $r[5],
					)
				);
			}
		}

		// Backfill any classes missing grade_code.
		$legacy_classes = $wpdb->get_results( "SELECT id, track, stage_key, name, grade_level FROM {$t_cl} WHERE grade_code = '' OR grade_code IS NULL", ARRAY_A );
		foreach ( (array) $legacy_classes as $lc ) {
			$gc = self::infer_grade_code( $lc['track'], $lc['stage_key'] ?? '', ( $lc['name'] ?? '' ) . ' ' . ( $lc['grade_level'] ?? '' ) );
			$wpdb->update( $t_cl, array( 'grade_code' => $gc ), array( 'id' => (int) $lc['id'] ) );
		}

		// Backfill any subjects missing grade_code.
		$legacy_subs = $wpdb->get_results( "SELECT id, track, name, code, grade_level FROM {$t_sub} WHERE grade_code = '' OR grade_code IS NULL", ARRAY_A );
		foreach ( (array) $legacy_subs as $ls ) {
			$gc = self::infer_grade_code( $ls['track'], '', ( $ls['code'] ?? '' ) . ' ' . ( $ls['grade_level'] ?? '' ) . ' ' . ( $ls['name'] ?? '' ) );
			$wpdb->update( $t_sub, array( 'grade_code' => $gc ), array( 'id' => (int) $ls['id'] ) );
		}

		set_transient( self::CATALOG_VERIFIED_TRANSIENT, 1, HOUR_IN_SECONDS );
	}

	public static function get_grades_catalog() {
		$cached = get_transient( self::GRADES_CATALOG_TRANSIENT );
		if ( false !== $cached && is_array( $cached ) ) {
			return rest_ensure_response( $cached );
		}

		self::ensure_default_grades_catalog();
		global $wpdb;
		$t_gc  = Rowad_Database::table( 'grade_catalog' );
		$t_cl  = Rowad_Database::table( 'classes' );
		$t_sub = Rowad_Database::table( 'subjects' );

		$rows = $wpdb->get_results(
			"SELECT gc.*,
			        (SELECT COUNT(*) FROM {$t_cl} c WHERE c.grade_code = gc.grade_code) AS class_count,
			        (SELECT COUNT(*) FROM {$t_sub} s WHERE s.grade_code = gc.grade_code) AS subject_count
			 FROM {$t_gc} gc
			 ORDER BY gc.track ASC, gc.sort_order ASC",
			ARRAY_A
		);
		$rows = $rows ? $rows : array();
		set_transient( self::GRADES_CATALOG_TRANSIENT, $rows, 120 );
		return rest_ensure_response( $rows );
	}

	public static function get_classes( WP_REST_Request $req = null ) {
		self::ensure_default_grades_catalog();
		global $wpdb;
		$t_cl  = Rowad_Database::table( 'classes' );
		$t_sp  = Rowad_Database::table( 'student_profiles' );
		$t_cs  = Rowad_Database::table( 'class_subjects' );
		$t_gc  = Rowad_Database::table( 'grade_catalog' );
		$t_sub = Rowad_Database::table( 'subjects' );
		$role  = Rowad_Roles::get_user_primary_role();

		$track      = ( $req && $req->get_param( 'track' ) ) ? self::sanitize_track( (string) $req->get_param( 'track' ) ) : '';
		$stage_key  = $req ? sanitize_key( (string) $req->get_param( 'stage_key' ) ) : '';
		$grade_code = $req ? strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', (string) $req->get_param( 'grade_code' ) ) ) : '';
		$q          = $req ? sanitize_text_field( trim( (string) $req->get_param( 'q' ) ) ) : '';
		$page       = $req ? (int) $req->get_param( 'page' ) : 0;
		$per_page   = $req ? (int) $req->get_param( 'per_page' ) : 0;
		if ( $per_page <= 0 ) {
			$per_page = 10;
		}
		$per_page = max( 1, min( 50, $per_page ) );

		$where  = array( '1=1' );
		$params = array();
		$join_teacher = '';

		if ( Rowad_Roles::ROLE_TEACHER === $role ) {
			$join_teacher = " INNER JOIN (SELECT DISTINCT class_id FROM {$t_cs} WHERE teacher_id = %d) cs_t ON cs_t.class_id = c.id ";
			$params[]     = get_current_user_id();
		}
		if ( $track ) {
			$where[]  = 'c.track = %s';
			$params[] = $track;
		}
		if ( in_array( $stage_key, array( 'kg', 'primary', 'intermediate', 'secondary' ), true ) ) {
			$where[]  = 'COALESCE(NULLIF(c.stage_key, \'\'), gc.stage_key) = %s';
			$params[] = $stage_key;
		}
		if ( '' !== $grade_code ) {
			$where[]  = 'c.grade_code = %s';
			$params[] = $grade_code;
		}
		if ( '' !== $q ) {
			$like    = '%' . $wpdb->esc_like( $q ) . '%';
			$where[] = '(c.name LIKE %s OR c.grade_level LIKE %s OR gc.name_ar LIKE %s OR gc.name_en LIKE %s)';
			array_push( $params, $like, $like, $like, $like );
		}

		$where_sql = implode( ' AND ', $where );
		$from_sql  = "FROM {$t_cl} c
		              {$join_teacher}
		              LEFT JOIN {$wpdb->users} u ON u.ID = c.homeroom_teacher_id
		              LEFT JOIN {$t_gc} gc ON gc.grade_code = c.grade_code
		              WHERE {$where_sql}";

		$select_cols = "SELECT c.*, u.display_name AS homeroom_teacher_name,
		                       gc.name_ar AS grade_name_ar, gc.name_en AS grade_name_en,
		                       COALESCE(sp_cnt.student_count, 0) AS student_count,
		                       COALESCE(cs_cnt.assigned_subjects_count, 0) AS assigned_subjects_count,
		                       (COALESCE(sub_exact.cnt, 0) + CASE WHEN c.grade_code != '' THEN COALESCE(sub_gen.cnt, 0) ELSE 0 END) AS grade_subjects_count";

		$agg_joins = "LEFT JOIN (SELECT class_id, COUNT(*) AS student_count FROM {$t_sp} GROUP BY class_id) sp_cnt ON sp_cnt.class_id = c.id
		              LEFT JOIN (SELECT class_id, COUNT(*) AS assigned_subjects_count FROM {$t_cs} GROUP BY class_id) cs_cnt ON cs_cnt.class_id = c.id
		              LEFT JOIN (SELECT track, grade_code, COUNT(*) AS cnt FROM {$t_sub} GROUP BY track, grade_code) sub_exact ON sub_exact.track = c.track AND sub_exact.grade_code = c.grade_code
		              LEFT JOIN (SELECT track, COUNT(*) AS cnt FROM {$t_sub} WHERE grade_code = '' GROUP BY track) sub_gen ON sub_gen.track = c.track";

		if ( $page >= 1 ) {
			$total_sql = "SELECT COUNT(*) {$from_sql}";
			$total     = ! empty( $params )
				? (int) $wpdb->get_var( $wpdb->prepare( $total_sql, $params ) )
				: (int) $wpdb->get_var( $total_sql );
			$offset    = ( $page - 1 ) * $per_page;
			$list_sql  = "{$select_cols}
			              FROM {$t_cl} c
			              {$join_teacher}
			              LEFT JOIN {$wpdb->users} u ON u.ID = c.homeroom_teacher_id
			              LEFT JOIN {$t_gc} gc ON gc.grade_code = c.grade_code
			              {$agg_joins}
			              WHERE {$where_sql}
			              ORDER BY c.track ASC, gc.sort_order ASC, c.id DESC
			              LIMIT %d OFFSET %d";
			$rows      = $wpdb->get_results(
				$wpdb->prepare( $list_sql, array_merge( $params, array( $per_page, $offset ) ) ),
				ARRAY_A
			);
			return rest_ensure_response(
				array(
					'items'       => $rows ? $rows : array(),
					'total'       => $total,
					'page'        => $page,
					'per_page'    => $per_page,
					'total_pages' => max( 1, (int) ceil( $total / $per_page ) ),
				)
			);
		}

		$list_sql = "{$select_cols}
		             FROM {$t_cl} c
		             {$join_teacher}
		             LEFT JOIN {$wpdb->users} u ON u.ID = c.homeroom_teacher_id
		             LEFT JOIN {$t_gc} gc ON gc.grade_code = c.grade_code
		             {$agg_joins}
		             WHERE {$where_sql}
		             ORDER BY c.track ASC, gc.sort_order ASC, c.id DESC";
		$rows     = ! empty( $params )
			? $wpdb->get_results( $wpdb->prepare( $list_sql, $params ), ARRAY_A )
			: $wpdb->get_results( $list_sql, ARRAY_A );
		return rest_ensure_response( $rows ? $rows : array() );
	}

	public static function create_class( WP_REST_Request $req ) {
		self::ensure_default_grades_catalog();
		global $wpdb;
		$name        = sanitize_text_field( (string) $req->get_param( 'name' ) );
		$grade_code  = strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', (string) $req->get_param( 'grade_code' ) ) );
		$track       = self::sanitize_track( (string) $req->get_param( 'track' ) );
		$grade_level = sanitize_text_field( (string) $req->get_param( 'grade_level' ) );
		$stage_key   = '';

		if ( '' === $name ) {
			return new WP_Error( 'invalid_name', 'اسم الفصل مطلوب.', array( 'status' => 400 ) );
		}

		if ( '' !== $grade_code ) {
			$t_gc = Rowad_Database::table( 'grade_catalog' );
			$cat  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_gc} WHERE grade_code = %s", $grade_code ), ARRAY_A );
			if ( $cat ) {
				$track       = $cat['track'];
				$stage_key   = $cat['stage_key'];
				$grade_level = ( 'international' === $track ) ? $cat['name_en'] : $cat['name_ar'];
			}
		}

		if ( '' === $stage_key ) {
			$stage_key = Rowad_REST_Student_Affairs::sanitize_stage_key(
				(string) $req->get_param( 'stage_key' ),
				$grade_level . ' ' . $name
			);
		}
		if ( '' === $grade_code ) {
			$grade_code = self::infer_grade_code( $track, $stage_key, $grade_level . ' ' . $name );
		}

		$wpdb->insert(
			Rowad_Database::table( 'classes' ),
			array(
				'track'               => $track,
				'name'                => $name,
				'grade_level'         => $grade_level,
				'stage_key'           => $stage_key,
				'grade_code'          => $grade_code,
				'section_gender'      => sanitize_key( (string) $req->get_param( 'section_gender' ) ?: 'boys' ),
				'academic_year'       => sanitize_text_field( (string) $req->get_param( 'academic_year' ) ?: ( 'international' === $track ? '2026-2027' : '1447-1448' ) ),
				'homeroom_teacher_id' => $req->get_param( 'homeroom_teacher_id' ) ? (int) $req->get_param( 'homeroom_teacher_id' ) : null,
			)
		);
		delete_transient( self::ADMIN_OVERVIEW_TRANSIENT );
		delete_transient( self::GRADES_CATALOG_TRANSIENT );
		return rest_ensure_response( array( 'id' => (int) $wpdb->insert_id, 'grade_code' => $grade_code ) );
	}

	public static function delete_class( WP_REST_Request $req ) {
		global $wpdb;
		$class_id = (int) $req['id'];
		$t_sp     = Rowad_Database::table( 'student_profiles' );
		$t_tt     = Rowad_Database::table( 'timetable' );
		$t_ex     = Rowad_Database::table( 'exams' );

		$in_use = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_sp} WHERE class_id = %d", $class_id ) )
			+ (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_tt} WHERE class_id = %d", $class_id ) )
			+ (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_ex} WHERE class_id = %d", $class_id ) );

		if ( $in_use > 0 ) {
			return new WP_Error(
				'class_in_use',
				'لا يمكن حذف الفصل لوجود طلاب أو حصص أو امتحانات مرتبطة به. انقل الطلاب أو احذف السجلات المرتبطة أولاً.',
				array( 'status' => 409 )
			);
		}

		$wpdb->delete( Rowad_Database::table( 'classes' ), array( 'id' => $class_id ) );
		delete_transient( self::ADMIN_OVERVIEW_TRANSIENT );
		delete_transient( self::GRADES_CATALOG_TRANSIENT );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	public static function get_subjects( WP_REST_Request $req ) {
		self::ensure_default_grades_catalog();
		global $wpdb;
		$t_sub = Rowad_Database::table( 'subjects' );
		$t_cs  = Rowad_Database::table( 'class_subjects' );
		$t_gc  = Rowad_Database::table( 'grade_catalog' );
		$role  = Rowad_Roles::get_user_primary_role();

		$track      = $req->get_param( 'track' ) ? self::sanitize_track( (string) $req->get_param( 'track' ) ) : '';
		$stage_key  = sanitize_key( (string) $req->get_param( 'stage_key' ) );
		$grade_code = strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', (string) $req->get_param( 'grade_code' ) ) );
		$q          = sanitize_text_field( trim( (string) $req->get_param( 'q' ) ) );
		$page       = (int) $req->get_param( 'page' );
		$per_page   = (int) $req->get_param( 'per_page' );
		if ( $per_page <= 0 ) {
			$per_page = 10;
		}
		$per_page = max( 1, min( 50, $per_page ) );

		$where  = array( '1=1' );
		$params = array();
		if ( $track ) {
			$where[]  = 's.track = %s';
			$params[] = $track;
		}
		if ( in_array( $stage_key, array( 'kg', 'primary', 'intermediate', 'secondary' ), true ) ) {
			$where[]  = 'gc.stage_key = %s';
			$params[] = $stage_key;
		}
		if ( $grade_code ) {
			$where[]  = '(s.grade_code = %s OR s.grade_code = \'\')';
			$params[] = $grade_code;
		}
		if ( '' !== $q ) {
			$like    = '%' . $wpdb->esc_like( $q ) . '%';
			$where[] = '(s.name LIKE %s OR s.code LIKE %s OR s.grade_level LIKE %s OR gc.name_ar LIKE %s OR gc.name_en LIKE %s)';
			array_push( $params, $like, $like, $like, $like, $like );
		}

		if ( Rowad_Roles::ROLE_TEACHER === $role ) {
			$where[]  = "EXISTS (SELECT 1 FROM {$t_cs} cs WHERE cs.subject_id = s.id AND cs.teacher_id = %d)";
			$params[] = get_current_user_id();
		}

		$where_sql = implode( ' AND ', $where );
		$from_sql  = "FROM {$t_sub} s
		              LEFT JOIN {$t_gc} gc ON gc.grade_code = s.grade_code
		              WHERE {$where_sql}";

		$enrich_subjects = function ( $rows ) {
			$map = self::get_specialty_map();
			foreach ( $rows as &$r ) {
				$sk                       = self::infer_subject_specialty( $r['name'] ?? '', $r['code'] ?? '', $r['grade_code'] ?? '' );
				$r['specialty_key']       = $sk;
				$r['specialty_label_ar']  = isset( $map[ $sk ] ) ? $map[ $sk ]['label_ar'] : 'مادة عامة';
				$r['specialty_label_en']  = isset( $map[ $sk ] ) ? $map[ $sk ]['label_en'] : 'General';
			}
			return $rows;
		};

		if ( $page >= 1 ) {
			$total_sql = "SELECT COUNT(*) {$from_sql}";
			$total     = ! empty( $params )
				? (int) $wpdb->get_var( $wpdb->prepare( $total_sql, $params ) )
				: (int) $wpdb->get_var( $total_sql );
			$offset    = ( $page - 1 ) * $per_page;
			$list_sql  = "SELECT s.*, gc.name_ar AS grade_name_ar, gc.name_en AS grade_name_en, gc.stage_key
			              {$from_sql}
			              ORDER BY s.track ASC, gc.sort_order ASC, s.name ASC
			              LIMIT %d OFFSET %d";
			$rows      = $wpdb->get_results(
				$wpdb->prepare( $list_sql, array_merge( $params, array( $per_page, $offset ) ) ),
				ARRAY_A
			);
			return rest_ensure_response(
				array(
					'items'       => $enrich_subjects( $rows ? $rows : array() ),
					'total'       => $total,
					'page'        => $page,
					'per_page'    => $per_page,
					'total_pages' => max( 1, (int) ceil( $total / $per_page ) ),
				)
			);
		}

		$sql  = "SELECT s.*, gc.name_ar AS grade_name_ar, gc.name_en AS grade_name_en, gc.stage_key
		         {$from_sql}
		         ORDER BY s.track ASC, gc.sort_order ASC, s.name ASC";
		$rows = $params ? $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A ) : $wpdb->get_results( $sql, ARRAY_A );
		return rest_ensure_response( $enrich_subjects( $rows ? $rows : array() ) );
	}

	public static function create_subject( WP_REST_Request $req ) {
		self::ensure_default_grades_catalog();
		global $wpdb;
		$track      = self::sanitize_track( (string) $req->get_param( 'track' ) );
		$name       = sanitize_text_field( (string) $req->get_param( 'name' ) );
		$code       = sanitize_text_field( (string) $req->get_param( 'code' ) );
		$grade_code = strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', (string) $req->get_param( 'grade_code' ) ) );
		$periods    = max( 1, min( 12, (int) ( $req->get_param( 'weekly_periods' ) ?: 3 ) ) );
		$grade_lvl  = sanitize_text_field( (string) $req->get_param( 'grade_level' ) );

		if ( '' === $name || '' === $code ) {
			return new WP_Error( 'invalid_subject', 'اسم المادة ورمزها مطلوبان.', array( 'status' => 400 ) );
		}

		if ( '' !== $grade_code ) {
			$t_gc = Rowad_Database::table( 'grade_catalog' );
			$cat  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_gc} WHERE grade_code = %s", $grade_code ), ARRAY_A );
			if ( $cat ) {
				$track     = $cat['track'];
				$grade_lvl = ( 'international' === $track ) ? $cat['name_en'] : $cat['name_ar'];
			}
		}

		$palette = array( '#0C7177', '#2563EB', '#D97706', '#7C3AED', '#059669', '#DC2626', '#DB2777', '#0891B2', '#EA580C', '#4F46E5', '#65A30D', '#9333EA' );
		$color   = sanitize_hex_color( (string) $req->get_param( 'color_hex' ) );
		$t_sub   = Rowad_Database::table( 'subjects' );
		$used    = array_map( 'strtoupper', (array) $wpdb->get_col( $wpdb->prepare( "SELECT color_hex FROM {$t_sub} WHERE track = %s", $track ) ) );

		if ( ! $color ) {
			$color = $palette[ count( $used ) % count( $palette ) ];
			foreach ( $palette as $cand ) {
				if ( ! in_array( strtoupper( $cand ), $used, true ) ) {
					$color = $cand;
					break;
				}
			}
		}

		$wpdb->insert(
			$t_sub,
			array(
				'track'          => $track,
				'name'           => $name,
				'code'           => $code,
				'grade_level'    => $grade_lvl,
				'grade_code'     => $grade_code,
				'weekly_periods' => $periods,
				'color_hex'      => $color,
			)
		);
		delete_transient( self::GRADES_CATALOG_TRANSIENT );
		return rest_ensure_response( array( 'id' => (int) $wpdb->insert_id, 'color_hex' => $color, 'grade_code' => $grade_code ) );
	}

	public static function delete_subject( WP_REST_Request $req ) {
		global $wpdb;
		$subject_id = (int) $req['id'];
		$t_cs       = Rowad_Database::table( 'class_subjects' );
		$t_tt       = Rowad_Database::table( 'timetable' );
		$t_ex       = Rowad_Database::table( 'exams' );
		$t_gr       = Rowad_Database::table( 'grades' );

		$in_use = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_cs} WHERE subject_id = %d", $subject_id ) )
			+ (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_tt} WHERE subject_id = %d", $subject_id ) )
			+ (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_ex} WHERE subject_id = %d", $subject_id ) )
			+ (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_gr} WHERE subject_id = %d", $subject_id ) );

		if ( $in_use > 0 ) {
			return new WP_Error(
				'subject_in_use',
				'لا يمكن حذف المادة لارتباطها بجداول أو إسنادات أو امتحانات أو درجات.',
				array( 'status' => 409 )
			);
		}

		$wpdb->delete( Rowad_Database::table( 'subjects' ), array( 'id' => $subject_id ) );
		delete_transient( self::GRADES_CATALOG_TRANSIENT );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	public static function get_class_subjects( WP_REST_Request $req = null ) {
		global $wpdb;
		$t_cs  = Rowad_Database::table( 'class_subjects' );
		$t_cl  = Rowad_Database::table( 'classes' );
		$t_sub = Rowad_Database::table( 'subjects' );
		$t_sp  = Rowad_Database::table( 'student_profiles' );
		$role  = Rowad_Roles::get_user_primary_role();

		$track      = ( $req && $req->get_param( 'track' ) ) ? self::sanitize_track( (string) $req->get_param( 'track' ) ) : '';
		$stage_key  = $req ? sanitize_key( (string) $req->get_param( 'stage_key' ) ) : '';
		$grade_code = $req ? strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', (string) $req->get_param( 'grade_code' ) ) ) : '';
		$class_id   = $req ? (int) $req->get_param( 'class_id' ) : 0;
		$q          = $req ? sanitize_text_field( trim( (string) $req->get_param( 'q' ) ) ) : '';
		$page       = $req ? (int) $req->get_param( 'page' ) : 0;
		$per_page   = $req ? (int) $req->get_param( 'per_page' ) : 0;
		if ( $per_page <= 0 ) {
			$per_page = 10;
		}
		$per_page = max( 1, min( 50, $per_page ) );

		$where = array( '1=1' );
		$args  = array();
		if ( Rowad_Roles::ROLE_TEACHER === $role ) {
			$where[] = 'cs.teacher_id = %d';
			$args[]  = get_current_user_id();
		}
		if ( $track ) {
			$where[] = 'c.track = %s';
			$args[]  = $track;
		}
		if ( in_array( $stage_key, array( 'kg', 'primary', 'intermediate', 'secondary' ), true ) ) {
			$where[] = 'c.stage_key = %s';
			$args[]  = $stage_key;
		}
		if ( '' !== $grade_code ) {
			$where[] = 'c.grade_code = %s';
			$args[]  = $grade_code;
		}
		if ( $class_id > 0 ) {
			$where[] = 'cs.class_id = %d';
			$args[]  = $class_id;
		}
		if ( '' !== $q ) {
			$like    = '%' . $wpdb->esc_like( $q ) . '%';
			$where[] = '(c.name LIKE %s OR s.name LIKE %s OR s.code LIKE %s OR u.display_name LIKE %s)';
			array_push( $args, $like, $like, $like, $like );
		}

		$where_sql = implode( ' AND ', $where );
		$from_sql  = "FROM {$t_cs} cs
		              INNER JOIN {$t_cl} c ON c.id = cs.class_id
		              INNER JOIN {$t_sub} s ON s.id = cs.subject_id
		              INNER JOIN {$wpdb->users} u ON u.ID = cs.teacher_id
		              WHERE {$where_sql}";

		if ( $page >= 1 ) {
			$total_sql = "SELECT COUNT(*) {$from_sql}";
			$total     = ! empty( $args )
				? (int) $wpdb->get_var( $wpdb->prepare( $total_sql, $args ) )
				: (int) $wpdb->get_var( $total_sql );
			$offset    = ( $page - 1 ) * $per_page;
			$list_sql  = "SELECT cs.*, c.name AS class_name, c.track, c.grade_code, c.stage_key,
			                     s.name AS subject_name, s.code AS subject_code, s.color_hex, s.weekly_periods,
			                     u.display_name AS teacher_name,
			                     COALESCE(sp_cnt.student_count, 0) AS student_count
			              FROM {$t_cs} cs
			              INNER JOIN {$t_cl} c ON c.id = cs.class_id
			              INNER JOIN {$t_sub} s ON s.id = cs.subject_id
			              INNER JOIN {$wpdb->users} u ON u.ID = cs.teacher_id
			              LEFT JOIN (SELECT class_id, COUNT(*) AS student_count FROM {$t_sp} WHERE enrollment_status = 'active' GROUP BY class_id) sp_cnt ON sp_cnt.class_id = cs.class_id
			              WHERE {$where_sql}
			              ORDER BY c.id DESC, s.name ASC
			              LIMIT %d OFFSET %d";
			$rows      = $wpdb->get_results(
				$wpdb->prepare( $list_sql, array_merge( $args, array( $per_page, $offset ) ) ),
				ARRAY_A
			);
			return rest_ensure_response(
				array(
					'items'       => $rows ? $rows : array(),
					'total'       => $total,
					'page'        => $page,
					'per_page'    => $per_page,
					'total_pages' => max( 1, (int) ceil( $total / $per_page ) ),
				)
			);
		}

		$sql = "SELECT cs.*, c.name AS class_name, c.track, c.grade_code, c.stage_key,
		               s.name AS subject_name, s.code AS subject_code, s.color_hex, s.weekly_periods,
		               u.display_name AS teacher_name,
		               COALESCE(sp_cnt.student_count, 0) AS student_count
		        FROM {$t_cs} cs
		        INNER JOIN {$t_cl} c ON c.id = cs.class_id
		        INNER JOIN {$t_sub} s ON s.id = cs.subject_id
		        INNER JOIN {$wpdb->users} u ON u.ID = cs.teacher_id
		        LEFT JOIN (SELECT class_id, COUNT(*) AS student_count FROM {$t_sp} WHERE enrollment_status = 'active' GROUP BY class_id) sp_cnt ON sp_cnt.class_id = cs.class_id
		        WHERE {$where_sql}
		        ORDER BY c.id DESC, s.name ASC";

		$rows = ! empty( $args ) ? $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A ) : $wpdb->get_results( $sql, ARRAY_A );
		return rest_ensure_response( $rows ? $rows : array() );
	}

	public static function assign_class_subject( WP_REST_Request $req ) {
		global $wpdb;
		$class_id   = (int) $req->get_param( 'class_id' );
		$subject_id = (int) $req->get_param( 'subject_id' );
		$teacher_id = (int) $req->get_param( 'teacher_id' );
		if ( ! $class_id || ! $subject_id || ! $teacher_id ) {
			return new WP_Error( 'invalid_assignment', 'يرجى اختيار الفصل والمادة والمعلم.', array( 'status' => 400 ) );
		}
		$teacher_user = get_userdata( $teacher_id );
		$teacher_role = $teacher_user ? Rowad_Roles::get_user_primary_role( $teacher_user ) : '';
		if ( ! in_array( $teacher_role, array( Rowad_Roles::ROLE_TEACHER, Rowad_Roles::ROLE_ADMIN ), true ) ) {
			return new WP_Error( 'invalid_teacher', 'المستخدم المحدد ليس معلماً معتمداً.', array( 'status' => 400 ) );
		}

		$t_cl  = Rowad_Database::table( 'classes' );
		$t_sub = Rowad_Database::table( 'subjects' );
		$cls   = $wpdb->get_row( $wpdb->prepare( "SELECT id, track, grade_code FROM {$t_cl} WHERE id = %d", $class_id ), ARRAY_A );
		$sub   = $wpdb->get_row( $wpdb->prepare( "SELECT id, track, grade_code, name, code FROM {$t_sub} WHERE id = %d", $subject_id ), ARRAY_A );
		if ( ! $cls || ! $sub ) {
			return new WP_Error( 'not_found', 'الفصل أو المادة غير موجودة.', array( 'status' => 404 ) );
		}
		if ( $cls['track'] !== $sub['track'] || ( '' !== (string) $sub['grade_code'] && '' !== (string) $cls['grade_code'] && $sub['grade_code'] !== $cls['grade_code'] ) ) {
			return new WP_Error( 'grade_mismatch', 'لا يمكن إسناد مادة تخص صفاً دراسياً أو مساراً مختلفاً عن هذا الفصل.', array( 'status' => 400 ) );
		}
		if ( Rowad_Roles::ROLE_TEACHER === $teacher_role ) {
			$sub_spec = self::infer_subject_specialty( $sub['name'], $sub['code'], $sub['grade_code'] );
			$t_specs  = self::get_teacher_specialties( $teacher_id );
			$t_track  = self::get_teacher_track( $teacher_id );
			if ( 'general' !== $sub_spec && ! empty( $t_specs ) && ! in_array( $sub_spec, $t_specs, true ) ) {
				$map       = self::get_specialty_map();
				$spec_name = isset( $map[ $sub_spec ] ) ? $map[ $sub_spec ]['label_ar'] : $sub_spec;
				return new WP_Error(
					'specialty_mismatch',
					sprintf( 'لا يمكن إسناد مادة «%1$s» لهذا المعلم لأن تخصصها المطلوب هو «%2$s» ولا يطابق تخصصات المعلم.', $sub['name'], $spec_name ),
					array( 'status' => 400 )
				);
			}
			if ( 'both' !== $t_track && $t_track !== $cls['track'] ) {
				return new WP_Error(
					'track_mismatch',
					'المعلم المحدد مخصص لمسار تعليمي مختلف عن مسار هذا الفصل.',
					array( 'status' => 400 )
				);
			}
		}
		$wpdb->replace(
			Rowad_Database::table( 'class_subjects' ),
			array(
				'class_id'   => $class_id,
				'subject_id' => $subject_id,
				'teacher_id' => $teacher_id,
			)
		);
		return rest_ensure_response( array( 'saved' => true ) );
	}

	public static function delete_class_subject( WP_REST_Request $req ) {
		global $wpdb;
		$wpdb->delete( Rowad_Database::table( 'class_subjects' ), array( 'id' => (int) $req['id'] ) );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	public static function get_users( WP_REST_Request $req ) {
		global $wpdb;
		$caller_role      = Rowad_Roles::get_user_primary_role();
		$role_filter      = sanitize_key( (string) $req->get_param( 'role' ) );
		$role_group       = sanitize_key( (string) $req->get_param( 'role_group' ) );
		$class_id         = (int) $req->get_param( 'class_id' );
		$track            = sanitize_key( (string) $req->get_param( 'track' ) );
		$specialty_filter = sanitize_key( (string) $req->get_param( 'specialty' ) );
		$t_track_filter   = sanitize_key( (string) $req->get_param( 'teacher_track' ) );
		$q                = sanitize_text_field( trim( (string) $req->get_param( 'q' ) ) );
		$req_limit   = (int) $req->get_param( 'limit' );
		$limit       = ( $req_limit > 0 ) ? min( 200, $req_limit ) : 200;

		$args = array(
			'orderby' => 'ID',
			'order'   => 'DESC',
			'number'  => $limit,
		);
		$allowed_roles = array(
			Rowad_Roles::ROLE_ADMIN,
			Rowad_Roles::ROLE_SCHEDULER,
			Rowad_Roles::ROLE_STUDENT_AFFAIRS,
			Rowad_Roles::ROLE_TEACHER,
			Rowad_Roles::ROLE_STUDENT,
			Rowad_Roles::ROLE_PARENT,
			Rowad_Roles::ROLE_BUS_DRIVER,
		);
		$staff_roles = array(
			Rowad_Roles::ROLE_ADMIN,
			Rowad_Roles::ROLE_SCHEDULER,
			Rowad_Roles::ROLE_STUDENT_AFFAIRS,
			Rowad_Roles::ROLE_TEACHER,
			Rowad_Roles::ROLE_BUS_DRIVER,
		);
		if ( Rowad_Roles::ROLE_SCHEDULER === $caller_role ) {
			$args['role'] = Rowad_Roles::ROLE_TEACHER;
		} elseif ( Rowad_Roles::ROLE_STUDENT_AFFAIRS === $caller_role ) {
			$affairs_roles = array( Rowad_Roles::ROLE_STUDENT, Rowad_Roles::ROLE_PARENT );
			if ( $role_filter && in_array( $role_filter, $affairs_roles, true ) ) {
				$args['role'] = $role_filter;
			} else {
				$args['role__in'] = $affairs_roles;
			}
		} elseif ( $role_filter && in_array( $role_filter, $allowed_roles, true ) ) {
			$args['role'] = $role_filter;
		} elseif ( 'staff' === $role_group ) {
			$args['role__in'] = $staff_roles;
		} else {
			$args['role__in'] = $allowed_roles;
		}

		$page        = (int) $req->get_param( 'page' );
		$per_page    = (int) $req->get_param( 'per_page' );
		if ( $per_page <= 0 ) {
			$per_page = 12;
		}
		$per_page = max( 1, min( 50, $per_page ) );

		if ( $page >= 1 ) {
			$t_sp     = Rowad_Database::table( 'student_profiles' );
			$cap_key  = $wpdb->get_blog_prefix() . 'capabilities';
			$where    = array();
			$sql_args = array();

			if ( ! empty( $args['role'] ) ) {
				$role_sql   = " INNER JOIN {$wpdb->usermeta} um ON um.user_id = u.ID AND um.meta_key = %s AND um.meta_value LIKE %s ";
				$sql_args[] = $cap_key;
				$sql_args[] = '%"' . $wpdb->esc_like( $args['role'] ) . '"%';
			} else {
				$cap_parts = array();
				foreach ( $args['role__in'] as $r_item ) {
					$cap_parts[] = 'um.meta_value LIKE %s';
					$sql_args[]  = '%"' . $wpdb->esc_like( $r_item ) . '"%';
				}
				array_unshift( $sql_args, $cap_key );
				$role_sql = " INNER JOIN {$wpdb->usermeta} um ON um.user_id = u.ID AND um.meta_key = %s AND (" . implode( ' OR ', $cap_parts ) . ') ';
			}

			if ( $class_id > 0 ) {
				$where[]    = 'sp.class_id = %d';
				$sql_args[] = $class_id;
			}
			if ( in_array( $track, array( 'national', 'international' ), true ) ) {
				$where[]    = 'sp.track = %s';
				$sql_args[] = $track;
			}
			if ( '' !== $q ) {
				$like     = '%' . $wpdb->esc_like( $q ) . '%';
				$where[]  = '(u.display_name LIKE %s OR u.user_login LIKE %s OR u.user_email LIKE %s OR sp.student_code LIKE %s OR sp.national_id LIKE %s OR sp.phone LIKE %s)';
				array_push( $sql_args, $like, $like, $like, $like, $like, $like );
			}

			$where_sql = ! empty( $where ) ? ( ' WHERE ' . implode( ' AND ', $where ) ) : '';
			$from_sql  = " FROM {$wpdb->users} u {$role_sql} LEFT JOIN {$t_sp} sp ON sp.user_id = u.ID {$where_sql} ";
			$total     = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT u.ID) {$from_sql}", $sql_args ) );
			$offset    = ( $page - 1 ) * $per_page;
			$page_ids  = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT u.ID {$from_sql} ORDER BY u.ID DESC LIMIT %d OFFSET %d",
					array_merge( $sql_args, array( $per_page, $offset ) )
				)
			);

			if ( empty( $page_ids ) ) {
				return rest_ensure_response(
					array(
						'items'       => array(),
						'total'       => $total,
						'page'        => $page,
						'per_page'    => $per_page,
						'total_pages' => max( 1, (int) ceil( $total / $per_page ) ),
					)
				);
			}

			$args['include'] = array_map( 'intval', $page_ids );
			$args['number']  = count( $page_ids );
			$args['orderby'] = 'include';
			unset( $args['order'], $args['role'], $args['role__in'] );
		} elseif ( '' !== $q ) {
			$t_sp     = Rowad_Database::table( 'student_profiles' );
			$like     = '%' . $wpdb->esc_like( $q ) . '%';
			$cap_key  = $wpdb->get_blog_prefix() . 'capabilities';
			$role_sql = '';
			$sql_args = array();

			if ( ! empty( $args['role'] ) ) {
				$role_sql   = " INNER JOIN {$wpdb->usermeta} um ON um.user_id = u.ID AND um.meta_key = %s AND um.meta_value LIKE %s ";
				$sql_args[] = $cap_key;
				$sql_args[] = '%"' . $wpdb->esc_like( $args['role'] ) . '"%';
			} elseif ( ! empty( $args['role__in'] ) ) {
				$cap_parts = array();
				foreach ( $args['role__in'] as $r_item ) {
					$cap_parts[] = 'um.meta_value LIKE %s';
					$sql_args[]  = '%"' . $wpdb->esc_like( $r_item ) . '"%';
				}
				array_unshift( $sql_args, $cap_key );
				$role_sql = " INNER JOIN {$wpdb->usermeta} um ON um.user_id = u.ID AND um.meta_key = %s AND (" . implode( ' OR ', $cap_parts ) . ') ';
			}

			array_push( $sql_args, $like, $like, $like, $like, $like, $like );
			$matched_ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT u.ID
					 FROM {$wpdb->users} u
					 {$role_sql}
					 LEFT JOIN {$t_sp} sp ON sp.user_id = u.ID
					 WHERE (u.display_name LIKE %s OR u.user_login LIKE %s OR u.user_email LIKE %s
					        OR sp.student_code LIKE %s OR sp.national_id LIKE %s OR sp.phone LIKE %s)
					 ORDER BY u.ID DESC
					 LIMIT %d",
					array_merge( $sql_args, array( min( 100, $limit ) ) )
				)
			);

			if ( empty( $matched_ids ) ) {
				return rest_ensure_response( array() );
			}
			$args['include'] = array_map( 'intval', $matched_ids );
		}

		$users       = get_users( $args );
		$student_ids = array();
		$teacher_ids = array();
		$roles_map   = array();
		foreach ( $users as $u ) {
			$r                   = Rowad_Roles::get_user_primary_role( $u );
			$roles_map[ $u->ID ] = $r;
			if ( Rowad_Roles::ROLE_STUDENT === $r ) {
				$student_ids[] = (int) $u->ID;
			} elseif ( Rowad_Roles::ROLE_TEACHER === $r ) {
				$teacher_ids[] = (int) $u->ID;
			}
		}

		$teacher_load_map = array();
		if ( ! empty( $teacher_ids ) ) {
			$t_tt  = Rowad_Database::table( 'timetable' );
			$t_ph  = implode( ',', array_fill( 0, count( $teacher_ids ), '%d' ) );
			$loads = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT teacher_id, COUNT(*) AS cnt FROM {$t_tt} WHERE teacher_id IN ({$t_ph}) GROUP BY teacher_id",
					$teacher_ids
				),
				ARRAY_A
			);
			foreach ( (array) $loads as $ld ) {
				$teacher_load_map[ (int) $ld['teacher_id'] ] = (int) $ld['cnt'];
			}
		}

		$profiles_map = array();
		if ( ! empty( $student_ids ) ) {
			global $wpdb;
			$t_sp         = Rowad_Database::table( 'student_profiles' );
			$t_cl         = Rowad_Database::table( 'classes' );
			$placeholders = implode( ',', array_fill( 0, count( $student_ids ), '%d' ) );
			$prof_rows    = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT sp.*, c.name AS class_name, c.grade_level, c.track AS class_track
					 FROM {$t_sp} sp
					 LEFT JOIN {$t_cl} c ON c.id = sp.class_id
					 WHERE sp.user_id IN ({$placeholders})",
					$student_ids
				),
				ARRAY_A
			);
			foreach ( (array) $prof_rows as $pr ) {
				$profiles_map[ (int) $pr['user_id'] ] = $pr;
			}
		}

		$spec_map = self::get_specialty_map();
		$out      = array();
		foreach ( $users as $u ) {
			$item = array(
				'id'           => (int) $u->ID,
				'username'     => $u->user_login,
				'display_name' => $u->display_name,
				'email'        => $u->user_email,
				'role'         => $roles_map[ $u->ID ],
			);
			if ( Rowad_Roles::ROLE_STUDENT === $item['role'] ) {
				$item['profile'] = $profiles_map[ (int) $u->ID ] ?? null;
			} elseif ( Rowad_Roles::ROLE_TEACHER === $item['role'] ) {
				$t_specs   = self::get_teacher_specialties( (int) $u->ID );
				$t_trk     = self::get_teacher_track( (int) $u->ID );
				$labels_ar = array();
				$labels_en = array();
				foreach ( $t_specs as $sk ) {
					if ( isset( $spec_map[ $sk ] ) ) {
						$labels_ar[] = $spec_map[ $sk ]['label_ar'];
						$labels_en[] = $spec_map[ $sk ]['label_en'];
					}
				}
				if ( '' !== $specialty_filter && 'general' !== $specialty_filter && ! in_array( $specialty_filter, $t_specs, true ) ) {
					continue;
				}
				if ( in_array( $t_track_filter, array( 'national', 'international' ), true ) && 'both' !== $t_trk && $t_trk !== $t_track_filter ) {
					continue;
				}
				$item['specialties']         = $t_specs;
				$item['specialty_labels_ar'] = $labels_ar;
				$item['specialty_labels_en'] = $labels_en;
				$item['teacher_track']       = $t_trk;
				$item['weekly_periods']      = $teacher_load_map[ (int) $u->ID ] ?? 0;
			} elseif ( '' !== $specialty_filter || in_array( $t_track_filter, array( 'national', 'international' ), true ) ) {
				continue;
			}
			$out[] = $item;
		}
		if ( $page >= 1 ) {
			return rest_ensure_response(
				array(
					'items'       => $out,
					'total'       => ( '' !== $specialty_filter || in_array( $t_track_filter, array( 'national', 'international' ), true ) ) ? count( $out ) : $total,
					'page'        => $page,
					'per_page'    => $per_page,
					'total_pages' => max( 1, (int) ceil( ( ( '' !== $specialty_filter || in_array( $t_track_filter, array( 'national', 'international' ), true ) ) ? count( $out ) : $total ) / $per_page ) ),
				)
			);
		}
		return rest_ensure_response( $out );
	}

	public static function create_user( WP_REST_Request $req ) {
		global $wpdb;
		$username = sanitize_user( (string) $req->get_param( 'username' ) );
		$email    = sanitize_email( (string) $req->get_param( 'email' ) );
		$name     = sanitize_text_field( (string) $req->get_param( 'display_name' ) );
		$password = (string) $req->get_param( 'password' );
		$role     = sanitize_key( (string) $req->get_param( 'role' ) );

		$valid_roles = array(
			Rowad_Roles::ROLE_ADMIN,
			Rowad_Roles::ROLE_SCHEDULER,
			Rowad_Roles::ROLE_STUDENT_AFFAIRS,
			Rowad_Roles::ROLE_TEACHER,
			Rowad_Roles::ROLE_STUDENT,
			Rowad_Roles::ROLE_PARENT,
			Rowad_Roles::ROLE_BUS_DRIVER,
		);

		if ( '' === $username || '' === $email || '' === $name || ! in_array( $role, $valid_roles, true ) ) {
			return new WP_Error( 'invalid_user', 'جميع حقول المستخدم الأساسية مطلوبة.', array( 'status' => 400 ) );
		}

		$t_sp = Rowad_Database::table( 'student_profiles' );
		$code = sanitize_text_field( (string) $req->get_param( 'student_code' ) );
		if ( Rowad_Roles::ROLE_STUDENT === $role && '' !== $code ) {
			if ( $wpdb->get_var( $wpdb->prepare( "SELECT user_id FROM {$t_sp} WHERE student_code = %s LIMIT 1", $code ) ) ) {
				return new WP_Error( 'duplicate_code', 'الرقم الأكاديمي مسجل لطالب آخر بالفعل.', array( 'status' => 409 ) );
			}
		}

		$uid = wp_insert_user(
			array(
				'user_login'   => $username,
				'user_email'   => $email,
				'display_name' => $name,
				'user_pass'    => $password ? $password : wp_generate_password( 12 ),
				'role'         => $role,
			)
		);

		if ( is_wp_error( $uid ) ) {
			return new WP_Error( 'user_create_failed', $uid->get_error_message(), array( 'status' => 400 ) );
		}

		if ( Rowad_Roles::ROLE_TEACHER === $role ) {
			$t_specs = self::sanitize_specialties( $req->get_param( 'specialties' ) );
			if ( ! empty( $t_specs ) ) {
				update_user_meta( (int) $uid, self::META_TEACHER_SPECIALTIES, $t_specs );
			}
			$t_trk = sanitize_key( (string) $req->get_param( 'teacher_track' ) );
			if ( ! in_array( $t_trk, array( 'national', 'international', 'both' ), true ) ) {
				$t_trk = 'both';
			}
			update_user_meta( (int) $uid, self::META_TEACHER_TRACK, $t_trk );
		}

		if ( Rowad_Roles::ROLE_STUDENT === $role ) {
			if ( '' === $code ) {
				$code = 'RAO-' . gmdate( 'Y' ) . '-' . $uid;
			}
			$bus_id   = $req->get_param( 'bus_id' ) ? (int) $req->get_param( 'bus_id' ) : null;
			$bus_plan = Rowad_REST_Student_Affairs::sanitize_bus_plan( (string) $req->get_param( 'bus_plan' ), $bus_id );
			if ( 'none' === $bus_plan ) {
				$bus_id = null;
			}
			$saved = $wpdb->replace(
				$t_sp,
				array(
					'user_id'       => (int) $uid,
					'track'         => self::sanitize_track( (string) $req->get_param( 'track' ) ),
					'student_code'  => $code,
					'class_id'      => (int) $req->get_param( 'class_id' ),
					'bus_id'        => $bus_id,
					'bus_plan'      => $bus_plan,
					'bus_stop_name' => sanitize_text_field( (string) $req->get_param( 'bus_stop_name' ) ),
				)
			);
			if ( false === $saved ) {
				require_once ABSPATH . 'wp-admin/includes/user.php';
				wp_delete_user( (int) $uid );
				return new WP_Error( 'db_error', 'تعذر إنشاء ملف الطالب في قاعدة البيانات.', array( 'status' => 500 ) );
			}
		}

		delete_transient( self::ADMIN_OVERVIEW_TRANSIENT );
		return rest_ensure_response( array( 'id' => (int) $uid ) );
	}

	public static function get_parent_links( WP_REST_Request $req ) {
		global $wpdb;
		$t_ps     = Rowad_Database::table( 'parent_students' );
		$t_sp     = Rowad_Database::table( 'student_profiles' );
		$page     = (int) $req->get_param( 'page' );
		$per_page = (int) $req->get_param( 'per_page' );
		if ( $per_page <= 0 ) {
			$per_page = 12;
		}
		$per_page = max( 1, min( 50, $per_page ) );
		$q        = sanitize_text_field( trim( (string) $req->get_param( 'q' ) ) );
		$track    = sanitize_key( (string) $req->get_param( 'track' ) );

		$where  = array( '1=1' );
		$params = array();
		if ( in_array( $track, array( 'national', 'international' ), true ) ) {
			$where[]  = 'sp.track = %s';
			$params[] = $track;
		}
		if ( '' !== $q ) {
			$like    = '%' . $wpdb->esc_like( $q ) . '%';
			$where[] = '(p.display_name LIKE %s OR p.user_login LIKE %s OR s.display_name LIKE %s OR s.user_login LIKE %s OR sp.student_code LIKE %s)';
			array_push( $params, $like, $like, $like, $like, $like );
		}

		$where_sql = implode( ' AND ', $where );
		$from_sql  = "FROM {$t_ps} ps
		              INNER JOIN {$wpdb->users} p ON p.ID = ps.parent_user_id
		              INNER JOIN {$wpdb->users} s ON s.ID = ps.student_user_id
		              LEFT JOIN {$t_sp} sp ON sp.user_id = ps.student_user_id
		              WHERE {$where_sql}";

		if ( $page >= 1 ) {
			$total_sql = "SELECT COUNT(*) {$from_sql}";
			$total     = ! empty( $params )
				? (int) $wpdb->get_var( $wpdb->prepare( $total_sql, $params ) )
				: (int) $wpdb->get_var( $total_sql );
			$offset    = ( $page - 1 ) * $per_page;
			$list_sql  = "SELECT ps.*, p.display_name AS parent_name, s.display_name AS student_name, sp.student_code, sp.track
			              {$from_sql}
			              ORDER BY ps.id DESC
			              LIMIT %d OFFSET %d";
			$rows      = $wpdb->get_results(
				$wpdb->prepare( $list_sql, array_merge( $params, array( $per_page, $offset ) ) ),
				ARRAY_A
			);
			return rest_ensure_response(
				array(
					'items'       => $rows ? $rows : array(),
					'total'       => $total,
					'page'        => $page,
					'per_page'    => $per_page,
					'total_pages' => max( 1, (int) ceil( $total / $per_page ) ),
				)
			);
		}

		$list_sql = "SELECT ps.*, p.display_name AS parent_name, s.display_name AS student_name, sp.student_code, sp.track
		             {$from_sql}
		             ORDER BY ps.id DESC
		             LIMIT 200";
		$rows     = ! empty( $params )
			? $wpdb->get_results( $wpdb->prepare( $list_sql, $params ), ARRAY_A )
			: $wpdb->get_results( $list_sql, ARRAY_A );
		return rest_ensure_response( $rows ? $rows : array() );
	}

	public static function create_parent_link( WP_REST_Request $req ) {
		global $wpdb;
		$parent_id  = (int) $req->get_param( 'parent_user_id' );
		$student_id = (int) $req->get_param( 'student_user_id' );
		$rel        = sanitize_key( (string) $req->get_param( 'relationship' ) ?: 'father' );
		if ( ! $parent_id || ! $student_id ) {
			return new WP_Error( 'invalid_link', 'يرجى اختيار ولي الأمر والطالب.', array( 'status' => 400 ) );
		}
		$p_user = get_userdata( $parent_id );
		$s_user = get_userdata( $student_id );
		if ( ! $p_user || Rowad_Roles::ROLE_PARENT !== Rowad_Roles::get_user_primary_role( $p_user ) ) {
			return new WP_Error( 'invalid_parent', 'المستخدم المختار لا يملك صلاحية ولي أمر.', array( 'status' => 400 ) );
		}
		if ( ! $s_user || Rowad_Roles::ROLE_STUDENT !== Rowad_Roles::get_user_primary_role( $s_user ) ) {
			return new WP_Error( 'invalid_student', 'المستخدم المختار لا يملك صلاحية طالب.', array( 'status' => 400 ) );
		}
		$wpdb->replace(
			Rowad_Database::table( 'parent_students' ),
			array(
				'parent_user_id'  => $parent_id,
				'student_user_id' => $student_id,
				'relationship'    => $rel,
			)
		);
		delete_transient( self::ADMIN_OVERVIEW_TRANSIENT );
		return rest_ensure_response( array( 'saved' => true ) );
	}

	public static function delete_parent_link( WP_REST_Request $req ) {
		global $wpdb;
		$wpdb->delete( Rowad_Database::table( 'parent_students' ), array( 'id' => (int) $req['id'] ) );
		delete_transient( self::ADMIN_OVERVIEW_TRANSIENT );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	public static function get_buses() {
		global $wpdb;
		$t_buses = Rowad_Database::table( 'buses' );
		$t_sp    = Rowad_Database::table( 'student_profiles' );
		$rows    = $wpdb->get_results(
			"SELECT b.*, COALESCE(sp_b.assigned_students, 0) AS assigned_students
			 FROM {$t_buses} b
			 LEFT JOIN (SELECT sp.bus_id, COUNT(*) AS assigned_students FROM {$t_sp} sp INNER JOIN {$wpdb->users} u ON u.ID = sp.user_id WHERE sp.bus_id IS NOT NULL AND sp.enrollment_status = 'active' GROUP BY sp.bus_id) sp_b ON sp_b.bus_id = b.id
			 ORDER BY b.id DESC",
			ARRAY_A
		);
		return rest_ensure_response( $rows ? $rows : array() );
	}

	public static function create_bus( WP_REST_Request $req ) {
		global $wpdb;
		$bus_number = sanitize_text_field( (string) $req->get_param( 'bus_number' ) );
		$route_name = sanitize_text_field( (string) $req->get_param( 'route_name' ) );
		if ( '' === $bus_number || '' === $route_name ) {
			return new WP_Error( 'invalid_bus', 'رقم الحافلة واسم المسار مطلوبان.', array( 'status' => 400 ) );
		}

		$driver_id = $req->get_param( 'driver_user_id' ) ? (int) $req->get_param( 'driver_user_id' ) : null;
		$driver_name = sanitize_text_field( (string) $req->get_param( 'driver_name' ) );
		if ( $driver_id && '' === $driver_name ) {
			$u = get_userdata( $driver_id );
			$driver_name = $u ? $u->display_name : 'سائق';
		}

		$default_waypoints = array(
			array( 'lat' => 24.7905, 'lng' => 46.7845, 'label' => 'مدارس رواد الأمراء — مخرج 9' ),
			array( 'lat' => 24.7960, 'lng' => 46.7780, 'label' => 'محطة إشبيلية الوسطى' ),
			array( 'lat' => 24.8025, 'lng' => 46.7720, 'label' => 'نقطة التجمع النهائية' ),
		);

		$wpdb->insert(
			Rowad_Database::table( 'buses' ),
			array(
				'track'                => self::sanitize_track( (string) $req->get_param( 'track' ) ),
				'bus_number'           => $bus_number,
				'plate_number'         => sanitize_text_field( (string) $req->get_param( 'plate_number' ) ),
				'driver_user_id'       => $driver_id,
				'driver_name'          => $driver_name ?: 'مشرف النقل',
				'driver_phone'         => sanitize_text_field( (string) $req->get_param( 'driver_phone' ) ),
				'route_name'           => $route_name,
				'route_waypoints_json' => wp_json_encode( $default_waypoints ),
				'status'               => 'idle',
				'current_lat'          => 24.7905,
				'current_lng'          => 46.7845,
			)
		);
		delete_transient( self::ADMIN_OVERVIEW_TRANSIENT );
		return rest_ensure_response( array( 'id' => (int) $wpdb->insert_id ) );
	}

	public static function delete_bus( WP_REST_Request $req ) {
		global $wpdb;
		$bus_id = (int) $req['id'];
		$t_sp   = Rowad_Database::table( 'student_profiles' );
		$in_use = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_sp} WHERE bus_id = %d", $bus_id ) );
		if ( $in_use > 0 ) {
			return new WP_Error(
				'bus_in_use',
				'لا يمكن حذف الحافلة لوجود طلاب مسجلين عليها؛ يرجى نقل الطلاب أو تعديل خطتهم أولاً.',
				array( 'status' => 409 )
			);
		}
		$wpdb->delete( Rowad_Database::table( 'buses' ), array( 'id' => $bus_id ) );
		delete_transient( self::ADMIN_OVERVIEW_TRANSIENT );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * GET /account/me — Logged-in user's own account & recovery email summary.
	 */
	public static function get_my_account() {
		$user = wp_get_current_user();
		if ( ! $user || ! $user->ID ) {
			return new WP_Error( 'rowad_unauthorized', 'يرجى تسجيل الدخول أولاً.', array( 'status' => 401 ) );
		}
		return rest_ensure_response(
			array(
				'id'           => (int) $user->ID,
				'username'     => $user->user_login,
				'display_name' => $user->display_name,
				'email'        => $user->user_email,
				'role'         => Rowad_Roles::get_user_primary_role( $user ),
			)
		);
	}

	/**
	 * POST /account/me — Allow any logged-in user to save/update recovery email & change own password.
	 */
	public static function update_my_account( WP_REST_Request $req ) {
		$user = wp_get_current_user();
		$uid  = (int) $user->ID;
		if ( ! $uid ) {
			return new WP_Error( 'rowad_unauthorized', 'يرجى تسجيل الدخول أولاً.', array( 'status' => 401 ) );
		}

		$raw_email     = trim( (string) $req->get_param( 'email' ) );
		$new_pass      = (string) $req->get_param( 'new_password' );
		$current_pass  = (string) $req->get_param( 'current_password' );
		$did_email     = false;
		$did_pass      = false;

		if ( '' !== $raw_email ) {
			$email = sanitize_email( $raw_email );
			if ( ! is_email( $email ) ) {
				return new WP_Error( 'rowad_invalid_email', 'صيغة البريد الإلكتروني غير صحيحة.', array( 'status' => 400 ) );
			}
			$owner = email_exists( $email );
			if ( $owner && (int) $owner !== $uid ) {
				return new WP_Error( 'rowad_email_taken', 'هذا البريد الإلكتروني مرتبط بحساب آخر بالفعل.', array( 'status' => 409 ) );
			}
			if ( strtolower( $email ) !== strtolower( (string) $user->user_email ) ) {
				$up = wp_update_user(
					array(
						'ID'         => $uid,
						'user_email' => $email,
					)
				);
				if ( is_wp_error( $up ) ) {
					return $up;
				}
				$did_email = true;
			}
		}

		if ( '' !== $new_pass ) {
			if ( '' === $current_pass || ! wp_check_password( $current_pass, $user->user_pass, $uid ) ) {
				return new WP_Error( 'rowad_bad_current_password', 'كلمة المرور الحالية غير صحيحة.', array( 'status' => 403 ) );
			}
			if ( strlen( $new_pass ) < 8 ) {
				return new WP_Error( 'rowad_weak_password', 'كلمة المرور الجديدة يجب أن تتكون من 8 أحرف على الأقل.', array( 'status' => 400 ) );
			}
			wp_set_password( $new_pass, $uid );
			wp_set_auth_cookie( $uid, true, is_ssl() );
			$did_pass = true;
		}

		if ( $did_email ) {
			Rowad_REST_Student_Affairs::log_audit( 'account_email_updated', 'user', $uid, null, array( 'by' => 'self' ) );
		}
		if ( $did_pass ) {
			Rowad_REST_Student_Affairs::log_audit( 'account_password_changed', 'user', $uid, null, array( 'by' => 'self' ) );
		}

		$fresh = get_userdata( $uid );
		return rest_ensure_response(
			array(
				'saved'        => true,
				'id'           => $uid,
				'username'     => $fresh->user_login,
				'display_name' => $fresh->display_name,
				'email'        => $fresh->user_email,
			)
		);
	}

	/**
	 * POST /users/{id}/credentials — Admin or Student Affairs (students/parents only) updates username, email, or password.
	 */
	public static function update_user_credentials( WP_REST_Request $req ) {
		global $wpdb;
		$target_id = (int) $req['id'];
		$target    = get_userdata( $target_id );
		if ( ! $target ) {
			return new WP_Error( 'rowad_user_not_found', 'المستخدم غير موجود.', array( 'status' => 404 ) );
		}

		if ( user_can( $target_id, 'manage_options' ) && ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'rowad_forbidden_admin', 'لا يمكن تعديل بيانات مدير النظام الأعلى.', array( 'status' => 403 ) );
		}

		$actor_role  = Rowad_Roles::get_user_primary_role();
		$target_role = Rowad_Roles::get_user_primary_role( $target );
		if ( Rowad_Roles::ROLE_STUDENT_AFFAIRS === $actor_role && ! in_array( $target_role, array( Rowad_Roles::ROLE_STUDENT, Rowad_Roles::ROLE_PARENT ), true ) ) {
			return new WP_Error( 'rowad_forbidden_scope', 'صلاحية شؤون الطلاب تقتصر على تعديل بيانات الطلاب وأولياء الأمور فقط.', array( 'status' => 403 ) );
		}

		$raw_username = trim( (string) $req->get_param( 'username' ) );
		$raw_email    = trim( (string) $req->get_param( 'email' ) );
		$gen_flag     = ( '1' === sanitize_key( (string) $req->get_param( 'generate_password' ) ) );
		$new_pass     = (string) $req->get_param( 'new_password' );

		$username_changed = false;
		$email_changed    = false;
		$password_reset   = false;
		$generated_pass   = '';

		if ( '' !== $raw_username && $raw_username !== $target->user_login ) {
			$new_login = sanitize_user( $raw_username, true );
			$len       = strlen( $new_login );
			if ( $len < 3 || $len > 60 || ! validate_username( $new_login ) ) {
				return new WP_Error( 'rowad_invalid_username', 'اسم المستخدم غير صالح (يجب أن يكون 3 إلى 60 حرفاً باللغة الإنجليزية والأرقام).', array( 'status' => 400 ) );
			}
			$existing_uid = username_exists( $new_login );
			if ( $existing_uid && (int) $existing_uid !== $target_id ) {
				return new WP_Error( 'rowad_username_taken', 'اسم المستخدم مسجل بالفعل لمستخدم آخر.', array( 'status' => 409 ) );
			}
			$res = $wpdb->update(
				$wpdb->users,
				array(
					'user_login'    => $new_login,
					'user_nicename' => sanitize_title( $new_login ),
				),
				array( 'ID' => $target_id ),
				array( '%s', '%s' ),
				array( '%d' )
			);
			if ( false === $res ) {
				return new WP_Error( 'rowad_db_error', 'تعذر تحديث اسم المستخدم في قاعدة البيانات.', array( 'status' => 500 ) );
			}
			clean_user_cache( $target_id );
			$username_changed = true;
		}

		if ( '' !== $raw_email ) {
			$email = sanitize_email( $raw_email );
			if ( ! is_email( $email ) ) {
				return new WP_Error( 'rowad_invalid_email', 'البريد الإلكتروني غير صالح.', array( 'status' => 400 ) );
			}
			$owner = email_exists( $email );
			if ( $owner && (int) $owner !== $target_id ) {
				return new WP_Error( 'rowad_email_taken', 'البريد الإلكتروني مستخدم من حساب آخر.', array( 'status' => 409 ) );
			}
			if ( strtolower( $email ) !== strtolower( (string) $target->user_email ) ) {
				$up = wp_update_user(
					array(
						'ID'         => $target_id,
						'user_email' => $email,
					)
				);
				if ( is_wp_error( $up ) ) {
					return $up;
				}
				$email_changed = true;
			}
		}

		if ( $gen_flag ) {
			$generated_pass = wp_generate_password( 12, false, false );
			wp_set_password( $generated_pass, $target_id );
			$password_reset = true;
		} elseif ( '' !== $new_pass ) {
			if ( strlen( $new_pass ) < 8 ) {
				return new WP_Error( 'rowad_weak_password', 'كلمة المرور يجب أن تتكون من 8 أحرف على الأقل.', array( 'status' => 400 ) );
			}
			wp_set_password( $new_pass, $target_id );
			$password_reset = true;
		}

		if ( ! $username_changed && ! $email_changed && ! $password_reset ) {
			return new WP_Error( 'rowad_no_changes', 'لم يتم إدخال أي تغييرات جديدة للحفظ.', array( 'status' => 400 ) );
		}

		if ( $password_reset ) {
			if ( $target_id === get_current_user_id() ) {
				wp_set_auth_cookie( $target_id, true, is_ssl() );
			} elseif ( class_exists( 'WP_Session_Tokens' ) ) {
				WP_Session_Tokens::get_instance( $target_id )->destroy_all();
			}
		}

		Rowad_REST_Student_Affairs::log_audit(
			'credentials_updated',
			'user',
			$target_id,
			( Rowad_Roles::ROLE_STUDENT === $target_role ) ? $target_id : null,
			array(
				'username_changed' => $username_changed,
				'email_changed'    => $email_changed,
				'password_reset'   => $password_reset,
			)
		);

		$fresh = get_userdata( $target_id );
		return rest_ensure_response(
			array(
				'saved'              => true,
				'generated_password' => $generated_pass,
				'user'               => array(
					'id'           => $target_id,
					'username'     => $fresh->user_login,
					'email'        => $fresh->user_email,
					'display_name' => $fresh->display_name,
				),
			)
		);
	}
}
