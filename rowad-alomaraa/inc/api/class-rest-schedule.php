<?php
/**
 * Weekly Timetable REST API with class and teacher conflict validation.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rowad_REST_Schedule extends Rowad_REST_Base {

	public static function register() {
		register_rest_route( self::NS, '/timetable', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_timetable' ),
				'permission_callback' => function () {
					return self::check_roles( array(
						Rowad_Roles::ROLE_ADMIN,
						Rowad_Roles::ROLE_SCHEDULER,
						Rowad_Roles::ROLE_TEACHER,
						Rowad_Roles::ROLE_STUDENT,
						Rowad_Roles::ROLE_PARENT,
					) );
				},
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'save_slot' ),
				'permission_callback' => function () {
					return self::check_roles( array( Rowad_Roles::ROLE_ADMIN, Rowad_Roles::ROLE_SCHEDULER ) );
				},
			),
		) );

		register_rest_route( self::NS, '/timetable/(?P<id>\d+)', array(
			'methods'             => 'DELETE',
			'callback'            => array( __CLASS__, 'delete_slot' ),
			'permission_callback' => function () {
				return self::check_roles( array( Rowad_Roles::ROLE_ADMIN, Rowad_Roles::ROLE_SCHEDULER ) );
			},
		) );

		register_rest_route( self::NS, '/timetable/(?P<id>\d+)/move', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'move_slot' ),
			'permission_callback' => function () {
				return self::check_roles( array( Rowad_Roles::ROLE_ADMIN, Rowad_Roles::ROLE_SCHEDULER ) );
			},
		) );
	}

	/**
	 * Canonical period start/end times for periods 1..8.
	 */
	public static function default_period_times( $period ) {
		$map = array(
			1 => array( '07:30:00', '08:15:00' ),
			2 => array( '08:20:00', '09:05:00' ),
			3 => array( '09:30:00', '10:15:00' ),
			4 => array( '10:20:00', '11:05:00' ),
			5 => array( '11:10:00', '11:55:00' ),
			6 => array( '12:20:00', '13:05:00' ),
			7 => array( '13:10:00', '13:55:00' ),
			8 => array( '14:00:00', '14:45:00' ),
		);
		$p = (int) $period;
		return isset( $map[ $p ] ) ? $map[ $p ] : array( '07:30:00', '08:15:00' );
	}

	public static function get_timetable( WP_REST_Request $req ) {
		global $wpdb;
		$role       = Rowad_Roles::get_user_primary_role();
		$uid        = get_current_user_id();
		$class_id   = (int) $req->get_param( 'class_id' );
		$teacher_id = (int) $req->get_param( 'teacher_id' );
		$student_id = (int) $req->get_param( 'student_id' );

		if ( Rowad_Roles::ROLE_STUDENT === $role ) {
			$prof     = self::get_student_profile( $uid );
			$class_id = $prof ? (int) $prof['class_id'] : -1;
		} elseif ( Rowad_Roles::ROLE_PARENT === $role ) {
			if ( ! $student_id || ! self::is_parent_of( $uid, $student_id ) ) {
				return new WP_Error( 'forbidden_child', 'يرجى تحديد طالب مرتبط بحسابك.', array( 'status' => 403 ) );
			}
			$prof     = self::get_student_profile( $student_id );
			$class_id = $prof ? (int) $prof['class_id'] : -1;
		}

		$t_tt  = Rowad_Database::table( 'timetable' );
		$t_cl  = Rowad_Database::table( 'classes' );
		$t_sub = Rowad_Database::table( 'subjects' );

		$where  = array( '1=1' );
		$params = array();

		if ( Rowad_Roles::ROLE_TEACHER === $role ) {
			$where[]  = 'tt.teacher_id = %d';
			$params[] = $uid;
		} else {
			if ( $class_id > 0 || $class_id < 0 ) {
				$where[]  = 'tt.class_id = %d';
				$params[] = $class_id;
			}
			if ( $teacher_id > 0 && in_array( $role, array( Rowad_Roles::ROLE_ADMIN, Rowad_Roles::ROLE_SCHEDULER ), true ) ) {
				$where[]  = 'tt.teacher_id = %d';
				$params[] = $teacher_id;
			}
		}

		$sql = "SELECT tt.*, c.name AS class_name, c.track, s.name AS subject_name, s.color_hex, u.display_name AS teacher_name
		        FROM {$t_tt} tt
		        INNER JOIN {$t_cl} c ON c.id = tt.class_id
		        INNER JOIN {$t_sub} s ON s.id = tt.subject_id
		        INNER JOIN {$wpdb->users} u ON u.ID = tt.teacher_id
		        WHERE " . implode( ' AND ', $where ) . '
		        ORDER BY tt.day_of_week ASC, tt.period_number ASC';

		$rows = ! empty( $params ) ? $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A ) : $wpdb->get_results( $sql, ARRAY_A );
		return rest_ensure_response( $rows ? $rows : array() );
	}

	private static function find_teacher_conflict( $teacher_id, $day, $period, $exclude_class_id ) {
		global $wpdb;
		$t_tt  = Rowad_Database::table( 'timetable' );
		$t_cl  = Rowad_Database::table( 'classes' );
		$t_sub = Rowad_Database::table( 'subjects' );

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT tt.id AS slot_id, tt.teacher_id, tt.class_id, tt.day_of_week, tt.period_number, tt.room_name,
				        u.display_name AS teacher_name, c.name AS class_name, s.name AS subject_name
				 FROM {$t_tt} tt
				 INNER JOIN {$wpdb->users} u ON u.ID = tt.teacher_id
				 INNER JOIN {$t_cl} c ON c.id = tt.class_id
				 INNER JOIN {$t_sub} s ON s.id = tt.subject_id
				 WHERE tt.teacher_id = %d AND tt.day_of_week = %d AND tt.period_number = %d AND tt.class_id != %d
				 LIMIT 1",
				(int) $teacher_id,
				(int) $day,
				(int) $period,
				(int) $exclude_class_id
			),
			ARRAY_A
		);
		if ( ! $row ) {
			return null;
		}
		return array(
			'slot_id'       => (int) $row['slot_id'],
			'teacher_id'    => (int) $row['teacher_id'],
			'teacher_name'  => (string) $row['teacher_name'],
			'class_id'      => (int) $row['class_id'],
			'class_name'    => (string) $row['class_name'],
			'subject_name'  => (string) $row['subject_name'],
			'day_of_week'   => (int) $row['day_of_week'],
			'period_number' => (int) $row['period_number'],
			'room_name'     => (string) $row['room_name'],
		);
	}

	private static function suggest_free_slots( $teacher_id, $class_id, $limit = 6 ) {
		global $wpdb;
		$t_tt = Rowad_Database::table( 'timetable' );

		$busy_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT day_of_week, period_number
				 FROM {$t_tt}
				 WHERE teacher_id = %d OR class_id = %d",
				(int) $teacher_id,
				(int) $class_id
			),
			ARRAY_A
		);
		$occupied = array();
		foreach ( (array) $busy_rows as $r ) {
			$occupied[ (int) $r['day_of_week'] . '_' . (int) $r['period_number'] ] = true;
		}

		$free = array();
		for ( $d = 0; $d < 5 && count( $free ) < $limit; $d++ ) {
			for ( $p = 1; $p <= 6 && count( $free ) < $limit; $p++ ) {
				if ( empty( $occupied[ $d . '_' . $p ] ) ) {
					$free[] = array(
						'day_of_week'   => $d,
						'period_number' => $p,
					);
				}
			}
		}
		return $free;
	}

	private static function build_conflict_error( $conflict, $target_class_id, $is_swap_other = false ) {
		$day_names = array( 'الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس' );
		$day_lbl   = $day_names[ (int) $conflict['day_of_week'] ] ?? '';
		$msg       = $is_swap_other
			? sprintf(
				'تبديل الحصتين يتعارض مع جدول %1$s: لديه حصة «%2$s» في فصل «%3$s» (%4$s — الحصة %5$d).',
				$conflict['teacher_name'],
				$conflict['subject_name'],
				$conflict['class_name'],
				$day_lbl,
				(int) $conflict['period_number']
			)
			: sprintf(
				'المعلم %1$s مشغول في هذا التوقيت بحصة «%2$s» في فصل «%3$s» (%4$s — الحصة %5$d).',
				$conflict['teacher_name'],
				$conflict['subject_name'],
				$conflict['class_name'],
				$day_lbl,
				(int) $conflict['period_number']
			);

		$conflict['free_slots'] = self::suggest_free_slots( $conflict['teacher_id'], $target_class_id, 6 );
		return new WP_Error(
			'teacher_conflict',
			$msg,
			array(
				'status'   => 409,
				'conflict' => $conflict,
			)
		);
	}

	public static function save_slot( WP_REST_Request $req ) {
		global $wpdb;
		$class_id   = (int) $req->get_param( 'class_id' );
		$subject_id = (int) $req->get_param( 'subject_id' );
		$teacher_id = (int) $req->get_param( 'teacher_id' );

		if ( ! $teacher_id && $class_id && $subject_id ) {
			$t_cs       = Rowad_Database::table( 'class_subjects' );
			$teacher_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT teacher_id FROM {$t_cs} WHERE class_id = %d AND subject_id = %d",
					$class_id,
					$subject_id
				)
			);
		}

		if ( ! $teacher_id ) {
			return new WP_Error( 'no_assigned_teacher', 'يرجى إسناد هذه المادة إلى معلم أولاً قبل إضافتها للجدول.', array( 'status' => 400 ) );
		}

		$day    = (int) $req->get_param( 'day_of_week' );
		$period = (int) $req->get_param( 'period_number' );
		$start  = sanitize_text_field( (string) $req->get_param( 'start_time' ) ?: '07:30:00' );
		$end    = sanitize_text_field( (string) $req->get_param( 'end_time' ) ?: '08:15:00' );
		$room   = sanitize_text_field( (string) $req->get_param( 'room_name' ) );

		if ( ! $class_id || ! $subject_id || $day < 0 || $day > 4 || $period < 1 || $period > 8 ) {
			return new WP_Error( 'invalid_slot', 'بيانات الحصة غير مكتملة أو خارج النطاق.', array( 'status' => 400 ) );
		}

		$t_tt = Rowad_Database::table( 'timetable' );

		// Conflict check: teacher busy in another class at same day/period.
		$conflict = self::find_teacher_conflict( $teacher_id, $day, $period, $class_id );
		if ( $conflict ) {
			return self::build_conflict_error( $conflict, $class_id );
		}

		$wpdb->replace(
			$t_tt,
			array(
				'class_id'      => $class_id,
				'subject_id'    => $subject_id,
				'teacher_id'    => $teacher_id,
				'day_of_week'   => $day,
				'period_number' => $period,
				'start_time'    => $start,
				'end_time'      => $end,
				'room_name'     => $room,
			)
		);

		return rest_ensure_response( array( 'saved' => true ) );
	}

	public static function move_slot( WP_REST_Request $req ) {
		global $wpdb;
		$slot_id       = (int) $req['id'];
		$day_raw       = $req->get_param( 'day_of_week' );
		$period_raw    = $req->get_param( 'period_number' );
		$target_day    = ( null === $day_raw ) ? -1 : (int) $day_raw;
		$target_period = ( null === $period_raw ) ? 0 : (int) $period_raw;

		if ( $slot_id <= 0 || $target_day < 0 || $target_day > 4 || $target_period < 1 || $target_period > 8 ) {
			return new WP_Error( 'invalid_slot', 'بيانات الحصة المستهدفة غير صالحة.', array( 'status' => 400 ) );
		}

		$t_tt = Rowad_Database::table( 'timetable' );

		$wpdb->query( 'START TRANSACTION' );
		$source = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_tt} WHERE id = %d FOR UPDATE", $slot_id ), ARRAY_A );
		if ( ! $source ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'not_found', 'الحصة غير موجودة.', array( 'status' => 404 ) );
		}

		$src_day    = (int) $source['day_of_week'];
		$src_period = (int) $source['period_number'];
		$class_id   = (int) $source['class_id'];

		if ( $src_day === $target_day && $src_period === $target_period ) {
			$wpdb->query( 'COMMIT' );
			return rest_ensure_response( array( 'moved' => true, 'swapped' => false ) );
		}

		$target = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$t_tt} WHERE class_id = %d AND day_of_week = %d AND period_number = %d FOR UPDATE",
				$class_id,
				$target_day,
				$target_period
			),
			ARRAY_A
		);

		$src_conflict = self::find_teacher_conflict( (int) $source['teacher_id'], $target_day, $target_period, $class_id );
		if ( $src_conflict ) {
			$wpdb->query( 'ROLLBACK' );
			return self::build_conflict_error( $src_conflict, $class_id );
		}

		list( $def_t_start, $def_t_end ) = self::default_period_times( $target_period );
		$target_start = sanitize_text_field( (string) $req->get_param( 'start_time' ) ?: $def_t_start );
		$target_end   = sanitize_text_field( (string) $req->get_param( 'end_time' ) ?: $def_t_end );

		if ( $target ) {
			$tgt_conflict = self::find_teacher_conflict( (int) $target['teacher_id'], $src_day, $src_period, $class_id );
			if ( $tgt_conflict ) {
				$wpdb->query( 'ROLLBACK' );
				return self::build_conflict_error( $tgt_conflict, $class_id, true );
			}

			list( $src_start, $src_end ) = self::default_period_times( $src_period );
			$target_id = (int) $target['id'];

			$u1 = $wpdb->update(
				$t_tt,
				array( 'day_of_week' => 250, 'period_number' => 250 ),
				array( 'id' => $target_id ),
				array( '%d', '%d' ),
				array( '%d' )
			);
			$u2 = ( false !== $u1 ) ? $wpdb->update(
				$t_tt,
				array(
					'day_of_week'   => $target_day,
					'period_number' => $target_period,
					'start_time'    => $target_start,
					'end_time'      => $target_end,
				),
				array( 'id' => $slot_id ),
				array( '%d', '%d', '%s', '%s' ),
				array( '%d' )
			) : false;
			$u3 = ( false !== $u2 ) ? $wpdb->update(
				$t_tt,
				array(
					'day_of_week'   => $src_day,
					'period_number' => $src_period,
					'start_time'    => $src_start,
					'end_time'      => $src_end,
				),
				array( 'id' => $target_id ),
				array( '%d', '%d', '%s', '%s' ),
				array( '%d' )
			) : false;

			if ( false === $u1 || false === $u2 || false === $u3 ) {
				$wpdb->query( 'ROLLBACK' );
				return new WP_Error( 'db_error', 'تعذر تبديل الحصتين في قاعدة البيانات.', array( 'status' => 500 ) );
			}

			$wpdb->query( 'COMMIT' );
			return rest_ensure_response( array( 'moved' => true, 'swapped' => true ) );
		}

		$u = $wpdb->update(
			$t_tt,
			array(
				'day_of_week'   => $target_day,
				'period_number' => $target_period,
				'start_time'    => $target_start,
				'end_time'      => $target_end,
			),
			array( 'id' => $slot_id ),
			array( '%d', '%d', '%s', '%s' ),
			array( '%d' )
		);
		if ( false === $u ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'db_error', 'تعذر نقل الحصة في قاعدة البيانات.', array( 'status' => 500 ) );
		}

		$wpdb->query( 'COMMIT' );
		return rest_ensure_response( array( 'moved' => true, 'swapped' => false ) );
	}

	public static function delete_slot( WP_REST_Request $req ) {
		global $wpdb;
		$t_tt = Rowad_Database::table( 'timetable' );
		$wpdb->delete( $t_tt, array( 'id' => (int) $req['id'] ) );
		return rest_ensure_response( array( 'deleted' => true ) );
	}
}
