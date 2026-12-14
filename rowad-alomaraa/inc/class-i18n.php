<?php
/**
 * Dual-track localization, track resolution, and institutional metadata.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rowad_I18n {

	/**
	 * Determine active track: route overrides query param, then cookie, then 'national'.
	 */
	public static function get_track() {
		$route = get_query_var( 'rowad_route', '' );
		if ( 0 === strpos( $route, 'international' ) ) {
			return 'international';
		}
		if ( 0 === strpos( $route, 'national' ) ) {
			return 'national';
		}

		if ( isset( $_GET['track'] ) ) {
			$req = sanitize_key( wp_unslash( $_GET['track'] ) );
			if ( in_array( $req, array( 'national', 'international' ), true ) ) {
				return $req;
			}
		}

		if ( isset( $_COOKIE['rowad_track'] ) ) {
			$cookie = sanitize_key( wp_unslash( $_COOKIE['rowad_track'] ) );
			if ( in_array( $cookie, array( 'national', 'international' ), true ) ) {
				return $cookie;
			}
		}

		return 'national';
	}

	/**
	 * Language is strictly determined by the active track:
	 * 'international' -> 'en' (LTR), 'national' -> 'ar' (RTL).
	 */
	public static function get_lang() {
		return ( 'international' === self::get_track() ) ? 'en' : 'ar';
	}

	/**
	 * Persist track cookie early on init.
	 */
	public static function sync_track_cookie() {
		if ( headers_sent() ) {
			return;
		}
		if ( isset( $_GET['track'] ) ) {
			$candidate = sanitize_key( wp_unslash( $_GET['track'] ) );
			if ( in_array( $candidate, array( 'national', 'international' ), true ) ) {
				setcookie(
					'rowad_track',
					$candidate,
					array(
						'expires'  => time() + 30 * DAY_IN_SECONDS,
						'path'     => COOKIEPATH ? COOKIEPATH : '/',
						'domain'   => COOKIE_DOMAIN,
						'secure'   => is_ssl(),
						'httponly' => true,
						'samesite' => 'Lax',
					)
				);
				$_COOKIE['rowad_track'] = $candidate;
			}
		}
	}

	/**
	 * Official track facts & asset URLs.
	 */
	public static function get_track_meta( $track = null ) {
		$track = $track ? $track : self::get_track();
		$lang  = self::get_lang();
		$dir   = ( 'en' === $lang ) ? 'ltr' : 'rtl';
		$uri   = get_template_directory_uri();

		if ( 'international' === $track ) {
			return array(
				'track'         => 'international',
				'lang'          => $lang,
				'dir'           => $dir,
				'name'          => 'Rowad Al-Omaraa International Schools',
				'short_name'    => 'Rowad International',
				'motto'         => 'An inspiring educational journey towards a bright future',
				'founded'       => 'International Section Opened 1445 AH · Parent Schools Est. 1429 AH',
				'address'       => 'Riyadh · Exit 9 · Ishbiliyah District · Abdullah Bin Qais St.',
				'phone_label'   => 'Call Center',
				'phone'         => '0555132486',
				'admissions'    => '0555917886 · 0555132486',
				'whatsapp'      => 'https://api.whatsapp.com/send?phone=966555772361&text=%D8%A7%D9%84%D8%B3%D9%84%D8%A7%D9%85',
				'email'         => 'info@rowadalomaraa.edu.sa',
				'social'        => array(
					'facebook'  => 'https://www.facebook.com/rowadalomaraaa',
					'twitter'   => 'https://x.com/Rowadalomaraaa',
					'instagram' => 'https://www.instagram.com/rowadalomaraa/',
					'youtube'   => 'https://www.youtube.com/channel/UCdQON7WbJ6yaUgjQl5cEpjQ',
					'whatsapp'  => 'https://api.whatsapp.com/send?phone=966555772361&text=%D8%A7%D9%84%D8%B3%D9%84%D8%A7%D9%85',
				),
				'logo'          => $uri . '/assets/brand/logo-international.jpeg',
				'brand_hex'     => '#74256D',
				'gold_hex'      => '#B3B97D',
				'vision'        => 'Our vision is to be an ever-evolving school that focuses on enhancing technology orientation and equipping students with the tools and resources necessary to become leaders in their fields of interest and play an active role in building a better future for themselves and their community.',
				'mission'       => 'Fully develop students by offering accredited international curricula that explore cultures and civilizations, led by qualified and competent educators alongside enriching extracurricular programs.',
				'home_url'      => Rowad_Router::get_url( 'international' ),
			);
		}

		return array(
			'track'         => 'national',
			'lang'          => $lang,
			'dir'           => $dir,
			'name'          => 'مدارس رواد الأمراء الأهلية',
			'short_name'    => 'رواد الأمراء الأهلية',
			'motto'         => 'حيث تزدهر العقول وتستثمر الأفكار',
			'founded'       => 'تأسست عام ١٤٢٩هـ بمبادرة صاحب السمو الملكي الأمير الدكتور عبد العزيز بن عبدالرحمن آل سعود',
			'address'       => 'الرياض · مخرج ٩ · حي إشبيلية · شارع عبد الله بن قيس',
			'phone_label'   => 'الرقم الموحد',
			'phone'         => '920000703',
			'admissions'    => '0555833592 · 0555637335',
			'whatsapp'      => 'https://go.wa.link/rowadalomara',
			'email'         => 'info@rowadalomaraa.edu.sa',
			'social'        => array(
				'facebook'  => 'https://www.facebook.com/rowadalomaraaa',
				'twitter'   => 'https://x.com/Rowadalomaraaa',
				'instagram' => 'https://www.instagram.com/rowadalomaraa/',
				'youtube'   => 'https://www.youtube.com/channel/UCdQON7WbJ6yaUgjQl5cEpjQ',
				'whatsapp'  => 'https://go.wa.link/rowadalomara',
			),
			'logo'          => $uri . '/assets/brand/logo-national.webp',
			'brand_hex'     => '#0C7177',
			'gold_hex'      => '#B3B97D',
			'vision'        => 'مدارس رواد الأمراء مؤسسة تعليمية رائدة تسعى إلى إعداد طلابها ليصبحوا رواداً في مجالات اهتمامهم ويلعبوا دوراً فعالاً في بناء مستقبل أفضل لأنفسهم ولمجتمعهم.',
			'mission'       => 'نلتزم بتوفير بيئة تعليمية محفزة ومبتكرة تشجع الطلاب على استكشاف إبداعهم وتطوير مهاراتهم الشخصية والأكاديمية بأحدث التقنيات.',
			'home_url'      => Rowad_Router::get_url( 'national' ),
		);
	}

	/**
	 * Bilingual dictionary for portals & shared chrome.
	 */
	public static function t( $key, $track = null ) {
		$is_en = ( 'en' === self::get_lang() );

		$dict = array(
			'gateway_home'      => array( 'ar' => 'بوابة اختيار المسار', 'en' => 'Track Gateway' ),
			'national_label'    => array( 'ar' => 'الأهلية (عربي)', 'en' => 'National (AR)' ),
			'intl_label'        => array( 'ar' => 'الدولية (EN)', 'en' => 'International (EN)' ),
			'portal_login'      => array( 'ar' => 'بوابة الدخول', 'en' => 'Portal Login' ),
			'logout'            => array( 'ar' => 'تسجيل الخروج', 'en' => 'Sign Out' ),
			'public_site'       => array( 'ar' => 'الموقع العام', 'en' => 'School Website' ),
			'admin_portal'           => array( 'ar' => 'بوابة الإدارة المدرسية', 'en' => 'School Admin Portal' ),
			'scheduler_portal'       => array( 'ar' => 'بوابة مشرف الجداول', 'en' => 'Schedule Supervisor Portal' ),
			'student_affairs_portal' => array( 'ar' => 'بوابة شؤون الطلاب', 'en' => 'Student Affairs Portal' ),
			'student_directory'      => array( 'ar' => 'دليل وملفات الطلاب', 'en' => 'Student Directory' ),
			'tuition_finance'        => array( 'ar' => 'الرسوم والمدفوعات', 'en' => 'Tuition & Finance' ),
			'fee_tariffs'            => array( 'ar' => 'لائحة الرسوم التلقائية', 'en' => 'Auto Fee Tariffs' ),
			'admissions_queue'       => array( 'ar' => 'طلبات القبول والتسجيل', 'en' => 'Admissions Queue' ),
			'fees_payments'          => array( 'ar' => 'الرسوم والمدفوعات', 'en' => 'Tuition & Fees' ),
			'subject_assignments'    => array( 'ar' => 'إسناد المواد للمعلمين', 'en' => 'Subject Assignments' ),
			'teacher_portal'      => array( 'ar' => 'بوابة المعلمين', 'en' => 'Teacher Portal' ),
			'student_portal'    => array( 'ar' => 'بوابة الطلاب', 'en' => 'Student Portal' ),
			'parent_portal'     => array( 'ar' => 'بوابة أولياء الأمور', 'en' => 'Parent Portal' ),
			'bus_portal'        => array( 'ar' => 'بوابة الباص والنقل', 'en' => 'Bus Supervisor Portal' ),
			'dashboard'         => array( 'ar' => 'لوحة المتابعة', 'en' => 'Dashboard' ),
			'timetable'         => array( 'ar' => 'جدول الحصص', 'en' => 'Class Timetable' ),
			'my_subjects'       => array( 'ar' => 'موادي الدراسية', 'en' => 'My Subjects' ),
			'exams_schedule'    => array( 'ar' => 'جدول الامتحانات', 'en' => 'Exam Schedule' ),
			'online_exams'      => array( 'ar' => 'الامتحانات الإلكترونية', 'en' => 'Online Exams' ),
			'grades'            => array( 'ar' => 'الدرجات والنتائج', 'en' => 'Grades & Reports' ),
			'attendance'        => array( 'ar' => 'الحضور والغياب', 'en' => 'Attendance' ),
			'bus_tracking'      => array( 'ar' => 'تتبع الباص المباشر', 'en' => 'Live Bus Tracker' ),
			'classes_subjects'  => array( 'ar' => 'الفصول والمواد', 'en' => 'Classes & Subjects' ),
			'users_links'       => array( 'ar' => 'المستخدمون وأولياء الأمور', 'en' => 'Users & Parent Links' ),
			'buses_fleet'       => array( 'ar' => 'الحافلات وخطوط السير', 'en' => 'School Buses & Routes' ),
			'news_articles'     => array( 'ar' => 'الأخبار والمقالات', 'en' => 'News & Articles' ),
			'grading_center'    => array( 'ar' => 'التصحيح ورصد الدرجات', 'en' => 'Exam Grading & Marks' ),
			'exam_builder'      => array( 'ar' => 'إعداد الامتحانات', 'en' => 'Exam Builder' ),
			'loading'           => array( 'ar' => 'جاري تحميل البيانات...', 'en' => 'Loading records...' ),
		);

		if ( isset( $dict[ $key ] ) ) {
			return $is_en ? $dict[ $key ]['en'] : $dict[ $key ]['ar'];
		}
		return $key;
	}
}
