<?php
/**
 * Custom relational MySQL schema (21 wp_rao_* tables) provisioned via dbDelta.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rowad_Database {

	const DB_VERSION = '1.5.0';

	/**
	 * Table names helper.
	 */
	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'rao_' . $name;
	}

	/**
	 * Return all 21 table identifiers.
	 */
	public static function all_table_names() {
		return array(
			'classes',
			'subjects',
			'class_subjects',
			'student_profiles',
			'parent_students',
			'timetable',
			'attendance',
			'exams',
			'exam_questions',
			'exam_attempts',
			'exam_answers',
			'grades',
			'buses',
			'bus_student_logs',
			'submissions',
			'student_invoices',
			'fee_payments',
			'student_notes',
			'fee_tariffs',
			'audit_log',
			'grade_catalog',
		);
	}

	/**
	 * Create or update all 14 custom tables.
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();

		$t_classes          = self::table( 'classes' );
		$t_subjects         = self::table( 'subjects' );
		$t_class_subjects   = self::table( 'class_subjects' );
		$t_student_profiles = self::table( 'student_profiles' );
		$t_parent_students  = self::table( 'parent_students' );
		$t_timetable        = self::table( 'timetable' );
		$t_attendance       = self::table( 'attendance' );
		$t_exams            = self::table( 'exams' );
		$t_exam_questions   = self::table( 'exam_questions' );
		$t_exam_attempts    = self::table( 'exam_attempts' );
		$t_exam_answers     = self::table( 'exam_answers' );
		$t_grades           = self::table( 'grades' );
		$t_buses            = self::table( 'buses' );
		$t_bus_logs         = self::table( 'bus_student_logs' );
		$t_submissions      = self::table( 'submissions' );
		$t_student_invoices = self::table( 'student_invoices' );
		$t_fee_payments     = self::table( 'fee_payments' );
		$t_student_notes    = self::table( 'student_notes' );
		$t_fee_tariffs      = self::table( 'fee_tariffs' );
		$t_audit_log        = self::table( 'audit_log' );
		$t_grade_catalog    = self::table( 'grade_catalog' );

		$sql = array();

		$sql[] = "CREATE TABLE {$t_classes} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			track VARCHAR(20) NOT NULL DEFAULT 'national',
			name VARCHAR(120) NOT NULL,
			grade_level VARCHAR(60) NOT NULL,
			stage_key VARCHAR(32) NOT NULL DEFAULT 'primary',
			grade_code VARCHAR(32) NOT NULL DEFAULT '',
			section_gender VARCHAR(20) NOT NULL DEFAULT 'boys',
			academic_year VARCHAR(20) NOT NULL DEFAULT '1447-1448',
			homeroom_teacher_id BIGINT UNSIGNED NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY idx_track (track),
			KEY idx_track_stage (track, stage_key),
			KEY idx_track_grade (track, grade_code)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_subjects} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			track VARCHAR(20) NOT NULL DEFAULT 'national',
			name VARCHAR(120) NOT NULL,
			code VARCHAR(32) NOT NULL,
			grade_level VARCHAR(60) NOT NULL DEFAULT '',
			grade_code VARCHAR(32) NOT NULL DEFAULT '',
			weekly_periods TINYINT UNSIGNED NOT NULL DEFAULT 3,
			color_hex VARCHAR(16) NOT NULL DEFAULT '#0C7177',
			PRIMARY KEY (id),
			KEY idx_track (track),
			KEY idx_track_grade (track, grade_code)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_class_subjects} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			class_id BIGINT UNSIGNED NOT NULL,
			subject_id BIGINT UNSIGNED NOT NULL,
			teacher_id BIGINT UNSIGNED NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY uniq_class_subject (class_id, subject_id),
			KEY idx_teacher (teacher_id)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_student_profiles} (
			user_id BIGINT UNSIGNED NOT NULL,
			track VARCHAR(20) NOT NULL DEFAULT 'national',
			student_code VARCHAR(40) NOT NULL,
			class_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			bus_id BIGINT UNSIGNED NULL,
			bus_plan VARCHAR(20) NOT NULL DEFAULT 'none',
			bus_stop_name VARCHAR(150) NOT NULL DEFAULT '',
			bus_stop_lat DECIMAL(10,7) NULL,
			bus_stop_lng DECIMAL(10,7) NULL,
			national_id VARCHAR(32) NOT NULL DEFAULT '',
			date_of_birth DATE NULL,
			gender VARCHAR(16) NOT NULL DEFAULT 'male',
			nationality VARCHAR(60) NOT NULL DEFAULT 'سعودي',
			phone VARCHAR(32) NOT NULL DEFAULT '',
			emergency_phone VARCHAR(32) NOT NULL DEFAULT '',
			address VARCHAR(255) NOT NULL DEFAULT '',
			blood_type VARCHAR(8) NOT NULL DEFAULT '',
			medical_notes VARCHAR(255) NOT NULL DEFAULT '',
			enrollment_status VARCHAR(24) NOT NULL DEFAULT 'active',
			enrolled_at DATE NULL,
			total_billed DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			total_paid DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			balance_due DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			fee_status VARCHAR(20) NOT NULL DEFAULT 'unbilled',
			PRIMARY KEY (user_id),
			UNIQUE KEY uniq_student_code (student_code),
			KEY idx_class (class_id),
			KEY idx_bus (bus_id),
			KEY idx_national_id (national_id),
			KEY idx_enroll_status (enrollment_status, track),
			KEY idx_fee_status (fee_status, class_id)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_parent_students} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			parent_user_id BIGINT UNSIGNED NOT NULL,
			student_user_id BIGINT UNSIGNED NOT NULL,
			relationship VARCHAR(40) NOT NULL DEFAULT 'father',
			PRIMARY KEY (id),
			UNIQUE KEY uniq_parent_student (parent_user_id, student_user_id),
			KEY idx_student (student_user_id)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_timetable} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			class_id BIGINT UNSIGNED NOT NULL,
			subject_id BIGINT UNSIGNED NOT NULL,
			teacher_id BIGINT UNSIGNED NOT NULL,
			day_of_week TINYINT UNSIGNED NOT NULL,
			period_number TINYINT UNSIGNED NOT NULL,
			start_time TIME NOT NULL,
			end_time TIME NOT NULL,
			room_name VARCHAR(60) NOT NULL DEFAULT '',
			PRIMARY KEY (id),
			UNIQUE KEY uniq_class_slot (class_id, day_of_week, period_number),
			KEY idx_teacher_slot (teacher_id, day_of_week, period_number)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_attendance} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			student_user_id BIGINT UNSIGNED NOT NULL,
			class_id BIGINT UNSIGNED NOT NULL,
			attendance_date DATE NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'present',
			notes VARCHAR(255) NOT NULL DEFAULT '',
			recorded_by BIGINT UNSIGNED NOT NULL,
			recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY uniq_student_day (student_user_id, attendance_date),
			KEY idx_class_day (class_id, attendance_date)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_exams} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			title VARCHAR(180) NOT NULL,
			subject_id BIGINT UNSIGNED NOT NULL,
			class_id BIGINT UNSIGNED NOT NULL,
			teacher_id BIGINT UNSIGNED NOT NULL,
			exam_type VARCHAR(30) NOT NULL DEFAULT 'midterm',
			exam_date DATE NOT NULL,
			start_time TIME NOT NULL,
			end_time TIME NOT NULL,
			duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 30,
			total_marks DECIMAL(6,2) NOT NULL DEFAULT 20.00,
			pass_marks DECIMAL(6,2) NOT NULL DEFAULT 10.00,
			instructions TEXT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'published',
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY idx_class_date (class_id, exam_date),
			KEY idx_teacher (teacher_id)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_exam_questions} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			exam_id BIGINT UNSIGNED NOT NULL,
			question_type VARCHAR(24) NOT NULL DEFAULT 'mcq',
			question_text TEXT NOT NULL,
			options_json LONGTEXT NULL,
			correct_answer TEXT NULL,
			marks DECIMAL(5,2) NOT NULL DEFAULT 2.00,
			sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 1,
			PRIMARY KEY (id),
			KEY idx_exam (exam_id)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_exam_attempts} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			exam_id BIGINT UNSIGNED NOT NULL,
			student_user_id BIGINT UNSIGNED NOT NULL,
			started_at DATETIME NOT NULL,
			submitted_at DATETIME NULL,
			auto_score DECIMAL(6,2) NOT NULL DEFAULT 0.00,
			manual_score DECIMAL(6,2) NOT NULL DEFAULT 0.00,
			total_score DECIMAL(6,2) NOT NULL DEFAULT 0.00,
			status VARCHAR(24) NOT NULL DEFAULT 'in_progress',
			teacher_feedback TEXT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY uniq_exam_student (exam_id, student_user_id),
			KEY idx_student (student_user_id)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_exam_answers} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			attempt_id BIGINT UNSIGNED NOT NULL,
			question_id BIGINT UNSIGNED NOT NULL,
			answer_text LONGTEXT NULL,
			is_correct TINYINT(1) NULL,
			awarded_marks DECIMAL(5,2) NULL,
			teacher_note VARCHAR(255) NULL,
			PRIMARY KEY (id),
			UNIQUE KEY uniq_attempt_question (attempt_id, question_id)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_grades} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			student_user_id BIGINT UNSIGNED NOT NULL,
			subject_id BIGINT UNSIGNED NOT NULL,
			class_id BIGINT UNSIGNED NOT NULL,
			term_name VARCHAR(60) NOT NULL DEFAULT 'Term 1',
			assessment_title VARCHAR(150) NOT NULL,
			exam_id BIGINT UNSIGNED NULL,
			score DECIMAL(6,2) NOT NULL DEFAULT 0.00,
			max_score DECIMAL(6,2) NOT NULL DEFAULT 20.00,
			grade_letter VARCHAR(8) NOT NULL DEFAULT '',
			recorded_by BIGINT UNSIGNED NOT NULL,
			recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY idx_student_subject (student_user_id, subject_id),
			KEY idx_exam (exam_id)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_buses} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			track VARCHAR(20) NOT NULL DEFAULT 'national',
			bus_number VARCHAR(30) NOT NULL,
			plate_number VARCHAR(40) NOT NULL,
			driver_user_id BIGINT UNSIGNED NULL,
			driver_name VARCHAR(120) NOT NULL,
			driver_phone VARCHAR(32) NOT NULL DEFAULT '',
			route_name VARCHAR(160) NOT NULL,
			route_waypoints_json LONGTEXT NULL,
			status VARCHAR(24) NOT NULL DEFAULT 'idle',
			current_lat DECIMAL(10,7) NULL,
			current_lng DECIMAL(10,7) NULL,
			current_speed DECIMAL(5,1) NOT NULL DEFAULT 0.0,
			heading SMALLINT UNSIGNED NOT NULL DEFAULT 0,
			last_updated_at DATETIME NULL,
			PRIMARY KEY (id),
			UNIQUE KEY uniq_bus_number (bus_number),
			KEY idx_driver (driver_user_id)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_bus_logs} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			bus_id BIGINT UNSIGNED NOT NULL,
			student_user_id BIGINT UNSIGNED NOT NULL,
			trip_date DATE NOT NULL,
			trip_type VARCHAR(20) NOT NULL DEFAULT 'morning',
			event_status VARCHAR(24) NOT NULL DEFAULT 'waiting',
			updated_by BIGINT UNSIGNED NOT NULL,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY uniq_bus_student_trip (bus_id, student_user_id, trip_date, trip_type),
			KEY idx_student_date (student_user_id, trip_date)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_submissions} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			ref_code VARCHAR(40) NOT NULL,
			form_type VARCHAR(30) NOT NULL DEFAULT 'admission',
			track VARCHAR(20) NOT NULL DEFAULT 'national',
			applicant_name VARCHAR(160) NOT NULL,
			phone VARCHAR(40) NOT NULL DEFAULT '',
			email VARCHAR(120) NOT NULL DEFAULT '',
			payload_json LONGTEXT NULL,
			status VARCHAR(24) NOT NULL DEFAULT 'new',
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY uniq_ref_code (ref_code),
			KEY idx_form_type (form_type)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_student_invoices} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			invoice_no VARCHAR(40) NOT NULL,
			student_user_id BIGINT UNSIGNED NOT NULL,
			academic_year VARCHAR(20) NOT NULL DEFAULT '1447-1448',
			term_name VARCHAR(60) NOT NULL DEFAULT 'الفصل الدراسي الأول',
			category VARCHAR(30) NOT NULL DEFAULT 'tuition',
			title VARCHAR(180) NOT NULL,
			gross_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			net_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			paid_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			due_date DATE NOT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'unpaid',
			notes VARCHAR(255) NOT NULL DEFAULT '',
			created_by BIGINT UNSIGNED NOT NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY uniq_invoice_no (invoice_no),
			KEY idx_student_status (student_user_id, status),
			KEY idx_due_status (status, due_date)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_fee_payments} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			receipt_no VARCHAR(40) NOT NULL,
			invoice_id BIGINT UNSIGNED NOT NULL,
			student_user_id BIGINT UNSIGNED NOT NULL,
			amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			payment_method VARCHAR(30) NOT NULL DEFAULT 'mada',
			reference_no VARCHAR(80) NOT NULL DEFAULT '',
			paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			notes VARCHAR(255) NOT NULL DEFAULT '',
			recorded_by BIGINT UNSIGNED NOT NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY uniq_receipt_no (receipt_no),
			KEY idx_student_paid (student_user_id, paid_at),
			KEY idx_invoice (invoice_id)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_student_notes} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			student_user_id BIGINT UNSIGNED NOT NULL,
			note_type VARCHAR(24) NOT NULL DEFAULT 'administrative',
			title VARCHAR(180) NOT NULL,
			body TEXT NOT NULL,
			recorded_by BIGINT UNSIGNED NOT NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY idx_student_type (student_user_id, note_type, created_at)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_fee_tariffs} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			track VARCHAR(20) NOT NULL DEFAULT 'national',
			stage_key VARCHAR(32) NOT NULL,
			stage_label_ar VARCHAR(100) NOT NULL,
			stage_label_en VARCHAR(100) NOT NULL,
			academic_year VARCHAR(20) NOT NULL DEFAULT '1447-1448',
			tuition_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			bus_one_way_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			bus_round_trip_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			books_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			uniform_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
			sibling_discount_pct DECIMAL(5,2) NOT NULL DEFAULT 0.00,
			is_active TINYINT(1) NOT NULL DEFAULT 1,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY uniq_track_stage_year (track, stage_key, academic_year),
			KEY idx_track_active (track, is_active)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_audit_log} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			actor_user_id BIGINT UNSIGNED NOT NULL,
			action_type VARCHAR(48) NOT NULL,
			entity_type VARCHAR(32) NOT NULL,
			entity_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			student_user_id BIGINT UNSIGNED NULL,
			details_json LONGTEXT NULL,
			ip_address VARCHAR(45) NOT NULL DEFAULT '',
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY idx_entity (entity_type, entity_id),
			KEY idx_student_time (student_user_id, created_at)
		) {$charset};";

		$sql[] = "CREATE TABLE {$t_grade_catalog} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			track VARCHAR(20) NOT NULL DEFAULT 'national',
			stage_key VARCHAR(32) NOT NULL DEFAULT 'primary',
			grade_code VARCHAR(32) NOT NULL,
			name_ar VARCHAR(100) NOT NULL,
			name_en VARCHAR(100) NOT NULL,
			sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 1,
			PRIMARY KEY (id),
			UNIQUE KEY uniq_grade_code (grade_code),
			KEY idx_track_stage (track, stage_key, sort_order)
		) {$charset};";

		foreach ( $sql as $query ) {
			dbDelta( $query );
		}

		update_option( 'rowad_db_version', self::DB_VERSION );
	}
}
