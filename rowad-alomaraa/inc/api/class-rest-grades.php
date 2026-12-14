<?php
/**
 * Gradebook & Transcript REST API.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rowad_REST_Grades extends Rowad_REST_Base {

	public static function register() {
		register_rest_route( self::NS, '/grades/student/(?P<id>\d+)', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_student_grades' ),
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
					return new WP_Error( 'forbidden', 'غير مصرح لك بعرض درجات هذا الطالب.', array( 'status' => 403 ) );
				}
				return true;
			},
		) );

		register_rest_route( self::NS, '/grades', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'add_grade' ),
			'permission_callback' => function () {
				return self::check_roles( array( Rowad_Roles::ROLE_ADMIN, Rowad_Roles::ROLE_TEACHER ) );
			},
		) );

		register_rest_route( self::NS, '/grades/(?P<id>\d+)', array(
			'methods'             => 'DELETE',
			'callback'            => array( __CLASS__, 'delete_grade' ),
			'permission_callback' => function () {
				return self::check_roles( array( Rowad_Roles::ROLE_ADMIN, Rowad_Roles::ROLE_TEACHER ) );
			},
		) );

		register_rest_route( self::NS, '/student/subjects', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_student_subjects' ),
			'permission_callback' => function () {
				return self::check_roles( array(
					Rowad_Roles::ROLE_ADMIN,
					Rowad_Roles::ROLE_STUDENT_AFFAIRS,
					Rowad_Roles::ROLE_STUDENT,
					Rowad_Roles::ROLE_PARENT,
				) );
			},
		) );
	}

	public static function get_student_grades( WP_REST_Request $req ) {
		global $wpdb;
		$student_id = (int) $req['id'];
		$t_gr       = Rowad_Database::table( 'grades' );
		$t_sub      = Rowad_Database::table( 'subjects' );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT g.*, s.name AS subject_name, s.code AS subject_code, s.color_hex
				 FROM {$t_gr} g
				 INNER JOIN {$t_sub} s ON s.id = g.subject_id
				 WHERE g.student_user_id = %d
				 ORDER BY g.recorded_at DESC, g.id DESC",
				$student_id
			),
			ARRAY_A
		);

		$total_score = 0.0;
		$total_max   = 0.0;
		$by_subject  = array();

		foreach ( (array) $rows as $r ) {
			$total_score += (float) $r['score'];
			$total_max   += (float) $r['max_score'];
			$sid = (int) $r['subject_id'];
			if ( ! isset( $by_subject[ $sid ] ) ) {
				$by_subject[ $sid ] = array(
					'subject_name' => $r['subject_name'],
					'score'        => 0.0,
					'max_score'    => 0.0,
				);
			}
			$by_subject[ $sid ]['score']     += (float) $r['score'];
			$by_subject[ $sid ]['max_score'] += (float) $r['max_score'];
		}

		$overall_pct = ( $total_max > 0 ) ? round( ( $total_score / $total_max ) * 100, 1 ) : 0;

		return rest_ensure_response(
			array(
				'overall_percent' => $overall_pct,
				'overall_letter'  => self::compute_grade_letter( $total_score, $total_max ),
				'total_score'     => $total_score,
				'total_max'       => $total_max,
				'by_subject'      => array_values( $by_subject ),
				'records'         => $rows ? $rows : array(),
			)
		);
	}

	public static function add_grade( WP_REST_Request $req ) {
		global $wpdb;
		$student_id = (int) $req->get_param( 'student_user_id' );
		$subject_id = (int) $req->get_param( 'subject_id' );
		$title      = sanitize_text_field( (string) $req->get_param( 'assessment_title' ) );
		$score      = (float) $req->get_param( 'score' );
		$max_score  = max( 1.0, (float) ( $req->get_param( 'max_score' ) ?: 20 ) );

		if ( ! $student_id || ! $subject_id || '' === $title ) {
			return new WP_Error( 'invalid_grade', 'بيانات التقييم والدرجة غير مكتملة.', array( 'status' => 400 ) );
		}

		$prof = self::get_student_profile( $student_id );
		if ( ! $prof || empty( $prof['class_id'] ) ) {
			return new WP_Error( 'student_not_found', 'ملف الطالب أو فصله الدراسي غير موجود.', array( 'status' => 404 ) );
		}
		$class_id = (int) $prof['class_id'];

		if ( Rowad_Roles::ROLE_TEACHER === Rowad_Roles::get_user_primary_role() && ! self::teacher_owns_class_subject( get_current_user_id(), $class_id, $subject_id ) ) {
			return new WP_Error( 'not_assigned_subject', 'لا يمكنك رصد درجات إلا للمواد المسندة لك فقط.', array( 'status' => 403 ) );
		}

		$score = max( 0.0, min( $max_score, $score ) );
		$wpdb->insert(
			Rowad_Database::table( 'grades' ),
			array(
				'student_user_id'  => $student_id,
				'subject_id'       => $subject_id,
				'class_id'         => $class_id,
				'term_name'        => sanitize_text_field( (string) $req->get_param( 'term_name' ) ?: 'الفصل الأول' ),
				'assessment_title' => $title,
				'score'            => $score,
				'max_score'        => $max_score,
				'grade_letter'     => self::compute_grade_letter( $score, $max_score ),
				'recorded_by'      => get_current_user_id(),
			)
		);

		return rest_ensure_response( array( 'id' => (int) $wpdb->insert_id ) );
	}

	public static function delete_grade( WP_REST_Request $req ) {
		global $wpdb;
		$t_gr = Rowad_Database::table( 'grades' );
		$id   = (int) $req['id'];
		if ( Rowad_Roles::ROLE_TEACHER === Rowad_Roles::get_user_primary_role() ) {
			$rec = $wpdb->get_row( $wpdb->prepare( "SELECT class_id, subject_id, recorded_by FROM {$t_gr} WHERE id = %d", $id ), ARRAY_A );
			if ( ! $rec || ( ! self::teacher_owns_class_subject( get_current_user_id(), (int) $rec['class_id'], (int) $rec['subject_id'] ) && (int) $rec['recorded_by'] !== get_current_user_id() ) ) {
				return new WP_Error( 'forbidden', 'غير مصرح لك بحذف درجة مادة غير مسندة لك.', array( 'status' => 403 ) );
			}
		}
		$wpdb->delete( $t_gr, array( 'id' => $id ) );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * Return grade-scoped subjects for a student, with assigned teacher, weekly periods, avg score & exam count.
	 */
	public static function get_student_subjects( WP_REST_Request $req ) {
		global $wpdb;
		$role       = Rowad_Roles::get_user_primary_role();
		$uid        = get_current_user_id();
		$student_id = (int) $req->get_param( 'student_id' );

		if ( Rowad_Roles::ROLE_STUDENT === $role ) {
			$student_id = $uid;
		} elseif ( ! $student_id ) {
			$student_id = $uid;
		}

		if ( ! self::can_view_student( $student_id ) ) {
			return new WP_Error( 'forbidden', 'غير مصرح لك باستعراض مواد هذا الطالب.', array( 'status' => 403 ) );
		}

		$t_sp  = Rowad_Database::table( 'student_profiles' );
		$t_cl  = Rowad_Database::table( 'classes' );
		$t_sub = Rowad_Database::table( 'subjects' );
		$t_cs  = Rowad_Database::table( 'class_subjects' );
		$t_gr  = Rowad_Database::table( 'grades' );
		$t_ex  = Rowad_Database::table( 'exams' );

		$prof = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT sp.class_id, sp.track, c.track AS class_track, c.grade_code
				 FROM {$t_sp} sp
				 LEFT JOIN {$t_cl} c ON c.id = sp.class_id
				 WHERE sp.user_id = %d",
				$student_id
			),
			ARRAY_A
		);
		if ( ! $prof || empty( $prof['class_id'] ) ) {
			return rest_ensure_response( array() );
		}

		Rowad_REST_Admin::ensure_default_grades_catalog();
		$class_id   = (int) $prof['class_id'];
		$track      = ! empty( $prof['class_track'] ) ? self::sanitize_track( $prof['class_track'] ) : self::sanitize_track( $prof['track'] );
		$grade_code = (string) ( $prof['grade_code'] ?? '' );

		if ( '' !== $grade_code ) {
			$sub_rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT DISTINCT s.id, s.name, s.code, s.color_hex, s.weekly_periods, s.grade_code,
					        u.display_name AS teacher_name,
					        (SELECT COUNT(*) FROM {$t_ex} ex WHERE ex.class_id = %d AND ex.subject_id = s.id AND ex.status = 'published') AS exam_count
					 FROM {$t_sub} s
					 LEFT JOIN {$t_cs} cs ON cs.subject_id = s.id AND cs.class_id = %d
					 LEFT JOIN {$wpdb->users} u ON u.ID = cs.teacher_id
					 WHERE (s.track = %s AND (s.grade_code = %s OR s.grade_code = ''))
					    OR cs.class_id = %d
					 ORDER BY s.name ASC",
					$class_id,
					$class_id,
					$track,
					$grade_code,
					$class_id
				),
				ARRAY_A
			);
		} else {
			$sub_rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT DISTINCT s.id, s.name, s.code, s.color_hex, s.weekly_periods, s.grade_code,
					        u.display_name AS teacher_name,
					        (SELECT COUNT(*) FROM {$t_ex} ex WHERE ex.class_id = %d AND ex.subject_id = s.id AND ex.status = 'published') AS exam_count
					 FROM {$t_sub} s
					 LEFT JOIN {$t_cs} cs ON cs.subject_id = s.id AND cs.class_id = %d
					 LEFT JOIN {$wpdb->users} u ON u.ID = cs.teacher_id
					 WHERE s.track = %s OR cs.class_id = %d
					 ORDER BY s.name ASC",
					$class_id,
					$class_id,
					$track,
					$class_id
				),
				ARRAY_A
			);
		}

		$grade_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT subject_id, COALESCE(SUM(score), 0) AS sum_score, COALESCE(SUM(max_score), 0) AS sum_max
				 FROM {$t_gr}
				 WHERE student_user_id = %d
				 GROUP BY subject_id",
				$student_id
			),
			ARRAY_A
		);
		$grade_map = array();
		foreach ( (array) $grade_rows as $gr ) {
			$max = (float) $gr['sum_max'];
			$grade_map[ (int) $gr['subject_id'] ] = $max > 0 ? round( ( (float) $gr['sum_score'] / $max ) * 100, 1 ) : null;
		}

		foreach ( (array) $sub_rows as &$sr ) {
			$sid                 = (int) $sr['id'];
			$sr['avg_percent']   = array_key_exists( $sid, $grade_map ) ? $grade_map[ $sid ] : null;
			$sr['weekly_periods'] = max( 1, (int) ( $sr['weekly_periods'] ?? 3 ) );
			$sr['exam_count']    = (int) ( $sr['exam_count'] ?? 0 );
		}

		return rest_ensure_response( $sub_rows ? $sub_rows : array() );
	}
}
