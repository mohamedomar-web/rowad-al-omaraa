<?php
/**
 * Attendance REST API: Class batch roster marking & student history reports.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rowad_REST_Attendance extends Rowad_REST_Base {

	public static function register() {
		$staff_perm = function () {
			return self::check_roles( array( Rowad_Roles::ROLE_ADMIN, Rowad_Roles::ROLE_TEACHER ) );
		};

		register_rest_route( self::NS, '/attendance/roster', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_roster' ),
			'permission_callback' => $staff_perm,
		) );

		register_rest_route( self::NS, '/attendance/batch', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'save_batch' ),
			'permission_callback' => $staff_perm,
		) );

		register_rest_route( self::NS, '/attendance/student/(?P<id>\d+)', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_student_attendance' ),
			'permission_callback' => function ( WP_REST_Request $req ) {
				$perm = self::check_roles( array(
					Rowad_Roles::ROLE_ADMIN,
					Rowad_Roles::ROLE_TEACHER,
					Rowad_Roles::ROLE_STUDENT,
					Rowad_Roles::ROLE_PARENT,
				) );
				if ( is_wp_error( $perm ) ) {
					return $perm;
				}
				if ( ! self::can_view_student( (int) $req['id'] ) ) {
					return new WP_Error( 'forbidden', 'غير مصرح لك بعرض سجل حضور هذا الطالب.', array( 'status' => 403 ) );
				}
				return true;
			},
		) );
	}

	public static function get_roster( WP_REST_Request $req ) {
		global $wpdb;
		$class_id = (int) $req->get_param( 'class_id' );
		$date     = sanitize_text_field( (string) $req->get_param( 'date' ) ?: current_time( 'Y-m-d' ) );

		if ( ! $class_id ) {
			return new WP_Error( 'missing_class', 'يرجى اختيار الفصل.', array( 'status' => 400 ) );
		}
		if ( Rowad_Roles::ROLE_TEACHER === Rowad_Roles::get_user_primary_role() && ! self::teacher_owns_class( get_current_user_id(), $class_id ) ) {
			return new WP_Error( 'forbidden', 'غير مصرح لك بعرض حضور فصل غير مسند لك.', array( 'status' => 403 ) );
		}

		$t_sp  = Rowad_Database::table( 'student_profiles' );
		$t_att = Rowad_Database::table( 'attendance' );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT sp.user_id AS student_user_id, sp.student_code, u.display_name,
				        COALESCE(a.status, 'present') AS status, COALESCE(a.notes, '') AS notes
				 FROM {$t_sp} sp
				 INNER JOIN {$wpdb->users} u ON u.ID = sp.user_id
				 LEFT JOIN {$t_att} a ON a.student_user_id = sp.user_id AND a.attendance_date = %s
				 WHERE sp.class_id = %d AND sp.enrollment_status = 'active'
				 ORDER BY u.display_name ASC",
				$date,
				$class_id
			),
			ARRAY_A
		);

		return rest_ensure_response(
			array(
				'class_id' => $class_id,
				'date'     => $date,
				'students' => $rows ? $rows : array(),
			)
		);
	}

	public static function save_batch( WP_REST_Request $req ) {
		global $wpdb;
		$class_id = (int) $req->get_param( 'class_id' );
		$date     = sanitize_text_field( (string) $req->get_param( 'date' ) ?: current_time( 'Y-m-d' ) );
		$records  = $req->get_param( 'records' );

		if ( ! $class_id || ! is_array( $records ) ) {
			return new WP_Error( 'invalid_batch', 'بيانات الحضور غير صالحة.', array( 'status' => 400 ) );
		}
		if ( Rowad_Roles::ROLE_TEACHER === Rowad_Roles::get_user_primary_role() && ! self::teacher_owns_class( get_current_user_id(), $class_id ) ) {
			return new WP_Error( 'forbidden', 'غير مصرح لك بتسجيل حضور فصل غير مسند لك.', array( 'status' => 403 ) );
		}

		$t_att     = Rowad_Database::table( 'attendance' );
		$t_sp      = Rowad_Database::table( 'student_profiles' );
		$valid_col = $wpdb->get_col(
			$wpdb->prepare( "SELECT user_id FROM {$t_sp} WHERE class_id = %d AND enrollment_status = 'active'", $class_id )
		);
		$valid_ids = $valid_col ? array_flip( array_map( 'intval', $valid_col ) ) : array();
		$allowed   = array( 'present', 'absent', 'late', 'excused' );
		$uid       = get_current_user_id();
		$saved     = 0;

		foreach ( $records as $rec ) {
			$sid    = isset( $rec['student_user_id'] ) ? (int) $rec['student_user_id'] : 0;
			$status = isset( $rec['status'] ) ? sanitize_key( (string) $rec['status'] ) : 'present';
			$notes  = isset( $rec['notes'] ) ? sanitize_text_field( (string) $rec['notes'] ) : '';
			if ( ! $sid || ! isset( $valid_ids[ $sid ] ) || ! in_array( $status, $allowed, true ) ) {
				continue;
			}
			$wpdb->replace(
				$t_att,
				array(
					'student_user_id' => $sid,
					'class_id'        => $class_id,
					'attendance_date' => $date,
					'status'          => $status,
					'notes'           => $notes,
					'recorded_by'     => $uid,
					'recorded_at'     => current_time( 'mysql' ),
				)
			);
			$saved++;
		}

		return rest_ensure_response( array( 'saved_count' => $saved ) );
	}

	public static function get_student_attendance( WP_REST_Request $req ) {
		global $wpdb;
		$student_id = (int) $req['id'];
		$t_att      = Rowad_Database::table( 'attendance' );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT attendance_date, status, notes, recorded_at
				 FROM {$t_att}
				 WHERE student_user_id = %d
				 ORDER BY attendance_date DESC
				 LIMIT 90",
				$student_id
			),
			ARRAY_A
		);

		$summary = array(
			'present' => 0,
			'absent'  => 0,
			'late'    => 0,
			'excused' => 0,
			'total'   => 0,
			'rate'    => 100,
		);

		foreach ( (array) $rows as $r ) {
			$st = $r['status'];
			if ( isset( $summary[ $st ] ) ) {
				$summary[ $st ]++;
			}
			$summary['total']++;
		}

		if ( $summary['total'] > 0 ) {
			$attended        = $summary['present'] + $summary['late'];
			$summary['rate'] = round( ( $attended / $summary['total'] ) * 100, 1 );
		}

		return rest_ensure_response(
			array(
				'summary' => $summary,
				'records' => $rows ? $rows : array(),
			)
		);
	}
}
