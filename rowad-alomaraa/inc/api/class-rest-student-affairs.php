<?php
/**
 * Student Affairs & Tuition Finance REST API.
 * High-performance paginated directory, 360° lazy dossier, billing, append-only ledger & admissions.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rowad_REST_Student_Affairs extends Rowad_REST_Base {

	const OVERVIEW_TRANSIENT = 'rowad_sa_overview_v1';
	const TARIFFS_TRANSIENT  = 'rowad_fee_tariffs_v1';

	public static function register() {
		$affairs_perm = function () {
			return self::check_roles( array( Rowad_Roles::ROLE_ADMIN, Rowad_Roles::ROLE_STUDENT_AFFAIRS ) );
		};

		register_rest_route( self::NS, '/student-affairs/overview', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_overview' ),
			'permission_callback' => $affairs_perm,
		) );

		register_rest_route( self::NS, '/student-affairs/lookups', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_lookups' ),
			'permission_callback' => $affairs_perm,
		) );

		register_rest_route( self::NS, '/student-affairs/students', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'list_students' ),
				'permission_callback' => $affairs_perm,
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_student' ),
				'permission_callback' => $affairs_perm,
			),
		) );

		register_rest_route( self::NS, '/student-affairs/students/(?P<id>\d+)', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_student_dossier' ),
				'permission_callback' => $affairs_perm,
			),
			array(
				'methods'             => 'PUT',
				'callback'            => array( __CLASS__, 'update_student' ),
				'permission_callback' => $affairs_perm,
			),
		) );

		register_rest_route( self::NS, '/student-affairs/invoices', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'list_invoices' ),
				'permission_callback' => $affairs_perm,
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'create_invoice' ),
				'permission_callback' => $affairs_perm,
			),
		) );

		register_rest_route( self::NS, '/student-affairs/invoices/(?P<id>\d+)/void', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'void_invoice' ),
			'permission_callback' => $affairs_perm,
		) );

		register_rest_route( self::NS, '/student-affairs/payments', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'record_payment' ),
			'permission_callback' => $affairs_perm,
		) );

		register_rest_route( self::NS, '/student-affairs/students/(?P<id>\d+)/notes', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'add_note' ),
			'permission_callback' => $affairs_perm,
		) );

		register_rest_route( self::NS, '/student-affairs/notes/(?P<id>\d+)', array(
			'methods'             => 'DELETE',
			'callback'            => array( __CLASS__, 'delete_note' ),
			'permission_callback' => $affairs_perm,
		) );

		register_rest_route( self::NS, '/student-affairs/admissions', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'list_admissions' ),
			'permission_callback' => $affairs_perm,
		) );

		register_rest_route( self::NS, '/student-affairs/admissions/(?P<id>\d+)/status', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'update_admission_status' ),
			'permission_callback' => $affairs_perm,
		) );

		register_rest_route( self::NS, '/student-affairs/tariffs', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_tariffs' ),
			'permission_callback' => $affairs_perm,
		) );

		register_rest_route( self::NS, '/student-affairs/classes/(?P<id>\d+)/lifecycle-preview', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'preview_class_lifecycle' ),
			'permission_callback' => $affairs_perm,
		) );

		register_rest_route( self::NS, '/student-affairs/classes/(?P<id>\d+)/lifecycle', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'execute_class_lifecycle' ),
			'permission_callback' => $affairs_perm,
		) );

		register_rest_route( self::NS, '/student-affairs/tariffs/(?P<id>\d+)', array(
			'methods'             => 'PUT',
			'callback'            => array( __CLASS__, 'update_tariff' ),
			'permission_callback' => $affairs_perm,
		) );

		register_rest_route( self::NS, '/student-affairs/students/(?P<id>\d+)/auto-bill', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'auto_bill_student' ),
			'permission_callback' => $affairs_perm,
		) );

		register_rest_route( self::NS, '/student-affairs/classes/(?P<id>\d+)/auto-bill', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'auto_bill_class' ),
			'permission_callback' => $affairs_perm,
		) );

		register_rest_route( self::NS, '/student-affairs/parents', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'create_parent' ),
			'permission_callback' => $affairs_perm,
		) );

		register_rest_route( self::NS, '/fees/student/(?P<id>\d+)', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_student_fees' ),
			'permission_callback' => function () {
				return self::check_roles( array(
					Rowad_Roles::ROLE_ADMIN,
					Rowad_Roles::ROLE_STUDENT_AFFAIRS,
					Rowad_Roles::ROLE_PARENT,
					Rowad_Roles::ROLE_STUDENT,
				) );
			},
		) );
	}

	/**
	 * Append an immutable financial/administrative audit record.
	 */
	public static function log_audit( $action_type, $entity_type, $entity_id, $student_id = null, $details = array() ) {
		global $wpdb;
		$t_audit = Rowad_Database::table( 'audit_log' );
		$ip      = sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		$wpdb->insert(
			$t_audit,
			array(
				'actor_user_id'   => (int) get_current_user_id(),
				'action_type'     => sanitize_key( (string) $action_type ),
				'entity_type'     => sanitize_key( (string) $entity_type ),
				'entity_id'       => (int) $entity_id,
				'student_user_id' => $student_id ? (int) $student_id : null,
				'details_json'    => ! empty( $details ) ? wp_json_encode( $details ) : null,
				'ip_address'      => substr( $ip, 0, 45 ),
				'created_at'      => current_time( 'mysql' ),
			)
		);
	}

	/**
	 * Generate a cryptographically random unique reference/invoice/receipt code.
	 */
	public static function generate_unique_code( $table, $column, $prefix ) {
		global $wpdb;
		$col = preg_replace( '/[^a-zA-Z0-9_]/', '', (string) $column );
		for ( $i = 0; $i < 6; $i++ ) {
			try {
				$rand = strtoupper( bin2hex( random_bytes( 4 ) ) );
			} catch ( Exception $e ) {
				$rand = strtoupper( wp_generate_password( 8, false, false ) );
			}
			$candidate = $prefix . $rand;
			$exists    = $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$table} WHERE {$col} = %s LIMIT 1", $candidate ) );
			if ( ! $exists ) {
				return $candidate;
			}
		}
		return $prefix . strtoupper( substr( md5( wp_generate_uuid4() ), 0, 10 ) );
	}

	/**
	 * Validate strict YYYY-MM-DD calendar date.
	 */
	public static function is_valid_ymd( $date ) {
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $date, $m ) ) {
			return false;
		}
		return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
	}

	/**
	 * Invalidate cached KPI summary on any write.
	 */
	public static function invalidate_overview_cache() {
		delete_transient( self::OVERVIEW_TRANSIENT );
	}

	/**
	 * Recompute per-invoice paid totals and materialized balance columns on student_profiles.
	 */
	public static function recompute_student_financials( $student_id ) {
		global $wpdb;
		$student_id = (int) $student_id;
		if ( $student_id <= 0 ) {
			return;
		}

		$t_inv = Rowad_Database::table( 'student_invoices' );
		$t_pay = Rowad_Database::table( 'fee_payments' );
		$t_sp  = Rowad_Database::table( 'student_profiles' );
		$today = current_time( 'Y-m-d' );

		$invoices = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, net_amount, due_date, status FROM {$t_inv} WHERE student_user_id = %d",
				$student_id
			),
			ARRAY_A
		);

		$total_billed   = 0.0;
		$total_paid     = 0.0;
		$active_count   = 0;
		$has_overdue    = false;

		if ( $invoices ) {
			$paid_rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT invoice_id, COALESCE(SUM(amount), 0) AS sum_paid
					 FROM {$t_pay}
					 WHERE student_user_id = %d
					 GROUP BY invoice_id",
					$student_id
				),
				ARRAY_A
			);
			$paid_map = array();
			foreach ( $paid_rows as $pr ) {
				$paid_map[ (int) $pr['invoice_id'] ] = (float) $pr['sum_paid'];
			}

			foreach ( $invoices as $inv ) {
				if ( 'void' === $inv['status'] ) {
					continue;
				}
				$active_count++;
				$inv_id     = (int) $inv['id'];
				$net        = round( (float) $inv['net_amount'], 2 );
				$paid       = isset( $paid_map[ $inv_id ] ) ? round( max( 0.0, (float) $paid_map[ $inv_id ] ), 2 ) : 0.0;
				$due_date   = (string) $inv['due_date'];

				if ( $paid >= $net ) {
					$new_status = 'paid';
				} elseif ( $paid > 0.0 ) {
					$new_status = ( $due_date && $due_date < $today ) ? 'overdue' : 'partial';
				} else {
					$new_status = ( $due_date && $due_date < $today ) ? 'overdue' : 'unpaid';
				}

				if ( 'overdue' === $new_status ) {
					$has_overdue = true;
				}

				$wpdb->update(
					$t_inv,
					array(
						'paid_amount' => $paid,
						'status'      => $new_status,
					),
					array( 'id' => $inv_id )
				);

				$total_billed   += $net;
				$effective_paid  = min( $net, $paid );
				$total_paid     += $effective_paid;
			}
		}

		$total_billed = round( $total_billed, 2 );
		$total_paid   = round( $total_paid, 2 );
		$balance_due  = round( max( 0.0, $total_billed - $total_paid ), 2 );

		if ( 0 === $active_count ) {
			$fee_status = 'unbilled';
		} elseif ( $balance_due <= 0.0 ) {
			$fee_status = 'paid';
		} elseif ( $has_overdue ) {
			$fee_status = 'overdue';
		} elseif ( $total_paid > 0.0 ) {
			$fee_status = 'partial';
		} else {
			$fee_status = 'unpaid';
		}

		$wpdb->update(
			$t_sp,
			array(
				'total_billed' => $total_billed,
				'total_paid'   => $total_paid,
				'balance_due'  => $balance_due,
				'fee_status'   => $fee_status,
			),
			array( 'user_id' => $student_id )
		);

		self::invalidate_overview_cache();
	}

	/**
	 * Transient-cached school-wide Student Affairs & Tuition KPI summary.
	 */
	public static function get_overview() {
		$cached = get_transient( self::OVERVIEW_TRANSIENT );
		if ( false !== $cached && is_array( $cached ) ) {
			return rest_ensure_response( $cached );
		}

		global $wpdb;
		$t_sp  = Rowad_Database::table( 'student_profiles' );
		$t_cl  = Rowad_Database::table( 'classes' );
		$t_pay = Rowad_Database::table( 'fee_payments' );
		$t_inv = Rowad_Database::table( 'student_invoices' );
		$t_sub = Rowad_Database::table( 'submissions' );

		$agg = $wpdb->get_row(
			"SELECT
				COUNT(*) AS total_students,
				SUM(CASE WHEN sp.enrollment_status = 'active' THEN 1 ELSE 0 END) AS active_students,
				COALESCE(SUM(sp.total_billed), 0) AS total_billed,
				COALESCE(SUM(sp.total_paid), 0) AS total_paid,
				COALESCE(SUM(sp.balance_due), 0) AS total_balance_due,
				SUM(CASE WHEN sp.fee_status IN ('unpaid','partial','overdue') THEN 1 ELSE 0 END) AS unpaid_students_count,
				SUM(CASE WHEN sp.fee_status = 'paid' THEN 1 ELSE 0 END) AS paid_students_count
			 FROM {$t_sp} sp
			 INNER JOIN {$wpdb->users} u ON u.ID = sp.user_id",
			ARRAY_A
		);

		$pending_admissions = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$t_sub} WHERE form_type = %s AND status IN ('new', 'reviewed')",
				'admission'
			)
		);

		$recent_payments = $wpdb->get_results(
			"SELECT p.id, p.receipt_no, p.amount, p.payment_method, p.paid_at,
			        u.display_name AS student_name, sp.student_code, inv.title AS invoice_title
			 FROM {$t_pay} p
			 INNER JOIN {$wpdb->users} u ON u.ID = p.student_user_id
			 LEFT JOIN {$t_sp} sp ON sp.user_id = p.student_user_id
			 LEFT JOIN {$t_inv} inv ON inv.id = p.invoice_id
			 ORDER BY p.paid_at DESC, p.id DESC
			 LIMIT 8",
			ARRAY_A
		);

		$top_debtors = $wpdb->get_results(
			"SELECT sp.user_id, sp.student_code, sp.total_billed, sp.total_paid, sp.balance_due, sp.fee_status,
			        u.display_name AS student_name, c.name AS class_name
			 FROM {$t_sp} sp
			 INNER JOIN {$wpdb->users} u ON u.ID = sp.user_id
			 LEFT JOIN {$t_cl} c ON c.id = sp.class_id
			 WHERE sp.balance_due > 0
			 ORDER BY sp.balance_due DESC
			 LIMIT 8",
			ARRAY_A
		);

		$data = array(
			'total_students'        => (int) ( $agg['total_students'] ?? 0 ),
			'active_students'       => (int) ( $agg['active_students'] ?? 0 ),
			'total_billed'          => round( (float) ( $agg['total_billed'] ?? 0 ), 2 ),
			'total_paid'            => round( (float) ( $agg['total_paid'] ?? 0 ), 2 ),
			'total_balance_due'     => round( (float) ( $agg['total_balance_due'] ?? 0 ), 2 ),
			'unpaid_students_count' => (int) ( $agg['unpaid_students_count'] ?? 0 ),
			'paid_students_count'   => (int) ( $agg['paid_students_count'] ?? 0 ),
			'pending_admissions'    => $pending_admissions,
			'recent_payments'       => $recent_payments ? $recent_payments : array(),
			'top_debtors'           => $top_debtors ? $top_debtors : array(),
		);

		set_transient( self::OVERVIEW_TRANSIENT, $data, 60 );
		return rest_ensure_response( $data );
	}

	/**
	 * Lightweight dropdown lookups (classes, buses, parents, tariffs, sibling counts).
	 */
	public static function get_lookups() {
		global $wpdb;
		$t_cl  = Rowad_Database::table( 'classes' );
		$t_bus = Rowad_Database::table( 'buses' );
		$t_ps  = Rowad_Database::table( 'parent_students' );
		$t_sp  = Rowad_Database::table( 'student_profiles' );

		$classes = $wpdb->get_results(
			"SELECT id, track, name, grade_level, stage_key, grade_code, section_gender, academic_year FROM {$t_cl} ORDER BY track ASC, name ASC",
			ARRAY_A
		);
		$buses = $wpdb->get_results(
			"SELECT id, bus_number, route_name, track FROM {$t_bus} ORDER BY bus_number ASC",
			ARRAY_A
		);
		$parent_users = get_users(
			array(
				'role'    => Rowad_Roles::ROLE_PARENT,
				'orderby' => 'display_name',
				'order'   => 'ASC',
				'number'  => 300,
				'fields'  => array( 'ID', 'display_name', 'user_email' ),
			)
		);
		$parents = array();
		foreach ( $parent_users as $pu ) {
			$parents[] = array(
				'id'           => (int) $pu->ID,
				'display_name' => $pu->display_name,
				'email'        => $pu->user_email,
			);
		}

		$count_rows = $wpdb->get_results(
			"SELECT ps.parent_user_id, COUNT(DISTINCT ps.student_user_id) AS cnt
			 FROM {$t_ps} ps
			 INNER JOIN {$t_sp} sp ON sp.user_id = ps.student_user_id AND sp.enrollment_status = 'active'
			 GROUP BY ps.parent_user_id",
			ARRAY_A
		);
		$parent_children_counts = array();
		foreach ( (array) $count_rows as $cr ) {
			$parent_children_counts[ (string) (int) $cr['parent_user_id'] ] = (int) $cr['cnt'];
		}

		return rest_ensure_response(
			array(
				'classes'                => $classes ? $classes : array(),
				'buses'                  => $buses ? $buses : array(),
				'parents'                => $parents,
				'tariffs'                => self::get_tariffs_list(),
				'parent_children_counts' => (object) $parent_children_counts,
			)
		);
	}

	/**
	 * High-speed paginated student search using materialized financial columns and indexed lookups.
	 */
	public static function list_students( WP_REST_Request $req ) {
		global $wpdb;
		$t_sp  = Rowad_Database::table( 'student_profiles' );
		$t_cl  = Rowad_Database::table( 'classes' );
		$t_ps  = Rowad_Database::table( 'parent_students' );
		$t_bus = Rowad_Database::table( 'buses' );

		$page     = max( 1, (int) $req->get_param( 'page' ) );
		$per_page = (int) $req->get_param( 'per_page' );
		if ( $per_page <= 0 ) {
			$per_page = 20;
		}
		$per_page = max( 1, min( 50, $per_page ) );
		$offset   = ( $page - 1 ) * $per_page;

		$q                 = trim( sanitize_text_field( (string) $req->get_param( 'q' ) ) );
		$track             = sanitize_key( (string) $req->get_param( 'track' ) );
		$class_id          = (int) $req->get_param( 'class_id' );
		$enrollment_status = sanitize_key( (string) $req->get_param( 'enrollment_status' ) );
		$fee_status        = sanitize_key( (string) $req->get_param( 'fee_status' ) );

		$where  = array( '1=1' );
		$params = array();

		if ( in_array( $track, array( 'national', 'international' ), true ) ) {
			$where[]  = 'sp.track = %s';
			$params[] = $track;
		}
		if ( $class_id > 0 ) {
			$where[]  = 'sp.class_id = %d';
			$params[] = $class_id;
		}
		if ( in_array( $enrollment_status, array( 'active', 'suspended', 'graduated', 'withdrawn', 'transferred' ), true ) ) {
			$where[]  = 'sp.enrollment_status = %s';
			$params[] = $enrollment_status;
		}
		if ( in_array( $fee_status, array( 'unbilled', 'paid', 'partial', 'unpaid', 'overdue' ), true ) ) {
			$where[]  = 'sp.fee_status = %s';
			$params[] = $fee_status;
		}
		if ( '' !== $q ) {
			$like     = '%' . $wpdb->esc_like( $q ) . '%';
			$where[]  = "(u.display_name LIKE %s OR u.user_email LIKE %s OR sp.student_code LIKE %s OR sp.national_id LIKE %s OR sp.phone LIKE %s OR EXISTS (SELECT 1 FROM {$t_ps} ps2 INNER JOIN {$wpdb->users} pu2 ON pu2.ID = ps2.parent_user_id WHERE ps2.student_user_id = sp.user_id AND pu2.display_name LIKE %s))";
			array_push( $params, $like, $like, $like, $like, $like, $like );
		}

		$where_sql = implode( ' AND ', $where );

		$count_sql = "SELECT COUNT(*)
			FROM {$t_sp} sp
			INNER JOIN {$wpdb->users} u ON u.ID = sp.user_id
			WHERE {$where_sql}";
		$total = $params
			? (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) )
			: (int) $wpdb->get_var( $count_sql );

		$list_params   = $params;
		$list_params[] = $per_page;
		$list_params[] = $offset;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT sp.user_id, sp.track, sp.student_code, sp.class_id, sp.bus_id, sp.bus_plan, sp.national_id,
				        sp.phone, sp.enrollment_status, sp.total_billed, sp.total_paid, sp.balance_due, sp.fee_status,
				        u.display_name, u.user_email,
				        c.name AS class_name, c.grade_level, c.stage_key, c.academic_year,
				        b.bus_number,
				        (SELECT pu.display_name FROM {$t_ps} ps INNER JOIN {$wpdb->users} pu ON pu.ID = ps.parent_user_id WHERE ps.student_user_id = sp.user_id ORDER BY ps.id ASC LIMIT 1) AS parent_name
				 FROM {$t_sp} sp
				 INNER JOIN {$wpdb->users} u ON u.ID = sp.user_id
				 LEFT JOIN {$t_cl} c ON c.id = sp.class_id
				 LEFT JOIN {$t_bus} b ON b.id = sp.bus_id
				 WHERE {$where_sql}
				 ORDER BY sp.balance_due DESC, sp.user_id DESC
				 LIMIT %d OFFSET %d",
				$list_params
			),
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

	/**
	 * Enroll a new student and optionally link parent & mark admission request accepted.
	 */
	public static function create_student( WP_REST_Request $req ) {
		global $wpdb;

		$name     = sanitize_text_field( (string) $req->get_param( 'display_name' ) );
		$username = sanitize_user( (string) $req->get_param( 'username' ) );
		$email    = sanitize_email( (string) $req->get_param( 'email' ) );
		$password = (string) $req->get_param( 'password' );

		if ( '' === $name || '' === $username || '' === $email ) {
			return new WP_Error( 'invalid_student', 'اسم الطالب واسم المستخدم والبريد الإلكتروني حقول مطلوبة.', array( 'status' => 400 ) );
		}

		$code       = sanitize_text_field( (string) $req->get_param( 'student_code' ) );
		$class_id   = (int) $req->get_param( 'class_id' );
		$parent_id  = (int) $req->get_param( 'parent_user_id' );
		$t_sp       = Rowad_Database::table( 'student_profiles' );

		if ( '' !== $code ) {
			$dup = $wpdb->get_var( $wpdb->prepare( "SELECT user_id FROM {$t_sp} WHERE student_code = %s LIMIT 1", $code ) );
			if ( $dup ) {
				return new WP_Error( 'duplicate_code', 'الرقم الأكاديمي مسجل لطالب آخر بالفعل.', array( 'status' => 409 ) );
			}
		}
		if ( $class_id > 0 ) {
			$t_cl = Rowad_Database::table( 'classes' );
			if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_cl} WHERE id = %d", $class_id ) ) ) {
				return new WP_Error( 'invalid_class', 'الفصل الدراسي المحدد غير موجود.', array( 'status' => 400 ) );
			}
		}
		if ( $parent_id > 0 ) {
			$parent_user = get_userdata( $parent_id );
			if ( ! $parent_user || Rowad_Roles::ROLE_PARENT !== Rowad_Roles::get_user_primary_role( $parent_user ) ) {
				return new WP_Error( 'invalid_parent', 'حساب ولي الأمر المختار غير صالح.', array( 'status' => 400 ) );
			}
		}

		$uid = wp_insert_user(
			array(
				'user_login'   => $username,
				'user_email'   => $email,
				'display_name' => $name,
				'user_pass'    => $password ? $password : wp_generate_password( 12 ),
				'role'         => Rowad_Roles::ROLE_STUDENT,
			)
		);
		if ( is_wp_error( $uid ) ) {
			return new WP_Error( 'create_failed', $uid->get_error_message(), array( 'status' => 400 ) );
		}

		if ( '' === $code ) {
			$code = 'RAO-' . gmdate( 'Y' ) . '-' . $uid;
		}

		$dob         = sanitize_text_field( (string) $req->get_param( 'date_of_birth' ) );
		$enrolled_at = sanitize_text_field( (string) $req->get_param( 'enrolled_at' ) );
		$bus_id      = $req->get_param( 'bus_id' ) ? (int) $req->get_param( 'bus_id' ) : null;
		$bus_plan    = self::sanitize_bus_plan( (string) $req->get_param( 'bus_plan' ), $bus_id );
		if ( 'none' === $bus_plan ) {
			$bus_id = null;
		}

		$saved_prof = $wpdb->replace(
			$t_sp,
			array(
				'user_id'           => (int) $uid,
				'track'             => self::sanitize_track( (string) $req->get_param( 'track' ) ),
				'student_code'      => $code,
				'class_id'          => $class_id,
				'bus_id'            => $bus_id,
				'bus_plan'          => $bus_plan,
				'bus_stop_name'     => sanitize_text_field( (string) $req->get_param( 'bus_stop_name' ) ),
				'national_id'       => sanitize_text_field( (string) $req->get_param( 'national_id' ) ),
				'date_of_birth'     => ( $dob && self::is_valid_ymd( $dob ) ) ? $dob : null,
				'gender'            => in_array( $req->get_param( 'gender' ), array( 'male', 'female' ), true ) ? $req->get_param( 'gender' ) : 'male',
				'nationality'       => sanitize_text_field( (string) ( $req->get_param( 'nationality' ) ?: 'سعودي' ) ),
				'phone'             => sanitize_text_field( (string) $req->get_param( 'phone' ) ),
				'emergency_phone'   => sanitize_text_field( (string) $req->get_param( 'emergency_phone' ) ),
				'address'           => sanitize_text_field( (string) $req->get_param( 'address' ) ),
				'blood_type'        => sanitize_text_field( (string) $req->get_param( 'blood_type' ) ),
				'medical_notes'     => sanitize_text_field( (string) $req->get_param( 'medical_notes' ) ),
				'enrollment_status' => 'active',
				'enrolled_at'       => ( $enrolled_at && self::is_valid_ymd( $enrolled_at ) ) ? $enrolled_at : current_time( 'Y-m-d' ),
				'fee_status'        => 'unbilled',
			)
		);
		if ( false === $saved_prof ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( (int) $uid );
			return new WP_Error( 'db_error', 'تعذر إنشاء ملف الطالب في قاعدة البيانات.', array( 'status' => 500 ) );
		}

		if ( $parent_id > 0 ) {
			$relationship = sanitize_key( (string) ( $req->get_param( 'relationship' ) ?: 'father' ) );
			$wpdb->replace(
				Rowad_Database::table( 'parent_students' ),
				array(
					'parent_user_id'  => $parent_id,
					'student_user_id' => (int) $uid,
					'relationship'    => $relationship,
				)
			);
		}

		$admission_id = (int) $req->get_param( 'admission_id' );
		if ( $admission_id > 0 ) {
			$wpdb->update(
				Rowad_Database::table( 'submissions' ),
				array( 'status' => 'accepted' ),
				array( 'id' => $admission_id )
			);
		}

		$auto_billing = array( 'created_count' => 0, 'updated_count' => 0, 'voided_count' => 0, 'notices' => array() );
		$auto_gen_raw = $req->get_param( 'auto_generate_fees' );
		$should_auto  = ( null === $auto_gen_raw ) ? true : filter_var( $auto_gen_raw, FILTER_VALIDATE_BOOLEAN );
		if ( $should_auto && $class_id > 0 ) {
			$auto_billing = self::sync_student_auto_fees(
				(int) $uid,
				array(
					'include_books'   => filter_var( $req->get_param( 'include_books' ), FILTER_VALIDATE_BOOLEAN ),
					'include_uniform' => filter_var( $req->get_param( 'include_uniform' ), FILTER_VALIDATE_BOOLEAN ),
				)
			);
		}

		self::invalidate_overview_cache();
		return rest_ensure_response( array( 'id' => (int) $uid, 'student_code' => $code, 'auto_billing' => $auto_billing ) );
	}

	/**
	 * Lazy-loaded 360° Complete Student Dossier.
	 */
	public static function get_student_dossier( WP_REST_Request $req ) {
		global $wpdb;
		$student_id = (int) $req['id'];

		$t_sp   = Rowad_Database::table( 'student_profiles' );
		$t_cl   = Rowad_Database::table( 'classes' );
		$t_bus  = Rowad_Database::table( 'buses' );
		$t_ps   = Rowad_Database::table( 'parent_students' );
		$t_inv  = Rowad_Database::table( 'student_invoices' );
		$t_pay  = Rowad_Database::table( 'fee_payments' );
		$t_gr   = Rowad_Database::table( 'grades' );
		$t_sub  = Rowad_Database::table( 'subjects' );
		$t_att  = Rowad_Database::table( 'attendance' );
		$t_ex   = Rowad_Database::table( 'exams' );
		$t_ea   = Rowad_Database::table( 'exam_attempts' );
		$t_note = Rowad_Database::table( 'student_notes' );

		$profile = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT sp.*, u.display_name, u.user_email, u.user_login,
				        c.name AS class_name, c.grade_level, c.stage_key, c.academic_year, c.section_gender,
				        b.bus_number, b.route_name
				 FROM {$t_sp} sp
				 INNER JOIN {$wpdb->users} u ON u.ID = sp.user_id
				 LEFT JOIN {$t_cl} c ON c.id = sp.class_id
				 LEFT JOIN {$t_bus} b ON b.id = sp.bus_id
				 WHERE sp.user_id = %d",
				$student_id
			),
			ARRAY_A
		);

		if ( ! $profile ) {
			return new WP_Error( 'not_found', 'ملف الطالب غير موجود.', array( 'status' => 404 ) );
		}

		$parent = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT ps.parent_user_id, ps.relationship, pu.display_name AS parent_name, pu.user_email AS parent_email
				 FROM {$t_ps} ps
				 INNER JOIN {$wpdb->users} pu ON pu.ID = ps.parent_user_id
				 WHERE ps.student_user_id = %d
				 ORDER BY ps.id ASC
				 LIMIT 1",
				$student_id
			),
			ARRAY_A
		);

		$invoices = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$t_inv} WHERE student_user_id = %d ORDER BY id DESC LIMIT 50",
				$student_id
			),
			ARRAY_A
		);

		$payments = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.*, inv.invoice_no, inv.title AS invoice_title
				 FROM {$t_pay} p
				 LEFT JOIN {$t_inv} inv ON inv.id = p.invoice_id
				 WHERE p.student_user_id = %d
				 ORDER BY p.paid_at DESC, p.id DESC
				 LIMIT 50",
				$student_id
			),
			ARRAY_A
		);

		$grades = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT g.*, s.name AS subject_name
				 FROM {$t_gr} g
				 INNER JOIN {$t_sub} s ON s.id = g.subject_id
				 WHERE g.student_user_id = %d
				 ORDER BY g.recorded_at DESC
				 LIMIT 50",
				$student_id
			),
			ARRAY_A
		);

		$sum_score = 0.0;
		$sum_max   = 0.0;
		foreach ( (array) $grades as $g ) {
			$sum_score += (float) $g['score'];
			$sum_max   += (float) $g['max_score'];
		}
		$overall_pct = $sum_max > 0 ? round( ( $sum_score / $sum_max ) * 100, 1 ) : 0.0;

		$attendance = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$t_att} WHERE student_user_id = %d ORDER BY attendance_date DESC LIMIT 50",
				$student_id
			),
			ARRAY_A
		);

		$att_counts = array( 'present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0 );
		foreach ( (array) $attendance as $a ) {
			if ( isset( $att_counts[ $a['status'] ] ) ) {
				$att_counts[ $a['status'] ]++;
			}
		}
		$att_total = array_sum( $att_counts );
		$att_rate  = $att_total > 0 ? round( ( ( $att_counts['present'] + $att_counts['late'] ) / $att_total ) * 100, 1 ) : 100.0;

		$exam_attempts = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ea.id, ea.exam_id, ea.status, ea.total_score, ea.submitted_at,
				        e.title AS exam_title, e.total_marks, e.exam_date, s.name AS subject_name
				 FROM {$t_ea} ea
				 INNER JOIN {$t_ex} e ON e.id = ea.exam_id
				 LEFT JOIN {$t_sub} s ON s.id = e.subject_id
				 WHERE ea.student_user_id = %d
				 ORDER BY ea.id DESC
				 LIMIT 50",
				$student_id
			),
			ARRAY_A
		);

		$notes = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT n.*, u.display_name AS recorded_by_name
				 FROM {$t_note} n
				 LEFT JOIN {$wpdb->users} u ON u.ID = n.recorded_by
				 WHERE n.student_user_id = %d
				 ORDER BY n.created_at DESC, n.id DESC
				 LIMIT 50",
				$student_id
			),
			ARRAY_A
		);

		return rest_ensure_response(
			array(
				'profile'            => $profile,
				'parent'             => $parent ? $parent : null,
				'invoices'           => $invoices ? $invoices : array(),
				'payments'           => $payments ? $payments : array(),
				'grades_summary'     => array( 'overall_percent' => $overall_pct, 'count' => count( (array) $grades ) ),
				'grades'             => $grades ? $grades : array(),
				'attendance_summary' => array_merge( $att_counts, array( 'rate' => $att_rate, 'total' => $att_total ) ),
				'attendance'         => $attendance ? $attendance : array(),
				'exam_attempts'      => $exam_attempts ? $exam_attempts : array(),
				'notes'              => $notes ? $notes : array(),
			)
		);
	}

	/**
	 * Update student personal, medical, academic transfer & parent link details.
	 */
	public static function update_student( WP_REST_Request $req ) {
		global $wpdb;
		$student_id = (int) $req['id'];
		$user       = get_userdata( $student_id );
		if ( ! $user ) {
			return new WP_Error( 'not_found', 'الطالب غير موجود.', array( 'status' => 404 ) );
		}

		$t_sp         = Rowad_Database::table( 'student_profiles' );
		$prev_prof    = $wpdb->get_row(
			$wpdb->prepare( "SELECT class_id, enrollment_status, bus_id, bus_plan FROM {$t_sp} WHERE user_id = %d LIMIT 1", $student_id ),
			ARRAY_A
		);
		$prev_class_id = $prev_prof ? (int) $prev_prof['class_id'] : 0;
		$prev_status   = $prev_prof ? (string) $prev_prof['enrollment_status'] : 'active';
		$student_code  = sanitize_text_field( (string) $req->get_param( 'student_code' ) );
		if ( '' === $student_code ) {
			return new WP_Error( 'invalid_code', 'الرقم الأكاديمي مطلوب.', array( 'status' => 400 ) );
		}
		$dup_code = $wpdb->get_var(
			$wpdb->prepare( "SELECT user_id FROM {$t_sp} WHERE student_code = %s AND user_id <> %d LIMIT 1", $student_code, $student_id )
		);
		if ( $dup_code ) {
			return new WP_Error( 'duplicate_code', 'الرقم الأكاديمي مستخدم لطالب آخر.', array( 'status' => 409 ) );
		}

		$class_id = (int) $req->get_param( 'class_id' );
		if ( $class_id > 0 ) {
			$t_cl = Rowad_Database::table( 'classes' );
			if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_cl} WHERE id = %d", $class_id ) ) ) {
				return new WP_Error( 'invalid_class', 'الفصل الدراسي المحدد غير موجود.', array( 'status' => 400 ) );
			}
		}

		$parent_param = $req->get_param( 'parent_user_id' );
		if ( null !== $parent_param && (int) $parent_param > 0 ) {
			$p_user = get_userdata( (int) $parent_param );
			if ( ! $p_user || Rowad_Roles::ROLE_PARENT !== Rowad_Roles::get_user_primary_role( $p_user ) ) {
				return new WP_Error( 'invalid_parent', 'حساب ولي الأمر المختار غير صالح.', array( 'status' => 400 ) );
			}
		}

		$user_update = array( 'ID' => $student_id );
		if ( null !== $req->get_param( 'display_name' ) ) {
			$user_update['display_name'] = sanitize_text_field( (string) $req->get_param( 'display_name' ) );
		}
		if ( null !== $req->get_param( 'email' ) ) {
			$email = sanitize_email( (string) $req->get_param( 'email' ) );
			if ( $email ) {
				$user_update['user_email'] = $email;
			}
		}
		if ( count( $user_update ) > 1 ) {
			$res = wp_update_user( $user_update );
			if ( is_wp_error( $res ) ) {
				return new WP_Error( 'update_failed', $res->get_error_message(), array( 'status' => 400 ) );
			}
		}

		$dob    = sanitize_text_field( (string) $req->get_param( 'date_of_birth' ) );
		$status = sanitize_key( (string) $req->get_param( 'enrollment_status' ) );
		if ( ! in_array( $status, array( 'active', 'suspended', 'graduated', 'withdrawn', 'transferred' ), true ) ) {
			$status = 'active';
		}

		$bus_id        = $req->get_param( 'bus_id' ) ? (int) $req->get_param( 'bus_id' ) : null;
		$bus_plan      = self::sanitize_bus_plan( (string) $req->get_param( 'bus_plan' ), $bus_id );
		$bus_stop_name = sanitize_text_field( (string) $req->get_param( 'bus_stop_name' ) );
		if ( 'none' === $bus_plan ) {
			$bus_id = null;
		}

		$exited_statuses = array( 'graduated', 'withdrawn', 'transferred' );
		if ( in_array( $status, $exited_statuses, true ) ) {
			$bus_id        = null;
			$bus_plan      = 'none';
			$bus_stop_name = '';
			$class_id      = 0;
		}

		$fields = array(
			'track'             => self::sanitize_track( (string) $req->get_param( 'track' ) ),
			'student_code'      => $student_code,
			'class_id'          => $class_id,
			'bus_id'            => $bus_id,
			'bus_plan'          => $bus_plan,
			'bus_stop_name'     => $bus_stop_name,
			'national_id'       => sanitize_text_field( (string) $req->get_param( 'national_id' ) ),
			'date_of_birth'     => ( $dob && self::is_valid_ymd( $dob ) ) ? $dob : null,
			'gender'            => in_array( $req->get_param( 'gender' ), array( 'male', 'female' ), true ) ? $req->get_param( 'gender' ) : 'male',
			'nationality'       => sanitize_text_field( (string) $req->get_param( 'nationality' ) ),
			'phone'             => sanitize_text_field( (string) $req->get_param( 'phone' ) ),
			'emergency_phone'   => sanitize_text_field( (string) $req->get_param( 'emergency_phone' ) ),
			'address'           => sanitize_text_field( (string) $req->get_param( 'address' ) ),
			'blood_type'        => sanitize_text_field( (string) $req->get_param( 'blood_type' ) ),
			'medical_notes'     => sanitize_text_field( (string) $req->get_param( 'medical_notes' ) ),
			'enrollment_status' => $status,
		);

		$updated_prof = $wpdb->update(
			$t_sp,
			$fields,
			array( 'user_id' => $student_id )
		);
		if ( false === $updated_prof ) {
			return new WP_Error( 'db_error', 'تعذر تحديث بيانات الطالب.', array( 'status' => 500 ) );
		}

		$t_ps = Rowad_Database::table( 'parent_students' );
		if ( filter_var( $req->get_param( 'unlink_parent' ), FILTER_VALIDATE_BOOLEAN ) ) {
			$wpdb->delete( $t_ps, array( 'student_user_id' => $student_id ) );
		} elseif ( null !== $parent_param ) {
			$parent_id = (int) $parent_param;
			if ( $parent_id > 0 ) {
				$wpdb->delete( $t_ps, array( 'student_user_id' => $student_id ) );
				$wpdb->insert(
					$t_ps,
					array(
						'parent_user_id'  => $parent_id,
						'student_user_id' => $student_id,
						'relationship'    => sanitize_key( (string) ( $req->get_param( 'relationship' ) ?: 'father' ) ),
					)
				);
			}
		}

		$auto_billing = null;
		if ( filter_var( $req->get_param( 'sync_auto_fees' ), FILTER_VALIDATE_BOOLEAN ) ) {
			$auto_billing = self::sync_student_auto_fees(
				$student_id,
				array(
					'update_unpaid'   => true,
					'include_books'   => filter_var( $req->get_param( 'include_books' ), FILTER_VALIDATE_BOOLEAN ),
					'include_uniform' => filter_var( $req->get_param( 'include_uniform' ), FILTER_VALIDATE_BOOLEAN ),
				)
			);
		}

		if ( $prev_status !== $status || $prev_class_id !== $class_id ) {
			$t_cl            = Rowad_Database::table( 'classes' );
			$prev_class_name = $prev_class_id > 0 ? (string) $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$t_cl} WHERE id = %d", $prev_class_id ) ) : '';
			$new_class_name  = $class_id > 0 ? (string) $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$t_cl} WHERE id = %d", $class_id ) ) : '';
			self::log_audit(
				'student_lifecycle_change',
				'student_profile',
				$student_id,
				$student_id,
				array(
					'prev_status'     => $prev_status,
					'new_status'      => $status,
					'prev_class_id'   => $prev_class_id,
					'new_class_id'    => $class_id,
					'prev_class_name' => $prev_class_name,
					'new_class_name'  => $new_class_name,
				)
			);
			$note_text = sprintf(
				'تحديث حركة القيد (%s): الحالة [%s ← %s] | الفصل [%s ← %s]',
				current_time( 'Y-m-d' ),
				$prev_status,
				$status,
				$prev_class_name ? $prev_class_name : 'بدون فصل',
				$new_class_name ? $new_class_name : 'بدون فصل'
			);
			$wpdb->insert(
				Rowad_Database::table( 'student_notes' ),
				array(
					'student_user_id' => $student_id,
					'note_type'       => 'administrative',
					'title'           => 'تحديث حركة القيد',
					'body'            => $note_text,
					'recorded_by'     => (int) get_current_user_id(),
					'created_at'      => current_time( 'mysql' ),
				)
			);
		}

		self::invalidate_overview_cache();
		delete_transient( Rowad_REST_Admin::ADMIN_OVERVIEW_TRANSIENT );
		return rest_ensure_response( array( 'updated' => true, 'auto_billing' => $auto_billing ) );
	}

	/**
	 * Paginated school-wide invoices list.
	 */
	public static function list_invoices( WP_REST_Request $req ) {
		global $wpdb;
		$t_inv = Rowad_Database::table( 'student_invoices' );
		$t_sp  = Rowad_Database::table( 'student_profiles' );
		$t_cl  = Rowad_Database::table( 'classes' );

		$page     = max( 1, (int) $req->get_param( 'page' ) );
		$per_page = (int) $req->get_param( 'per_page' );
		if ( $per_page <= 0 ) {
			$per_page = 20;
		}
		$per_page = max( 1, min( 50, $per_page ) );
		$offset   = ( $page - 1 ) * $per_page;

		$status   = sanitize_key( (string) $req->get_param( 'status' ) );
		$category = sanitize_key( (string) $req->get_param( 'category' ) );
		$class_id = (int) $req->get_param( 'class_id' );
		$q        = trim( sanitize_text_field( (string) $req->get_param( 'q' ) ) );

		$where  = array( '1=1' );
		$params = array();

		if ( in_array( $status, array( 'unpaid', 'partial', 'paid', 'overdue', 'void' ), true ) ) {
			$where[]  = 'inv.status = %s';
			$params[] = $status;
		}
		if ( in_array( $category, array( 'tuition', 'bus', 'books', 'uniform', 'activity', 'other' ), true ) ) {
			$where[]  = 'inv.category = %s';
			$params[] = $category;
		}
		if ( $class_id > 0 ) {
			$where[]  = 'sp.class_id = %d';
			$params[] = $class_id;
		}
		if ( '' !== $q ) {
			$like     = '%' . $wpdb->esc_like( $q ) . '%';
			$where[]  = '(inv.invoice_no LIKE %s OR inv.title LIKE %s OR u.display_name LIKE %s OR sp.student_code LIKE %s)';
			array_push( $params, $like, $like, $like, $like );
		}

		$where_sql = implode( ' AND ', $where );
		$count_sql = "SELECT COUNT(*)
			FROM {$t_inv} inv
			INNER JOIN {$wpdb->users} u ON u.ID = inv.student_user_id
			LEFT JOIN {$t_sp} sp ON sp.user_id = inv.student_user_id
			WHERE {$where_sql}";
		$total = $params
			? (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) )
			: (int) $wpdb->get_var( $count_sql );

		$list_params   = $params;
		$list_params[] = $per_page;
		$list_params[] = $offset;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT inv.*, u.display_name AS student_name, sp.student_code, c.name AS class_name
				 FROM {$t_inv} inv
				 INNER JOIN {$wpdb->users} u ON u.ID = inv.student_user_id
				 LEFT JOIN {$t_sp} sp ON sp.user_id = inv.student_user_id
				 LEFT JOIN {$t_cl} c ON c.id = sp.class_id
				 WHERE {$where_sql}
				 ORDER BY inv.id DESC
				 LIMIT %d OFFSET %d",
				$list_params
			),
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

	/**
	 * Issue a fee invoice to a single student or batch-bill an entire class.
	 */
	public static function create_invoice( WP_REST_Request $req ) {
		global $wpdb;
		$scope      = sanitize_key( (string) ( $req->get_param( 'scope' ) ?: 'student' ) );
		$student_id = (int) $req->get_param( 'student_user_id' );
		$class_id   = (int) $req->get_param( 'class_id' );
		$title      = sanitize_text_field( (string) $req->get_param( 'title' ) );
		$category   = sanitize_key( (string) ( $req->get_param( 'category' ) ?: 'tuition' ) );
		$term_name  = sanitize_text_field( (string) ( $req->get_param( 'term_name' ) ?: 'الفصل الدراسي الأول' ) );
		$acad_year  = sanitize_text_field( (string) ( $req->get_param( 'academic_year' ) ?: '1447-1448' ) );
		$gross      = round( (float) $req->get_param( 'gross_amount' ), 2 );
		$discount   = round( max( 0.0, (float) $req->get_param( 'discount_amount' ) ), 2 );
		$due_date   = sanitize_text_field( (string) $req->get_param( 'due_date' ) ) ?: current_time( 'Y-m-d' );
		$notes      = sanitize_text_field( (string) $req->get_param( 'notes' ) );

		if ( '' === $title || $gross <= 0 ) {
			return new WP_Error( 'invalid_invoice', 'عنوان الفاتورة والمبلغ الأساسي أكبر من صفر مطلوبان.', array( 'status' => 400 ) );
		}
		if ( $discount > $gross ) {
			return new WP_Error( 'invalid_discount', 'قيمة الخصم لا يمكن أن تتجاوز المبلغ الأساسي للفاتورة.', array( 'status' => 400 ) );
		}
		if ( ! self::is_valid_ymd( $due_date ) ) {
			return new WP_Error( 'invalid_date', 'صيغة تاريخ الاستحقاق غير صالحة (YYYY-MM-DD).', array( 'status' => 400 ) );
		}
		$net = round( $gross - $discount, 2 );
		if ( ! in_array( $category, array( 'tuition', 'bus', 'books', 'uniform', 'activity', 'other' ), true ) ) {
			$category = 'tuition';
		}

		$target_students = array();
		$t_sp            = Rowad_Database::table( 'student_profiles' );
		if ( 'class' === $scope ) {
			if ( $class_id <= 0 ) {
				return new WP_Error( 'missing_class', 'يرجى اختيار الفصل للفوترة الجماعية.', array( 'status' => 400 ) );
			}
			$target_students = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT user_id FROM {$t_sp} WHERE class_id = %d AND enrollment_status = 'active'",
					$class_id
				)
			);
		} else {
			if ( $student_id <= 0 ) {
				return new WP_Error( 'missing_student', 'يرجى تحديد الطالب.', array( 'status' => 400 ) );
			}
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT user_id FROM {$t_sp} WHERE user_id = %d LIMIT 1", $student_id ) );
			if ( ! $exists ) {
				return new WP_Error( 'student_not_found', 'ملف الطالب غير موجود.', array( 'status' => 404 ) );
			}
			$target_students = array( $student_id );
		}

		if ( empty( $target_students ) ) {
			return new WP_Error( 'no_students', 'لا يوجد طلاب نشطون في النطاق المحدد.', array( 'status' => 400 ) );
		}

		$t_inv      = Rowad_Database::table( 'student_invoices' );
		$today      = current_time( 'Y-m-d' );
		$init_state = ( $net <= 0 ) ? 'paid' : ( ( $due_date < $today ) ? 'overdue' : 'unpaid' );
		$created    = array();

		foreach ( $target_students as $sid ) {
			$sid        = (int) $sid;
			$invoice_no = self::generate_unique_code( $t_inv, 'invoice_no', 'INV-' . gmdate( 'Y' ) . '-' );
			$ok         = $wpdb->insert(
				$t_inv,
				array(
					'invoice_no'      => $invoice_no,
					'student_user_id' => $sid,
					'academic_year'   => $acad_year,
					'term_name'       => $term_name,
					'category'        => $category,
					'title'           => $title,
					'gross_amount'    => $gross,
					'discount_amount' => $discount,
					'net_amount'      => $net,
					'paid_amount'     => 0.00,
					'due_date'        => $due_date,
					'status'          => $init_state,
					'notes'           => $notes,
					'created_by'      => get_current_user_id(),
				)
			);
			if ( false === $ok || ! $wpdb->insert_id ) {
				return new WP_Error( 'db_error', 'تعذر حفظ الفاتورة في قاعدة البيانات.', array( 'status' => 500 ) );
			}
			$inv_id    = (int) $wpdb->insert_id;
			$created[] = $inv_id;
			self::recompute_student_financials( $sid );
			self::log_audit( 'invoice_created', 'invoice', $inv_id, $sid, array( 'invoice_no' => $invoice_no, 'net_amount' => $net, 'category' => $category ) );
		}

		return rest_ensure_response( array( 'created_count' => count( $created ), 'invoice_ids' => $created ) );
	}

	/**
	 * Audit-safe invoice voiding with row-level lock (never hard-deletes ledger records).
	 */
	public static function void_invoice( WP_REST_Request $req ) {
		global $wpdb;
		$inv_id = (int) $req['id'];
		$t_inv  = Rowad_Database::table( 'student_invoices' );
		$t_pay  = Rowad_Database::table( 'fee_payments' );

		$wpdb->query( 'START TRANSACTION' );
		$inv = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_inv} WHERE id = %d FOR UPDATE", $inv_id ), ARRAY_A );
		if ( ! $inv ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'not_found', 'الفاتورة غير موجودة.', array( 'status' => 404 ) );
		}
		if ( 'void' === $inv['status'] ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'already_void', 'الفاتورة ملغاة مسبقاً.', array( 'status' => 409 ) );
		}

		$pay_cnt = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_pay} WHERE invoice_id = %d", $inv_id ) );
		if ( $pay_cnt > 0 || (float) $inv['paid_amount'] > 0 ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'has_payments', 'لا يمكن إلغاء فاتورة تم سداد جزء منها؛ استخدم تسوية مالية بدلاً من ذلك.', array( 'status' => 400 ) );
		}

		$upd = $wpdb->update( $t_inv, array( 'status' => 'void' ), array( 'id' => $inv_id ) );
		if ( false === $upd ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'db_error', 'تعذر إلغاء الفاتورة في قاعدة البيانات.', array( 'status' => 500 ) );
		}

		self::recompute_student_financials( (int) $inv['student_user_id'] );
		$wpdb->query( 'COMMIT' );

		self::log_audit(
			'invoice_voided',
			'invoice',
			$inv_id,
			(int) $inv['student_user_id'],
			array(
				'invoice_no' => $inv['invoice_no'],
				'net_amount' => $inv['net_amount'],
			)
		);

		return rest_ensure_response( array( 'voided' => true ) );
	}

	/**
	 * Append-only transactional payment / adjustment receipt recording with row-level lock.
	 */
	public static function record_payment( WP_REST_Request $req ) {
		global $wpdb;
		$inv_id = (int) $req->get_param( 'invoice_id' );
		$amount = round( (float) $req->get_param( 'amount' ), 2 );
		$method = sanitize_key( (string) ( $req->get_param( 'payment_method' ) ?: 'mada' ) );
		$ref_no = sanitize_text_field( (string) $req->get_param( 'reference_no' ) );
		$notes  = sanitize_text_field( (string) $req->get_param( 'notes' ) );

		if ( ! in_array( $method, array( 'cash', 'mada', 'bank_transfer', 'sadad', 'cheque', 'adjustment' ), true ) ) {
			$method = 'mada';
		}

		if ( 'adjustment' === $method ) {
			if ( 0.0 === $amount ) {
				return new WP_Error( 'invalid_amount', 'قيمة التسوية لا يمكن أن تكون صفراً.', array( 'status' => 400 ) );
			}
			if ( '' === trim( $notes ) ) {
				return new WP_Error( 'missing_notes', 'يرجى ذكر سبب التسوية المالية في حقل الملاحظات.', array( 'status' => 400 ) );
			}
			if ( $amount < 0 && Rowad_Roles::ROLE_ADMIN !== Rowad_Roles::get_user_primary_role() ) {
				return new WP_Error( 'forbidden', 'التسويات المالية السالبة تتطلب صلاحية مدير المدرسة فقط.', array( 'status' => 403 ) );
			}
		} elseif ( $amount <= 0 ) {
			return new WP_Error( 'invalid_amount', 'مبلغ الدفعة يجب أن يكون أكبر من صفر.', array( 'status' => 400 ) );
		}

		$t_inv = Rowad_Database::table( 'student_invoices' );
		$t_pay = Rowad_Database::table( 'fee_payments' );

		$wpdb->query( 'START TRANSACTION' );
		$inv = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_inv} WHERE id = %d FOR UPDATE", $inv_id ), ARRAY_A );
		if ( ! $inv || 'void' === $inv['status'] ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'invalid_invoice', 'الفاتورة غير صالحة أو ملغاة.', array( 'status' => 404 ) );
		}

		$actual_paid = round(
			max(
				0.0,
				(float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount), 0) FROM {$t_pay} WHERE invoice_id = %d", $inv_id ) )
			),
			2
		);
		$net       = round( (float) $inv['net_amount'], 2 );
		$remaining = round( max( 0.0, $net - $actual_paid ), 2 );

		if ( 'adjustment' === $method ) {
			$projected = round( $actual_paid + $amount, 2 );
			if ( $projected < -0.001 || $projected > ( $net + 0.01 ) ) {
				$wpdb->query( 'ROLLBACK' );
				return new WP_Error( 'invalid_adjustment', 'قيمة التسوية تتجاوز حدود الفاتورة (يجب أن يبقى المدفوع بين 0 وصافي الفاتورة).', array( 'status' => 400 ) );
			}
		} elseif ( $amount > ( $remaining + 0.01 ) ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'overpayment', sprintf( 'المبلغ المدخل يتجاوز المتبقي على الفاتورة (%s ر.س).', $remaining ), array( 'status' => 400 ) );
		}

		$receipt_no = self::generate_unique_code( $t_pay, 'receipt_no', 'RCP-' . gmdate( 'Y' ) . '-' );
		$paid_at    = current_time( 'mysql' );

		$inserted = $wpdb->insert(
			$t_pay,
			array(
				'receipt_no'      => $receipt_no,
				'invoice_id'      => $inv_id,
				'student_user_id' => (int) $inv['student_user_id'],
				'amount'          => $amount,
				'payment_method'  => $method,
				'reference_no'    => $ref_no,
				'paid_at'         => $paid_at,
				'notes'           => $notes,
				'recorded_by'     => get_current_user_id(),
			)
		);
		if ( false === $inserted || ! $wpdb->insert_id ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'db_error', 'تعذر حفظ سند القبض في قاعدة البيانات.', array( 'status' => 500 ) );
		}

		$payment_id = (int) $wpdb->insert_id;
		self::recompute_student_financials( (int) $inv['student_user_id'] );
		$wpdb->query( 'COMMIT' );

		self::log_audit(
			'payment_recorded',
			'payment',
			$payment_id,
			(int) $inv['student_user_id'],
			array(
				'invoice_id' => $inv_id,
				'receipt_no' => $receipt_no,
				'amount'     => $amount,
				'method'     => $method,
			)
		);

		return rest_ensure_response(
			array(
				'payment_id' => $payment_id,
				'receipt_no' => $receipt_no,
				'paid_at'    => $paid_at,
				'amount'     => $amount,
			)
		);
	}

	public static function add_note( WP_REST_Request $req ) {
		global $wpdb;
		$student_id = (int) $req['id'];
		$type       = sanitize_key( (string) ( $req->get_param( 'note_type' ) ?: 'administrative' ) );
		$title      = sanitize_text_field( (string) $req->get_param( 'title' ) );
		$body       = sanitize_textarea_field( (string) $req->get_param( 'body' ) );

		if ( ! in_array( $type, array( 'commendation', 'behavior', 'medical', 'warning', 'administrative' ), true ) ) {
			$type = 'administrative';
		}
		if ( '' === $title || '' === $body ) {
			return new WP_Error( 'invalid_note', 'عنوان الملاحظة ونصها مطلوبان.', array( 'status' => 400 ) );
		}

		$wpdb->insert(
			Rowad_Database::table( 'student_notes' ),
			array(
				'student_user_id' => $student_id,
				'note_type'       => $type,
				'title'           => $title,
				'body'            => $body,
				'recorded_by'     => get_current_user_id(),
			)
		);

		return rest_ensure_response( array( 'id' => (int) $wpdb->insert_id ) );
	}

	public static function delete_note( WP_REST_Request $req ) {
		global $wpdb;
		$id    = (int) $req['id'];
		$t_nt  = Rowad_Database::table( 'student_notes' );
		$found = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_nt} WHERE id = %d", $id ) );
		if ( ! $found ) {
			return new WP_Error( 'not_found', 'الملاحظة غير موجودة.', array( 'status' => 404 ) );
		}
		$wpdb->delete( $t_nt, array( 'id' => $id ) );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	public static function list_admissions( WP_REST_Request $req ) {
		global $wpdb;
		$t_sub    = Rowad_Database::table( 'submissions' );
		$page     = max( 1, (int) $req->get_param( 'page' ) );
		$per_page = (int) $req->get_param( 'per_page' );
		if ( $per_page <= 0 ) {
			$per_page = 20;
		}
		$per_page = max( 1, min( 50, $per_page ) );
		$offset   = ( $page - 1 ) * $per_page;

		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_sub} WHERE form_type = %s", 'admission' ) );
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$t_sub} WHERE form_type = %s ORDER BY id DESC LIMIT %d OFFSET %d",
				'admission',
				$per_page,
				$offset
			),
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

	public static function update_admission_status( WP_REST_Request $req ) {
		global $wpdb;
		$id     = (int) $req['id'];
		$status = sanitize_key( (string) $req->get_param( 'status' ) );
		if ( ! in_array( $status, array( 'new', 'reviewed', 'accepted', 'rejected' ), true ) ) {
			return new WP_Error( 'invalid_status', 'حالة طلب غير صالحة.', array( 'status' => 400 ) );
		}
		$wpdb->update(
			Rowad_Database::table( 'submissions' ),
			array( 'status' => $status ),
			array( 'id' => $id )
		);
		self::invalidate_overview_cache();
		return rest_ensure_response( array( 'updated' => true, 'status' => $status ) );
	}

	/**
	 * Parent/Student-facing endpoint returning fee summary, invoices & receipts.
	 */
	public static function get_student_fees( WP_REST_Request $req ) {
		global $wpdb;
		$student_id = (int) $req['id'];
		$uid        = get_current_user_id();
		$role       = Rowad_Roles::get_user_primary_role();

		$allowed = in_array( $role, array( Rowad_Roles::ROLE_ADMIN, Rowad_Roles::ROLE_STUDENT_AFFAIRS ), true )
			|| ( Rowad_Roles::ROLE_STUDENT === $role && $uid === $student_id )
			|| ( Rowad_Roles::ROLE_PARENT === $role && self::is_parent_of( $uid, $student_id ) );

		if ( ! $allowed ) {
			return new WP_Error( 'forbidden', 'غير مصرح لك باستعراض الرسوم المالية لهذا الطالب.', array( 'status' => 403 ) );
		}

		$t_sp  = Rowad_Database::table( 'student_profiles' );
		$t_inv = Rowad_Database::table( 'student_invoices' );
		$t_pay = Rowad_Database::table( 'fee_payments' );

		$summary = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT total_billed, total_paid, balance_due, fee_status FROM {$t_sp} WHERE user_id = %d",
				$student_id
			),
			ARRAY_A
		);

		$invoices = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$t_inv} WHERE student_user_id = %d AND status <> 'void' ORDER BY due_date DESC, id DESC LIMIT 50",
				$student_id
			),
			ARRAY_A
		);

		$payments = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.*, inv.invoice_no, inv.title AS invoice_title
				 FROM {$t_pay} p
				 LEFT JOIN {$t_inv} inv ON inv.id = p.invoice_id
				 WHERE p.student_user_id = %d
				 ORDER BY p.paid_at DESC, p.id DESC
				 LIMIT 50",
				$student_id
			),
			ARRAY_A
		);

		return rest_ensure_response(
			array(
				'summary'  => $summary ? $summary : array( 'total_billed' => 0, 'total_paid' => 0, 'balance_due' => 0, 'fee_status' => 'unbilled' ),
				'invoices' => $invoices ? $invoices : array(),
				'payments' => $payments ? $payments : array(),
			)
		);
	}

	/**
	 * Normalize stage key or infer from grade_level / class name.
	 */
	public static function sanitize_stage_key( $stage_key, $fallback_text = '' ) {
		$key = sanitize_key( (string) $stage_key );
		if ( in_array( $key, array( 'kg', 'primary', 'intermediate', 'secondary' ), true ) ) {
			return $key;
		}
		$text = strtolower( (string) $fallback_text );
		if ( preg_match( '/روضة|تمهيدي|kg|kinder/u', $text ) ) {
			return 'kg';
		}
		if ( preg_match( '/متوسط|intermediate|middle|grade\s*[789]/u', $text ) ) {
			return 'intermediate';
		}
		if ( preg_match( '/ثانوي|secondary|high|grade\s*1[012]/u', $text ) ) {
			return 'secondary';
		}
		return 'primary';
	}

	/**
	 * Normalize bus subscription plan (`none`, `one_way_morning`, `one_way_afternoon`, `round_trip`).
	 */
	public static function sanitize_bus_plan( $plan, $bus_id = null ) {
		$p = sanitize_key( (string) $plan );
		if ( in_array( $p, array( 'none', 'one_way_morning', 'one_way_afternoon', 'round_trip' ), true ) ) {
			return $p;
		}
		if ( '' === $p && (int) $bus_id > 0 ) {
			return 'round_trip';
		}
		return 'none';
	}

	/**
	 * Ensure default automatic fee tariff schedule exists for all 4 stages across both tracks.
	 */
	public static function ensure_default_tariffs() {
		global $wpdb;
		$t_ft = Rowad_Database::table( 'fee_tariffs' );
		$cnt  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t_ft}" );
		if ( $cnt > 0 ) {
			return;
		}

		$defaults = array(
			array( 'national', 'kg', 'رياض الأطفال', 'Kindergarten', '1447-1448', 9000.00, 1500.00, 2500.00, 400.00, 350.00, 5.00 ),
			array( 'national', 'primary', 'المرحلة الابتدائية', 'Primary Stage', '1447-1448', 12000.00, 1500.00, 2500.00, 500.00, 400.00, 5.00 ),
			array( 'national', 'intermediate', 'المرحلة المتوسطة', 'Intermediate Stage', '1447-1448', 14000.00, 1600.00, 2700.00, 600.00, 450.00, 5.00 ),
			array( 'national', 'secondary', 'المرحلة الثانوية', 'Secondary Stage', '1447-1448', 16500.00, 1600.00, 2700.00, 700.00, 450.00, 5.00 ),
			array( 'international', 'kg', 'رياض الأطفال (دولي)', 'International KG (KG1–KG3)', '2026-2027', 18000.00, 1800.00, 3000.00, 1200.00, 450.00, 5.00 ),
			array( 'international', 'primary', 'الابتدائية (دولي)', 'International Primary (G1–G6)', '2026-2027', 22000.00, 1800.00, 3000.00, 1500.00, 500.00, 5.00 ),
			array( 'international', 'intermediate', 'المتوسطة (دولي)', 'International Intermediate (G7–G9)', '2026-2027', 25000.00, 1900.00, 3200.00, 1800.00, 550.00, 5.00 ),
			array( 'international', 'secondary', 'الثانوية (دولي)', 'International Secondary (G10–G12)', '2026-2027', 29000.00, 1900.00, 3200.00, 2000.00, 550.00, 5.00 ),
		);

		foreach ( $defaults as $d ) {
			$wpdb->insert(
				$t_ft,
				array(
					'track'                => $d[0],
					'stage_key'            => $d[1],
					'stage_label_ar'       => $d[2],
					'stage_label_en'       => $d[3],
					'academic_year'        => $d[4],
					'tuition_fee'          => $d[5],
					'bus_one_way_fee'      => $d[6],
					'bus_round_trip_fee'   => $d[7],
					'books_fee'            => $d[8],
					'uniform_fee'          => $d[9],
					'sibling_discount_pct' => $d[10],
					'is_active'            => 1,
				)
			);
		}
		delete_transient( self::TARIFFS_TRANSIENT );
	}

	/**
	 * Internal cached list of active fee tariffs.
	 */
	public static function get_tariffs_list() {
		$cached = get_transient( self::TARIFFS_TRANSIENT );
		if ( false !== $cached && is_array( $cached ) ) {
			return $cached;
		}
		self::ensure_default_tariffs();
		global $wpdb;
		$t_ft = Rowad_Database::table( 'fee_tariffs' );
		$rows = $wpdb->get_results(
			"SELECT * FROM {$t_ft} ORDER BY track ASC, FIELD(stage_key, 'kg', 'primary', 'intermediate', 'secondary')",
			ARRAY_A
		);
		$rows = $rows ? $rows : array();
		set_transient( self::TARIFFS_TRANSIENT, $rows, 120 );
		return $rows;
	}

	public static function get_tariffs() {
		return rest_ensure_response( self::get_tariffs_list() );
	}

	public static function update_tariff( WP_REST_Request $req ) {
		global $wpdb;
		$id   = (int) $req['id'];
		$t_ft = Rowad_Database::table( 'fee_tariffs' );
		$row  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_ft} WHERE id = %d", $id ), ARRAY_A );
		if ( ! $row ) {
			return new WP_Error( 'not_found', 'بند الرسوم غير موجود.', array( 'status' => 404 ) );
		}

		$disc_pct = round( max( 0.0, min( 100.0, (float) $req->get_param( 'sibling_discount_pct' ) ) ), 2 );
		$acad_yr  = sanitize_text_field( (string) $req->get_param( 'academic_year' ) );

		$wpdb->update(
			$t_ft,
			array(
				'tuition_fee'          => round( max( 0.0, (float) $req->get_param( 'tuition_fee' ) ), 2 ),
				'bus_one_way_fee'      => round( max( 0.0, (float) $req->get_param( 'bus_one_way_fee' ) ), 2 ),
				'bus_round_trip_fee'   => round( max( 0.0, (float) $req->get_param( 'bus_round_trip_fee' ) ), 2 ),
				'books_fee'            => round( max( 0.0, (float) $req->get_param( 'books_fee' ) ), 2 ),
				'uniform_fee'          => round( max( 0.0, (float) $req->get_param( 'uniform_fee' ) ), 2 ),
				'sibling_discount_pct' => $disc_pct,
				'academic_year'        => $acad_yr ? $acad_yr : $row['academic_year'],
				'updated_at'           => current_time( 'mysql' ),
			),
			array( 'id' => $id )
		);

		delete_transient( self::TARIFFS_TRANSIENT );
		$updated = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_ft} WHERE id = %d", $id ), ARRAY_A );
		self::log_audit(
			'tariff_updated',
			'tariff',
			$id,
			null,
			array(
				'before' => $row,
				'after'  => $updated,
			)
		);
		return rest_ensure_response( $updated );
	}

	/**
	 * Check whether the student shares a parent with at least one other active student.
	 */
	public static function has_enrolled_sibling( $student_id, $parent_id = 0 ) {
		global $wpdb;
		$t_ps = Rowad_Database::table( 'parent_students' );
		$t_sp = Rowad_Database::table( 'student_profiles' );

		if ( $parent_id <= 0 ) {
			$parent_id = (int) $wpdb->get_var(
				$wpdb->prepare( "SELECT parent_user_id FROM {$t_ps} WHERE student_user_id = %d LIMIT 1", $student_id )
			);
		}
		if ( $parent_id <= 0 ) {
			return false;
		}

		$siblings = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*)
				 FROM {$t_ps} ps
				 INNER JOIN {$t_sp} sp ON sp.user_id = ps.student_user_id AND sp.enrollment_status = 'active'
				 WHERE ps.parent_user_id = %d AND ps.student_user_id <> %d",
				$parent_id,
				$student_id
			)
		);
		return $siblings > 0;
	}

	/**
	 * Automatically calculate and issue/sync stage tuition, bus plan, optional fees, and sibling discount.
	 * Never mutates or voids invoices that already have recorded payments (`paid_amount > 0`).
	 */
	public static function sync_student_auto_fees( $student_id, $opts = array() ) {
		global $wpdb;
		$student_id = (int) $student_id;
		$t_sp       = Rowad_Database::table( 'student_profiles' );
		$t_cl       = Rowad_Database::table( 'classes' );
		$t_ft       = Rowad_Database::table( 'fee_tariffs' );
		$t_inv      = Rowad_Database::table( 'student_invoices' );

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT sp.user_id, sp.track, sp.class_id, sp.bus_id, sp.bus_plan,
				        c.track AS class_track, c.name AS class_name, c.grade_level, c.stage_key, c.academic_year
				 FROM {$t_sp} sp
				 LEFT JOIN {$t_cl} c ON c.id = sp.class_id
				 WHERE sp.user_id = %d",
				$student_id
			),
			ARRAY_A
		);

		$notices = array();
		if ( ! $row ) {
			return array( 'created_count' => 0, 'updated_count' => 0, 'voided_count' => 0, 'notices' => array( 'ملف الطالب غير موجود.' ) );
		}

		self::ensure_default_tariffs();
		$track     = ! empty( $row['class_track'] ) ? self::sanitize_track( $row['class_track'] ) : self::sanitize_track( $row['track'] );
		$stage_key = self::sanitize_stage_key( $row['stage_key'] ?? '', ( $row['grade_level'] ?? '' ) . ' ' . ( $row['class_name'] ?? '' ) );

		$tariff = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$t_ft} WHERE track = %s AND stage_key = %s AND is_active = 1 ORDER BY id DESC LIMIT 1",
				$track,
				$stage_key
			),
			ARRAY_A
		);
		if ( ! $tariff ) {
			return array( 'created_count' => 0, 'updated_count' => 0, 'voided_count' => 0, 'notices' => array( 'لم يتم العثور على لائحة رسوم مفعلة لهذه المرحلة.' ) );
		}

		$acad_year  = ! empty( $row['academic_year'] ) ? $row['academic_year'] : $tariff['academic_year'];
		$is_intl    = ( 'international' === $track );
		$stage_lbl  = $is_intl ? $tariff['stage_label_en'] : $tariff['stage_label_ar'];
		$bus_plan   = self::sanitize_bus_plan( $row['bus_plan'] ?? '', $row['bus_id'] ?? null );
		$today      = current_time( 'Y-m-d' );
		$uid_author = get_current_user_id() ?: 1;

		$expected = array();

		$tuition_gross = round( (float) $tariff['tuition_fee'], 2 );
		if ( $tuition_gross > 0 ) {
			$disc_pct = ( self::has_enrolled_sibling( $student_id ) ? (float) $tariff['sibling_discount_pct'] : 0.0 );
			$disc_amt = round( $tuition_gross * ( $disc_pct / 100.0 ), 2 );
			$expected['tuition'] = array(
				'title'           => $is_intl ? "Annual Tuition — {$stage_lbl}" : "الرسوم الدراسية — {$stage_lbl}",
				'gross_amount'    => $tuition_gross,
				'discount_amount' => $disc_amt,
				'net_amount'      => round( max( 0.0, $tuition_gross - $disc_amt ), 2 ),
				'due_date'        => gmdate( 'Y-m-d', strtotime( '+30 days' ) ),
				'notes'           => $disc_amt > 0 ? sprintf( 'خصم أخوة تلقائي (%s%%)', $disc_pct ) : '',
			);
		}

		if ( 'one_way_morning' === $bus_plan || 'one_way_afternoon' === $bus_plan ) {
			$bus_fee = round( (float) $tariff['bus_one_way_fee'], 2 );
			if ( $bus_fee > 0 ) {
				$title = ( 'one_way_morning' === $bus_plan )
					? ( $is_intl ? 'School Bus Subscription (One-Way Morning)' : 'اشتراك الحافلة المدرسية (ذهاب فقط)' )
					: ( $is_intl ? 'School Bus Subscription (One-Way Afternoon)' : 'اشتراك الحافلة المدرسية (عودة فقط)' );
				$expected['bus'] = array(
					'title'           => $title,
					'gross_amount'    => $bus_fee,
					'discount_amount' => 0.00,
					'net_amount'      => $bus_fee,
					'due_date'        => gmdate( 'Y-m-d', strtotime( '+15 days' ) ),
					'notes'           => '',
				);
			}
		} elseif ( 'round_trip' === $bus_plan ) {
			$bus_fee = round( (float) $tariff['bus_round_trip_fee'], 2 );
			if ( $bus_fee > 0 ) {
				$expected['bus'] = array(
					'title'           => $is_intl ? 'School Bus Subscription (Round-Trip)' : 'اشتراك الحافلة المدرسية (ذهاب وعودة)',
					'gross_amount'    => $bus_fee,
					'discount_amount' => 0.00,
					'net_amount'      => $bus_fee,
					'due_date'        => gmdate( 'Y-m-d', strtotime( '+15 days' ) ),
					'notes'           => '',
				);
			}
		}

		if ( ! empty( $opts['include_books'] ) && (float) $tariff['books_fee'] > 0 ) {
			$books_fee = round( (float) $tariff['books_fee'], 2 );
			$expected['books'] = array(
				'title'           => $is_intl ? "Books & Curricula — {$stage_lbl}" : "الكتب الدراسية — {$stage_lbl}",
				'gross_amount'    => $books_fee,
				'discount_amount' => 0.00,
				'net_amount'      => $books_fee,
				'due_date'        => gmdate( 'Y-m-d', strtotime( '+15 days' ) ),
				'notes'           => '',
			);
		}

		if ( ! empty( $opts['include_uniform'] ) && (float) $tariff['uniform_fee'] > 0 ) {
			$uni_fee = round( (float) $tariff['uniform_fee'], 2 );
			$expected['uniform'] = array(
				'title'           => $is_intl ? "School Uniform — {$stage_lbl}" : "الزي المدرسي — {$stage_lbl}",
				'gross_amount'    => $uni_fee,
				'discount_amount' => 0.00,
				'net_amount'      => $uni_fee,
				'due_date'        => gmdate( 'Y-m-d', strtotime( '+15 days' ) ),
				'notes'           => '',
			);
		}

		$existing_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$t_inv} WHERE student_user_id = %d AND academic_year = %s AND status <> 'void' ORDER BY id ASC",
				$student_id,
				$acad_year
			),
			ARRAY_A
		);
		$existing_by_cat = array();
		foreach ( (array) $existing_rows as $er ) {
			if ( ! isset( $existing_by_cat[ $er['category'] ] ) ) {
				$existing_by_cat[ $er['category'] ] = $er;
			}
		}

		$t_pay         = Rowad_Database::table( 'fee_payments' );
		$created_count = 0;
		$updated_count = 0;
		$voided_count  = 0;
		$term_label    = $is_intl ? 'Academic Year' : 'العام الدراسي';

		foreach ( $expected as $cat => $item ) {
			if ( ! isset( $existing_by_cat[ $cat ] ) ) {
				$invoice_no = self::generate_unique_code( $t_inv, 'invoice_no', 'INV-' . gmdate( 'Y' ) . '-' );
				$init_state = ( $item['net_amount'] <= 0 ) ? 'paid' : ( ( $item['due_date'] < $today ) ? 'overdue' : 'unpaid' );
				$ok         = $wpdb->insert(
					$t_inv,
					array(
						'invoice_no'      => $invoice_no,
						'student_user_id' => $student_id,
						'academic_year'   => $acad_year,
						'term_name'       => $term_label,
						'category'        => $cat,
						'title'           => $item['title'],
						'gross_amount'    => $item['gross_amount'],
						'discount_amount' => $item['discount_amount'],
						'net_amount'      => $item['net_amount'],
						'paid_amount'     => 0.00,
						'due_date'        => $item['due_date'],
						'status'          => $init_state,
						'notes'           => $item['notes'],
						'created_by'      => $uid_author,
					)
				);
				if ( false === $ok ) {
					$notices[] = sprintf( 'تعذر إنشاء فاتورة (%s) بسبب خطأ في قاعدة البيانات.', $item['title'] );
				} else {
					$created_count++;
				}
			} elseif ( ! empty( $opts['update_unpaid'] ) ) {
				$cur     = $existing_by_cat[ $cat ];
				$pay_cnt = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_pay} WHERE invoice_id = %d", (int) $cur['id'] ) );
				if ( 0 === $pay_cnt && (float) $cur['paid_amount'] <= 0.0 ) {
					$changed = (
						$cur['title'] !== $item['title']
						|| round( (float) $cur['gross_amount'], 2 ) !== $item['gross_amount']
						|| round( (float) $cur['discount_amount'], 2 ) !== $item['discount_amount']
						|| round( (float) $cur['net_amount'], 2 ) !== $item['net_amount']
					);
					if ( $changed ) {
						$wpdb->update(
							$t_inv,
							array(
								'title'           => $item['title'],
								'gross_amount'    => $item['gross_amount'],
								'discount_amount' => $item['discount_amount'],
								'net_amount'      => $item['net_amount'],
								'notes'           => $item['notes'],
							),
							array( 'id' => (int) $cur['id'] )
						);
						$updated_count++;
					}
				} elseif ( round( (float) $cur['net_amount'], 2 ) !== $item['net_amount'] || $cur['title'] !== $item['title'] ) {
					$notices[] = sprintf( 'تم الإبقاء على فاتورة (%s) دون تعديل لوجود دفعات مسجلة عليها.', $cur['title'] );
				}
			}
		}

		if ( 'none' === $bus_plan && ! empty( $opts['update_unpaid'] ) && isset( $existing_by_cat['bus'] ) ) {
			$cur_bus     = $existing_by_cat['bus'];
			$bus_pay_cnt = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t_pay} WHERE invoice_id = %d", (int) $cur_bus['id'] ) );
			if ( 0 === $bus_pay_cnt && (float) $cur_bus['paid_amount'] <= 0.0 ) {
				$wpdb->update( $t_inv, array( 'status' => 'void' ), array( 'id' => (int) $cur_bus['id'] ) );
				$voided_count++;
			} else {
				$notices[] = 'تعذّر إلغاء فاتورة الحافلة لوجود مدفوعات مسجلة عليها؛ يمكنك عمل تسوية مالية عند الحاجة.';
			}
		}

		self::recompute_student_financials( $student_id );

		return array(
			'created_count' => $created_count,
			'updated_count' => $updated_count,
			'voided_count'  => $voided_count,
			'notices'       => $notices,
		);
	}

	public static function auto_bill_student( WP_REST_Request $req ) {
		$student_id = (int) $req['id'];
		$res = self::sync_student_auto_fees(
			$student_id,
			array(
				'include_books'   => filter_var( $req->get_param( 'include_books' ), FILTER_VALIDATE_BOOLEAN ),
				'include_uniform' => filter_var( $req->get_param( 'include_uniform' ), FILTER_VALIDATE_BOOLEAN ),
				'update_unpaid'   => filter_var( $req->get_param( 'update_unpaid' ), FILTER_VALIDATE_BOOLEAN ),
			)
		);
		return rest_ensure_response( $res );
	}

	public static function auto_bill_class( WP_REST_Request $req ) {
		global $wpdb;
		$class_id = (int) $req['id'];
		$t_sp     = Rowad_Database::table( 'student_profiles' );
		$students = $wpdb->get_col(
			$wpdb->prepare( "SELECT user_id FROM {$t_sp} WHERE class_id = %d AND enrollment_status = 'active'", $class_id )
		);

		$opts = array(
			'include_books'   => filter_var( $req->get_param( 'include_books' ), FILTER_VALIDATE_BOOLEAN ),
			'include_uniform' => filter_var( $req->get_param( 'include_uniform' ), FILTER_VALIDATE_BOOLEAN ),
			'update_unpaid'   => filter_var( $req->get_param( 'update_unpaid' ), FILTER_VALIDATE_BOOLEAN ),
		);

		$total_created = 0;
		$total_updated = 0;
		$all_notices   = array();

		foreach ( (array) $students as $sid ) {
			$res            = self::sync_student_auto_fees( (int) $sid, $opts );
			$total_created += (int) $res['created_count'];
			$total_updated += (int) $res['updated_count'];
			if ( ! empty( $res['notices'] ) ) {
				$all_notices = array_merge( $all_notices, $res['notices'] );
			}
		}

		return rest_ensure_response(
			array(
				'students_processed' => count( (array) $students ),
				'created_count'      => $total_created,
				'updated_count'      => $total_updated,
				'notices'            => array_values( array_unique( $all_notices ) ),
			)
		);
	}

	/**
	 * Quick-create a parent account directly from Student Affairs enrollment flow.
	 */
	public static function create_parent( WP_REST_Request $req ) {
		$name     = sanitize_text_field( (string) $req->get_param( 'display_name' ) );
		$username = sanitize_user( (string) $req->get_param( 'username' ) );
		$email    = sanitize_email( (string) $req->get_param( 'email' ) );
		$password = (string) $req->get_param( 'password' );

		if ( '' === $name || '' === $username || '' === $email ) {
			return new WP_Error( 'invalid_parent', 'الاسم الكامل واسم المستخدم والبريد الإلكتروني مطلوبة لإنشاء حساب ولي الأمر.', array( 'status' => 400 ) );
		}

		$uid = wp_insert_user(
			array(
				'user_login'   => $username,
				'user_email'   => $email,
				'display_name' => $name,
				'user_pass'    => $password ? $password : 'Rowad@2026',
				'role'         => Rowad_Roles::ROLE_PARENT,
			)
		);
		if ( is_wp_error( $uid ) ) {
			return new WP_Error( 'create_failed', $uid->get_error_message(), array( 'status' => 400 ) );
		}

		self::log_audit( 'parent_created', 'user', (int) $uid, null, array( 'username' => $username, 'email' => $email ) );

		return rest_ensure_response(
			array(
				'id'           => (int) $uid,
				'display_name' => $name,
				'email'        => $email,
			)
		);
	}

	/**
	 * Preview active students in a class before bulk promotion or graduation.
	 */
	public static function preview_class_lifecycle( WP_REST_Request $req ) {
		global $wpdb;
		$class_id = (int) $req['id'];
		$t_cl     = Rowad_Database::table( 'classes' );
		$t_sp     = Rowad_Database::table( 'student_profiles' );

		$cls = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_cl} WHERE id = %d", $class_id ), ARRAY_A );
		if ( ! $cls ) {
			return new WP_Error( 'not_found', 'الفصل الدراسي غير موجود.', array( 'status' => 404 ) );
		}

		$students = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT sp.user_id, sp.student_code, sp.balance_due, sp.fee_status, u.display_name
				 FROM {$t_sp} sp
				 INNER JOIN {$wpdb->users} u ON u.ID = sp.user_id
				 WHERE sp.class_id = %d AND sp.enrollment_status = 'active'
				 ORDER BY u.display_name ASC",
				$class_id
			),
			ARRAY_A
		);

		$with_balance  = 0;
		$total_balance = 0.0;
		foreach ( (array) $students as $st ) {
			$bal = (float) ( $st['balance_due'] ?? 0 );
			if ( $bal > 0 ) {
				$with_balance++;
				$total_balance += $bal;
			}
		}

		return rest_ensure_response(
			array(
				'class'                 => $cls,
				'active_count'          => count( (array) $students ),
				'students_with_balance' => $with_balance,
				'total_balance_due'     => round( $total_balance, 2 ),
				'students'              => $students ? $students : array(),
			)
		);
	}

	/**
	 * Bulk promote active students to a target class or graduate them cleanly.
	 */
	public static function execute_class_lifecycle( WP_REST_Request $req ) {
		global $wpdb;
		$class_id        = (int) $req['id'];
		$action          = sanitize_key( (string) $req->get_param( 'action' ) );
		$target_class_id = (int) $req->get_param( 'target_class_id' );
		$sync_auto_fees  = filter_var( $req->get_param( 'sync_auto_fees' ), FILTER_VALIDATE_BOOLEAN );
		$clear_bus       = filter_var( $req->get_param( 'clear_bus' ), FILTER_VALIDATE_BOOLEAN );
		$raw_ids         = $req->get_param( 'student_ids' );

		if ( ! in_array( $action, array( 'promote', 'graduate' ), true ) ) {
			return new WP_Error( 'invalid_action', 'نوع الإجراء غير صالح (promote أو graduate).', array( 'status' => 400 ) );
		}

		$t_cl    = Rowad_Database::table( 'classes' );
		$t_sp    = Rowad_Database::table( 'student_profiles' );
		$t_notes = Rowad_Database::table( 'student_notes' );

		$src_class = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_cl} WHERE id = %d", $class_id ), ARRAY_A );
		if ( ! $src_class ) {
			return new WP_Error( 'not_found', 'الفصل المصدر غير موجود.', array( 'status' => 404 ) );
		}

		$target_class = null;
		if ( 'promote' === $action ) {
			if ( $target_class_id <= 0 || $target_class_id === $class_id ) {
				return new WP_Error( 'invalid_target_class', 'يرجى اختيار فصل هدف مختلف للترحيل.', array( 'status' => 400 ) );
			}
			$target_class = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_cl} WHERE id = %d", $target_class_id ), ARRAY_A );
			if ( ! $target_class ) {
				return new WP_Error( 'invalid_target_class', 'الفصل الهدف غير موجود.', array( 'status' => 400 ) );
			}
		}

		$students = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT sp.user_id, sp.balance_due
				 FROM {$t_sp} sp
				 INNER JOIN {$wpdb->users} u ON u.ID = sp.user_id
				 WHERE sp.class_id = %d AND sp.enrollment_status = 'active'",
				$class_id
			),
			ARRAY_A
		);

		$selected_map = null;
		if ( is_array( $raw_ids ) && ! empty( $raw_ids ) ) {
			$selected_map = array_flip( array_filter( array_map( 'intval', $raw_ids ) ) );
		}

		$eligible = array();
		foreach ( (array) $students as $row ) {
			$sid = (int) $row['user_id'];
			if ( null === $selected_map || isset( $selected_map[ $sid ] ) ) {
				$eligible[] = $row;
			}
		}

		if ( empty( $eligible ) ) {
			return new WP_Error( 'no_eligible_students', 'لا يوجد طلاب نشطون مؤهلون لتنفيذ هذا الإجراء.', array( 'status' => 400 ) );
		}

		$unpaid_count   = 0;
		$unpaid_total   = 0.0;
		$processed_ids  = array();
		$actor_id       = (int) get_current_user_id();
		$now_mysql      = current_time( 'mysql' );
		$today_ymd      = current_time( 'Y-m-d' );

		$wpdb->query( 'START TRANSACTION' );
		foreach ( $eligible as $row ) {
			$sid = (int) $row['user_id'];
			$bal = (float) ( $row['balance_due'] ?? 0 );
			if ( $bal > 0 ) {
				$unpaid_count++;
				$unpaid_total += $bal;
			}

			if ( 'graduate' === $action ) {
				$upd = $wpdb->update(
					$t_sp,
					array(
						'enrollment_status' => 'graduated',
						'class_id'          => 0,
						'bus_id'            => null,
						'bus_plan'          => 'none',
						'bus_stop_name'     => '',
					),
					array( 'user_id' => $sid )
				);
				$note_text = sprintf( 'تخريج جماعي (%s) من فصل: %s', $today_ymd, (string) $src_class['name'] );
			} else {
				$upd_data = array(
					'class_id' => $target_class_id,
					'track'    => (string) $target_class['track'],
				);
				if ( $clear_bus ) {
					$upd_data['bus_id']        = null;
					$upd_data['bus_plan']      = 'none';
					$upd_data['bus_stop_name'] = '';
				}
				$upd = $wpdb->update( $t_sp, $upd_data, array( 'user_id' => $sid ) );
				$note_text = sprintf(
					'ترحيل جماعي (%s): من %s إلى %s',
					$today_ymd,
					(string) $src_class['name'],
					(string) $target_class['name']
				);
			}

			if ( false === $upd ) {
				$wpdb->query( 'ROLLBACK' );
				return new WP_Error( 'db_error', 'تعذر تحديث بيانات الطلاب أثناء تنفيذ الإجراء.', array( 'status' => 500 ) );
			}

			$ins_note = $wpdb->insert(
				$t_notes,
				array(
					'student_user_id' => $sid,
					'note_type'       => 'administrative',
					'title'           => ( 'graduate' === $action ) ? 'تخريج جماعي' : 'ترحيل جماعي',
					'body'            => $note_text,
					'recorded_by'     => $actor_id,
					'created_at'      => $now_mysql,
				)
			);
			if ( false === $ins_note ) {
				$wpdb->query( 'ROLLBACK' );
				return new WP_Error( 'db_error', 'تعذر تسجيل ملاحظة الحركة في ملف الطالب.', array( 'status' => 500 ) );
			}

			$processed_ids[] = $sid;
		}
		$wpdb->query( 'COMMIT' );

		self::log_audit(
			'bulk_' . $action,
			'class',
			$class_id,
			null,
			array(
				'action'          => $action,
				'source_class_id' => $class_id,
				'target_class_id' => 'promote' === $action ? $target_class_id : 0,
				'processed_count' => count( $processed_ids ),
				'student_ids'     => $processed_ids,
			)
		);

		$notices = array();
		if ( 'promote' === $action && $sync_auto_fees ) {
			foreach ( $processed_ids as $sid ) {
				$res = self::sync_student_auto_fees( $sid, array( 'update_unpaid' => false ) );
				if ( ! empty( $res['notices'] ) ) {
					$notices = array_merge( $notices, $res['notices'] );
				}
			}
		}

		self::invalidate_overview_cache();
		delete_transient( Rowad_REST_Admin::ADMIN_OVERVIEW_TRANSIENT );

		return rest_ensure_response(
			array(
				'action'               => $action,
				'processed_count'      => count( $processed_ids ),
				'unpaid_warning_count' => $unpaid_count,
				'total_unpaid_balance' => round( $unpaid_total, 2 ),
				'notices'              => array_values( array_unique( $notices ) ),
			)
		);
	}
}
