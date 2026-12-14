<?php

/**
 * Base REST API helpers, role checks, and ownership guards.
 *
 * @package Rowad_AlOmaraa
 */

if (! defined('ABSPATH')) {
	exit;
}

class Rowad_REST_Base
{

	const NS = 'rowad/v1';

	/**
	 * Verify logged-in user holds one of the permitted Rowad roles.
	 */
	public static function check_roles($allowed_roles)
	{
		if (! is_user_logged_in()) {
			return new WP_Error('rowad_unauthorized', 'يرجى تسجيل الدخول أولاً.', array('status' => 401));
		}
		$role = Rowad_Roles::get_user_primary_role();
		if (! in_array($role, (array) $allowed_roles, true)) {
			return new WP_Error('rowad_forbidden', 'ليست لديك صلاحية تنفيذ هذا الإجراء.', array('status' => 403));
		}
		return true;
	}

	/**
	 * Check whether parent_user_id is linked to student_user_id.
	 */
	public static function is_parent_of($parent_id, $student_id)
	{
		global $wpdb;
		$t_ps = Rowad_Database::table('parent_students');
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$t_ps} WHERE parent_user_id = %d AND student_user_id = %d",
				(int) $parent_id,
				(int) $student_id
			)
		);
		return ! empty($found);
	}

	/**
	 * Verify current user can view a given student's academic/bus records.
	 */
	public static function can_view_student($student_id)
	{
		$student_id = (int) $student_id;
		$uid        = get_current_user_id();
		$role       = Rowad_Roles::get_user_primary_role();

		if (in_array($role, array(Rowad_Roles::ROLE_ADMIN, Rowad_Roles::ROLE_STUDENT_AFFAIRS), true)) {
			return true;
		}
		if (Rowad_Roles::ROLE_TEACHER === $role) {
			return self::teacher_owns_student($uid, $student_id);
		}
		if (Rowad_Roles::ROLE_STUDENT === $role && $uid === $student_id) {
			return true;
		}
		if (Rowad_Roles::ROLE_PARENT === $role && self::is_parent_of($uid, $student_id)) {
			return true;
		}
		return false;
	}

	/**
	 * Get student profile row with class name.
	 */
	public static function get_student_profile($student_id)
	{
		global $wpdb;
		$t_sp = Rowad_Database::table('student_profiles');
		$t_cl = Rowad_Database::table('classes');
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT sp.*, c.name AS class_name, c.grade_level, c.track AS class_track
				 FROM {$t_sp} sp
				 LEFT JOIN {$t_cl} c ON c.id = sp.class_id
				 WHERE sp.user_id = %d",
				(int) $student_id
			),
			ARRAY_A
		);
	}

	/**
	 * Get full student personal, academic, bus & parent profile for portal display.
	 */
	public static function get_student_full_profile($student_id)
	{
		global $wpdb;
		$student_id = (int) $student_id;
		if ($student_id <= 0) {
			return null;
		}
		$t_sp  = Rowad_Database::table('student_profiles');
		$t_cl  = Rowad_Database::table('classes');
		$t_bus = Rowad_Database::table('buses');
		$t_ps  = Rowad_Database::table('parent_students');

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT u.ID AS user_id, u.display_name, u.user_email,
				        sp.student_code, sp.track, sp.national_id, sp.phone, sp.date_of_birth,
				        sp.enrollment_status, sp.bus_stop_name,
				        c.name AS class_name, c.grade_level, c.academic_year, c.section_gender, c.track AS class_track,
				        b.bus_number, b.route_name
				 FROM {$wpdb->users} u
				 LEFT JOIN {$t_sp} sp ON sp.user_id = u.ID
				 LEFT JOIN {$t_cl} c ON c.id = sp.class_id
				 LEFT JOIN {$t_bus} b ON b.id = sp.bus_id
				 WHERE u.ID = %d",
				$student_id
			),
			ARRAY_A
		);

		if (! $row) {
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

		$row['parent_name']  = $parent ? (string) $parent['parent_name'] : '';
		$row['parent_email'] = $parent ? (string) $parent['parent_email'] : '';
		if (empty($row['track'])) {
			$row['track'] = ! empty($row['class_track']) ? $row['class_track'] : 'national';
		}

		return $row;
	}

	/**
	 * Return list of children linked to a parent.
	 */
	public static function get_parent_children($parent_id)
	{
		global $wpdb;
		$t_ps = Rowad_Database::table('parent_students');
		$t_sp = Rowad_Database::table('student_profiles');
		$t_cl = Rowad_Database::table('classes');

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ps.student_user_id, ps.relationship, sp.track, sp.student_code, sp.class_id, sp.bus_id, sp.bus_plan, sp.bus_stop_name,
				        c.name AS class_name, c.grade_level, c.grade_code, c.academic_year, u.display_name
				 FROM {$t_ps} ps
				 INNER JOIN {$wpdb->users} u ON u.ID = ps.student_user_id
				 LEFT JOIN {$t_sp} sp ON sp.user_id = ps.student_user_id
				 LEFT JOIN {$t_cl} c ON c.id = sp.class_id
				 WHERE ps.parent_user_id = %d
				 ORDER BY u.display_name ASC",
				(int) $parent_id
			),
			ARRAY_A
		);

		return $rows ? $rows : array();
	}

	/**
	 * Verify teacher is assigned to a specific (class_id, subject_id) pair.
	 */
	public static function teacher_owns_class_subject($teacher_id, $class_id, $subject_id)
	{
		global $wpdb;
		$t_cs = Rowad_Database::table('class_subjects');
		$id   = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$t_cs} WHERE teacher_id = %d AND class_id = %d AND subject_id = %d",
				(int) $teacher_id,
				(int) $class_id,
				(int) $subject_id
			)
		);
		return ! empty($id);
	}

	/**
	 * Verify teacher teaches at least one subject in the student's enrolled class.
	 */
	public static function teacher_owns_student($teacher_id, $student_id)
	{
		global $wpdb;
		$t_sp = Rowad_Database::table('student_profiles');
		$t_cs = Rowad_Database::table('class_subjects');
		$id   = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT cs.id
				 FROM {$t_sp} sp
				 INNER JOIN {$t_cs} cs ON cs.class_id = sp.class_id
				 WHERE sp.user_id = %d AND cs.teacher_id = %d
				 LIMIT 1",
				(int) $student_id,
				(int) $teacher_id
			)
		);
		return ! empty($id);
	}

	/**
	 * Verify teacher teaches at least one subject in the given class.
	 */
	public static function teacher_owns_class($teacher_id, $class_id)
	{
		global $wpdb;
		$t_cs = Rowad_Database::table('class_subjects');
		$id   = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$t_cs} WHERE teacher_id = %d AND class_id = %d LIMIT 1",
				(int) $teacher_id,
				(int) $class_id
			)
		);
		return ! empty($id);
	}

	/**
	 * Verify teacher owns an exam (assigned to its class_id & subject_id, or created it).
	 */
	public static function teacher_owns_exam($teacher_id, $exam_id)
	{
		global $wpdb;
		$t_ex = Rowad_Database::table('exams');
		$exam = $wpdb->get_row(
			$wpdb->prepare("SELECT class_id, subject_id, teacher_id FROM {$t_ex} WHERE id = %d", (int) $exam_id),
			ARRAY_A
		);
		if (! $exam) {
			return false;
		}
		if (self::teacher_owns_class_subject($teacher_id, (int) $exam['class_id'], (int) $exam['subject_id'])) {
			return true;
		}
		return (int) $exam['teacher_id'] === (int) $teacher_id;
	}

	public static function sanitize_track($track)
	{
		return ('international' === sanitize_key($track)) ? 'international' : 'national';
	}

	public static function compute_grade_letter($score, $max_score)
	{
		if ($max_score <= 0) {
			return '-';
		}
		$pct = ($score / $max_score) * 100;
		if ($pct >= 95) {
			return 'A+';
		} elseif ($pct >= 90) {
			return 'A';
		} elseif ($pct >= 85) {
			return 'B+';
		} elseif ($pct >= 80) {
			return 'B';
		} elseif ($pct >= 75) {
			return 'C+';
		} elseif ($pct >= 70) {
			return 'C';
		} elseif ($pct >= 60) {
			return 'D';
		}
		return 'F';
	}
}
