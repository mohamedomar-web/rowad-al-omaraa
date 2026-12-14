<?php
/**
 * Online Exams & Exam Schedule REST API: Builder, Runner, Auto-Grading & Manual Essay Grading.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rowad_REST_Exams extends Rowad_REST_Base {

	public static function register() {
		$staff_perm = function () {
			return self::check_roles( array( Rowad_Roles::ROLE_ADMIN, Rowad_Roles::ROLE_TEACHER ) );
		};

		register_rest_route( self::NS, '/exams', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_exams' ),
				'permission_callback' => $staff_perm,
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_exam' ),
				'permission_callback' => $staff_perm,
			),
		) );

		register_rest_route( self::NS, '/exams/(?P<id>\d+)', array(
			'methods'             => 'DELETE',
			'callback'            => array( __CLASS__, 'delete_exam' ),
			'permission_callback' => $staff_perm,
		) );

		register_rest_route( self::NS, '/exams/(?P<id>\d+)/status', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'update_exam_status' ),
			'permission_callback' => $staff_perm,
		) );

		register_rest_route( self::NS, '/exams/(?P<id>\d+)/questions', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_questions' ),
				'permission_callback' => function () {
					return self::check_roles( array( Rowad_Roles::ROLE_ADMIN, Rowad_Roles::ROLE_TEACHER ) );
				},
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'add_question' ),
				'permission_callback' => $staff_perm,
			),
		) );

		register_rest_route( self::NS, '/questions/(?P<id>\d+)', array(
			'methods'             => 'DELETE',
			'callback'            => array( __CLASS__, 'delete_question' ),
			'permission_callback' => $staff_perm,
		) );

		register_rest_route( self::NS, '/exams/schedule', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_student_schedule' ),
			'permission_callback' => function () {
				return self::check_roles( array(
					Rowad_Roles::ROLE_ADMIN,
					Rowad_Roles::ROLE_TEACHER,
					Rowad_Roles::ROLE_STUDENT,
					Rowad_Roles::ROLE_PARENT,
				) );
			},
		) );

		register_rest_route( self::NS, '/exams/(?P<id>\d+)/start', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'start_exam' ),
			'permission_callback' => function () {
				return self::check_roles( array( Rowad_Roles::ROLE_STUDENT ) );
			},
		) );

		register_rest_route( self::NS, '/exams/(?P<id>\d+)/submit', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'submit_exam' ),
			'permission_callback' => function () {
				return self::check_roles( array( Rowad_Roles::ROLE_STUDENT ) );
			},
		) );

		register_rest_route( self::NS, '/exams/(?P<id>\d+)/draft', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'save_draft' ),
			'permission_callback' => function () {
				return self::check_roles( array( Rowad_Roles::ROLE_STUDENT ) );
			},
		) );

		register_rest_route( self::NS, '/exams/(?P<id>\d+)/attempts', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_exam_attempts' ),
			'permission_callback' => $staff_perm,
		) );

		register_rest_route( self::NS, '/attempts/(?P<id>\d+)', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_attempt_detail' ),
			'permission_callback' => $staff_perm,
		) );

		register_rest_route( self::NS, '/attempts/(?P<id>\d+)/grade', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'grade_attempt' ),
			'permission_callback' => $staff_perm,
		) );
	}

	public static function get_exams() {
		global $wpdb;
		$role = Rowad_Roles::get_user_primary_role();
		$uid  = get_current_user_id();

		$t_ex  = Rowad_Database::table( 'exams' );
		$t_cl  = Rowad_Database::table( 'classes' );
		$t_sub = Rowad_Database::table( 'subjects' );
		$t_q   = Rowad_Database::table( 'exam_questions' );
		$t_att = Rowad_Database::table( 'exam_attempts' );
		$t_cs  = Rowad_Database::table( 'class_subjects' );

		$where = '';
		if ( Rowad_Roles::ROLE_TEACHER === $role ) {
			$where = $wpdb->prepare(
				"WHERE EXISTS (SELECT 1 FROM {$t_cs} cs WHERE cs.class_id = e.class_id AND cs.subject_id = e.subject_id AND cs.teacher_id = %d)",
				$uid
			);
		}

		$rows = $wpdb->get_results(
			"SELECT e.*, c.name AS class_name, c.track, s.name AS subject_name,
			        (SELECT COUNT(*) FROM {$t_q} q WHERE q.exam_id = e.id) AS question_count,
			        (SELECT COUNT(*) FROM {$t_att} a2 WHERE a2.exam_id = e.id) AS attempt_count,
			        (SELECT COUNT(*) FROM {$t_att} a WHERE a.exam_id = e.id AND a.status = 'submitted') AS pending_grading
			 FROM {$t_ex} e
			 INNER JOIN {$t_cl} c ON c.id = e.class_id
			 INNER JOIN {$t_sub} s ON s.id = e.subject_id
			 {$where}
			 ORDER BY e.exam_date DESC, e.id DESC",
			ARRAY_A
		);

		return rest_ensure_response( $rows ? $rows : array() );
	}

	public static function create_exam( WP_REST_Request $req ) {
		global $wpdb;
		$title      = sanitize_text_field( (string) $req->get_param( 'title' ) );
		$class_id   = (int) $req->get_param( 'class_id' );
		$subject_id = (int) $req->get_param( 'subject_id' );

		if ( '' === $title || ! $class_id || ! $subject_id ) {
			return new WP_Error( 'invalid_exam', 'عنوان الامتحان والفصل والمادة حقول مطلوبة.', array( 'status' => 400 ) );
		}

		if ( Rowad_Roles::ROLE_TEACHER === Rowad_Roles::get_user_primary_role() && ! self::teacher_owns_class_subject( get_current_user_id(), $class_id, $subject_id ) ) {
			return new WP_Error( 'not_assigned_subject', 'لا يمكنك إنشاء امتحان إلا للمواد المسندة لك فقط من مشرف الجداول.', array( 'status' => 403 ) );
		}

		$norm_time = function ( $raw, $fallback ) {
			$t = trim( sanitize_text_field( (string) $raw ) );
			if ( preg_match( '/^\d{2}:\d{2}$/', $t ) ) {
				return $t . ':00';
			}
			if ( preg_match( '/^\d{2}:\d{2}:\d{2}$/', $t ) ) {
				return $t;
			}
			return $fallback;
		};
		$start_time = $norm_time( $req->get_param( 'start_time' ), '00:00:00' );
		$end_time   = $norm_time( $req->get_param( 'end_time' ), '23:59:59' );
		if ( '00:00:00' !== $end_time && $end_time <= $start_time ) {
			return new WP_Error( 'invalid_exam_window', 'وقت انتهاء الامتحان يجب أن يكون بعد وقت البدء.', array( 'status' => 400 ) );
		}

		$req_status = sanitize_key( (string) $req->get_param( 'status' ) );
		$status     = in_array( $req_status, array( 'draft', 'published' ), true ) ? $req_status : 'draft';

		$wpdb->insert(
			Rowad_Database::table( 'exams' ),
			array(
				'title'            => $title,
				'subject_id'       => $subject_id,
				'class_id'         => $class_id,
				'teacher_id'       => get_current_user_id(),
				'exam_type'        => sanitize_key( (string) $req->get_param( 'exam_type' ) ?: 'quiz' ),
				'exam_date'        => sanitize_text_field( (string) $req->get_param( 'exam_date' ) ?: current_time( 'Y-m-d' ) ),
				'start_time'       => $start_time,
				'end_time'         => $end_time,
				'duration_minutes' => max( 5, (int) $req->get_param( 'duration_minutes' ) ?: 30 ),
				'total_marks'      => (float) ( $req->get_param( 'total_marks' ) ?: 20 ),
				'pass_marks'       => (float) ( $req->get_param( 'pass_marks' ) ?: 10 ),
				'instructions'     => sanitize_textarea_field( (string) $req->get_param( 'instructions' ) ),
				'status'           => $status,
			)
		);

		return rest_ensure_response( array( 'id' => (int) $wpdb->insert_id, 'status' => $status ) );
	}

	public static function update_exam_status( WP_REST_Request $req ) {
		global $wpdb;
		$exam_id = (int) $req['id'];
		$t_ex    = Rowad_Database::table( 'exams' );
		$t_q     = Rowad_Database::table( 'exam_questions' );

		$exam = $wpdb->get_row( $wpdb->prepare( "SELECT id, status FROM {$t_ex} WHERE id = %d", $exam_id ), ARRAY_A );
		if ( ! $exam ) {
			return new WP_Error( 'not_found', 'الامتحان غير موجود.', array( 'status' => 404 ) );
		}
		if ( Rowad_Roles::ROLE_TEACHER === Rowad_Roles::get_user_primary_role() && ! self::teacher_owns_exam( get_current_user_id(), $exam_id ) ) {
			return new WP_Error( 'forbidden', 'غير مصرح لك بتعديل حالة امتحان مادة غير مسندة لك.', array( 'status' => 403 ) );
		}

		$status = sanitize_key( (string) $req->get_param( 'status' ) );
		if ( ! in_array( $status, array( 'draft', 'published' ), true ) ) {
			return new WP_Error( 'invalid_status', 'حالة الامتحان غير صالحة.', array( 'status' => 400 ) );
		}

		if ( 'published' === $status ) {
			$q_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_q} WHERE exam_id = %d", $exam_id ) );
			if ( $q_count < 1 ) {
				return new WP_Error( 'empty_exam', 'لا يمكن نشر الامتحان قبل إضافة سؤال واحد على الأقل.', array( 'status' => 400 ) );
			}
		}

		$wpdb->update( $t_ex, array( 'status' => $status ), array( 'id' => $exam_id ), array( '%s' ), array( '%d' ) );
		return rest_ensure_response( array( 'id' => $exam_id, 'status' => $status ) );
	}

	public static function delete_exam( WP_REST_Request $req ) {
		global $wpdb;
		$exam_id = (int) $req['id'];
		if ( Rowad_Roles::ROLE_TEACHER === Rowad_Roles::get_user_primary_role() && ! self::teacher_owns_exam( get_current_user_id(), $exam_id ) ) {
			return new WP_Error( 'forbidden', 'غير مصرح لك بحذف امتحان لمادة غير مسندة لك.', array( 'status' => 403 ) );
		}

		$t_att = Rowad_Database::table( 'exam_attempts' );
		$t_ans = Rowad_Database::table( 'exam_answers' );
		$attempt_ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t_att} WHERE exam_id = %d", $exam_id ) );
		if ( ! empty( $attempt_ids ) ) {
			$attempt_ids  = array_map( 'intval', $attempt_ids );
			$placeholders = implode( ',', array_fill( 0, count( $attempt_ids ), '%d' ) );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_ans} WHERE attempt_id IN ({$placeholders})", $attempt_ids ) );
		}
		$wpdb->delete( $t_att, array( 'exam_id' => $exam_id ) );
		$wpdb->delete( Rowad_Database::table( 'exam_questions' ), array( 'exam_id' => $exam_id ) );
		$wpdb->delete( Rowad_Database::table( 'exams' ), array( 'id' => $exam_id ) );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	public static function get_questions( WP_REST_Request $req ) {
		global $wpdb;
		$exam_id = (int) $req['id'];
		if ( Rowad_Roles::ROLE_TEACHER === Rowad_Roles::get_user_primary_role() && ! self::teacher_owns_exam( get_current_user_id(), $exam_id ) ) {
			return new WP_Error( 'forbidden', 'غير مصرح لك بعرض أسئلة مادة غير مسندة لك.', array( 'status' => 403 ) );
		}
		$t_q     = Rowad_Database::table( 'exam_questions' );

		$rows = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$t_q} WHERE exam_id = %d ORDER BY sort_order ASC, id ASC", $exam_id ),
			ARRAY_A
		);

		foreach ( $rows as &$r ) {
			$r['options'] = $r['options_json'] ? json_decode( $r['options_json'], true ) : array();
			unset( $r['options_json'] );
		}

		return rest_ensure_response( $rows );
	}

	public static function add_question( WP_REST_Request $req ) {
		global $wpdb;
		$exam_id = (int) $req['id'];
		if ( Rowad_Roles::ROLE_TEACHER === Rowad_Roles::get_user_primary_role() && ! self::teacher_owns_exam( get_current_user_id(), $exam_id ) ) {
			return new WP_Error( 'forbidden', 'غير مصرح لك بإضافة أسئلة لمادة غير مسندة لك.', array( 'status' => 403 ) );
		}

		$t_att = Rowad_Database::table( 'exam_attempts' );
		if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_att} WHERE exam_id = %d", $exam_id ) ) > 0 ) {
			return new WP_Error( 'exam_locked', 'لا يمكن تعديل أسئلة الامتحان بعد بدء الطلاب في حله.', array( 'status' => 409 ) );
		}

		$text    = sanitize_textarea_field( (string) $req->get_param( 'question_text' ) );
		$type    = sanitize_key( (string) $req->get_param( 'question_type' ) ?: 'mcq' );
		$correct = sanitize_textarea_field( trim( (string) $req->get_param( 'correct_answer' ) ) );

		if ( '' === $text ) {
			return new WP_Error( 'invalid_question', 'نص السؤال مطلوب.', array( 'status' => 400 ) );
		}
		if ( ! in_array( $type, array( 'mcq', 'true_false', 'essay' ), true ) ) {
			return new WP_Error( 'invalid_question_type', 'نوع السؤال غير مدعوم.', array( 'status' => 400 ) );
		}

		$options = $req->get_param( 'options' );
		if ( is_string( $options ) ) {
			$options = array_values( array_filter( array_map( 'trim', explode( "\n", $options ) ), function ( $v ) { return '' !== $v; } ) );
		} elseif ( is_array( $options ) ) {
			$options = array_values( array_filter( array_map( 'trim', $options ), function ( $v ) { return '' !== $v; } ) );
		} else {
			$options = array();
		}

		if ( 'true_false' === $type ) {
			$options = in_array( $correct, array( 'True', 'False' ), true ) ? array( 'True', 'False' ) : array( 'صح', 'خطأ' );
			if ( ! in_array( $correct, $options, true ) ) {
				return new WP_Error( 'invalid_tf_answer', 'الإجابة الصحيحة لسؤال صح/خطأ يجب أن تطابق الخيارات المعتمدة.', array( 'status' => 400 ) );
			}
		} elseif ( 'mcq' === $type ) {
			if ( count( $options ) < 2 ) {
				return new WP_Error( 'invalid_mcq_options', 'يجب إدخال خيارين على الأقل لسؤال الاختيار من متعدد.', array( 'status' => 400 ) );
			}
			if ( '' === $correct || ! in_array( $correct, $options, true ) ) {
				return new WP_Error( 'invalid_mcq_answer', 'الإجابة الصحيحة يجب أن تكون إحدى الخيارات المكتوبة.', array( 'status' => 400 ) );
			}
		} else {
			$options = array();
		}

		$t_q   = Rowad_Database::table( 'exam_questions' );
		$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_q} WHERE exam_id = %d", $exam_id ) );

		$wpdb->insert(
			$t_q,
			array(
				'exam_id'        => $exam_id,
				'question_type'  => $type,
				'question_text'  => $text,
				'options_json'   => ! empty( $options ) ? wp_json_encode( $options ) : null,
				'correct_answer' => $correct,
				'marks'          => max( 0.5, (float) ( $req->get_param( 'marks' ) ?: 2 ) ),
				'sort_order'     => $count + 1,
			)
		);

		// Sync total_marks on exam from sum of questions.
		$sum_marks = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(marks) FROM {$t_q} WHERE exam_id = %d", $exam_id ) );
		if ( $sum_marks > 0 ) {
			$wpdb->update(
				Rowad_Database::table( 'exams' ),
				array(
					'total_marks' => $sum_marks,
					'pass_marks'  => round( $sum_marks * 0.5, 2 ),
				),
				array( 'id' => $exam_id )
			);
		}

		return rest_ensure_response( array( 'id' => (int) $wpdb->insert_id, 'total_marks' => $sum_marks ) );
	}

	public static function delete_question( WP_REST_Request $req ) {
		global $wpdb;
		$qid     = (int) $req['id'];
		$t_q     = Rowad_Database::table( 'exam_questions' );
		$exam_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT exam_id FROM {$t_q} WHERE id = %d", $qid ) );
		if ( ! $exam_id ) {
			return new WP_Error( 'not_found', 'السؤال غير موجود.', array( 'status' => 404 ) );
		}
		if ( Rowad_Roles::ROLE_TEACHER === Rowad_Roles::get_user_primary_role() && ! self::teacher_owns_exam( get_current_user_id(), $exam_id ) ) {
			return new WP_Error( 'forbidden', 'غير مصرح لك بحذف سؤال مادة غير مسندة لك.', array( 'status' => 403 ) );
		}
		$t_att = Rowad_Database::table( 'exam_attempts' );
		if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_att} WHERE exam_id = %d", $exam_id ) ) > 0 ) {
			return new WP_Error( 'exam_locked', 'لا يمكن حذف أسئلة الامتحان بعد بدء الطلاب في حله.', array( 'status' => 409 ) );
		}
		$wpdb->delete( $t_q, array( 'id' => $qid ) );

		$sum_marks = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(marks), 0) FROM {$t_q} WHERE exam_id = %d", $exam_id ) );
		$wpdb->update(
			Rowad_Database::table( 'exams' ),
			array(
				'total_marks' => $sum_marks,
				'pass_marks'  => round( $sum_marks * 0.5, 2 ),
			),
			array( 'id' => $exam_id )
		);
		return rest_ensure_response( array( 'deleted' => true, 'total_marks' => $sum_marks ) );
	}

	public static function get_student_schedule( WP_REST_Request $req ) {
		global $wpdb;
		$role       = Rowad_Roles::get_user_primary_role();
		$uid        = get_current_user_id();
		$student_id = (int) $req->get_param( 'student_id' );

		if ( Rowad_Roles::ROLE_STUDENT === $role ) {
			$student_id = $uid;
		} elseif ( Rowad_Roles::ROLE_PARENT === $role ) {
			if ( ! $student_id || ! self::is_parent_of( $uid, $student_id ) ) {
				return new WP_Error( 'forbidden', 'يرجى تحديد طالب مرتبط بحسابك.', array( 'status' => 403 ) );
			}
		} elseif ( ! $student_id ) {
			$student_id = $uid;
		}

		if ( ! self::can_view_student( $student_id ) ) {
			return new WP_Error( 'forbidden', 'غير مصرح لك باستعراض جدول امتحانات هذا الطالب.', array( 'status' => 403 ) );
		}

		$prof     = self::get_student_profile( $student_id );
		$t_ex     = Rowad_Database::table( 'exams' );
		$t_sub    = Rowad_Database::table( 'subjects' );
		$t_att    = Rowad_Database::table( 'exam_attempts' );
		$t_q      = Rowad_Database::table( 'exam_questions' );

		if ( $prof && 'active' !== ( $prof['enrollment_status'] ?? 'active' ) ) {
			$hist = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT e.*, s.name AS subject_name, u.display_name AS teacher_name,
					        a.id AS attempt_id, a.status AS attempt_status, a.total_score, a.auto_score, a.manual_score, a.teacher_feedback,
					        (SELECT COUNT(*) FROM {$t_q} q WHERE q.exam_id = e.id) AS question_count
					 FROM {$t_att} a
					 INNER JOIN {$t_ex} e ON e.id = a.exam_id
					 INNER JOIN {$t_sub} s ON s.id = e.subject_id
					 INNER JOIN {$wpdb->users} u ON u.ID = e.teacher_id
					 WHERE a.student_user_id = %d
					 ORDER BY e.exam_date DESC, e.start_time DESC",
					$student_id
				),
				ARRAY_A
			);
			foreach ( (array) $hist as &$hr ) {
				$hr['can_take'] = false;
			}
			return rest_ensure_response( $hist ? $hist : array() );
		}

		$class_id = $prof ? (int) $prof['class_id'] : 0;
		if ( ! $class_id ) {
			return rest_ensure_response( array() );
		}

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT e.*, s.name AS subject_name, u.display_name AS teacher_name,
				        a.id AS attempt_id, a.status AS attempt_status, a.total_score, a.auto_score, a.manual_score, a.teacher_feedback,
				        (SELECT COUNT(*) FROM {$t_q} q WHERE q.exam_id = e.id) AS question_count
				 FROM {$t_ex} e
				 INNER JOIN {$t_sub} s ON s.id = e.subject_id
				 INNER JOIN {$wpdb->users} u ON u.ID = e.teacher_id
				 LEFT JOIN {$t_att} a ON a.exam_id = e.id AND a.student_user_id = %d
				 WHERE e.class_id = %d AND e.status = 'published'
				 ORDER BY e.exam_date ASC, e.start_time ASC",
				$student_id,
				$class_id
			),
			ARRAY_A
		);

		$today    = current_time( 'Y-m-d' );
		$now_time = current_time( 'H:i:s' );
		foreach ( $rows as &$r ) {
			$in_window = false;
			if ( ! empty( $r['exam_date'] ) && $r['exam_date'] === $today ) {
				$after_start = empty( $r['start_time'] ) || $now_time >= $r['start_time'];
				$before_end  = empty( $r['end_time'] ) || '00:00:00' === $r['end_time'] || $now_time <= $r['end_time'];
				$in_window   = ( $after_start && $before_end );
			}
			$r['can_take'] = ( ! empty( $r['question_count'] ) && $in_window && ( empty( $r['attempt_status'] ) || 'in_progress' === $r['attempt_status'] ) );
		}

		return rest_ensure_response( $rows ? $rows : array() );
	}

	/**
	 * Start or resume an online exam attempt; NEVER returns correct_answer to student.
	 */
	public static function start_exam( WP_REST_Request $req ) {
		global $wpdb;
		$exam_id    = (int) $req['id'];
		$student_id = get_current_user_id();
		$prof       = self::get_student_profile( $student_id );
		if ( ! $prof || 'active' !== ( $prof['enrollment_status'] ?? 'active' ) ) {
			return new WP_Error( 'student_not_active', 'حساب الطالب غير نشط حالياً ولا يمكنه بدء امتحانات جديدة.', array( 'status' => 403 ) );
		}

		$t_ex  = Rowad_Database::table( 'exams' );
		$t_sub = Rowad_Database::table( 'subjects' );
		$t_att = Rowad_Database::table( 'exam_attempts' );
		$t_q   = Rowad_Database::table( 'exam_questions' );
		$t_ans = Rowad_Database::table( 'exam_answers' );

		$exam = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT e.*, sub.name AS subject_name
				 FROM {$t_ex} e
				 LEFT JOIN {$t_sub} sub ON sub.id = e.subject_id
				 WHERE e.id = %d AND e.status = 'published'",
				$exam_id
			),
			ARRAY_A
		);
		if ( ! $exam || ! $prof || (int) $exam['class_id'] !== (int) $prof['class_id'] ) {
			return new WP_Error( 'exam_unavailable', 'هذا الامتحان غير متاح لفصلك الدراسي.', array( 'status' => 403 ) );
		}
		$today    = current_time( 'Y-m-d' );
		$now_time = current_time( 'H:i:s' );
		if ( ! empty( $exam['exam_date'] ) && $exam['exam_date'] > $today ) {
			return new WP_Error( 'exam_not_open', 'لم يحن موعد بدء هذا الامتحان بعد.', array( 'status' => 403 ) );
		}
		if ( ! empty( $exam['exam_date'] ) && $exam['exam_date'] < $today ) {
			return new WP_Error( 'exam_window_closed', 'انتهى موعد هذا الامتحان.', array( 'status' => 403 ) );
		}
		if ( ! empty( $exam['exam_date'] ) && $exam['exam_date'] === $today ) {
			if ( ! empty( $exam['start_time'] ) && $now_time < $exam['start_time'] ) {
				return new WP_Error( 'exam_not_open', 'لم يبدأ وقت الامتحان المحدد بعد.', array( 'status' => 403 ) );
			}
			if ( ! empty( $exam['end_time'] ) && '00:00:00' !== $exam['end_time'] && $now_time > $exam['end_time'] ) {
				return new WP_Error( 'exam_window_closed', 'انتهى وقت نافذة الدخول لهذا الامتحان.', array( 'status' => 403 ) );
			}
		}

		$attempt = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$t_att} WHERE exam_id = %d AND student_user_id = %d", $exam_id, $student_id ),
			ARRAY_A
		);

		if ( $attempt && 'in_progress' !== $attempt['status'] ) {
			return new WP_Error( 'already_submitted', 'لقد قمت بتسليم هذا الامتحان مسبقاً.', array( 'status' => 409 ) );
		}

		$now_ts = current_time( 'timestamp' );
		if ( ! $attempt ) {
			$started_mysql = current_time( 'mysql' );
			$wpdb->insert(
				$t_att,
				array(
					'exam_id'         => $exam_id,
					'student_user_id' => $student_id,
					'started_at'      => $started_mysql,
					'status'          => 'in_progress',
				)
			);
			$attempt_id = (int) $wpdb->insert_id;
			$started_ts = $now_ts;
		} else {
			$attempt_id = (int) $attempt['id'];
			$started_ts = strtotime( $attempt['started_at'] );
		}

		$duration_sec      = (int) $exam['duration_minutes'] * 60;
		$elapsed_sec       = max( 0, $now_ts - $started_ts );
		$remaining_seconds = max( 0, $duration_sec - $elapsed_sec );

		// Fetch questions WITHOUT correct_answer!
		$questions = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, question_type, question_text, options_json, marks, sort_order
				 FROM {$t_q}
				 WHERE exam_id = %d
				 ORDER BY sort_order ASC, id ASC",
				$exam_id
			),
			ARRAY_A
		);

		foreach ( $questions as &$q ) {
			$q['options'] = $q['options_json'] ? json_decode( $q['options_json'], true ) : array();
			unset( $q['options_json'] );
		}

		$saved_answers = $wpdb->get_results(
			$wpdb->prepare( "SELECT question_id, answer_text FROM {$t_ans} WHERE attempt_id = %d", $attempt_id ),
			ARRAY_A
		);

		return rest_ensure_response(
			array(
				'attempt_id'        => $attempt_id,
				'exam'              => $exam,
				'student_info'      => self::get_student_submission_profile( $student_id ),
				'remaining_seconds' => $remaining_seconds,
				'questions'         => $questions,
				'saved_answers'     => $saved_answers ? $saved_answers : array(),
			)
		);
	}

	/**
	 * Silently persist in-progress exam draft answers to prevent data loss on disconnect.
	 */
	public static function save_draft( WP_REST_Request $req ) {
		global $wpdb;
		$exam_id    = (int) $req['id'];
		$student_id = get_current_user_id();
		$answers    = $req->get_param( 'answers' );
		if ( ! is_array( $answers ) ) {
			$answers = array();
		}

		$t_att = Rowad_Database::table( 'exam_attempts' );
		$t_q   = Rowad_Database::table( 'exam_questions' );
		$t_ans = Rowad_Database::table( 'exam_answers' );

		$attempt = $wpdb->get_row(
			$wpdb->prepare( "SELECT id, status FROM {$t_att} WHERE exam_id = %d AND student_user_id = %d", $exam_id, $student_id ),
			ARRAY_A
		);
		if ( ! $attempt || 'in_progress' !== $attempt['status'] ) {
			return new WP_Error( 'no_active_attempt', 'لا توجد محاولة نشطة لحفظ المسودة.', array( 'status' => 409 ) );
		}

		$valid_qids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t_q} WHERE exam_id = %d", $exam_id ) );
		$valid_map  = $valid_qids ? array_flip( array_map( 'intval', $valid_qids ) ) : array();
		$attempt_id = (int) $attempt['id'];
		$saved_cnt  = 0;

		foreach ( $answers as $qid => $raw_val ) {
			$qid = (int) $qid;
			$val = sanitize_textarea_field( (string) $raw_val );
			if ( ! isset( $valid_map[ $qid ] ) || '' === trim( $val ) ) {
				continue;
			}
			$wpdb->replace(
				$t_ans,
				array(
					'attempt_id'    => $attempt_id,
					'question_id'   => $qid,
					'answer_text'   => $val,
					'is_correct'    => null,
					'awarded_marks' => null,
				)
			);
			$saved_cnt++;
		}

		return rest_ensure_response(
			array(
				'saved'    => true,
				'count'    => $saved_cnt,
				'saved_at' => current_time( 'H:i' ),
			)
		);
	}

	/**
	 * Submit student answers, enforce server timer, auto-grade objective items, and sync grades.
	 */
	public static function submit_exam( WP_REST_Request $req ) {
		global $wpdb;
		$exam_id    = (int) $req['id'];
		$student_id = get_current_user_id();
		$answers    = $req->get_param( 'answers' );
		if ( ! is_array( $answers ) ) {
			$answers = array();
		}

		$t_ex  = Rowad_Database::table( 'exams' );
		$t_att = Rowad_Database::table( 'exam_attempts' );
		$t_q   = Rowad_Database::table( 'exam_questions' );
		$t_ans = Rowad_Database::table( 'exam_answers' );

		$exam    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_ex} WHERE id = %d", $exam_id ), ARRAY_A );
		$attempt = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_att} WHERE exam_id = %d AND student_user_id = %d", $exam_id, $student_id ), ARRAY_A );

		if ( ! $exam || ! $attempt ) {
			return new WP_Error( 'not_started', 'لم يتم العثور على محاولة نشطة لهذا الامتحان.', array( 'status' => 404 ) );
		}
		if ( 'in_progress' !== $attempt['status'] ) {
			return new WP_Error( 'already_submitted', 'تم تسليم الامتحان مسبقاً.', array( 'status' => 409 ) );
		}

		$attempt_id = (int) $attempt['id'];
		$questions  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$t_q} WHERE exam_id = %d ORDER BY sort_order ASC, id ASC",
				$exam_id
			),
			ARRAY_A
		);

		$now_ts       = current_time( 'timestamp' );
		$started_ts   = strtotime( $attempt['started_at'] );
		$duration_sec = (int) $exam['duration_minutes'] * 60;
		$elapsed_sec  = max( 0, $now_ts - $started_ts );
		$is_time_up   = ( $elapsed_sec >= max( 0, $duration_sec - 5 ) );

		if ( $duration_sec > 0 && $elapsed_sec > ( $duration_sec + 90 ) ) {
			return new WP_Error( 'time_expired', 'انتهى الوقت المسموح لتسليم هذا الامتحان.', array( 'status' => 403 ) );
		}

		$unanswered_numbers = array();
		foreach ( $questions as $idx => $q ) {
			$qid = (int) $q['id'];
			$val = isset( $answers[ $qid ] ) ? trim( (string) $answers[ $qid ] ) : '';
			if ( '' === $val ) {
				$unanswered_numbers[] = $idx + 1;
			}
		}

		if ( ! empty( $unanswered_numbers ) && ! $is_time_up ) {
			return new WP_Error(
				'incomplete_answers',
				sprintf( 'يجب الإجابة على جميع الأسئلة قبل تسليم الامتحان. الأسئلة غير المجابة: %s', implode( '، ', $unanswered_numbers ) ),
				array(
					'status'     => 422,
					'unanswered' => $unanswered_numbers,
				)
			);
		}

		$auto_score  = 0.0;
		$has_manual  = false;

		foreach ( $questions as $q ) {
			$qid    = (int) $q['id'];
			$val    = isset( $answers[ $qid ] ) ? sanitize_textarea_field( (string) $answers[ $qid ] ) : '';
			$qtype  = $q['question_type'];
			$marks  = (float) $q['marks'];

			if ( in_array( $qtype, array( 'mcq', 'true_false' ), true ) ) {
				$is_correct = ( mb_strtolower( trim( $val ) ) === mb_strtolower( trim( (string) $q['correct_answer'] ) ) ) ? 1 : 0;
				$awarded    = $is_correct ? $marks : 0.0;
				$auto_score += $awarded;
			} else {
				$has_manual = true;
				$is_correct = null;
				$awarded    = null;
			}

			$wpdb->replace(
				$t_ans,
				array(
					'attempt_id'    => $attempt_id,
					'question_id'   => $qid,
					'answer_text'   => $val,
					'is_correct'    => $is_correct,
					'awarded_marks' => $awarded,
				)
			);
		}

		$final_status = $has_manual ? 'submitted' : 'graded';
		$total_score  = $auto_score;
		$submitted_at = current_time( 'mysql' );
		$t_sub        = Rowad_Database::table( 'subjects' );
		$subject_name = $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$t_sub} WHERE id = %d", (int) $exam['subject_id'] ) );

		$wpdb->update(
			$t_att,
			array(
				'submitted_at' => $submitted_at,
				'auto_score'   => $auto_score,
				'manual_score' => 0.0,
				'total_score'  => $total_score,
				'status'       => $final_status,
			),
			array( 'id' => $attempt_id )
		);

		if ( 'graded' === $final_status ) {
			self::sync_grade_record( $exam, $student_id, $total_score, (int) $exam['teacher_id'] );
		}

		return rest_ensure_response(
			array(
				'attempt_id'   => $attempt_id,
				'status'       => $final_status,
				'auto_score'   => $auto_score,
				'total_score'  => $total_score,
				'total_marks'  => (float) $exam['total_marks'],
				'needs_review' => $has_manual,
				'exam_title'   => $exam['title'],
				'subject_name' => $subject_name ? (string) $subject_name : '',
				'submitted_at' => $submitted_at,
				'student_info' => self::get_student_submission_profile( $student_id ),
			)
		);
	}

	public static function get_exam_attempts( WP_REST_Request $req ) {
		global $wpdb;
		$exam_id = (int) $req['id'];
		if ( Rowad_Roles::ROLE_TEACHER === Rowad_Roles::get_user_primary_role() && ! self::teacher_owns_exam( get_current_user_id(), $exam_id ) ) {
			return new WP_Error( 'forbidden', 'غير مصرح لك باستعراض محاولات مادة غير مسندة لك.', array( 'status' => 403 ) );
		}
		$t_att   = Rowad_Database::table( 'exam_attempts' );
		$t_sp    = Rowad_Database::table( 'student_profiles' );
		$t_cls   = Rowad_Database::table( 'classes' );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT a.*, u.display_name AS student_name, u.user_email AS student_email,
				        sp.student_code, sp.track,
				        c.name AS class_name, c.grade_level, c.academic_year, c.section_gender
				 FROM {$t_att} a
				 INNER JOIN {$wpdb->users} u ON u.ID = a.student_user_id
				 LEFT JOIN {$t_sp} sp ON sp.user_id = a.student_user_id
				 LEFT JOIN {$t_cls} c ON c.id = sp.class_id
				 WHERE a.exam_id = %d
				 ORDER BY a.submitted_at DESC, a.id DESC",
				$exam_id
			),
			ARRAY_A
		);

		return rest_ensure_response( $rows ? $rows : array() );
	}

	public static function get_attempt_detail( WP_REST_Request $req ) {
		global $wpdb;
		$attempt_id = (int) $req['id'];
		$t_att      = Rowad_Database::table( 'exam_attempts' );
		$t_ex       = Rowad_Database::table( 'exams' );
		$t_sub      = Rowad_Database::table( 'subjects' );
		$t_q        = Rowad_Database::table( 'exam_questions' );
		$t_ans      = Rowad_Database::table( 'exam_answers' );

		$attempt = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT a.*, u.display_name AS student_name, e.title AS exam_title, e.total_marks, sub.name AS subject_name
				 FROM {$t_att} a
				 INNER JOIN {$wpdb->users} u ON u.ID = a.student_user_id
				 INNER JOIN {$t_ex} e ON e.id = a.exam_id
				 LEFT JOIN {$t_sub} sub ON sub.id = e.subject_id
				 WHERE a.id = %d",
				$attempt_id
			),
			ARRAY_A
		);
		if ( ! $attempt ) {
			return new WP_Error( 'not_found', 'المحاولة غير موجودة.', array( 'status' => 404 ) );
		}
		if ( Rowad_Roles::ROLE_TEACHER === Rowad_Roles::get_user_primary_role() && ! self::teacher_owns_exam( get_current_user_id(), (int) $attempt['exam_id'] ) ) {
			return new WP_Error( 'forbidden', 'غير مصرح لك بتصحيح امتحان لمادة غير مسندة لك.', array( 'status' => 403 ) );
		}

		$items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT q.id AS question_id, q.question_type, q.question_text, q.correct_answer, q.marks,
				        ans.answer_text, ans.is_correct, ans.awarded_marks, ans.teacher_note
				 FROM {$t_q} q
				 LEFT JOIN {$t_ans} ans ON ans.question_id = q.id AND ans.attempt_id = %d
				 WHERE q.exam_id = %d
				 ORDER BY q.sort_order ASC, q.id ASC",
				$attempt_id,
				(int) $attempt['exam_id']
			),
			ARRAY_A
		);

		return rest_ensure_response(
			array(
				'attempt'      => $attempt,
				'student_info' => self::get_student_submission_profile( (int) $attempt['student_user_id'] ),
				'items'        => $items ? $items : array(),
			)
		);
	}

	public static function grade_attempt( WP_REST_Request $req ) {
		global $wpdb;
		$attempt_id = (int) $req['id'];
		$grades     = $req->get_param( 'grades' );
		$feedback   = sanitize_textarea_field( (string) $req->get_param( 'teacher_feedback' ) );

		$t_att = Rowad_Database::table( 'exam_attempts' );
		$t_ans = Rowad_Database::table( 'exam_answers' );
		$t_ex  = Rowad_Database::table( 'exams' );
		$t_q   = Rowad_Database::table( 'exam_questions' );

		$attempt = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_att} WHERE id = %d", $attempt_id ), ARRAY_A );
		if ( ! $attempt ) {
			return new WP_Error( 'not_found', 'المحاولة غير موجودة.', array( 'status' => 404 ) );
		}
		if ( Rowad_Roles::ROLE_TEACHER === Rowad_Roles::get_user_primary_role() && ! self::teacher_owns_exam( get_current_user_id(), (int) $attempt['exam_id'] ) ) {
			return new WP_Error( 'forbidden', 'غير مصرح لك باعتماد درجات مادة غير مسندة لك.', array( 'status' => 403 ) );
		}
		$exam = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_ex} WHERE id = %d", (int) $attempt['exam_id'] ), ARRAY_A );

		if ( is_array( $grades ) ) {
			foreach ( $grades as $g ) {
				$qid   = isset( $g['question_id'] ) ? (int) $g['question_id'] : 0;
				$score = isset( $g['awarded_marks'] ) ? (float) $g['awarded_marks'] : 0.0;
				$note  = isset( $g['teacher_note'] ) ? sanitize_text_field( (string) $g['teacher_note'] ) : '';
				if ( ! $qid ) {
					continue;
				}
				$max_q = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT marks FROM {$t_q} WHERE id = %d AND exam_id = %d",
						$qid,
						(int) $attempt['exam_id']
					)
				);
				if ( null === $max_q ) {
					continue;
				}
				$score = max( 0.0, min( (float) $max_q, $score ) );

				$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_ans} WHERE attempt_id = %d AND question_id = %d", $attempt_id, $qid ) );
				if ( $exists ) {
					$wpdb->update(
						$t_ans,
						array(
							'awarded_marks' => $score,
							'teacher_note'  => $note,
						),
						array( 'id' => (int) $exists )
					);
				} else {
					$wpdb->insert(
						$t_ans,
						array(
							'attempt_id'    => $attempt_id,
							'question_id'   => $qid,
							'answer_text'   => '',
							'awarded_marks' => $score,
							'teacher_note'  => $note,
						)
					);
				}
			}
		}

		$auto_sum = (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(ans.awarded_marks),0)
				 FROM {$t_ans} ans
				 INNER JOIN {$t_q} q ON q.id = ans.question_id
				 WHERE ans.attempt_id = %d AND q.question_type IN ('mcq','true_false')",
				$attempt_id
			)
		);
		$manual_sum = (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(ans.awarded_marks),0)
				 FROM {$t_ans} ans
				 INNER JOIN {$t_q} q ON q.id = ans.question_id
				 WHERE ans.attempt_id = %d AND q.question_type NOT IN ('mcq','true_false')",
				$attempt_id
			)
		);
		$total = $auto_sum + $manual_sum;

		$wpdb->update(
			$t_att,
			array(
				'auto_score'       => $auto_sum,
				'manual_score'     => $manual_sum,
				'total_score'      => $total,
				'status'           => 'graded',
				'teacher_feedback' => $feedback,
			),
			array( 'id' => $attempt_id )
		);

		if ( $exam ) {
			self::sync_grade_record( $exam, (int) $attempt['student_user_id'], $total, get_current_user_id() );
		}

		return rest_ensure_response(
			array(
				'auto_score'   => $auto_sum,
				'manual_score' => $manual_sum,
				'total_score'  => $total,
				'status'       => 'graded',
			)
		);
	}

	/**
	 * Fetch full personal and academic profile for a student submission.
	 */
	private static function get_student_submission_profile( $student_id ) {
		global $wpdb;
		$student_id = (int) $student_id;
		$t_sp       = Rowad_Database::table( 'student_profiles' );
		$t_cls      = Rowad_Database::table( 'classes' );
		$t_ps       = Rowad_Database::table( 'parent_students' );

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT u.ID AS user_id, u.display_name AS student_name, u.user_email AS student_email, u.user_login AS student_login,
				        sp.student_code, sp.track AS profile_track, sp.bus_stop_name,
				        c.name AS class_name, c.grade_level, c.academic_year, c.section_gender, c.track AS class_track
				 FROM {$wpdb->users} u
				 LEFT JOIN {$t_sp} sp ON sp.user_id = u.ID
				 LEFT JOIN {$t_cls} c ON c.id = sp.class_id
				 WHERE u.ID = %d",
				$student_id
			),
			ARRAY_A
		);

		if ( ! $row ) {
			return null;
		}

		$parent = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT pu.display_name AS parent_name, pu.user_email AS parent_email
				 FROM {$t_ps} ps
				 INNER JOIN {$wpdb->users} pu ON pu.ID = ps.parent_user_id
				 WHERE ps.student_user_id = %d
				 ORDER BY ps.id ASC
				 LIMIT 1",
				$student_id
			),
			ARRAY_A
		);

		return array(
			'user_id'        => (int) $row['user_id'],
			'student_name'   => (string) ( $row['student_name'] ?? '' ),
			'student_email'  => (string) ( $row['student_email'] ?? '' ),
			'student_login'  => (string) ( $row['student_login'] ?? '' ),
			'student_code'   => (string) ( $row['student_code'] ?? '' ),
			'track'          => (string) ( ! empty( $row['profile_track'] ) ? $row['profile_track'] : ( ! empty( $row['class_track'] ) ? $row['class_track'] : 'national' ) ),
			'class_name'     => (string) ( $row['class_name'] ?? '' ),
			'grade_level'    => (string) ( $row['grade_level'] ?? '' ),
			'academic_year'  => (string) ( $row['academic_year'] ?? '' ),
			'section_gender' => (string) ( $row['section_gender'] ?? '' ),
			'parent_name'    => $parent ? (string) $parent['parent_name'] : '',
			'parent_email'   => $parent ? (string) $parent['parent_email'] : '',
			'bus_stop_name'  => (string) ( $row['bus_stop_name'] ?? '' ),
		);
	}

	/**
	 * Sync graded exam result into unified rao_grades table.
	 */
	private static function sync_grade_record( $exam, $student_id, $score, $recorded_by ) {
		global $wpdb;
		$t_grades = Rowad_Database::table( 'grades' );
		$existing = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$t_grades} WHERE exam_id = %d AND student_user_id = %d",
				(int) $exam['id'],
				(int) $student_id
			)
		);

		$max    = (float) $exam['total_marks'];
		$letter = self::compute_grade_letter( $score, $max );
		$data   = array(
			'student_user_id'  => (int) $student_id,
			'subject_id'       => (int) $exam['subject_id'],
			'class_id'         => (int) $exam['class_id'],
			'term_name'        => 'الفصل الدراسي',
			'assessment_title' => $exam['title'],
			'exam_id'          => (int) $exam['id'],
			'score'            => $score,
			'max_score'        => $max,
			'grade_letter'     => $letter,
			'recorded_by'      => (int) $recorded_by,
			'recorded_at'      => current_time( 'mysql' ),
		);

		if ( $existing ) {
			$wpdb->update( $t_grades, $data, array( 'id' => $existing ) );
		} else {
			$wpdb->insert( $t_grades, $data );
		}
	}
}
