<?php
/**
 * WordPress Admin Settings & One-Click Demo Data Seeder for Rowad Al-Omaraa.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rowad_Seeder {

	const DEMO_PASS = 'Rowad@2026';

	/**
	 * Register theme settings menu page inside Appearance.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_post_rowad_seed_demo', array( __CLASS__, 'handle_seed_action' ) );
		add_action( 'admin_post_rowad_seed_bulk', array( __CLASS__, 'handle_bulk_seed_action' ) );
		add_action( 'admin_post_rowad_clear_bulk', array( __CLASS__, 'handle_clear_bulk_action' ) );
		add_action( 'admin_post_rowad_flush_routes', array( __CLASS__, 'handle_flush_action' ) );
	}

	public static function register_menu() {
		add_theme_page(
			'إعدادات رواد الأمراء | Rowad Settings',
			'إعدادات رواد الأمراء',
			'manage_options',
			'rowad-alomaraa-settings',
			array( __CLASS__, 'render_admin_page' )
		);
	}

	public static function handle_flush_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}
		check_admin_referer( 'rowad_flush_routes_nonce' );
		Rowad_Database::install();
		Rowad_Roles::register_roles();
		Rowad_Router::register_rewrites();
		flush_rewrite_rules();
		wp_safe_redirect( admin_url( 'themes.php?page=rowad-alomaraa-settings&rowad_msg=flushed' ) );
		exit;
	}

	public static function handle_seed_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}
		check_admin_referer( 'rowad_seed_demo_nonce' );
		self::seed_all();
		wp_safe_redirect( admin_url( 'themes.php?page=rowad-alomaraa-settings&rowad_msg=seeded' ) );
		exit;
	}

	public static function handle_bulk_seed_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}
		check_admin_referer( 'rowad_seed_bulk_nonce' );
		self::seed_bulk_scale( 1000 );
		wp_safe_redirect( admin_url( 'themes.php?page=rowad-alomaraa-settings&rowad_msg=bulk_seeded' ) );
		exit;
	}

	public static function handle_clear_bulk_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}
		check_admin_referer( 'rowad_clear_bulk_nonce' );
		self::clear_bulk_scale();
		wp_safe_redirect( admin_url( 'themes.php?page=rowad-alomaraa-settings&rowad_msg=bulk_cleared' ) );
		exit;
	}

	/**
	 * Create or return a demo WP user.
	 */
	private static function ensure_user( $username, $email, $display_name, $role ) {
		$user = get_user_by( 'login', $username );
		if ( $user ) {
			$user->set_role( $role );
			return (int) $user->ID;
		}
		$uid = wp_insert_user(
			array(
				'user_login'   => $username,
				'user_pass'    => self::DEMO_PASS,
				'user_email'   => $email,
				'display_name' => $display_name,
				'role'         => $role,
			)
		);
		if ( is_wp_error( $uid ) ) {
			return 0;
		}
		return (int) $uid;
	}

	/**
	 * Idempotent demo data seeder covering both National & International tracks.
	 */
	public static function seed_all() {
		global $wpdb;

		Rowad_Database::install();
		Rowad_Roles::register_roles();
		Rowad_Router::register_rewrites();
		flush_rewrite_rules();

		// 1. Create Demo Users (6 roles + 2nd teacher & 2nd child for isolation testing)
		$admin_id       = self::ensure_user( 'admin_rowad', 'admin.demo@rowadalomaraa.edu.sa', 'أ. فهد العتيبي (الإدارة)', Rowad_Roles::ROLE_ADMIN );
		$scheduler_id   = self::ensure_user( 'scheduler_rowad', 'scheduler.demo@rowadalomaraa.edu.sa', 'أ. عبد الله الشهري (مشرف الجداول)', Rowad_Roles::ROLE_SCHEDULER );
		$affairs_id     = self::ensure_user( 'affairs_rowad', 'affairs.demo@rowadalomaraa.edu.sa', 'أ. فهد العتيبي (رئيس شؤون الطلاب)', Rowad_Roles::ROLE_STUDENT_AFFAIRS );
		$teacher_id     = self::ensure_user( 'teacher_rowad', 'teacher.demo@rowadalomaraa.edu.sa', 'أ. خالد السبيعي (معلم الرياضيات)', Rowad_Roles::ROLE_TEACHER );
		$teacher_sci_id = self::ensure_user( 'teacher_science', 'teacher.sci@rowadalomaraa.edu.sa', 'أ. ماجد الحربي (معلم العلوم)', Rowad_Roles::ROLE_TEACHER );
		$student_nat_id = self::ensure_user( 'student_rowad', 'student.nat@rowadalomaraa.edu.sa', 'سلمان محمد القحطاني', Rowad_Roles::ROLE_STUDENT );
		$student_int_id = self::ensure_user( 'student_intl', 'student.intl@rowadalomaraa.edu.sa', 'Layan Mohammed Al-Qahtani', Rowad_Roles::ROLE_STUDENT );
		$parent_id      = self::ensure_user( 'parent_rowad', 'parent.demo@rowadalomaraa.edu.sa', 'محمد عبد الله القحطاني', Rowad_Roles::ROLE_PARENT );
		$driver_id      = self::ensure_user( 'driver_rowad', 'driver.demo@rowadalomaraa.edu.sa', 'سعد الدوسري (حافلة 104)', Rowad_Roles::ROLE_BUS_DRIVER );

		// 2. Academic Grade Catalog & Classes (National & International)
		Rowad_REST_Admin::ensure_default_grades_catalog();
		$t_classes = Rowad_Database::table( 'classes' );
		$nat_class_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_classes} WHERE name = %s", 'الصف الخامس الابتدائي — أ' ) );
		if ( ! $nat_class_id ) {
			$wpdb->insert(
				$t_classes,
				array(
					'track'               => 'national',
					'name'                => 'الصف الخامس الابتدائي — أ',
					'grade_level'         => 'الصف الخامس الابتدائي',
					'stage_key'           => 'primary',
					'grade_code'          => 'NAT-G5',
					'section_gender'      => 'boys',
					'academic_year'       => '1447-1448',
					'homeroom_teacher_id' => $teacher_id,
				)
			);
			$nat_class_id = (int) $wpdb->insert_id;
		} else {
			$wpdb->update( $t_classes, array( 'stage_key' => 'primary', 'grade_code' => 'NAT-G5' ), array( 'id' => $nat_class_id ) );
		}

		$int_class_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_classes} WHERE name = %s", 'Grade 3 — International A' ) );
		if ( ! $int_class_id ) {
			$wpdb->insert(
				$t_classes,
				array(
					'track'               => 'international',
					'name'                => 'Grade 3 — International A',
					'grade_level'         => 'Grade 3',
					'stage_key'           => 'primary',
					'grade_code'          => 'INT-G3',
					'section_gender'      => 'girls',
					'academic_year'       => '2026-2027',
					'homeroom_teacher_id' => $teacher_id,
				)
			);
			$int_class_id = (int) $wpdb->insert_id;
		} else {
			$wpdb->update( $t_classes, array( 'stage_key' => 'primary', 'grade_code' => 'INT-G3' ), array( 'id' => $int_class_id ) );
		}

		// 3. Subjects (tied to grade_code & weekly_periods)
		$t_subjects = Rowad_Database::table( 'subjects' );
		$subjects_seed = array(
			array( 'national', 'الرياضيات', 'MATH-5', 'الصف الخامس الابتدائي', 'NAT-G5', 5, '#0C7177' ),
			array( 'national', 'العلوم', 'SCI-5', 'الصف الخامس الابتدائي', 'NAT-G5', 4, '#2563EB' ),
			array( 'national', 'لغتي الجميلة', 'ARB-5', 'الصف الخامس الابتدائي', 'NAT-G5', 4, '#D97706' ),
			array( 'international', 'Mathematics (EN)', 'IMATH-3', 'Grade 3', 'INT-G3', 5, '#7C3AED' ),
			array( 'international', 'Science & STEM', 'ISCI-3', 'Grade 3', 'INT-G3', 4, '#059669' ),
		);
		$subject_ids = array();
		foreach ( $subjects_seed as $s ) {
			$existing_sub = $wpdb->get_row( $wpdb->prepare( "SELECT id, color_hex FROM {$t_subjects} WHERE code = %s", $s[2] ), ARRAY_A );
			if ( ! $existing_sub ) {
				$wpdb->insert(
					$t_subjects,
					array(
						'track'          => $s[0],
						'name'           => $s[1],
						'code'           => $s[2],
						'grade_level'    => $s[3],
						'grade_code'     => $s[4],
						'weekly_periods' => $s[5],
						'color_hex'      => $s[6],
					)
				);
				$sid = (int) $wpdb->insert_id;
			} else {
				$sid = (int) $existing_sub['id'];
				$upd = array(
					'grade_code'     => $s[4],
					'weekly_periods' => $s[5],
				);
				if ( in_array( strtoupper( (string) $existing_sub['color_hex'] ), array( '', '#1B527A', '#6E7538', '#74256D', '#0C7177' ), true ) ) {
					$upd['color_hex'] = $s[6];
				}
				$wpdb->update( $t_subjects, $upd, array( 'id' => $sid ) );
			}
			$subject_ids[ $s[2] ] = $sid;
		}

		// 4. Assign Subjects to Classes & Specific Teachers
		$t_cs = Rowad_Database::table( 'class_subjects' );
		$cs_pairs = array(
			array( $nat_class_id, $subject_ids['MATH-5'], $teacher_id ),
			array( $nat_class_id, $subject_ids['SCI-5'], $teacher_sci_id ),
			array( $nat_class_id, $subject_ids['ARB-5'], $teacher_id ),
			array( $int_class_id, $subject_ids['IMATH-3'], $teacher_id ),
			array( $int_class_id, $subject_ids['ISCI-3'], $teacher_sci_id ),
		);
		foreach ( $cs_pairs as $p ) {
			$wpdb->replace(
				$t_cs,
				array(
					'class_id'   => $p[0],
					'subject_id' => $p[1],
					'teacher_id' => $p[2],
				)
			);
		}

		// 5. Bus #104 (Ishbiliyah Exit 9 Route)
		$t_buses   = Rowad_Database::table( 'buses' );
		$waypoints = array(
			array( 'lat' => 24.7905, 'lng' => 46.7845, 'label' => 'مدارس رواد الأمراء — حي إشبيلية (مخرج 9)' ),
			array( 'lat' => 24.7942, 'lng' => 46.7798, 'label' => 'شارع عبد الله بن قيس' ),
			array( 'lat' => 24.7988, 'lng' => 46.7745, 'label' => 'دوار طريق الشيخ جابر الصباح' ),
			array( 'lat' => 24.8035, 'lng' => 46.7690, 'label' => 'حي الحمراء — المحطة الأولى' ),
			array( 'lat' => 24.8078, 'lng' => 46.7762, 'label' => 'حي اليرموك — محطة الطالب' ),
		);
		$bus_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_buses} WHERE bus_number = %s", 'BUS-104' ) );
		if ( ! $bus_id ) {
			$wpdb->insert(
				$t_buses,
				array(
					'track'                => 'national',
					'bus_number'           => 'BUS-104',
					'plate_number'         => 'أ د ر 4104',
					'driver_user_id'       => $driver_id,
					'driver_name'          => 'سعد الدوسري',
					'driver_phone'         => '0555123404',
					'route_name'           => 'مسار إشبيلية — الحمراء — اليرموك',
					'route_waypoints_json' => wp_json_encode( $waypoints ),
					'status'               => 'active_morning',
					'current_lat'          => 24.7942,
					'current_lng'          => 46.7798,
					'current_speed'        => 38.5,
					'heading'              => 45,
					'last_updated_at'      => current_time( 'mysql' ),
				)
			);
			$bus_id = (int) $wpdb->insert_id;
		}

		// 6. Student Profiles & Parent Links
		$t_sp = Rowad_Database::table( 'student_profiles' );
		$wpdb->replace(
			$t_sp,
			array(
				'user_id'           => $student_nat_id,
				'track'             => 'national',
				'student_code'      => 'RAO-1447-101',
				'class_id'          => $nat_class_id,
				'bus_id'            => $bus_id,
				'bus_plan'          => 'round_trip',
				'bus_stop_name'     => 'حي اليرموك — محطة 4',
				'bus_stop_lat'      => 24.8078,
				'bus_stop_lng'      => 46.7762,
				'national_id'       => '1124567890',
				'date_of_birth'     => '2015-05-14',
				'gender'            => 'male',
				'nationality'       => 'سعودي',
				'phone'             => '0555981001',
				'emergency_phone'   => '0555981009',
				'address'           => 'الرياض — حي اليرموك — شارع الصحابة',
				'blood_type'        => 'O+',
				'medical_notes'     => 'لا توجد حساسية أو حالات مزمنة',
				'enrollment_status' => 'active',
				'enrolled_at'       => '2025-08-25',
			)
		);
		$wpdb->replace(
			$t_sp,
			array(
				'user_id'           => $student_int_id,
				'track'             => 'international',
				'student_code'      => 'RAO-INT-204',
				'class_id'          => $int_class_id,
				'bus_id'            => $bus_id,
				'bus_plan'          => 'none',
				'bus_stop_name'     => 'Al-Yarmuk Stop 4',
				'bus_stop_lat'      => 24.8078,
				'bus_stop_lng'      => 46.7762,
				'national_id'       => '1129876543',
				'date_of_birth'     => '2017-09-22',
				'gender'            => 'female',
				'nationality'       => 'Saudi',
				'phone'             => '0555982002',
				'emergency_phone'   => '0555981009',
				'address'           => 'Riyadh · Al-Yarmuk District',
				'blood_type'        => 'A+',
				'medical_notes'     => 'None',
				'enrollment_status' => 'active',
				'enrolled_at'       => '2025-08-25',
			)
		);

		$t_ps = Rowad_Database::table( 'parent_students' );
		$wpdb->replace( $t_ps, array( 'parent_user_id' => $parent_id, 'student_user_id' => $student_nat_id, 'relationship' => 'father' ) );
		$wpdb->replace( $t_ps, array( 'parent_user_id' => $parent_id, 'student_user_id' => $student_int_id, 'relationship' => 'father' ) );

		// 7. Weekly Timetable (Sunday=0 .. Thursday=4)
		$t_tt = Rowad_Database::table( 'timetable' );
		$slots = array(
			array( $nat_class_id, $subject_ids['MATH-5'], $teacher_id, 0, 1, '07:30:00', '08:15:00', 'قاعة 102' ),
			array( $nat_class_id, $subject_ids['SCI-5'], $teacher_sci_id, 0, 2, '08:20:00', '09:05:00', 'مختبر العلوم' ),
			array( $nat_class_id, $subject_ids['ARB-5'], $teacher_id, 1, 1, '07:30:00', '08:15:00', 'قاعة 102' ),
			array( $nat_class_id, $subject_ids['MATH-5'], $teacher_id, 2, 2, '08:20:00', '09:05:00', 'قاعة 102' ),
			array( $nat_class_id, $subject_ids['SCI-5'], $teacher_sci_id, 3, 1, '07:30:00', '08:15:00', 'مختبر العلوم' ),
			array( $nat_class_id, $subject_ids['ARB-5'], $teacher_id, 4, 3, '09:30:00', '10:15:00', 'قاعة 102' ),
			array( $int_class_id, $subject_ids['IMATH-3'], $teacher_id, 0, 3, '09:30:00', '10:15:00', 'Room B-201' ),
			array( $int_class_id, $subject_ids['ISCI-3'], $teacher_sci_id, 1, 2, '08:20:00', '09:05:00', 'STEM Lab' ),
			array( $int_class_id, $subject_ids['IMATH-3'], $teacher_id, 3, 2, '08:20:00', '09:05:00', 'Room B-201' ),
		);
		foreach ( $slots as $sl ) {
			$wpdb->replace(
				$t_tt,
				array(
					'class_id'      => $sl[0],
					'subject_id'    => $sl[1],
					'teacher_id'    => $sl[2],
					'day_of_week'   => $sl[3],
					'period_number' => $sl[4],
					'start_time'    => $sl[5],
					'end_time'      => $sl[6],
					'room_name'     => $sl[7],
				)
			);
		}

		// 8. Sample Attendance (last 6 school days)
		$t_att = Rowad_Database::table( 'attendance' );
		$statuses = array( 'present', 'present', 'present', 'late', 'present', 'present' );
		for ( $i = 0; $i < 6; $i++ ) {
			$d = gmdate( 'Y-m-d', strtotime( "-{$i} days" ) );
			$wpdb->replace(
				$t_att,
				array(
					'student_user_id' => $student_nat_id,
					'class_id'        => $nat_class_id,
					'attendance_date' => $d,
					'status'          => $statuses[ $i ],
					'notes'           => ( 'late' === $statuses[ $i ] ) ? 'تأخر 10 دقائق عن الطابور الصباحي' : '',
					'recorded_by'     => $teacher_id,
				)
			);
			$wpdb->replace(
				$t_att,
				array(
					'student_user_id' => $student_int_id,
					'class_id'        => $int_class_id,
					'attendance_date' => $d,
					'status'          => 'present',
					'notes'           => '',
					'recorded_by'     => $teacher_id,
				)
			);
		}

		// 9. Online Exam (Open Today + Scheduled Next Week)
		$t_exams     = Rowad_Database::table( 'exams' );
		$t_questions = Rowad_Database::table( 'exam_questions' );
		$today       = current_time( 'Y-m-d' );
		$next_week   = gmdate( 'Y-m-d', strtotime( '+5 days' ) );

		$exam1_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_exams} WHERE title = %s", 'اختبار منتصف الفصل — الرياضيات (تجريبي)' ) );
		if ( ! $exam1_id ) {
			$wpdb->insert(
				$t_exams,
				array(
					'title'            => 'اختبار منتصف الفصل — الرياضيات (تجريبي)',
					'subject_id'       => $subject_ids['MATH-5'],
					'class_id'         => $nat_class_id,
					'teacher_id'       => $teacher_id,
					'exam_type'        => 'midterm',
					'exam_date'        => $today,
					'start_time'       => '00:00:00',
					'end_time'         => '23:59:59',
					'duration_minutes' => 25,
					'total_marks'      => 10.00,
					'pass_marks'       => 5.00,
					'instructions'     => 'أجب عن جميع الأسئلة؛ يتم تصحيح الأسئلة الموضوعية تلقائياً والمقالية من قبل المعلم.',
					'status'           => 'published',
				)
			);
			$exam1_id = (int) $wpdb->insert_id;

			$wpdb->insert(
				$t_questions,
				array(
					'exam_id'        => $exam1_id,
					'question_type'  => 'mcq',
					'question_text'  => 'ما ناتج ضرب 12 × 8؟',
					'options_json'   => wp_json_encode( array( '84', '96', '104', '88' ) ),
					'correct_answer' => '96',
					'marks'          => 3.00,
					'sort_order'     => 1,
				)
			);
			$wpdb->insert(
				$t_questions,
				array(
					'exam_id'        => $exam1_id,
					'question_type'  => 'true_false',
					'question_text'  => 'مجموع زوايا المثلث يساوي 180 درجة.',
					'options_json'   => wp_json_encode( array( 'صح', 'خطأ' ) ),
					'correct_answer' => 'صح',
					'marks'          => 3.00,
					'sort_order'     => 2,
				)
			);
			$wpdb->insert(
				$t_questions,
				array(
					'exam_id'        => $exam1_id,
					'question_type'  => 'essay',
					'question_text'  => 'اشرح بخطوات واضحة كيف تحسب محيط مستطيل طوله 9 سم وعرضه 4 سم.',
					'options_json'   => null,
					'correct_answer' => '2 × (9 + 4) = 26 سم',
					'marks'          => 4.00,
					'sort_order'     => 3,
				)
			);
		}

		$exam2_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_exams} WHERE title = %s", 'اختبار العلوم — الطاقة والحركة (مجدول)' ) );
		if ( ! $exam2_id ) {
			$wpdb->insert(
				$t_exams,
				array(
					'title'            => 'اختبار العلوم — الطاقة والحركة (مجدول)',
					'subject_id'       => $subject_ids['SCI-5'],
					'class_id'         => $nat_class_id,
					'teacher_id'       => $teacher_sci_id,
					'exam_type'        => 'quiz',
					'exam_date'        => $next_week,
					'start_time'       => '09:00:00',
					'end_time'         => '11:00:00',
					'duration_minutes' => 20,
					'total_marks'      => 15.00,
					'pass_marks'       => 7.50,
					'instructions'     => 'اختبار مجدول للأسبوع القادم.',
					'status'           => 'published',
				)
			);
		}

		$exam3_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_exams} WHERE title = %s", 'Grade 3 STEM — Mid-Term Quiz' ) );
		if ( ! $exam3_id ) {
			$wpdb->insert(
				$t_exams,
				array(
					'title'            => 'Grade 3 STEM — Mid-Term Quiz',
					'subject_id'       => $subject_ids['ISCI-3'],
					'class_id'         => $int_class_id,
					'teacher_id'       => $teacher_sci_id,
					'exam_type'        => 'quiz',
					'exam_date'        => $today,
					'start_time'       => '00:00:00',
					'end_time'         => '23:59:59',
					'duration_minutes' => 20,
					'total_marks'      => 10.00,
					'pass_marks'       => 5.00,
					'instructions'     => 'Answer all multiple-choice and short-answer questions carefully.',
					'status'           => 'published',
				)
			);
			$exam3_id = (int) $wpdb->insert_id;

			$wpdb->insert(
				$t_questions,
				array(
					'exam_id'        => $exam3_id,
					'question_type'  => 'mcq',
					'question_text'  => 'Which state of matter keeps its own fixed shape?',
					'options_json'   => wp_json_encode( array( 'Solid', 'Liquid', 'Gas', 'Vapor' ) ),
					'correct_answer' => 'Solid',
					'marks'          => 5.00,
					'sort_order'     => 1,
				)
			);
			$wpdb->insert(
				$t_questions,
				array(
					'exam_id'        => $exam3_id,
					'question_type'  => 'true_false',
					'question_text'  => 'Plants use sunlight to produce food through photosynthesis.',
					'options_json'   => wp_json_encode( array( 'True', 'False' ) ),
					'correct_answer' => 'True',
					'marks'          => 5.00,
					'sort_order'     => 2,
				)
			);
		}

		// 10. Sample Grades
		$t_grades = Rowad_Database::table( 'grades' );
		if ( 0 === (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_grades}" ) ) {
			$wpdb->insert(
				$t_grades,
				array(
					'student_user_id'  => $student_nat_id,
					'subject_id'       => $subject_ids['MATH-5'],
					'class_id'         => $nat_class_id,
					'term_name'        => 'الفصل الأول',
					'assessment_title' => 'أعمال السنة والمشاركة',
					'score'            => 19.00,
					'max_score'        => 20.00,
					'grade_letter'     => 'A+',
					'recorded_by'      => $teacher_id,
				)
			);
			$wpdb->insert(
				$t_grades,
				array(
					'student_user_id'  => $student_nat_id,
					'subject_id'       => $subject_ids['SCI-5'],
					'class_id'         => $nat_class_id,
					'term_name'        => 'الفصل الأول',
					'assessment_title' => 'التقويم العملي — المختبر',
					'score'            => 18.00,
					'max_score'        => 20.00,
					'grade_letter'     => 'A',
					'recorded_by'      => $teacher_id,
				)
			);
			$wpdb->insert(
				$t_grades,
				array(
					'student_user_id'  => $student_int_id,
					'subject_id'       => $subject_ids['IMATH-3'],
					'class_id'         => $int_class_id,
					'term_name'        => 'Term 1',
					'assessment_title' => 'Problem Solving Assessment',
					'score'            => 19.50,
					'max_score'        => 20.00,
					'grade_letter'     => 'A+',
					'recorded_by'      => $teacher_id,
				)
			);
		}

		// 11. Today's Bus Boarding Status
		$t_bus_logs = Rowad_Database::table( 'bus_student_logs' );
		$wpdb->replace(
			$t_bus_logs,
			array(
				'bus_id'          => $bus_id,
				'student_user_id' => $student_nat_id,
				'trip_date'       => $today,
				'trip_type'       => 'morning',
				'event_status'    => 'boarded',
				'updated_by'      => $driver_id,
			)
		);
		$wpdb->replace(
			$t_bus_logs,
			array(
				'bus_id'          => $bus_id,
				'student_user_id' => $student_int_id,
				'trip_date'       => $today,
				'trip_type'       => 'morning',
				'event_status'    => 'waiting',
				'updated_by'      => $driver_id,
			)
		);

		// 12. Student Affairs Fee Tariffs, Tuition Invoices, Payments, Notes & Admissions Sample
		Rowad_REST_Student_Affairs::ensure_default_tariffs();
		$t_inv   = Rowad_Database::table( 'student_invoices' );
		$t_pay   = Rowad_Database::table( 'fee_payments' );
		$t_notes = Rowad_Database::table( 'student_notes' );
		$t_sub   = Rowad_Database::table( 'submissions' );

		if ( 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_inv} WHERE student_user_id = %d", $student_nat_id ) ) ) {
			$wpdb->insert(
				$t_inv,
				array(
					'invoice_no'      => 'INV-2026-1001',
					'student_user_id' => $student_nat_id,
					'academic_year'   => '1447-1448',
					'term_name'       => 'الفصل الدراسي الأول',
					'category'        => 'tuition',
					'title'           => 'الرسوم الدراسية — الصف الخامس الابتدائي',
					'gross_amount'    => 12000.00,
					'discount_amount' => 0.00,
					'net_amount'      => 12000.00,
					'paid_amount'     => 8000.00,
					'due_date'        => gmdate( 'Y-m-d', strtotime( '+30 days' ) ),
					'status'          => 'partial',
					'created_by'      => $affairs_id,
				)
			);
			$nat_tuition_inv = (int) $wpdb->insert_id;

			$wpdb->insert(
				$t_inv,
				array(
					'invoice_no'      => 'INV-2026-1002',
					'student_user_id' => $student_nat_id,
					'academic_year'   => '1447-1448',
					'term_name'       => 'الفصل الدراسي الأول',
					'category'        => 'bus',
					'title'           => 'اشتراك الحافلة المدرسية (ذهاب وعودة)',
					'gross_amount'    => 2500.00,
					'discount_amount' => 0.00,
					'net_amount'      => 2500.00,
					'paid_amount'     => 0.00,
					'due_date'        => gmdate( 'Y-m-d', strtotime( '+15 days' ) ),
					'status'          => 'unpaid',
					'created_by'      => $affairs_id,
				)
			);

			$wpdb->insert(
				$t_pay,
				array(
					'receipt_no'      => 'RCP-2026-5001',
					'invoice_id'      => $nat_tuition_inv,
					'student_user_id' => $student_nat_id,
					'amount'          => 8000.00,
					'payment_method'  => 'mada',
					'reference_no'    => 'MADA-884120',
					'paid_at'         => current_time( 'mysql' ),
					'notes'           => 'الدفعة الأولى من الرسوم الدراسية',
					'recorded_by'     => $affairs_id,
				)
			);
		}

		if ( 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_inv} WHERE student_user_id = %d", $student_int_id ) ) ) {
			$wpdb->insert(
				$t_inv,
				array(
					'invoice_no'      => 'INV-2026-2001',
					'student_user_id' => $student_int_id,
					'academic_year'   => '2026-2027',
					'term_name'       => 'Full Academic Year',
					'category'        => 'tuition',
					'title'           => 'Annual International Tuition — Grade 3 (Sibling Discount Applied)',
					'gross_amount'    => 22000.00,
					'discount_amount' => 1000.00,
					'net_amount'      => 21000.00,
					'paid_amount'     => 21000.00,
					'due_date'        => gmdate( 'Y-m-d', strtotime( '+30 days' ) ),
					'status'          => 'paid',
					'created_by'      => $affairs_id,
				)
			);
			$int_tuition_inv = (int) $wpdb->insert_id;

			$wpdb->insert(
				$t_pay,
				array(
					'receipt_no'      => 'RCP-2026-5002',
					'invoice_id'      => $int_tuition_inv,
					'student_user_id' => $student_int_id,
					'amount'          => 21000.00,
					'payment_method'  => 'bank_transfer',
					'reference_no'    => 'IBAN-990441',
					'paid_at'         => current_time( 'mysql' ),
					'notes'           => 'Full annual tuition settlement',
					'recorded_by'     => $affairs_id,
				)
			);
		}

		Rowad_REST_Student_Affairs::recompute_student_financials( $student_nat_id );
		Rowad_REST_Student_Affairs::recompute_student_financials( $student_int_id );

		if ( 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_notes} WHERE student_user_id = %d", $student_nat_id ) ) ) {
			$wpdb->insert(
				$t_notes,
				array(
					'student_user_id' => $student_nat_id,
					'note_type'       => 'commendation',
					'title'           => 'تميز وانضباط في الإذاعة المدرسية',
					'body'            => 'توجيه شهادة شكر وتقدير للطالب سلمان القحطاني لمشاركته المتميزة في الأسبوع الثقافي.',
					'recorded_by'     => $affairs_id,
				)
			);
			$wpdb->insert(
				$t_notes,
				array(
					'student_user_id' => $student_nat_id,
					'note_type'       => 'medical',
					'title'           => 'تحديث البطاقة الصحية السنوية',
					'body'            => 'تم استلام شهادة الفحص الطبي الدوري بحالة صحية ممتازة.',
					'recorded_by'     => $affairs_id,
				)
			);
		}

		if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_sub} WHERE ref_code = %s", 'REG-2026-1001' ) ) ) {
			$wpdb->insert(
				$t_sub,
				array(
					'ref_code'       => 'REG-2026-1001',
					'form_type'      => 'admission',
					'track'          => 'national',
					'applicant_name' => 'فيصل سعد الدوسري',
					'phone'          => '0554321987',
					'email'          => 'faisal.parent@example.com',
					'payload_json'   => wp_json_encode( array( 'student_name' => 'عبد العزيز فيصل الدوسري', 'grade' => 'الصف الرابع الابتدائي' ) ),
					'status'         => 'new',
				)
			);
		}
	}

	/**
	 * Execute a batched multi-row INSERT/INSERT IGNORE supporting explicit NULL values.
	 */
	private static function bulk_insert_rows( $table, $columns, $rows, $types, $ignore = false, $chunk_size = 200 ) {
		global $wpdb;
		if ( empty( $rows ) ) {
			return 0;
		}
		$verb        = $ignore ? 'INSERT IGNORE INTO' : 'INSERT INTO';
		$col_list    = implode( ', ', $columns );
		$total_count = 0;

		foreach ( array_chunk( $rows, $chunk_size ) as $chunk ) {
			$placeholders = array();
			$args         = array();
			foreach ( $chunk as $row ) {
				$row_ph = array();
				foreach ( $row as $idx => $val ) {
					if ( null === $val ) {
						$row_ph[] = 'NULL';
					} else {
						$row_ph[] = $types[ $idx ];
						$args[]   = $val;
					}
				}
				$placeholders[] = '(' . implode( ', ', $row_ph ) . ')';
			}
			$sql = "{$verb} {$table} ({$col_list}) VALUES " . implode( ', ', $placeholders );
			if ( ! empty( $args ) ) {
				$sql = $wpdb->prepare( $sql, $args );
			}
			$res = $wpdb->query( $sql );
			if ( false === $res ) {
				throw new RuntimeException( 'Bulk insert failed on ' . $table . ': ' . $wpdb->last_error );
			}
			$total_count += count( $chunk );
		}
		return $total_count;
	}

	/**
	 * High-speed idempotent bulk WP user insert with precomputed password hash and capabilities.
	 */
	private static function bulk_insert_users( $specs, $pass_hash ) {
		global $wpdb;
		if ( empty( $specs ) ) {
			return array();
		}

		$logins   = array_values( array_unique( wp_list_pluck( $specs, 'user_login' ) ) );
		$existing = array();
		foreach ( array_chunk( $logins, 250 ) as $chunk ) {
			$ph   = implode( ', ', array_fill( 0, count( $chunk ), '%s' ) );
			$rows = $wpdb->get_results(
				$wpdb->prepare( "SELECT ID, user_login FROM {$wpdb->users} WHERE user_login IN ({$ph})", $chunk ),
				ARRAY_A
			);
			foreach ( (array) $rows as $r ) {
				$existing[ $r['user_login'] ] = (int) $r['ID'];
			}
		}

		$now          = current_time( 'mysql' );
		$cap_key      = $wpdb->get_blog_prefix() . 'capabilities';
		$level_key    = $wpdb->get_blog_prefix() . 'user_level';
		$to_insert    = array();
		$spec_by_login = array();

		foreach ( $specs as $sp ) {
			$login = $sp['user_login'];
			$spec_by_login[ $login ] = $sp;
			if ( isset( $existing[ $login ] ) ) {
				continue;
			}
			$to_insert[] = array(
				$login,
				$pass_hash,
				sanitize_title( $login ),
				$sp['user_email'],
				'',
				$now,
				'',
				0,
				$sp['display_name'],
			);
		}

		if ( ! empty( $to_insert ) ) {
			$user_cols  = array( 'user_login', 'user_pass', 'user_nicename', 'user_email', 'user_url', 'user_registered', 'user_activation_key', 'user_status', 'display_name' );
			$user_types = array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' );
			$meta_cols  = array( 'user_id', 'meta_key', 'meta_value' );
			$meta_types = array( '%d', '%s', '%s' );

			foreach ( array_chunk( $to_insert, 100 ) as $batch ) {
				$wpdb->query( 'START TRANSACTION' );
				try {
					self::bulk_insert_rows( $wpdb->users, $user_cols, $batch, $user_types, false, 100 );
					$batch_logins = array_map( function ( $r ) { return $r[0]; }, $batch );
					$ph           = implode( ', ', array_fill( 0, count( $batch_logins ), '%s' ) );
					$inserted     = $wpdb->get_results(
						$wpdb->prepare( "SELECT ID, user_login FROM {$wpdb->users} WHERE user_login IN ({$ph})", $batch_logins ),
						ARRAY_A
					);

					$meta_rows = array();
					foreach ( (array) $inserted as $u ) {
						$uid   = (int) $u['ID'];
						$login = $u['user_login'];
						$existing[ $login ] = $uid;
						$sp    = $spec_by_login[ $login ];
						$caps  = serialize( array( $sp['role'] => true ) );

						$meta_rows[] = array( $uid, $cap_key, $caps );
						$meta_rows[] = array( $uid, $level_key, '0' );
						$meta_rows[] = array( $uid, 'nickname', $sp['display_name'] );
						$meta_rows[] = array( $uid, 'first_name', $sp['first_name'] );
						$meta_rows[] = array( $uid, 'last_name', $sp['last_name'] );
						$meta_rows[] = array( $uid, '_rowad_bulk_seed', '1' );
					}
					self::bulk_insert_rows( $wpdb->usermeta, $meta_cols, $meta_rows, $meta_types, false, 300 );
					$wpdb->query( 'COMMIT' );
				} catch ( Throwable $e ) {
					$wpdb->query( 'ROLLBACK' );
					throw $e;
				}
			}
		}

		return $existing;
	}

	/**
	 * Seed 1,000 students, ~600 parents, 40 classes, 14 teachers, 10 buses,
	 * invoices, payments, attendance, grades, notes, bus logs & admissions.
	 */
	public static function seed_bulk_scale( $target_students = 1000 ) {
		global $wpdb;
		$t_start = microtime( true );
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 );
		}
		mt_srand( 20261211 );

		// Guarantee base demo accounts, 30 grade catalog rows, and 8 default tariffs.
		self::seed_all();

		$pass_hash  = wp_hash_password( self::DEMO_PASS );
		$today      = current_time( 'Y-m-d' );
		$now_mysql  = current_time( 'mysql' );
		$today_ts   = strtotime( $today );
		$affairs_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->users} WHERE user_login = %s", 'affairs_rowad' ) ) ?: 1;
		$base_t1    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->users} WHERE user_login = %s", 'teacher_rowad' ) ) ?: 1;
		$base_t2    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->users} WHERE user_login = %s", 'teacher_science' ) ) ?: $base_t1;

		// 1. Teachers (12 new + 2 base = 14) & Bus Drivers (9 new + 1 base = 10).
		$teacher_names = array(
			array( 'أ. عبد الرحمن الغامدي', 'عبد الرحمن', 'الغامدي' ),
			array( 'أ. سلطان المالكي', 'سلطان', 'المالكي' ),
			array( 'أ. تركي العتيبي', 'تركي', 'العتيبي' ),
			array( 'أ. بندر الزهراني', 'بندر', 'الزهراني' ),
			array( 'أ. نورة الشهري', 'نورة', 'الشهري' ),
			array( 'أ. سارة السبيعي', 'سارة', 'السبيعي' ),
			array( 'Mr. Tariq Al-Harbi', 'Tariq', 'Al-Harbi' ),
			array( 'Ms. Reem Al-Qahtani', 'Reem', 'Al-Qahtani' ),
			array( 'Mr. Omar Al-Dosari', 'Omar', 'Al-Dosari' ),
			array( 'Ms. Dana Al-Mutairi', 'Dana', 'Al-Mutairi' ),
			array( 'أ. ياسر الحربي', 'ياسر', 'الحربي' ),
			array( 'أ. مها العمري', 'مها', 'العمري' ),
		);
		$driver_names = array(
			array( 'راشد الشمري', 'راشد', 'الشمري', '0555123401' ),
			array( 'ناصر العنزي', 'ناصر', 'العنزي', '0555123402' ),
			array( 'متعب الرشيدي', 'متعب', 'الرشيدي', '0555123403' ),
			array( 'مبارك الشهراني', 'مبارك', 'الشهراني', '0555123405' ),
			array( 'فالح السهلي', 'فالح', 'السهلي', '0555123406' ),
			array( 'ماجد الرويلي', 'ماجد', 'الرويلي', '0555123407' ),
			array( 'Kareem Al-Bishi', 'Kareem', 'Al-Bishi', '0555123408' ),
			array( 'Sami Al-Juhani', 'Sami', 'Al-Juhani', '0555123409' ),
			array( 'Adel Al-Zahrani', 'Adel', 'Al-Zahrani', '0555123410' ),
		);

		$staff_specs = array();
		foreach ( $teacher_names as $idx => $tn ) {
			$num           = str_pad( (string) ( $idx + 1 ), 2, '0', STR_PAD_LEFT );
			$staff_specs[] = array(
				'user_login'   => 'tch_' . $num,
				'user_email'   => 'tch.' . $num . '@rowadalomaraa.edu.sa',
				'display_name' => $tn[0],
				'first_name'   => $tn[1],
				'last_name'    => $tn[2],
				'role'         => Rowad_Roles::ROLE_TEACHER,
			);
		}
		foreach ( $driver_names as $idx => $dn ) {
			$num           = str_pad( (string) ( $idx + 1 ), 2, '0', STR_PAD_LEFT );
			$staff_specs[] = array(
				'user_login'   => 'drv_' . $num,
				'user_email'   => 'drv.' . $num . '@rowadalomaraa.edu.sa',
				'display_name' => $dn[0],
				'first_name'   => $dn[1],
				'last_name'    => $dn[2],
				'role'         => Rowad_Roles::ROLE_BUS_DRIVER,
			);
		}
		$staff_ids   = self::bulk_insert_users( $staff_specs, $pass_hash );
		$teacher_ids = array( $base_t1, $base_t2 );
		for ( $i = 1; $i <= count( $teacher_names ); $i++ ) {
			$login = 'tch_' . str_pad( (string) $i, 2, '0', STR_PAD_LEFT );
			if ( ! empty( $staff_ids[ $login ] ) ) {
				$teacher_ids[] = (int) $staff_ids[ $login ];
			}
		}

		// 2. Fleet: 9 additional buses (total 10 including BUS-104).
		$t_buses   = Rowad_Database::table( 'buses' );
		$bus_specs = array(
			array( 'BUS-101', 'national', 'أ د ر 4101', 'drv_01', 'مسار قرطبة — غرناطة — الشهداء', 'active_morning', 24.8120, 46.7420, 24.8150, 46.7380, 'حي قرطبة — المحطة الرئيسية' ),
			array( 'BUS-102', 'national', 'أ د ر 4102', 'drv_02', 'مسار المونسية — الرمال — الفحص', 'active_morning', 24.8320, 46.7980, 24.8355, 46.7940, 'حي المونسية — شارع النجاح' ),
			array( 'BUS-103', 'national', 'أ د ر 4103', 'drv_03', 'مسار الروضة — الخليج — الملك فيصل', 'active_morning', 24.7560, 46.7790, 24.7590, 46.7745, 'حي الروضة — تقاطع خالد بن الوليد' ),
			array( 'BUS-105', 'national', 'أ د ر 4105', 'drv_04', 'مسار النهضة — النسيم — السلام', 'idle', 24.7480, 46.8120, 24.7510, 46.8090, 'حي النهضة — شارع سلمان الفارسي' ),
			array( 'BUS-106', 'national', 'أ د ر 4106', 'drv_05', 'مسار النرجس — الياسمين — الصحافة', 'active_morning', 24.8280, 46.6540, 24.8310, 46.6510, 'حي النرجس — طريق أبو بكر' ),
			array( 'BUS-107', 'international', 'أ د ر 4107', 'drv_06', 'Al-Yasmin — Al-Malqa — Hittin Route', 'active_morning', 24.8110, 46.6250, 24.8140, 46.6210, 'Al-Malqa Gate 2' ),
			array( 'BUS-108', 'international', 'أ د ر 4108', 'drv_07', 'Al-Olaya — Al-Sulaimaniyah — Diplomatic Qtr', 'active_morning', 24.7040, 46.6780, 24.7075, 46.6750, 'Al-Olaya Main Stop' ),
			array( 'BUS-109', 'international', 'أ د ر 4109', 'drv_08', 'Al-Nakheel — Al-Mohammadiyyah — KAFD', 'idle', 24.7540, 46.6280, 24.7575, 46.6240, 'Al-Nakheel Plaza' ),
			array( 'BUS-110', 'international', 'أ د ر 4110', 'drv_09', 'Al-Rabwah — Al-Malaz — Al-Wizarat', 'active_morning', 24.6920, 46.7480, 24.6950, 46.7440, 'Al-Rabwah Park Stop' ),
		);
		foreach ( $bus_specs as $idx => $bs ) {
			$exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_buses} WHERE bus_number = %s", $bs[0] ) );
			if ( ! $exists ) {
				$drv_info = $driver_names[ $idx ];
				$drv_uid  = $staff_ids[ $bs[3] ] ?? null;
				$wp_json  = wp_json_encode(
					array(
						array( 'lat' => 24.7905, 'lng' => 46.7845, 'label' => 'مدارس رواد الأمراء — إشبيلية' ),
						array( 'lat' => $bs[6], 'lng' => $bs[7], 'label' => $bs[10] ),
						array( 'lat' => $bs[8], 'lng' => $bs[9], 'label' => 'المحطة النهائية — ' . $bs[0] ),
					)
				);
				$wpdb->insert(
					$t_buses,
					array(
						'track'                => $bs[1],
						'bus_number'           => $bs[0],
						'plate_number'         => $bs[2],
						'driver_user_id'       => $drv_uid,
						'driver_name'          => $drv_info[0],
						'driver_phone'         => $drv_info[3],
						'route_name'           => $bs[4],
						'route_waypoints_json' => $wp_json,
						'status'               => $bs[5],
						'current_lat'          => $bs[6],
						'current_lng'          => $bs[7],
						'current_speed'        => ( 'idle' === $bs[5] ) ? 0.0 : 34.5,
						'heading'              => 90,
						'last_updated_at'      => $now_mysql,
					)
				);
			}
		}

		$all_buses_raw = $wpdb->get_results( "SELECT id, track, bus_number, route_name, current_lat, current_lng FROM {$t_buses} ORDER BY id ASC", ARRAY_A );
		$buses_by_track = array( 'national' => array(), 'international' => array() );
		foreach ( (array) $all_buses_raw as $b ) {
			$buses_by_track[ $b['track'] ][] = $b;
		}

		// 3. 40 Classes (24 National + 16 International) covering all 4 stages.
		$t_classes   = Rowad_Database::table( 'classes' );
		$class_specs = array(
			// National (24 classes; NAT-G5 A reuses existing base class).
			array( 'national', 'kg', 'NAT-KG1', 'الروضة الأولى — أ', 'الروضة الأولى (KG1)', 'mixed', '1447-1448' ),
			array( 'national', 'kg', 'NAT-KG2', 'الروضة الثانية — أ', 'الروضة الثانية (KG2)', 'mixed', '1447-1448' ),
			array( 'national', 'kg', 'NAT-KG3', 'التمهيدي — أ', 'التمهيدي (KG3)', 'mixed', '1447-1448' ),
			array( 'national', 'primary', 'NAT-G1', 'الأول الابتدائي — أ', 'الأول الابتدائي', 'boys', '1447-1448' ),
			array( 'national', 'primary', 'NAT-G1', 'الأول الابتدائي — ب', 'الأول الابتدائي', 'girls', '1447-1448' ),
			array( 'national', 'primary', 'NAT-G2', 'الثاني الابتدائي — أ', 'الثاني الابتدائي', 'boys', '1447-1448' ),
			array( 'national', 'primary', 'NAT-G2', 'الثاني الابتدائي — ب', 'الثاني الابتدائي', 'girls', '1447-1448' ),
			array( 'national', 'primary', 'NAT-G3', 'الثالث الابتدائي — أ', 'الثالث الابتدائي', 'boys', '1447-1448' ),
			array( 'national', 'primary', 'NAT-G3', 'الثالث الابتدائي — ب', 'الثالث الابتدائي', 'girls', '1447-1448' ),
			array( 'national', 'primary', 'NAT-G4', 'الرابع الابتدائي — أ', 'الرابع الابتدائي', 'boys', '1447-1448' ),
			array( 'national', 'primary', 'NAT-G4', 'الرابع الابتدائي — ب', 'الرابع الابتدائي', 'girls', '1447-1448' ),
			array( 'national', 'primary', 'NAT-G5', 'الصف الخامس الابتدائي — أ', 'الصف الخامس الابتدائي', 'boys', '1447-1448' ),
			array( 'national', 'primary', 'NAT-G5', 'الخامس الابتدائي — ب', 'الخامس الابتدائي', 'girls', '1447-1448' ),
			array( 'national', 'primary', 'NAT-G6', 'السادس الابتدائي — أ', 'السادس الابتدائي', 'boys', '1447-1448' ),
			array( 'national', 'intermediate', 'NAT-G7', 'الأول المتوسط — أ', 'الأول المتوسط', 'boys', '1447-1448' ),
			array( 'national', 'intermediate', 'NAT-G7', 'الأول المتوسط — ب', 'الأول المتوسط', 'girls', '1447-1448' ),
			array( 'national', 'intermediate', 'NAT-G8', 'الثاني المتوسط — أ', 'الثاني المتوسط', 'boys', '1447-1448' ),
			array( 'national', 'intermediate', 'NAT-G8', 'الثاني المتوسط — ب', 'الثاني المتوسط', 'girls', '1447-1448' ),
			array( 'national', 'intermediate', 'NAT-G9', 'الثالث المتوسط — أ', 'الثالث المتوسط', 'boys', '1447-1448' ),
			array( 'national', 'intermediate', 'NAT-G9', 'الثالث المتوسط — ب', 'الثالث المتوسط', 'girls', '1447-1448' ),
			array( 'national', 'secondary', 'NAT-G10', 'الأول الثانوي — أ', 'الأول الثانوي', 'boys', '1447-1448' ),
			array( 'national', 'secondary', 'NAT-G11', 'الثاني الثانوي — أ', 'الثاني الثانوي', 'boys', '1447-1448' ),
			array( 'national', 'secondary', 'NAT-G11', 'الثاني الثانوي — ب', 'الثاني الثانوي', 'girls', '1447-1448' ),
			array( 'national', 'secondary', 'NAT-G12', 'الثالث الثانوي — أ', 'الثالث الثانوي', 'boys', '1447-1448' ),
			// International (16 classes; INT-G3 A reuses existing base class).
			array( 'international', 'kg', 'INT-KG1', 'KG1 — International A', 'KG1', 'mixed', '2026-2027' ),
			array( 'international', 'kg', 'INT-KG2', 'KG2 — International A', 'KG2', 'mixed', '2026-2027' ),
			array( 'international', 'kg', 'INT-KG3', 'KG3 — International A', 'KG3', 'mixed', '2026-2027' ),
			array( 'international', 'primary', 'INT-G1', 'Grade 1 — International A', 'Grade 1', 'mixed', '2026-2027' ),
			array( 'international', 'primary', 'INT-G2', 'Grade 2 — International A', 'Grade 2', 'mixed', '2026-2027' ),
			array( 'international', 'primary', 'INT-G3', 'Grade 3 — International A', 'Grade 3', 'girls', '2026-2027' ),
			array( 'international', 'primary', 'INT-G4', 'Grade 4 — International A', 'Grade 4', 'boys', '2026-2027' ),
			array( 'international', 'primary', 'INT-G5', 'Grade 5 — International A', 'Grade 5', 'girls', '2026-2027' ),
			array( 'international', 'primary', 'INT-G6', 'Grade 6 — International A', 'Grade 6', 'boys', '2026-2027' ),
			array( 'international', 'intermediate', 'INT-G7', 'Grade 7 — International A', 'Grade 7', 'boys', '2026-2027' ),
			array( 'international', 'intermediate', 'INT-G8', 'Grade 8 — International A', 'Grade 8', 'girls', '2026-2027' ),
			array( 'international', 'intermediate', 'INT-G9', 'Grade 9 — International A', 'Grade 9', 'boys', '2026-2027' ),
			array( 'international', 'secondary', 'INT-G10', 'Grade 10 — International A', 'Grade 10', 'boys', '2026-2027' ),
			array( 'international', 'secondary', 'INT-G11', 'Grade 11 — International A', 'Grade 11', 'girls', '2026-2027' ),
			array( 'international', 'secondary', 'INT-G12', 'Grade 12 — International A', 'Grade 12', 'boys', '2026-2027' ),
			array( 'international', 'secondary', 'INT-G12', 'Grade 12 — International B', 'Grade 12', 'girls', '2026-2027' ),
		);

		$classes_list = array();
		foreach ( $class_specs as $idx => $cs ) {
			$cid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_classes} WHERE name = %s", $cs[3] ) );
			if ( ! $cid ) {
				$wpdb->insert(
					$t_classes,
					array(
						'track'               => $cs[0],
						'name'                => $cs[3],
						'grade_level'         => $cs[4],
						'stage_key'           => $cs[1],
						'grade_code'          => $cs[2],
						'section_gender'      => $cs[5],
						'academic_year'       => $cs[6],
						'homeroom_teacher_id' => $teacher_ids[ $idx % count( $teacher_ids ) ],
					)
				);
				$cid = (int) $wpdb->insert_id;
			}
			$classes_list[] = array(
				'id'             => $cid,
				'track'          => $cs[0],
				'stage_key'      => $cs[1],
				'grade_code'     => $cs[2],
				'name'           => $cs[3],
				'grade_level'    => $cs[4],
				'section_gender' => $cs[5],
				'academic_year'  => $cs[6],
			);
		}

		// 4. Subjects, Class-Subject Assignments & Conflict-Free Timetable.
		$t_subjects = Rowad_Database::table( 'subjects' );
		$t_cs       = Rowad_Database::table( 'class_subjects' );
		$t_tt       = Rowad_Database::table( 'timetable' );

		$palette  = array( '#0C7177', '#2563EB', '#D97706', '#7C3AED', '#059669', '#DC2626', '#0891B2', '#DB2777' );
		$sub_map  = array();
		$all_subs = $wpdb->get_results( "SELECT id, track, grade_code, code FROM {$t_subjects}", ARRAY_A );
		foreach ( (array) $all_subs as $s ) {
			if ( ! empty( $s['grade_code'] ) ) {
				$sub_map[ $s['grade_code'] ][] = (int) $s['id'];
			}
		}

		foreach ( $classes_list as $c_idx => $cl ) {
			$gc = $cl['grade_code'];
			if ( empty( $sub_map[ $gc ] ) || count( $sub_map[ $gc ] ) < 3 ) {
				$is_intl = ( 'international' === $cl['track'] );
				$templates = $is_intl
					? array(
						array( 'Mathematics', 'MTH', 5 ),
						array( 'Science & STEM', 'SCI', 4 ),
						array( 'English Language Arts', 'ENG', 5 ),
					)
					: array(
						array( 'الرياضيات', 'MTH', 5 ),
						array( 'العلوم', 'SCI', 4 ),
						array( 'لغتي', 'ARB', 5 ),
					);
				foreach ( $templates as $t_idx => $tpl ) {
					$code = 'BK-' . $tpl[1] . '-' . $gc;
					$sid  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_subjects} WHERE code = %s", $code ) );
					if ( ! $sid ) {
						$wpdb->insert(
							$t_subjects,
							array(
								'track'          => $cl['track'],
								'name'           => $tpl[0] . ' (' . $gc . ')',
								'code'           => $code,
								'grade_level'    => $cl['grade_level'],
								'grade_code'     => $gc,
								'weekly_periods' => $tpl[2],
								'color_hex'      => $palette[ ( $c_idx + $t_idx ) % count( $palette ) ],
							)
						);
						$sid = (int) $wpdb->insert_id;
					}
					if ( empty( $sub_map[ $gc ] ) || ! in_array( $sid, $sub_map[ $gc ], true ) ) {
						$sub_map[ $gc ][] = $sid;
					}
				}
			}
		}

		// Map existing class_subjects & timetable slots for conflict-free placement.
		$cs_by_class   = array();
		foreach ( (array) $wpdb->get_results( "SELECT class_id, subject_id, teacher_id FROM {$t_cs}", ARRAY_A ) as $r ) {
			$cs_by_class[ (int) $r['class_id'] ][ (int) $r['subject_id'] ] = (int) $r['teacher_id'];
		}
		$class_slots   = array();
		$teacher_slots = array();
		foreach ( (array) $wpdb->get_results( "SELECT class_id, teacher_id, day_of_week, period_number FROM {$t_tt}", ARRAY_A ) as $sl ) {
			$class_slots[ (int) $sl['class_id'] ][ (int) $sl['day_of_week'] . ':' . (int) $sl['period_number'] ] = true;
			$teacher_slots[ (int) $sl['teacher_id'] ][ (int) $sl['day_of_week'] . ':' . (int) $sl['period_number'] ] = true;
		}

		$cs_inserts = array();
		$tt_inserts = array();
		$period_times = array(
			1 => array( '07:30:00', '08:15:00' ),
			2 => array( '08:20:00', '09:05:00' ),
			3 => array( '09:30:00', '10:15:00' ),
			4 => array( '10:20:00', '11:05:00' ),
			5 => array( '11:10:00', '11:55:00' ),
			6 => array( '12:20:00', '13:05:00' ),
		);

		foreach ( $classes_list as $c_idx => $cl ) {
			$cid  = $cl['id'];
			$sids = array_slice( $sub_map[ $cl['grade_code'] ] ?? array(), 0, 3 );
			foreach ( $sids as $s_idx => $sid ) {
				if ( empty( $cs_by_class[ $cid ][ $sid ] ) ) {
					$tid = $teacher_ids[ ( $c_idx + $s_idx ) % count( $teacher_ids ) ];
					$cs_by_class[ $cid ][ $sid ] = $tid;
					$cs_inserts[]                = array( $cid, $sid, $tid );
				}
			}

			$existing_cnt = isset( $class_slots[ $cid ] ) ? count( $class_slots[ $cid ] ) : 0;
			$needed       = max( 0, 4 - $existing_cnt );
			if ( $needed > 0 && ! empty( $cs_by_class[ $cid ] ) ) {
				$pairs = array();
				foreach ( $cs_by_class[ $cid ] as $sid => $tid ) {
					$pairs[] = array( $sid, $tid );
				}
				$placed = 0;
				for ( $day = 0; $day < 5 && $placed < $needed; $day++ ) {
					for ( $per = 1; $per <= 6 && $placed < $needed; $per++ ) {
						$key = $day . ':' . $per;
						if ( ! empty( $class_slots[ $cid ][ $key ] ) ) {
							continue;
						}
						$pair = $pairs[ $placed % count( $pairs ) ];
						$sid  = $pair[0];
						$tid  = $pair[1];
						if ( ! empty( $teacher_slots[ $tid ][ $key ] ) ) {
							continue;
						}
						$class_slots[ $cid ][ $key ]   = true;
						$teacher_slots[ $tid ][ $key ] = true;
						$tt_inserts[]                  = array(
							$cid,
							$sid,
							$tid,
							$day,
							$per,
							$period_times[ $per ][0],
							$period_times[ $per ][1],
							( 'international' === $cl['track'] ) ? 'Room ' . ( 201 + $c_idx ) : 'قاعة ' . ( 101 + $c_idx ),
						);
						$placed++;
					}
				}
			}
		}

		self::bulk_insert_rows( $t_cs, array( 'class_id', 'subject_id', 'teacher_id' ), $cs_inserts, array( '%d', '%d', '%d' ), true );
		self::bulk_insert_rows( $t_tt, array( 'class_id', 'subject_id', 'teacher_id', 'day_of_week', 'period_number', 'start_time', 'end_time', 'room_name' ), $tt_inserts, array( '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%s' ), true );

		// 5. Generate ~600 Families & Exactly 1,000 Students.
		$ar_fathers   = array( 'محمد', 'عبد الله', 'خالد', 'فهد', 'سعد', 'عبد العزيز', 'سلطان', 'تركي', 'بندر', 'ناصر', 'سلمان', 'فيصل', 'ماجد', 'ياسر', 'عمر', 'أحمد', 'إبراهيم', 'طلال', 'وليد', 'مشعل' );
		$en_fathers   = array( 'Mohammed', 'Abdullah', 'Khalid', 'Fahad', 'Saad', 'Abdulaziz', 'Sultan', 'Turki', 'Bandar', 'Nasser', 'Salman', 'Faisal', 'Majed', 'Yasser', 'Omar', 'Ahmed', 'Ibrahim', 'Talal', 'Waleed', 'Meshal' );
		$ar_surnames  = array( 'القحطاني', 'العتيبي', 'الدوسري', 'الحربي', 'السبيعي', 'الغامدي', 'الزهراني', 'الشهري', 'الشمري', 'المطيري', 'العنزي', 'المالكي', 'السالم', 'العمر', 'الرشيدي' );
		$en_surnames  = array( 'Al-Qahtani', 'Al-Otaibi', 'Al-Dosari', 'Al-Harbi', 'Al-Subaie', 'Al-Ghamdi', 'Al-Zahrani', 'Al-Shehri', 'Al-Shammari', 'Al-Mutairi', 'Al-Anazi', 'Al-Malki', 'Al-Salem', 'Al-Omar', 'Al-Rashidi' );
		$ar_boys      = array( 'سلمان', 'عبد الرحمن', 'راكان', 'باسل', 'عمر', 'زياد', 'مشاري', 'نواف', 'ريان', 'معاذ', 'تميم', 'أنس', 'جاسر', 'تيم', 'فراس', 'مهند', 'يزن', 'غيث', 'عزام', 'كريم' );
		$en_boys      = array( 'Salman', 'Abdulrahman', 'Rakan', 'Basel', 'Omar', 'Ziad', 'Mishari', 'Nawaf', 'Rayan', 'Muath', 'Tamim', 'Anas', 'Jasser', 'Taim', 'Firas', 'Mohanad', 'Yazan', 'Ghaith', 'Azzam', 'Kareem' );
		$ar_girls     = array( 'ليان', 'سارة', 'نورة', 'جود', 'ريم', 'تالا', 'لجين', 'غلا', 'شهد', 'مها', 'هيا', 'العنود', 'دانا', 'رهف', 'أروى', 'لين', 'حلا', 'ميلاف', 'يارا', 'لمى' );
		$en_girls     = array( 'Layan', 'Sara', 'Noura', 'Joud', 'Reem', 'Tala', 'Lujain', 'Ghala', 'Shahad', 'Maha', 'Haya', 'Al-Anoud', 'Dana', 'Rahaf', 'Arwa', 'Leen', 'Hala', 'Melaf', 'Yara', 'Lama' );
		$districts    = array(
			array( 'حي إشبيلية', 'Ishbiliyah District', 24.7942, 46.7798 ),
			array( 'حي اليرموك', 'Al-Yarmuk District', 24.8078, 46.7762 ),
			array( 'حي الحمراء', 'Al-Hamra District', 24.8035, 46.7690 ),
			array( 'حي قرطبة', 'Qurtubah District', 24.8120, 46.7420 ),
			array( 'حي المونسية', 'Al-Munsiyah District', 24.8320, 46.7980 ),
			array( 'حي الياسمين', 'Al-Yasmin District', 24.8190, 46.6520 ),
			array( 'حي الملقا', 'Al-Malqa District', 24.8110, 46.6250 ),
			array( 'حي الروضة', 'Al-Rawdah District', 24.7560, 46.7790 ),
		);
		$blood_types  = array( 'O+', 'A+', 'B+', 'AB+', 'O-', 'A-' );

		$parent_specs  = array();
		$student_specs = array();
		$families      = array();

		$stu_num = 0;
		$par_num = 0;
		$num_classes = count( $classes_list );

		while ( $stu_num < $target_students ) {
			$par_num++;
			$roll = mt_rand( 1, 100 );
			if ( $roll <= 45 ) {
				$f_size = 1;
			} elseif ( $roll <= 80 ) {
				$f_size = 2;
			} elseif ( $roll <= 95 ) {
				$f_size = 3;
			} else {
				$f_size = 4;
			}
			$f_size = min( $f_size, $target_students - $stu_num );

			$f_idx      = ( $par_num * 3 ) % count( $ar_fathers );
			$gf_idx     = ( $par_num * 7 + 5 ) % count( $ar_fathers );
			$s_idx      = ( $par_num * 5 + 2 ) % count( $ar_surnames );
			$dist_idx   = $par_num % count( $districts );
			$par_login  = 'par_' . str_pad( (string) $par_num, 4, '0', STR_PAD_LEFT );
			$par_phone  = '055' . str_pad( (string) ( 1000000 + $par_num ), 7, '0', STR_PAD_LEFT );
			$par_disp   = $ar_fathers[ $f_idx ] . ' ' . $ar_fathers[ $gf_idx ] . ' ' . $ar_surnames[ $s_idx ];

			$parent_specs[] = array(
				'user_login'   => $par_login,
				'user_email'   => 'par.' . str_pad( (string) $par_num, 4, '0', STR_PAD_LEFT ) . '@rowadalomaraa.edu.sa',
				'display_name' => $par_disp,
				'first_name'   => $ar_fathers[ $f_idx ],
				'last_name'    => $ar_surnames[ $s_idx ],
				'role'         => Rowad_Roles::ROLE_PARENT,
			);

			$children = array();
			for ( $k = 0; $k < $f_size; $k++ ) {
				$stu_num++;
				$cl      = $classes_list[ ( $stu_num - 1 ) % $num_classes ];
				$is_intl = ( 'international' === $cl['track'] );
				if ( 'boys' === $cl['section_gender'] ) {
					$gender = 'male';
				} elseif ( 'girls' === $cl['section_gender'] ) {
					$gender = 'female';
				} else {
					$gender = ( 0 === ( $stu_num % 2 ) ) ? 'female' : 'male';
				}

				if ( 'male' === $gender ) {
					$fn_idx = ( $stu_num * 3 + $k ) % count( $ar_boys );
					$first  = $is_intl ? $en_boys[ $fn_idx ] : $ar_boys[ $fn_idx ];
				} else {
					$fn_idx = ( $stu_num * 3 + $k ) % count( $ar_girls );
					$first  = $is_intl ? $en_girls[ $fn_idx ] : $ar_girls[ $fn_idx ];
				}
				$father_part = $is_intl ? $en_fathers[ $f_idx ] : $ar_fathers[ $f_idx ];
				$last        = $is_intl ? $en_surnames[ $s_idx ] : $ar_surnames[ $s_idx ];
				$stu_disp    = $first . ' ' . $father_part . ' ' . $last;
				$stu_login   = 'stu_' . str_pad( (string) $stu_num, 4, '0', STR_PAD_LEFT );

				$student_specs[] = array(
					'user_login'   => $stu_login,
					'user_email'   => 'stu.' . str_pad( (string) $stu_num, 4, '0', STR_PAD_LEFT ) . '@rowadalomaraa.edu.sa',
					'display_name' => $stu_disp,
					'first_name'   => $first,
					'last_name'    => $last,
					'role'         => Rowad_Roles::ROLE_STUDENT,
				);

				$children[] = array(
					'num'       => $stu_num,
					'login'     => $stu_login,
					'class'     => $cl,
					'gender'    => $gender,
					'dist_idx'  => $dist_idx,
					'par_phone' => $par_phone,
				);
			}

			$families[] = array(
				'parent_login' => $par_login,
				'rel'          => ( 0 === ( $par_num % 20 ) ) ? 'guardian' : ( ( 0 === ( $par_num % 8 ) ) ? 'mother' : 'father' ),
				'children'     => $children,
			);
		}

		$user_ids = array_merge(
			self::bulk_insert_users( $parent_specs, $pass_hash ),
			self::bulk_insert_users( $student_specs, $pass_hash )
		);

		// 6. Tariffs lookup, Student Profiles, Parent Links, Invoices, Payments & Materialized Financials.
		Rowad_REST_Student_Affairs::ensure_default_tariffs();
		$t_ft    = Rowad_Database::table( 'fee_tariffs' );
		$t_sp    = Rowad_Database::table( 'student_profiles' );
		$t_ps    = Rowad_Database::table( 'parent_students' );
		$t_inv   = Rowad_Database::table( 'student_invoices' );
		$t_pay   = Rowad_Database::table( 'fee_payments' );
		$t_att   = Rowad_Database::table( 'attendance' );
		$t_grd   = Rowad_Database::table( 'grades' );
		$t_notes = Rowad_Database::table( 'student_notes' );
		$t_bl    = Rowad_Database::table( 'bus_student_logs' );
		$t_sub   = Rowad_Database::table( 'submissions' );

		$tariffs_map = array();
		foreach ( (array) $wpdb->get_results( "SELECT * FROM {$t_ft} WHERE is_active = 1 ORDER BY id ASC", ARRAY_A ) as $tf ) {
			$tariffs_map[ $tf['track'] . '|' . $tf['stage_key'] ] = $tf;
		}

		// Idempotency checks so reruns never duplicate student_profiles, invoices, or grades.
		$all_stu_uids = array();
		foreach ( $student_specs as $sp ) {
			if ( ! empty( $user_ids[ $sp['user_login'] ] ) ) {
				$all_stu_uids[] = (int) $user_ids[ $sp['user_login'] ];
			}
		}

		$existing_sp  = array();
		$existing_inv = array();
		$existing_grd = array();
		$existing_nt  = array();
		foreach ( array_chunk( $all_stu_uids, 250 ) as $chunk ) {
			$ph = implode( ', ', array_fill( 0, count( $chunk ), '%d' ) );
			foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$t_sp} WHERE user_id IN ({$ph})", $chunk ) ) as $uid ) {
				$existing_sp[ (int) $uid ] = true;
			}
			foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT student_user_id FROM {$t_inv} WHERE student_user_id IN ({$ph})", $chunk ) ) as $uid ) {
				$existing_inv[ (int) $uid ] = true;
			}
			foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT student_user_id FROM {$t_grd} WHERE student_user_id IN ({$ph})", $chunk ) ) as $uid ) {
				$existing_grd[ (int) $uid ] = true;
			}
			foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT student_user_id FROM {$t_notes} WHERE student_user_id IN ({$ph})", $chunk ) ) as $uid ) {
				$existing_nt[ (int) $uid ] = true;
			}
		}

		$grade_birth_offset = array(
			'KG1' => 2022, 'KG2' => 2021, 'KG3' => 2020,
			'G1' => 2019, 'G2' => 2018, 'G3' => 2017, 'G4' => 2016, 'G5' => 2015, 'G6' => 2014,
			'G7' => 2013, 'G8' => 2012, 'G9' => 2011, 'G10' => 2010, 'G11' => 2009, 'G12' => 2008,
		);

		$sp_rows        = array();
		$ps_rows        = array();
		$inv_rows       = array();
		$inv_pay_plan   = array(); // keyed by invoice_no => array( 'student_id' => int, 'pay_amt' => float, 'method' => string, 'paid_at' => string, 'notes' => string )
		$stu_financials = array(); // keyed by student_id => array( 'total_billed', 'total_paid', 'balance_due', 'fee_status' )
		$active_stu     = array(); // list of active seeded student metadata for attendance/grades/bus logs
		$bus_riders     = array();
		$pay_methods    = array( 'mada', 'bank_transfer', 'sadad', 'cash', 'card' );
		$inv_seq        = 10000;

		foreach ( $families as $fam ) {
			$parent_uid      = (int) ( $user_ids[ $fam['parent_login'] ] ?? 0 );
			$active_children = 0;
			$prepared_kids   = array();

			foreach ( $fam['children'] as $ch ) {
				$stu_uid = (int) ( $user_ids[ $ch['login'] ] ?? 0 );
				if ( $stu_uid <= 0 ) {
					continue;
				}
				$n         = $ch['num'];
				$status_r  = ( $n * 17 ) % 100;
				if ( $status_r < 94 ) {
					$enroll_status = 'active';
					$active_children++;
				} elseif ( $status_r < 97 ) {
					$enroll_status = 'pending';
				} elseif ( $status_r < 99 ) {
					$enroll_status = 'suspended';
				} else {
					$enroll_status = 'transferred';
				}

				$ch['uid']           = $stu_uid;
				$ch['enroll_status'] = $enroll_status;
				$prepared_kids[]     = $ch;
			}

			$has_sibling_discount = ( $active_children >= 2 );

			foreach ( $prepared_kids as $ch ) {
				$stu_uid = $ch['uid'];
				$n       = $ch['num'];
				$cl      = $ch['class'];
				$track   = $cl['track'];
				$is_intl = ( 'international' === $track );
				$dist    = $districts[ $ch['dist_idx'] ];

				$ps_rows[] = array( $parent_uid, $stu_uid, $fam['rel'] );

				// Bus plan (~40% riders).
				$bus_r = ( $n * 37 + 13 ) % 100;
				if ( $bus_r < 26 ) {
					$bus_plan = 'round_trip';
				} elseif ( $bus_r < 34 ) {
					$bus_plan = 'one_way_morning';
				} elseif ( $bus_r < 40 ) {
					$bus_plan = 'one_way_afternoon';
				} else {
					$bus_plan = 'none';
				}

				$bus_id        = null;
				$bus_stop_name = '';
				$bus_stop_lat  = null;
				$bus_stop_lng  = null;
				if ( 'none' !== $bus_plan ) {
					$pool = ! empty( $buses_by_track[ $track ] ) ? $buses_by_track[ $track ] : $all_buses_raw;
					if ( ! empty( $pool ) ) {
						$picked_bus    = $pool[ $n % count( $pool ) ];
						$bus_id        = (int) $picked_bus['id'];
						$bus_stop_name = ( $is_intl ? $dist[1] : $dist[0] ) . ' — Stop ' . ( 1 + ( $n % 12 ) );
						$bus_stop_lat  = round( (float) $dist[2] + ( ( ( $n % 9 ) - 4 ) * 0.0011 ), 7 );
						$bus_stop_lng  = round( (float) $dist[3] + ( ( ( $n % 7 ) - 3 ) * 0.0011 ), 7 );
					}
				}

				$gc_parts   = explode( '-', $cl['grade_code'] );
				$g_suffix   = $gc_parts[1] ?? 'G5';
				$birth_yr   = $grade_birth_offset[ $g_suffix ] ?? 2015;
				$dob        = sprintf( '%04d-%02d-%02d', $birth_yr, 1 + ( $n % 12 ), 1 + ( ( $n * 3 ) % 28 ) );
				$stu_code   = 'RAO-2026-' . str_pad( (string) ( 1000 + $n ), 4, '0', STR_PAD_LEFT );
				$nat_id     = '1126' . str_pad( (string) ( 100000 + $n ), 6, '0', STR_PAD_LEFT );
				$stu_phone  = '050' . str_pad( (string) ( 2000000 + $n ), 7, '0', STR_PAD_LEFT );
				$address    = $is_intl ? ( 'Riyadh · ' . $dist[1] ) : ( 'الرياض — ' . $dist[0] );

				// Financial invoices & payments (only if student has no existing invoices).
				$tot_billed   = 0.0;
				$tot_paid     = 0.0;
				$active_invs  = 0;
				$has_overdue  = false;

				if ( empty( $existing_inv[ $stu_uid ] ) ) {
					$tariff = $tariffs_map[ $track . '|' . $cl['stage_key'] ] ?? reset( $tariffs_map );
					if ( $tariff ) {
						$acad_year = $cl['academic_year'];
						$term_lbl  = $is_intl ? 'Full Academic Year' : 'الفصل الدراسي الأول';
						$stage_lbl = $is_intl ? $tariff['stage_label_en'] : $tariff['stage_label_ar'];

						// Scenario distribution: 42% paid, 30% partial, 18% unpaid, 10% overdue.
						$pay_roll = ( $n * 29 + 7 ) % 100;
						if ( $pay_roll < 42 ) {
							$scenario = 'paid';
						} elseif ( $pay_roll < 72 ) {
							$scenario = 'partial';
						} elseif ( $pay_roll < 90 ) {
							$scenario = 'unpaid';
						} else {
							$scenario = 'overdue';
						}

						$stu_items = array();
						$t_gross   = round( (float) $tariff['tuition_fee'], 2 );
						$disc_pct  = $has_sibling_discount ? (float) $tariff['sibling_discount_pct'] : 0.0;
						$disc_amt  = round( $t_gross * ( $disc_pct / 100.0 ), 2 );
						$t_net     = round( max( 0.0, $t_gross - $disc_amt ), 2 );
						if ( $t_gross > 0 ) {
							$stu_items[] = array(
								'category' => 'tuition',
								'title'    => $is_intl ? "Annual Tuition — {$stage_lbl}" : "الرسوم الدراسية — {$stage_lbl}",
								'gross'    => $t_gross,
								'disc'     => $disc_amt,
								'net'      => $t_net,
								'notes'    => $disc_amt > 0 ? sprintf( 'خصم أخوة تلقائي (%s%%)', $disc_pct ) : '',
							);
						}

						if ( 'round_trip' === $bus_plan && (float) $tariff['bus_round_trip_fee'] > 0 ) {
							$bf = round( (float) $tariff['bus_round_trip_fee'], 2 );
							$stu_items[] = array(
								'category' => 'bus',
								'title'    => $is_intl ? 'School Bus Subscription (Round-Trip)' : 'اشتراك الحافلة المدرسية (ذهاب وعودة)',
								'gross'    => $bf,
								'disc'     => 0.00,
								'net'      => $bf,
								'notes'    => '',
							);
						} elseif ( ( 'one_way_morning' === $bus_plan || 'one_way_afternoon' === $bus_plan ) && (float) $tariff['bus_one_way_fee'] > 0 ) {
							$bf = round( (float) $tariff['bus_one_way_fee'], 2 );
							$stu_items[] = array(
								'category' => 'bus',
								'title'    => $is_intl ? 'School Bus Subscription (One-Way)' : 'اشتراك الحافلة المدرسية (اتجاه واحد)',
								'gross'    => $bf,
								'disc'     => 0.00,
								'net'      => $bf,
								'notes'    => '',
							);
						}

						if ( 0 === ( $n % 3 ) && (float) $tariff['books_fee'] > 0 ) {
							$bkf = round( (float) $tariff['books_fee'], 2 );
							$stu_items[] = array(
								'category' => 'books',
								'title'    => $is_intl ? "Books & Curricula — {$stage_lbl}" : "الكتب الدراسية — {$stage_lbl}",
								'gross'    => $bkf,
								'disc'     => 0.00,
								'net'      => $bkf,
								'notes'    => '',
							);
						}

						foreach ( $stu_items as $item_idx => $it ) {
							$inv_seq++;
							$inv_no = 'INV-BK-' . $inv_seq;
							$net    = $it['net'];
							$paid   = 0.0;

							if ( 'overdue' === $scenario ) {
								$due_offset = -1 * ( 5 + ( $n % 30 ) );
								$due_date   = gmdate( 'Y-m-d', strtotime( "{$due_offset} days", $today_ts ) );
								if ( 0 === $item_idx && 0 === ( $n % 2 ) ) {
									$paid = round( $net * 0.25, 2 );
								}
							} else {
								$due_offset = 15 + ( $n % 31 );
								$due_date   = gmdate( 'Y-m-d', strtotime( "+{$due_offset} days", $today_ts ) );
								if ( 'paid' === $scenario ) {
									$paid = $net;
								} elseif ( 'partial' === $scenario && 0 === $item_idx ) {
									$pct  = ( 35 + ( $n % 41 ) ) / 100.0;
									$paid = round( $net * $pct, 2 );
								}
							}

							if ( $paid >= $net ) {
								$inv_status = 'paid';
							} elseif ( $paid > 0.0 ) {
								$inv_status = ( $due_date < $today ) ? 'overdue' : 'partial';
							} else {
								$inv_status = ( $due_date < $today ) ? 'overdue' : 'unpaid';
							}

							if ( 'overdue' === $inv_status ) {
								$has_overdue = true;
							}
							$active_invs++;
							$tot_billed += $net;
							$tot_paid   += min( $net, $paid );

							$inv_rows[] = array(
								$inv_no,
								$stu_uid,
								$acad_year,
								$term_lbl,
								$it['category'],
								$it['title'],
								$it['gross'],
								$it['disc'],
								$net,
								$paid,
								$due_date,
								$inv_status,
								$it['notes'],
								$affairs_id,
								$now_mysql,
							);

							if ( $paid > 0.0 ) {
								$inv_pay_plan[ $inv_no ] = array(
									'student_id' => $stu_uid,
									'amount'     => $paid,
									'method'     => $pay_methods[ ( $n + $item_idx ) % count( $pay_methods ) ],
									'paid_at'    => gmdate( 'Y-m-d H:i:s', strtotime( '-' . ( 1 + ( $n % 45 ) ) . ' days', $today_ts ) ),
									'notes'      => ( $paid >= $net ) ? 'سداد كامل للفاتورة' : 'دفعة مقدمة من الرسوم',
								);
							}
						}
					}
				}

				$tot_billed  = round( $tot_billed, 2 );
				$tot_paid    = round( $tot_paid, 2 );
				$balance_due = round( max( 0.0, $tot_billed - $tot_paid ), 2 );

				if ( 0 === $active_invs ) {
					$fee_status = 'unbilled';
				} elseif ( $balance_due <= 0.0 ) {
					$fee_status = 'paid';
				} elseif ( $has_overdue ) {
					$fee_status = 'overdue';
				} elseif ( $tot_paid > 0.0 ) {
					$fee_status = 'partial';
				} else {
					$fee_status = 'unpaid';
				}

				if ( empty( $existing_sp[ $stu_uid ] ) ) {
					$sp_rows[] = array(
						$stu_uid,
						$track,
						$stu_code,
						$cl['id'],
						$bus_id,
						$bus_plan,
						$bus_stop_name,
						$bus_stop_lat,
						$bus_stop_lng,
						$nat_id,
						$dob,
						$ch['gender'],
						$is_intl ? 'Saudi' : 'سعودي',
						$stu_phone,
						$ch['par_phone'],
						$address,
						$blood_types[ $n % count( $blood_types ) ],
						$is_intl ? 'None' : 'لا توجد حساسية أو حالات مزمنة',
						$ch['enroll_status'],
						'2025-08-25',
						$tot_billed,
						$tot_paid,
						$balance_due,
						$fee_status,
					);
				}

				if ( 'active' === $ch['enroll_status'] ) {
					$active_stu[] = array(
						'uid'      => $stu_uid,
						'num'      => $n,
						'class'    => $cl,
						'bus_id'   => $bus_id,
						'bus_plan' => $bus_plan,
					);
				}
				if ( $bus_id && ( 'round_trip' === $bus_plan || 'one_way_morning' === $bus_plan ) ) {
					$bus_riders[] = array(
						'bus_id' => $bus_id,
						'uid'    => $stu_uid,
						'num'    => $n,
					);
				}
			}
		}

		$sp_cols  = array( 'user_id', 'track', 'student_code', 'class_id', 'bus_id', 'bus_plan', 'bus_stop_name', 'bus_stop_lat', 'bus_stop_lng', 'national_id', 'date_of_birth', 'gender', 'nationality', 'phone', 'emergency_phone', 'address', 'blood_type', 'medical_notes', 'enrollment_status', 'enrolled_at', 'total_billed', 'total_paid', 'balance_due', 'fee_status' );
		$sp_types = array( '%d', '%s', '%s', '%d', '%d', '%s', '%s', '%f', '%f', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%f', '%f', '%s' );
		self::bulk_insert_rows( $t_sp, $sp_cols, $sp_rows, $sp_types, true, 200 );

		self::bulk_insert_rows( $t_ps, array( 'parent_user_id', 'student_user_id', 'relationship' ), $ps_rows, array( '%d', '%d', '%s' ), true, 300 );

		$inv_cols  = array( 'invoice_no', 'student_user_id', 'academic_year', 'term_name', 'category', 'title', 'gross_amount', 'discount_amount', 'net_amount', 'paid_amount', 'due_date', 'status', 'notes', 'created_by', 'created_at' );
		$inv_types = array( '%s', '%d', '%s', '%s', '%s', '%s', '%f', '%f', '%f', '%f', '%s', '%s', '%s', '%d', '%s' );
		$invoices_created = 0;
		$payments_created = 0;

		if ( ! empty( $inv_rows ) ) {
			foreach ( array_chunk( $inv_rows, 250 ) as $inv_chunk ) {
				$wpdb->query( 'START TRANSACTION' );
				try {
					$invoices_created += self::bulk_insert_rows( $t_inv, $inv_cols, $inv_chunk, $inv_types, false, 250 );
					$inv_nos = array_map( function ( $r ) { return $r[0]; }, $inv_chunk );
					$ph      = implode( ', ', array_fill( 0, count( $inv_nos ), '%s' ) );
					$id_rows = $wpdb->get_results(
						$wpdb->prepare( "SELECT id, invoice_no FROM {$t_inv} WHERE invoice_no IN ({$ph})", $inv_nos ),
						ARRAY_A
					);

					$pay_rows = array();
					foreach ( (array) $id_rows as $ir ) {
						$ino = $ir['invoice_no'];
						if ( empty( $inv_pay_plan[ $ino ] ) ) {
							continue;
						}
						$pp         = $inv_pay_plan[ $ino ];
						$rcp_no     = 'RCP-BK-' . str_replace( 'INV-BK-', '', $ino );
						$ref_no     = strtoupper( substr( $pp['method'], 0, 4 ) ) . '-' . str_pad( (string) $ir['id'], 6, '0', STR_PAD_LEFT );
						$pay_rows[] = array(
							$rcp_no,
							(int) $ir['id'],
							$pp['student_id'],
							$pp['amount'],
							$pp['method'],
							$ref_no,
							$pp['paid_at'],
							$pp['notes'],
							$affairs_id,
							$now_mysql,
						);
					}
					if ( ! empty( $pay_rows ) ) {
						$pay_cols  = array( 'receipt_no', 'invoice_id', 'student_user_id', 'amount', 'payment_method', 'reference_no', 'paid_at', 'notes', 'recorded_by', 'created_at' );
						$pay_types = array( '%s', '%d', '%s', '%f', '%s', '%s', '%s', '%s', '%d', '%s' );
						// Note: student_user_id is integer (%d)
						$pay_types[2] = '%d';
						$payments_created += self::bulk_insert_rows( $t_pay, $pay_cols, $pay_rows, $pay_types, false, 250 );
					}
					$wpdb->query( 'COMMIT' );
				} catch ( Throwable $e ) {
					$wpdb->query( 'ROLLBACK' );
					throw $e;
				}
			}
		}

		// 7. Attendance (last 5 Saudi school days Sun-Thu).
		$school_days = array();
		for ( $d_off = 0; $d_off < 14 && count( $school_days ) < 5; $d_off++ ) {
			$ts  = strtotime( "-{$d_off} days", $today_ts );
			$dow = (int) gmdate( 'w', $ts );
			if ( $dow <= 4 ) {
				$school_days[] = gmdate( 'Y-m-d', $ts );
			}
		}
		$att_rows = array();
		foreach ( $active_stu as $st ) {
			foreach ( $school_days as $d_idx => $d_str ) {
				$ar = ( $st['num'] * 13 + $d_idx * 19 ) % 100;
				if ( $ar < 88 ) {
					$st_code = 'present';
					$note    = '';
				} elseif ( $ar < 93 ) {
					$st_code = 'late';
					$note    = 'تأخر عن الطابور الصباحي';
				} elseif ( $ar < 97 ) {
					$st_code = 'absent';
					$note    = 'غياب بدون عذر مسبق';
				} else {
					$st_code = 'excused';
					$note    = 'غياب بعذر طبي معتمد';
				}
				$att_rows[] = array( $st['uid'], $st['class']['id'], $d_str, $st_code, $note, $base_t1, $now_mysql );
			}
		}
		$att_inserted = self::bulk_insert_rows(
			$t_att,
			array( 'student_user_id', 'class_id', 'attendance_date', 'status', 'notes', 'recorded_by', 'recorded_at' ),
			$att_rows,
			array( '%d', '%d', '%s', '%s', '%s', '%d', '%s' ),
			true,
			500
		);

		// 8. Grades (2 assessments per active student without existing grades).
		$grd_rows = array();
		foreach ( $active_stu as $st ) {
			if ( ! empty( $existing_grd[ $st['uid'] ] ) ) {
				continue;
			}
			$cid     = $st['class']['id'];
			$is_intl = ( 'international' === $st['class']['track'] );
			$pairs   = $cs_by_class[ $cid ] ?? array();
			$s_list  = array_slice( array_keys( $pairs ), 0, 2 );
			foreach ( $s_list as $idx => $sid ) {
				$tid   = $pairs[ $sid ] ?? $base_t1;
				$score = round( 11.0 + ( ( ( $st['num'] * 7 + $idx * 5 ) % 19 ) * 0.5 ), 2 );
				if ( $score >= 19.0 ) {
					$letter = 'A+';
				} elseif ( $score >= 18.0 ) {
					$letter = 'A';
				} elseif ( $score >= 16.0 ) {
					$letter = 'B+';
				} elseif ( $score >= 14.0 ) {
					$letter = 'B';
				} elseif ( $score >= 12.0 ) {
					$letter = 'C+';
				} else {
					$letter = 'C';
				}
				$grd_rows[] = array(
					$st['uid'],
					(int) $sid,
					$cid,
					$is_intl ? 'Term 1' : 'الفصل الأول',
					( 0 === $idx )
						? ( $is_intl ? 'Continuous Assessment' : 'أعمال السنة والمشاركة' )
						: ( $is_intl ? 'Mid-Term Evaluation' : 'اختبار الفترة الأولى' ),
					$score,
					20.00,
					$letter,
					(int) $tid,
					$now_mysql,
				);
			}
		}
		$grd_inserted = self::bulk_insert_rows(
			$t_grd,
			array( 'student_user_id', 'subject_id', 'class_id', 'term_name', 'assessment_title', 'score', 'max_score', 'grade_letter', 'recorded_by', 'recorded_at' ),
			$grd_rows,
			array( '%d', '%d', '%d', '%s', '%s', '%f', '%f', '%s', '%d', '%s' ),
			false,
			400
		);

		// 9. Student Notes (first 150 active bulk students without notes).
		$note_templates = array(
			array( 'commendation', 'تميز في المشاركة الصفية', 'أظهر الطالب تفاعلاً متميزاً والتزاماً بالواجبات خلال الفصل الدراسي.' ),
			array( 'medical', 'تحديث الملف الطبي', 'تم تحديث بيانات الحساسية والفحص الدوري في ملف الطالب بنجاح.' ),
			array( 'administrative', 'تحديث بيانات التواصل', 'تم تأكيد أرقام الطوارئ وبيانات ولي الأمر عبر شؤون الطلاب.' ),
			array( 'behavioral', 'تنبيه انضباطي ودي', 'التأكيد على الالتزام بالحضور المبكر للطابور الصباحي.' ),
		);
		$note_rows = array();
		foreach ( array_slice( $active_stu, 0, 150 ) as $idx => $st ) {
			if ( ! empty( $existing_nt[ $st['uid'] ] ) ) {
				continue;
			}
			$tpl         = $note_templates[ $idx % count( $note_templates ) ];
			$note_rows[] = array( $st['uid'], $tpl[0], $tpl[1], $tpl[2], $affairs_id, $now_mysql );
		}
		self::bulk_insert_rows(
			$t_notes,
			array( 'student_user_id', 'note_type', 'title', 'body', 'recorded_by', 'created_at' ),
			$note_rows,
			array( '%d', '%s', '%s', '%s', '%d', '%s' ),
			false,
			200
		);

		// 10. Today's Bus Boarding Logs.
		$bl_rows     = array();
		$bl_statuses = array( 'boarded', 'waiting', 'dropped_off' );
		foreach ( $bus_riders as $br ) {
			$bl_rows[] = array(
				$br['bus_id'],
				$br['uid'],
				$today,
				'morning',
				$bl_statuses[ $br['num'] % 3 ],
				$affairs_id,
				$now_mysql,
			);
		}
		self::bulk_insert_rows(
			$t_bl,
			array( 'bus_id', 'student_user_id', 'trip_date', 'trip_type', 'event_status', 'updated_by', 'updated_at' ),
			$bl_rows,
			array( '%d', '%d', '%s', '%s', '%s', '%d', '%s' ),
			true,
			300
		);

		// 11. 25 Sample Admissions Queue Entries.
		$sub_statuses = array( 'new', 'reviewed', 'accepted', 'rejected' );
		$sub_rows     = array();
		for ( $i = 1; $i <= 25; $i++ ) {
			$is_intl    = ( 0 === ( $i % 3 ) );
			$f_name     = $ar_fathers[ $i % count( $ar_fathers ) ] . ' ' . $ar_surnames[ $i % count( $ar_surnames ) ];
			$c_name     = $ar_boys[ $i % count( $ar_boys ) ] . ' ' . $f_name;
			$sub_rows[] = array(
				'REG-BK-' . ( 1000 + $i ),
				'admission',
				$is_intl ? 'international' : 'national',
				$f_name,
				'0559' . str_pad( (string) ( 100000 + $i ), 6, '0', STR_PAD_LEFT ),
				'applicant.' . $i . '@example.com',
				wp_json_encode(
					array(
						'student_name' => $c_name,
						'grade'        => $is_intl ? 'Grade 4' : 'الصف الرابع الابتدائي',
					)
				),
				$sub_statuses[ $i % count( $sub_statuses ) ],
				$now_mysql,
			);
		}
		self::bulk_insert_rows(
			$t_sub,
			array( 'ref_code', 'form_type', 'track', 'applicant_name', 'phone', 'email', 'payload_json', 'status', 'created_at' ),
			$sub_rows,
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ),
			true,
			50
		);

		delete_transient( Rowad_REST_Admin::ADMIN_OVERVIEW_TRANSIENT );
		delete_transient( Rowad_REST_Admin::GRADES_CATALOG_TRANSIENT );
		delete_transient( Rowad_REST_Student_Affairs::OVERVIEW_TRANSIENT );
		delete_transient( Rowad_REST_Student_Affairs::TARIFFS_TRANSIENT );
		wp_cache_flush();

		return array(
			'students_total'   => count( $all_stu_uids ),
			'parents_total'    => count( $parent_specs ),
			'classes_total'    => count( $classes_list ),
			'buses_total'      => count( $all_buses_raw ),
			'invoices_created' => $invoices_created,
			'payments_created' => $payments_created,
			'attendance_rows'  => $att_inserted,
			'grades_rows'      => $grd_inserted,
			'elapsed_seconds'  => round( microtime( true ) - $t_start, 2 ),
		);
	}

	/**
	 * Cleanly remove all bulk-seeded users and associated relational rows while preserving base demo data.
	 */
	public static function clear_bulk_scale() {
		global $wpdb;

		$bulk_uids = $wpdb->get_col(
			$wpdb->prepare( "SELECT DISTINCT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value = %s", '_rowad_bulk_seed', '1' )
		);
		$bulk_uids = array_values( array_filter( array_map( 'intval', (array) $bulk_uids ) ) );

		$t_sp   = Rowad_Database::table( 'student_profiles' );
		$t_ps   = Rowad_Database::table( 'parent_students' );
		$t_att  = Rowad_Database::table( 'attendance' );
		$t_grd  = Rowad_Database::table( 'grades' );
		$t_inv  = Rowad_Database::table( 'student_invoices' );
		$t_pay  = Rowad_Database::table( 'fee_payments' );
		$t_nt   = Rowad_Database::table( 'student_notes' );
		$t_bl   = Rowad_Database::table( 'bus_student_logs' );
		$t_ea   = Rowad_Database::table( 'exam_attempts' );
		$t_eans = Rowad_Database::table( 'exam_answers' );
		$t_sub  = Rowad_Database::table( 'submissions' );
		$t_bus  = Rowad_Database::table( 'buses' );
		$t_tt   = Rowad_Database::table( 'timetable' );
		$t_cs   = Rowad_Database::table( 'class_subjects' );
		$t_s    = Rowad_Database::table( 'subjects' );
		$t_cl   = Rowad_Database::table( 'classes' );

		if ( ! empty( $bulk_uids ) ) {
			foreach ( array_chunk( $bulk_uids, 250 ) as $chunk ) {
				$ph = implode( ', ', array_fill( 0, count( $chunk ), '%d' ) );

				$attempt_ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t_ea} WHERE student_user_id IN ({$ph})", $chunk ) );
				if ( ! empty( $attempt_ids ) ) {
					$aph = implode( ', ', array_fill( 0, count( $attempt_ids ), '%d' ) );
					$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_eans} WHERE attempt_id IN ({$aph})", $attempt_ids ) );
				}
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_ea} WHERE student_user_id IN ({$ph})", $chunk ) );
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_pay} WHERE student_user_id IN ({$ph})", $chunk ) );
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_inv} WHERE student_user_id IN ({$ph})", $chunk ) );
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_att} WHERE student_user_id IN ({$ph})", $chunk ) );
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_grd} WHERE student_user_id IN ({$ph})", $chunk ) );
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_nt} WHERE student_user_id IN ({$ph})", $chunk ) );
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_bl} WHERE student_user_id IN ({$ph})", $chunk ) );
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_ps} WHERE student_user_id IN ({$ph}) OR parent_user_id IN ({$ph})", array_merge( $chunk, $chunk ) ) );
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_sp} WHERE user_id IN ({$ph})", $chunk ) );
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE user_id IN ({$ph})", $chunk ) );
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->users} WHERE ID IN ({$ph})", $chunk ) );
			}
		}

		$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_sub} WHERE ref_code LIKE %s", $wpdb->esc_like( 'REG-BK-' ) . '%' ) );

		$bulk_bus_nums = array( 'BUS-101', 'BUS-102', 'BUS-103', 'BUS-105', 'BUS-106', 'BUS-107', 'BUS-108', 'BUS-109', 'BUS-110' );
		$bph           = implode( ', ', array_fill( 0, count( $bulk_bus_nums ), '%s' ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_bus} WHERE bus_number IN ({$bph})", $bulk_bus_nums ) );

		$bulk_sub_ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t_s} WHERE code LIKE %s", $wpdb->esc_like( 'BK-' ) . '%' ) );
		if ( ! empty( $bulk_sub_ids ) ) {
			$sph = implode( ', ', array_fill( 0, count( $bulk_sub_ids ), '%d' ) );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_tt} WHERE subject_id IN ({$sph})", $bulk_sub_ids ) );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_cs} WHERE subject_id IN ({$sph})", $bulk_sub_ids ) );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_s} WHERE id IN ({$sph})", $bulk_sub_ids ) );
		}

		// Delete bulk classes that are not the 2 base demo classes and have no remaining students.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE c FROM {$t_cl} c
				 LEFT JOIN {$t_sp} sp ON sp.class_id = c.id
				 WHERE sp.user_id IS NULL AND c.name NOT IN (%s, %s)",
				'الصف الخامس الابتدائي — أ',
				'Grade 3 — International A'
			)
		);

		delete_transient( Rowad_REST_Admin::ADMIN_OVERVIEW_TRANSIENT );
		delete_transient( Rowad_REST_Admin::GRADES_CATALOG_TRANSIENT );
		delete_transient( Rowad_REST_Student_Affairs::OVERVIEW_TRANSIENT );
		delete_transient( Rowad_REST_Student_Affairs::TARIFFS_TRANSIENT );
		wp_cache_flush();

		return count( $bulk_uids );
	}

	/**
	 * Render WP Admin Settings Page.
	 */
	public static function render_admin_page() {
		global $wpdb;
		$msg = isset( $_GET['rowad_msg'] ) ? sanitize_key( wp_unslash( $_GET['rowad_msg'] ) ) : '';
		?>
		<div class="wrap" dir="rtl" style="max-width:960px;">
			<h1>إعدادات نظام مدارس رواد الأمراء (`rowad-alomaraa`)</h1>
			<?php if ( 'seeded' === $msg ) : ?>
				<div class="notice notice-success"><p>تم توليد البيانات التجريبية بنجاح وتهيئة الجداول والروابط.</p></div>
			<?php elseif ( 'bulk_seeded' === $msg ) : ?>
				<div class="notice notice-success"><p>تم توليد 1000 طالب وأولياء أمورهم مع الفصول والحافلات والفواتير والحضور والدرجات بنجاح.</p></div>
			<?php elseif ( 'bulk_cleared' === $msg ) : ?>
				<div class="notice notice-success"><p>تم حذف بيانات الاختبار الجماعي بنجاح مع الحفاظ على الحسابات التجريبية الأساسية.</p></div>
			<?php elseif ( 'flushed' === $msg ) : ?>
				<div class="notice notice-success"><p>تم تحديث الجداول والصلاحيات والروابط بنجاح.</p></div>
			<?php endif; ?>

			<div style="display:flex;gap:12px;margin:20px 0;flex-wrap:wrap;">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="rowad_seed_demo">
					<?php wp_nonce_field( 'rowad_seed_demo_nonce' ); ?>
					<button type="submit" class="button button-primary button-hero">توليد البيانات التجريبية الكاملة (Seed Demo Data)</button>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="rowad_seed_bulk">
					<?php wp_nonce_field( 'rowad_seed_bulk_nonce' ); ?>
					<button type="submit" class="button button-primary button-hero">توليد 1000 طالب وأولياء أمورهم (Scale Seed 1000)</button>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('هل تريد حذف بيانات الـ 1000 طالب وأولياء أمورهم؟');">
					<input type="hidden" name="action" value="rowad_clear_bulk">
					<?php wp_nonce_field( 'rowad_clear_bulk_nonce' ); ?>
					<button type="submit" class="button button-secondary button-hero">حذف بيانات الاختبار الجماعي (Clear Bulk Seed)</button>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="rowad_flush_routes">
					<?php wp_nonce_field( 'rowad_flush_routes_nonce' ); ?>
					<button type="submit" class="button button-secondary button-hero">تحديث الروابط والجداول (Flush Permalinks)</button>
				</form>
				<a href="<?php echo esc_url( Rowad_Router::get_url( 'gateway' ) ); ?>" class="button button-secondary button-hero" target="_blank">فتح صفحة المدرسة</a>
				<a href="<?php echo esc_url( Rowad_Router::get_url( 'login' ) ); ?>" class="button button-secondary button-hero" target="_blank">فتح بوابة الدخول الموحدة</a>
			</div>

			<h2>حسابات التجربة (كلمة المرور الموحدة: <code><?php echo esc_html( self::DEMO_PASS ); ?></code>)</h2>
			<table class="widefat striped" style="margin-bottom:24px;">
				<thead><tr><th>الدور</th><th>اسم المستخدم</th><th>المسار</th><th>رابط البوابة</th></tr></thead>
				<tbody>
					<tr><td>الإدارة المدرسية</td><td><code>admin_rowad</code></td><td>كلا المسارين</td><td><a href="<?php echo esc_url( Rowad_Router::get_url( 'portal-admin' ) ); ?>" target="_blank"><?php echo esc_html( Rowad_Router::get_url( 'portal-admin' ) ); ?></a></td></tr>
					<tr><td>شؤون الطلاب</td><td><code>affairs_rowad</code></td><td>ملفات الطلاب والرسوم</td><td><a href="<?php echo esc_url( Rowad_Router::get_url( 'portal-student-affairs' ) ); ?>" target="_blank"><?php echo esc_html( Rowad_Router::get_url( 'portal-student-affairs' ) ); ?></a></td></tr>
					<tr><td>مشرف الجداول</td><td><code>scheduler_rowad</code></td><td>الجداول وإسناد المواد</td><td><a href="<?php echo esc_url( Rowad_Router::get_url( 'portal-scheduler' ) ); ?>" target="_blank"><?php echo esc_html( Rowad_Router::get_url( 'portal-scheduler' ) ); ?></a></td></tr>
					<tr><td>معلم الرياضيات/لغتي</td><td><code>teacher_rowad</code></td><td>MATH-5, ARB-5, IMATH-3</td><td><a href="<?php echo esc_url( Rowad_Router::get_url( 'portal-teacher' ) ); ?>" target="_blank"><?php echo esc_html( Rowad_Router::get_url( 'portal-teacher' ) ); ?></a></td></tr>
					<tr><td>معلم العلوم</td><td><code>teacher_science</code></td><td>SCI-5, ISCI-3</td><td><a href="<?php echo esc_url( Rowad_Router::get_url( 'portal-teacher' ) ); ?>" target="_blank"><?php echo esc_html( Rowad_Router::get_url( 'portal-teacher' ) ); ?></a></td></tr>
					<tr><td>الطالب (أهلي)</td><td><code>student_rowad</code></td><td>المدارس الأهلية (RTL)</td><td><a href="<?php echo esc_url( Rowad_Router::get_url( 'portal-student', array( 'track' => 'national' ) ) ); ?>" target="_blank"><?php echo esc_html( Rowad_Router::get_url( 'portal-student' ) ); ?></a></td></tr>
					<tr><td>الطالبة (دولي)</td><td><code>student_intl</code></td><td>International (LTR)</td><td><a href="<?php echo esc_url( Rowad_Router::get_url( 'portal-student', array( 'track' => 'international' ) ) ); ?>" target="_blank"><?php echo esc_html( Rowad_Router::get_url( 'portal-student', array( 'track' => 'international' ) ) ); ?></a></td></tr>
					<tr><td>ولي الأمر (يرى الطالبين)</td><td><code>parent_rowad</code></td><td>تبديل فوري</td><td><a href="<?php echo esc_url( Rowad_Router::get_url( 'portal-parent' ) ); ?>" target="_blank"><?php echo esc_html( Rowad_Router::get_url( 'portal-parent' ) ); ?></a></td></tr>
					<tr><td>مشرف/سائق الباص</td><td><code>driver_rowad</code></td><td>حافلة 104 (إشبيلية)</td><td><a href="<?php echo esc_url( Rowad_Router::get_url( 'portal-bus' ) ); ?>" target="_blank"><?php echo esc_html( Rowad_Router::get_url( 'portal-bus' ) ); ?></a></td></tr>
				</tbody>
			</table>

			<h2>حالة قاعدة البيانات (21 جدولاً مخصصاً)</h2>
			<table class="widefat striped">
				<thead><tr><th>الجدول</th><th>عدد السجلات</th></tr></thead>
				<tbody>
					<?php
					foreach ( Rowad_Database::all_table_names() as $tbl ) :
						$full = Rowad_Database::table( $tbl );
						$cnt  = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $full ) ) === $full )
							? (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$full}" )
							: 'غير موجود';
						?>
						<tr><td><code><?php echo esc_html( $full ); ?></code></td><td><?php echo esc_html( (string) $cnt ); ?></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
