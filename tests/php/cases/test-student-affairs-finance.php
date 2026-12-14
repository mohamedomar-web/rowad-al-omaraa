<?php
/**
 * Student Affairs & Finance Tests: Validators, Invoice/Payment Invariants, Soft-Void, Audit & Search.
 */

return function ( RowadTestRunner $t ) {

	$t->test( 'Date validator is_valid_ymd & bus plan sanitizer behave accurately', function ( RowadTestRunner $t ) {
		$t->assertTrue( Rowad_REST_Student_Affairs::is_valid_ymd( '2026-12-11' ) );
		$t->assertTrue( Rowad_REST_Student_Affairs::is_valid_ymd( '2024-02-29' ), 'Leap year valid' );
		$t->assertFalse( Rowad_REST_Student_Affairs::is_valid_ymd( '2025-02-29' ), 'Non-leap Feb 29 invalid' );
		$t->assertFalse( Rowad_REST_Student_Affairs::is_valid_ymd( '2026-13-01' ), 'Month 13 invalid' );
		$t->assertFalse( Rowad_REST_Student_Affairs::is_valid_ymd( '11-12-2026' ), 'Wrong format' );

		$t->assertSame( 'round_trip', Rowad_REST_Student_Affairs::sanitize_bus_plan( 'round_trip', 1 ) );
		$t->assertSame( 'one_way_morning', Rowad_REST_Student_Affairs::sanitize_bus_plan( 'one_way_morning', 1 ) );
		$t->assertSame( 'round_trip', Rowad_REST_Student_Affairs::sanitize_bus_plan( '', 1 ), 'Empty plan with bus_id defaults to round_trip' );
		$t->assertSame( 'none', Rowad_REST_Student_Affairs::sanitize_bus_plan( '', null ), 'Empty plan without bus_id defaults to none' );
		$t->assertSame( 'none', Rowad_REST_Student_Affairs::sanitize_bus_plan( 'invalid_plan', 1 ), 'Invalid plan falls back to none' );

		$t_inv = Rowad_Database::table( 'student_invoices' );
		$c1    = Rowad_REST_Student_Affairs::generate_unique_code( $t_inv, 'invoice_no', 'TST-' );
		$c2    = Rowad_REST_Student_Affairs::generate_unique_code( $t_inv, 'invoice_no', 'TST-' );
		$t->assertTrue( 0 === strpos( $c1, 'TST-' ) );
		$t->assertTrue( $c1 !== $c2, 'Generated codes must be unique' );
	} );

	$t->test( 'Invoice creation, payment locking, adjustment rules & soft-void invariants', function ( RowadTestRunner $t ) {
		global $wpdb;
		$affairs_id = $t->userId( 'affairs_rowad' );
		$admin_id   = $t->userId( 'admin_rowad' );
		$stu_id     = $t->userId( 'student_rowad' );

		$t_sp    = Rowad_Database::table( 'student_profiles' );
		$t_inv   = Rowad_Database::table( 'student_invoices' );
		$t_pay   = Rowad_Database::table( 'fee_payments' );
		$t_audit = Rowad_Database::table( 'audit_log' );

		$orig_profile = $wpdb->get_row(
			$wpdb->prepare( "SELECT total_billed, total_paid, balance_due, fee_status FROM {$t_sp} WHERE user_id = %d", $stu_id ),
			ARRAY_A
		);

		$created_inv_ids = array();
		$created_pay_ids = array();
		$max_audit_id    = (int) $wpdb->get_var( "SELECT COALESCE(MAX(id), 0) FROM {$t_audit}" );

		try {
			// Validation failures on create_invoice.
			$bad_disc = $t->restCall( $affairs_id, 'POST', '/rowad/v1/student-affairs/invoices', array(
				'scope'           => 'student',
				'student_user_id' => $stu_id,
				'title'           => 'Test Bad Discount',
				'gross_amount'    => 500,
				'discount_amount' => 600,
				'due_date'        => '2026-12-30',
			) );
			$t->assertSame( 400, $bad_disc['status'], 'Discount > gross rejected' );

			$bad_date = $t->restCall( $affairs_id, 'POST', '/rowad/v1/student-affairs/invoices', array(
				'scope'           => 'student',
				'student_user_id' => $stu_id,
				'title'           => 'Test Bad Date',
				'gross_amount'    => 500,
				'due_date'        => '2026-02-30',
			) );
			$t->assertSame( 400, $bad_date['status'], 'Invalid calendar due_date rejected' );

			// Create invoice #1 (gross 1000 - discount 100 = net 900).
			$c1 = $t->restCall( $affairs_id, 'POST', '/rowad/v1/student-affairs/invoices', array(
				'scope'           => 'student',
				'student_user_id' => $stu_id,
				'category'        => 'activity',
				'title'           => '__UNIT_TEST_INVOICE_1__',
				'gross_amount'    => 1000,
				'discount_amount' => 100,
				'due_date'        => gmdate( 'Y-m-d', strtotime( '+20 days' ) ),
			) );
			$t->assertSame( 200, $c1['status'], 'Valid invoice created' );
			$inv1_id           = (int) $c1['data']['invoice_ids'][0];
			$created_inv_ids[] = $inv1_id;

			// Overpayment rejected.
			$over = $t->restCall( $affairs_id, 'POST', '/rowad/v1/student-affairs/payments', array(
				'invoice_id'     => $inv1_id,
				'amount'         => 950,
				'payment_method' => 'mada',
			) );
			$t->assertSame( 400, $over['status'], 'Overpayment rejected' );

			// Zero payment rejected.
			$zero = $t->restCall( $affairs_id, 'POST', '/rowad/v1/student-affairs/payments', array(
				'invoice_id'     => $inv1_id,
				'amount'         => 0,
				'payment_method' => 'cash',
			) );
			$t->assertSame( 400, $zero['status'], 'Zero payment rejected' );

			// Adjustment without notes rejected.
			$no_notes = $t->restCall( $admin_id, 'POST', '/rowad/v1/student-affairs/payments', array(
				'invoice_id'     => $inv1_id,
				'amount'         => 50,
				'payment_method' => 'adjustment',
				'notes'          => '',
			) );
			$t->assertSame( 400, $no_notes['status'], 'Adjustment without notes rejected' );

			// Valid partial payment (400 SAR).
			$p1 = $t->restCall( $affairs_id, 'POST', '/rowad/v1/student-affairs/payments', array(
				'invoice_id'     => $inv1_id,
				'amount'         => 400,
				'payment_method' => 'mada',
				'notes'          => 'Unit test partial payment',
			) );
			$t->assertSame( 200, $p1['status'], 'Partial payment accepted' );
			$t->assertTrue( (int) ( $p1['data']['payment_id'] ?? 0 ) > 0, 'Expected payment_id > 0' );
			$created_pay_ids[] = (int) $p1['data']['payment_id'];

			$inv1_row = $wpdb->get_row( $wpdb->prepare( "SELECT net_amount, paid_amount, status FROM {$t_inv} WHERE id = %d", $inv1_id ), ARRAY_A );
			$t->assertEquals( 900.00, (float) $inv1_row['net_amount'] );
			$t->assertEquals( 400.00, (float) $inv1_row['paid_amount'] );
			$t->assertSame( 'partial', $inv1_row['status'] );

			// Cannot void an invoice that has payments.
			$void_paid = $t->restCall( $affairs_id, 'POST', "/rowad/v1/student-affairs/invoices/{$inv1_id}/void" );
			$t->assertSame( 400, $void_paid['status'], 'Voiding paid invoice blocked' );

			// Negative adjustment requires ROLE_ADMIN (affairs_rowad must get 403).
			$neg_affairs = $t->restCall( $affairs_id, 'POST', '/rowad/v1/student-affairs/payments', array(
				'invoice_id'     => $inv1_id,
				'amount'         => -100,
				'payment_method' => 'adjustment',
				'notes'          => 'Refund test',
			) );
			$t->assertSame( 403, $neg_affairs['status'], 'Student Affairs blocked from negative adjustment' );

			// Out-of-bounds negative adjustment rejected even for Admin (-500 would make paid = -100).
			$neg_oob = $t->restCall( $admin_id, 'POST', '/rowad/v1/student-affairs/payments', array(
				'invoice_id'     => $inv1_id,
				'amount'         => -500,
				'payment_method' => 'adjustment',
				'notes'          => 'Too large refund',
			) );
			$t->assertSame( 400, $neg_oob['status'], 'Negative adjustment below 0 rejected' );

			// Valid negative adjustment as Admin (-100 => paid becomes 300).
			$neg_ok = $t->restCall( $admin_id, 'POST', '/rowad/v1/student-affairs/payments', array(
				'invoice_id'     => $inv1_id,
				'amount'         => -100,
				'payment_method' => 'adjustment',
				'notes'          => 'Approved unit test fee refund',
			) );
			$t->assertSame( 200, $neg_ok['status'], 'Admin negative adjustment succeeded' );
			$t->assertTrue( (int) ( $neg_ok['data']['payment_id'] ?? 0 ) > 0, 'Expected payment_id > 0' );
			$created_pay_ids[] = (int) $neg_ok['data']['payment_id'];

			$paid_after_adj = (float) $wpdb->get_var( $wpdb->prepare( "SELECT paid_amount FROM {$t_inv} WHERE id = %d", $inv1_id ) );
			$t->assertEquals( 300.00, $paid_after_adj );

			// Create invoice #2 with 0 payments and soft-void it.
			$c2 = $t->restCall( $affairs_id, 'POST', '/rowad/v1/student-affairs/invoices', array(
				'scope'           => 'student',
				'student_user_id' => $stu_id,
				'category'        => 'other',
				'title'           => '__UNIT_TEST_INVOICE_2__',
				'gross_amount'    => 250,
				'due_date'        => gmdate( 'Y-m-d', strtotime( '+20 days' ) ),
			) );
			$t->assertSame( 200, $c2['status'] );
			$inv2_id           = (int) $c2['data']['invoice_ids'][0];
			$created_inv_ids[] = $inv2_id;

			$void_ok = $t->restCall( $affairs_id, 'POST', "/rowad/v1/student-affairs/invoices/{$inv2_id}/void" );
			$t->assertSame( 200, $void_ok['status'] );
			$inv2_status = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$t_inv} WHERE id = %d", $inv2_id ) );
			$t->assertSame( 'void', $inv2_status, 'Voided invoice remains in DB with status=void' );

			// Verify audit log entries were appended.
			$audit_cnt = (int) $wpdb->get_var(
				$wpdb->prepare( "SELECT COUNT(*) FROM {$t_audit} WHERE id > %d AND student_user_id = %d", $max_audit_id, $stu_id )
			);
			$t->assertTrue( $audit_cnt >= 3, 'Expected audit_log entries for payments & void' );
		} finally {
			if ( ! empty( $created_pay_ids ) ) {
				$ph = implode( ', ', array_fill( 0, count( $created_pay_ids ), '%d' ) );
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_pay} WHERE id IN ({$ph})", $created_pay_ids ) );
			}
			if ( ! empty( $created_inv_ids ) ) {
				$ph = implode( ', ', array_fill( 0, count( $created_inv_ids ), '%d' ) );
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_inv} WHERE id IN ({$ph})", $created_inv_ids ) );
			}
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_audit} WHERE id > %d AND student_user_id = %d", $max_audit_id, $stu_id ) );
			Rowad_REST_Student_Affairs::recompute_student_financials( $stu_id );
			Rowad_REST_Student_Affairs::invalidate_overview_cache();
		}

		$restored = $wpdb->get_row(
			$wpdb->prepare( "SELECT total_billed, total_paid, balance_due, fee_status FROM {$t_sp} WHERE user_id = %d", $stu_id ),
			ARRAY_A
		);
		$t->assertSame( $orig_profile, $restored, 'Student financial totals restored cleanly after cleanup' );
	} );

	$t->test( 'Paginated directory search & track filter work across 1,000+ students', function ( RowadTestRunner $t ) {
		$affairs_id = $t->userId( 'affairs_rowad' );

		$page1 = $t->restCall( $affairs_id, 'GET', '/rowad/v1/student-affairs/students', array(
			'page'     => 1,
			'per_page' => 20,
		) );
		$t->assertSame( 200, $page1['status'] );
		$t->assertTrue( (int) $page1['data']['total'] >= 1000, 'Directory reports >= 1000 students' );
		$t->assertSame( 20, count( $page1['data']['items'] ) );

		$search = $t->restCall( $affairs_id, 'GET', '/rowad/v1/student-affairs/students', array(
			'q' => 'RAO-2026-1001',
		) );
		$t->assertSame( 200, $search['status'] );
		$t->assertSame( 1, (int) $search['data']['total'] );
		$t->assertSame( 'RAO-2026-1001', $search['data']['items'][0]['student_code'] );

		$intl = $t->restCall( $affairs_id, 'GET', '/rowad/v1/student-affairs/students', array(
			'track'    => 'international',
			'per_page' => 10,
		) );
		$t->assertSame( 200, $intl['status'] );
		$t->assertTrue( count( $intl['data']['items'] ) > 0 );
		foreach ( $intl['data']['items'] as $row ) {
			$t->assertSame( 'international', $row['track'] );
		}
	} );

	$t->test( 'Student graduation & bulk lifecycle enforce attendance/bus/exam isolation and audit history', function ( RowadTestRunner $t ) {
		global $wpdb;
		$affairs_id = $t->userId( 'affairs_rowad' );
		$admin_id   = $t->userId( 'admin_rowad' );
		$driver_id  = $t->userId( 'driver_rowad' );
		$stu_id     = $t->userId( 'student_rowad' );

		$t_sp    = Rowad_Database::table( 'student_profiles' );
		$t_cl    = Rowad_Database::table( 'classes' );
		$t_ex    = Rowad_Database::table( 'exams' );
		$t_notes = Rowad_Database::table( 'student_notes' );
		$t_audit = Rowad_Database::table( 'audit_log' );

		$orig = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_sp} WHERE user_id = %d", $stu_id ), ARRAY_A );
		$t->assertTrue( is_array( $orig ), 'Expected student_rowad profile' );
		$orig_class_id     = (int) $orig['class_id'];
		$other_class_id    = 0;
		$created_class_ids = array();
		$valid_class_id    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_cl} WHERE id = %d LIMIT 1", $orig_class_id ) );
		if ( $valid_class_id <= 0 ) {
			$valid_class_id = (int) $wpdb->get_var( "SELECT id FROM {$t_cl} ORDER BY id ASC LIMIT 1" );
			if ( $valid_class_id <= 0 ) {
				$wpdb->insert(
					$t_cl,
					array(
						'track'          => 'national',
						'stage_key'      => 'primary',
						'grade_code'     => 'NAT-G5',
						'name'           => 'Test Source Class',
						'grade_level'    => 'الصف الخامس',
						'academic_year'  => '1447-1448',
						'section_gender' => 'boys',
					)
				);
				$valid_class_id      = (int) $wpdb->insert_id;
				$created_class_ids[] = $valid_class_id;
			}
			$wpdb->update( $t_sp, array( 'class_id' => $valid_class_id ), array( 'user_id' => $stu_id ) );
		}

		try {
			// 1. Graduate student_rowad via PUT /student-affairs/students/{id}.
			$grad = $t->restCall( $affairs_id, 'PUT', "/rowad/v1/student-affairs/students/{$stu_id}", array(
				'track'             => $orig['track'],
				'student_code'      => $orig['student_code'],
				'class_id'          => $valid_class_id,
				'bus_id'            => $orig['bus_id'],
				'bus_plan'          => $orig['bus_plan'],
				'enrollment_status' => 'graduated',
			) );
			$t->assertSame( 200, $grad['status'] );

			$after_grad = $wpdb->get_row( $wpdb->prepare( "SELECT class_id, bus_id, bus_plan, enrollment_status FROM {$t_sp} WHERE user_id = %d", $stu_id ), ARRAY_A );
			$t->assertSame( 'graduated', $after_grad['enrollment_status'] );
			$t->assertSame( 0, (int) $after_grad['class_id'], 'Graduated student must be detached from class_id' );
			$t->assertTrue( empty( $after_grad['bus_id'] ), 'Graduated student must be detached from bus_id' );
			$t->assertSame( 'none', $after_grad['bus_plan'] );

			// 2. Excluded from attendance roster & bus passengers.
			if ( $valid_class_id > 0 ) {
				$roster = $t->restCall( $admin_id, 'GET', '/rowad/v1/attendance/roster', array(
					'class_id' => $valid_class_id,
					'date'     => current_time( 'Y-m-d' ),
				) );
				$t->assertSame( 200, $roster['status'] );
				$roster_ids = array_map( function ( $r ) { return (int) $r['student_user_id']; }, $roster['data']['students'] ?? array() );
				$t->assertTrue( ! in_array( $stu_id, $roster_ids, true ), 'Graduated student must not appear in attendance roster' );
			}

			$bus_res = $t->restCall( $driver_id, 'GET', '/rowad/v1/buses/my-bus' );
			$t->assertSame( 200, $bus_res['status'] );
			$pax_ids = array_map( function ( $p ) { return (int) $p['student_user_id']; }, $bus_res['data']['passengers'] ?? array() );
			$t->assertTrue( ! in_array( $stu_id, $pax_ids, true ), 'Graduated student must not appear in bus passengers' );

			// 3. Blocked from starting any published exam.
			$any_exam_id = (int) $wpdb->get_var( "SELECT id FROM {$t_ex} WHERE status = 'published' LIMIT 1" );
			if ( $any_exam_id > 0 ) {
				$start_res = $t->restCall( $stu_id, 'POST', "/rowad/v1/exams/{$any_exam_id}/start" );
				$t->assertSame( 403, $start_res['status'], 'Graduated student must get 403 when starting an exam' );
				$t->assertSame( 'student_not_active', $start_res['data']['code'] ?? '' );
			}

			// 4. Restore active status & test bulk lifecycle preview + promote + graduate.
			$wpdb->update(
				$t_sp,
				array(
					'class_id'          => $valid_class_id,
					'enrollment_status' => 'active',
				),
				array( 'user_id' => $stu_id )
			);

			$preview = $t->restCall( $affairs_id, 'GET', "/rowad/v1/student-affairs/classes/{$valid_class_id}/lifecycle-preview" );
			$t->assertSame( 200, $preview['status'] );
			$t->assertTrue( (int) ( $preview['data']['active_count'] ?? 0 ) >= 1, 'Preview should list active students' );

			$other_class_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_cl} WHERE id <> %d LIMIT 1", $valid_class_id ) );
			if ( $other_class_id <= 0 ) {
				$wpdb->insert(
					$t_cl,
					array(
						'track'          => 'national',
						'stage_key'      => 'primary',
						'grade_code'     => 'NAT-G6',
						'name'           => 'Test Target Class',
						'grade_level'    => 'الصف السادس',
						'academic_year'  => '1447-1448',
						'section_gender' => 'boys',
					)
				);
				$other_class_id      = (int) $wpdb->insert_id;
				$created_class_ids[] = $other_class_id;
			}
			$promote = $t->restCall( $affairs_id, 'POST', "/rowad/v1/student-affairs/classes/{$valid_class_id}/lifecycle", array(
				'action'          => 'promote',
				'target_class_id' => $other_class_id,
				'student_ids'     => array( $stu_id ),
			) );
			$t->assertSame( 200, $promote['status'] );
			$t->assertSame( 1, (int) $promote['data']['processed_count'] );
			$moved_cid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT class_id FROM {$t_sp} WHERE user_id = %d", $stu_id ) );
			$t->assertSame( $other_class_id, $moved_cid, 'Bulk promote should move student to target class' );

			$bulk_grad = $t->restCall( $affairs_id, 'POST', "/rowad/v1/student-affairs/classes/{$other_class_id}/lifecycle", array(
				'action'      => 'graduate',
				'student_ids' => array( $stu_id ),
			) );
			$t->assertSame( 200, $bulk_grad['status'] );
			$t->assertSame( 1, (int) $bulk_grad['data']['processed_count'] );
			$bg_row = $wpdb->get_row( $wpdb->prepare( "SELECT class_id, bus_id, enrollment_status FROM {$t_sp} WHERE user_id = %d", $stu_id ), ARRAY_A );
			$t->assertSame( 'graduated', $bg_row['enrollment_status'] );
			$t->assertSame( 0, (int) $bg_row['class_id'] );
			$t->assertTrue( empty( $bg_row['bus_id'] ) );
		} finally {
			$wpdb->update(
				$t_sp,
				array(
					'track'             => $orig['track'],
					'class_id'          => $orig_class_id,
					'bus_id'            => $orig['bus_id'],
					'bus_plan'          => $orig['bus_plan'],
					'bus_stop_name'     => $orig['bus_stop_name'],
					'enrollment_status' => $orig['enrollment_status'],
				),
				array( 'user_id' => $stu_id )
			);
			foreach ( $created_class_ids as $ccid ) {
				$wpdb->delete( $t_cl, array( 'id' => $ccid ), array( '%d' ) );
			}
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_notes} WHERE student_user_id = %d AND note_type = 'administrative' AND title IN ('تحديث حركة القيد', 'ترحيل جماعي', 'تخريج جماعي')", $stu_id ) );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_audit} WHERE student_user_id = %d AND action_type = 'student_lifecycle_change'", $stu_id ) );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$t_audit} WHERE entity_id IN (%d, %d) AND action_type IN ('bulk_promote', 'bulk_graduate')", $valid_class_id, $other_class_id ) );
			delete_transient( Rowad_REST_Student_Affairs::OVERVIEW_TRANSIENT );
			delete_transient( Rowad_REST_Admin::ADMIN_OVERVIEW_TRANSIENT );
		}
	} );
};
