<?php
/**
 * Schedule, Attendance, Bus Fleet & Grades Integration Tests.
 */

return function ( RowadTestRunner $t ) {

	$t->test( 'Timetable conflict check prevents double-booking a teacher at the same day & period', function ( RowadTestRunner $t ) {
		global $wpdb;
		$scheduler_id = $t->userId( 'scheduler_rowad' );
		$student_id   = $t->userId( 'student_rowad' );

		$t_tt = Rowad_Database::table( 'timetable' );
		$t_cs = Rowad_Database::table( 'class_subjects' );

		$busy_slot = $wpdb->get_row(
			"SELECT class_id, teacher_id, day_of_week, period_number FROM {$t_tt} ORDER BY id ASC LIMIT 1",
			ARRAY_A
		);
		$t->assertTrue( is_array( $busy_slot ), 'Expected at least 1 timetable slot in DB' );

		$other_cs = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT class_id, subject_id FROM {$t_cs} WHERE class_id <> %d ORDER BY id ASC LIMIT 1",
				(int) $busy_slot['class_id']
			),
			ARRAY_A
		);
		$t->assertTrue( is_array( $other_cs ), 'Expected another class_subject row for conflict test' );

		$conflict = $t->restCall( $scheduler_id, 'POST', '/rowad/v1/timetable', array(
			'class_id'      => (int) $other_cs['class_id'],
			'subject_id'    => (int) $other_cs['subject_id'],
			'teacher_id'    => (int) $busy_slot['teacher_id'],
			'day_of_week'   => (int) $busy_slot['day_of_week'],
			'period_number' => (int) $busy_slot['period_number'],
		) );
		$t->assertSame( 409, $conflict['status'], 'Double-booked teacher should return HTTP 409' );
		$cd = $conflict['data']['data']['conflict'] ?? null;
		$t->assertTrue( is_array( $cd ), '409 response should include structured conflict details' );
		$t->assertSame( (int) $busy_slot['teacher_id'], (int) ( $cd['teacher_id'] ?? 0 ) );
		$t->assertTrue( ! empty( $cd['class_name'] ) && ! empty( $cd['subject_name'] ) );
		$t->assertArrayHasKey( 'free_slots', $cd );

		$forbidden = $t->restCall( $student_id, 'POST', '/rowad/v1/timetable', array(
			'class_id'      => (int) $other_cs['class_id'],
			'subject_id'    => (int) $other_cs['subject_id'],
			'day_of_week'   => 0,
			'period_number' => 7,
		) );
		$t->assertSame( 403, $forbidden['status'], 'Student cannot modify timetable' );
	} );

	$t->test( 'Attendance roster & history enforce teacher/parent ownership boundaries', function ( RowadTestRunner $t ) {
		global $wpdb;
		$t2_id      = $t->userId( 'teacher_science' );
		$parent_id  = $t->userId( 'parent_rowad' );
		$stu_nat_id = $t->userId( 'student_rowad' );
		$stu_bulk   = $t->userId( 'stu_0001' );

		$t_cl = Rowad_Database::table( 'classes' );
		$t_cs = Rowad_Database::table( 'class_subjects' );

		$unowned_class = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$t_cl} WHERE id NOT IN (SELECT class_id FROM {$t_cs} WHERE teacher_id = %d) ORDER BY id ASC LIMIT 1",
				$t2_id
			)
		);
		$t->assertTrue( $unowned_class > 0, 'Expected at least one class unassigned to teacher_science' );

		$roster_403 = $t->restCall( $t2_id, 'GET', '/rowad/v1/attendance/roster', array( 'class_id' => $unowned_class ) );
		$t->assertSame( 403, $roster_403['status'], 'Teacher cannot read roster of unassigned class' );

		$batch_403 = $t->restCall( $t2_id, 'POST', '/rowad/v1/attendance/batch', array(
			'class_id' => $unowned_class,
			'records'  => array( array( 'student_user_id' => $stu_bulk, 'status' => 'present' ) ),
		) );
		$t->assertSame( 403, $batch_403['status'], 'Teacher cannot submit attendance for unassigned class' );

		$own_att = $t->restCall( $parent_id, 'GET', "/rowad/v1/attendance/student/{$stu_nat_id}" );
		$t->assertSame( 200, $own_att['status'], 'Parent can view own child attendance' );

		$other_att = $t->restCall( $parent_id, 'GET', "/rowad/v1/attendance/student/{$stu_bulk}" );
		$t->assertSame( 403, $other_att['status'], 'Parent blocked from unrelated student attendance' );
	} );

	$t->test( 'Bus fleet filters passengers by trip plan and isolates live tracking', function ( RowadTestRunner $t ) {
		$driver_id  = $t->userId( 'driver_rowad' );
		$parent_id  = $t->userId( 'parent_rowad' );
		$stu_nat_id = $t->userId( 'student_rowad' );
		$stu_bulk   = $t->userId( 'stu_0001' );

		$my_bus = $t->restCall( $driver_id, 'GET', '/rowad/v1/buses/my-bus' );
		$t->assertSame( 200, $my_bus['status'] );
		$t->assertSame( 'BUS-104', $my_bus['data']['bus']['bus_number'] );
		$t->assertTrue( count( $my_bus['data']['passengers'] ) > 0 );

		$allowed_morning = array( 'round_trip', 'one_way_morning', '', null );
		foreach ( $my_bus['data']['passengers'] as $p ) {
			$t->assertContains( $p['bus_plan'], $allowed_morning, 'Morning trip should exclude afternoon-only/none riders' );
		}

		$live_ok = $t->restCall( $parent_id, 'GET', "/rowad/v1/buses/student/{$stu_nat_id}/live" );
		$t->assertSame( 200, $live_ok['status'], 'Parent can track own child bus' );

		$live_403 = $t->restCall( $parent_id, 'GET', "/rowad/v1/buses/student/{$stu_bulk}/live" );
		$t->assertSame( 403, $live_403['status'], 'Parent blocked from tracking unrelated student bus' );
	} );

	$t->test( 'Grades endpoint isolates student & parent access strictly', function ( RowadTestRunner $t ) {
		$stu_nat_id = $t->userId( 'student_rowad' );
		$stu_bulk   = $t->userId( 'stu_0001' );
		$parent_id  = $t->userId( 'parent_rowad' );

		$self_res = $t->restCall( $stu_nat_id, 'GET', "/rowad/v1/grades/student/{$stu_nat_id}" );
		$t->assertSame( 200, $self_res['status'] );

		$parent_res = $t->restCall( $parent_id, 'GET', "/rowad/v1/grades/student/{$stu_nat_id}" );
		$t->assertSame( 200, $parent_res['status'] );

		$stu_403 = $t->restCall( $stu_nat_id, 'GET', "/rowad/v1/grades/student/{$stu_bulk}" );
		$t->assertSame( 403, $stu_403['status'] );

		$par_403 = $t->restCall( $parent_id, 'GET', "/rowad/v1/grades/student/{$stu_bulk}" );
		$t->assertSame( 403, $par_403['status'] );
	} );

	$t->test( 'Timetable move endpoint supports empty move, same-class swap & teacher conflict guard', function ( RowadTestRunner $t ) {
		global $wpdb;
		$scheduler_id = $t->userId( 'scheduler_rowad' );
		$t_tt         = Rowad_Database::table( 'timetable' );
		$t_cs         = Rowad_Database::table( 'class_subjects' );

		// Pick a teacher who already has a slot in another class to test 409 conflict too.
		$busy = $wpdb->get_row(
			"SELECT class_id, teacher_id, day_of_week, period_number FROM {$t_tt} ORDER BY id ASC LIMIT 1",
			ARRAY_A
		);
		$t->assertTrue( is_array( $busy ), 'Expected busy slot' );

		// Find another class with at least 2 assigned subjects where day=4 periods 7 & 8 and day=3 period 7 are free.
		$other_cs = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT class_id, subject_id, teacher_id FROM {$t_cs} WHERE class_id <> %d ORDER BY id ASC LIMIT 5",
				(int) $busy['class_id']
			),
			ARRAY_A
		);
		$t->assertTrue( count( $other_cs ) >= 1 );
		$target_class = (int) $other_cs[0]['class_id'];
		$class_pairs  = $wpdb->get_results(
			$wpdb->prepare( "SELECT class_id, subject_id, teacher_id FROM {$t_cs} WHERE class_id = %d LIMIT 2", $target_class ),
			ARRAY_A
		);
		$t->assertTrue( count( $class_pairs ) >= 2, 'Expected 2 subjects in target class' );

		$created_ids = array();
		try {
			// Create slot A at (day=4, period=7) using the busy teacher on that class's first subject (or pair 0).
			$s1 = $t->restCall( $scheduler_id, 'POST', '/rowad/v1/timetable', array(
				'class_id'      => $target_class,
				'subject_id'    => (int) $class_pairs[0]['subject_id'],
				'teacher_id'    => (int) $busy['teacher_id'],
				'day_of_week'   => 4,
				'period_number' => 7,
				'start_time'    => '13:10:00',
				'end_time'      => '13:55:00',
				'room_name'     => 'Test Room',
			) );
			$t->assertSame( 200, $s1['status'] );
			$id_a = (int) $wpdb->get_var(
				$wpdb->prepare( "SELECT id FROM {$t_tt} WHERE class_id = %d AND day_of_week = 4 AND period_number = 7", $target_class )
			);
			$t->assertTrue( $id_a > 0 );
			$created_ids[] = $id_a;

			// Create slot B at (day=4, period=8).
			$s2 = $t->restCall( $scheduler_id, 'POST', '/rowad/v1/timetable', array(
				'class_id'      => $target_class,
				'subject_id'    => (int) $class_pairs[1]['subject_id'],
				'teacher_id'    => (int) $class_pairs[1]['teacher_id'],
				'day_of_week'   => 4,
				'period_number' => 8,
				'start_time'    => '14:00:00',
				'end_time'      => '14:45:00',
				'room_name'     => 'Test Room',
			) );
			$t->assertSame( 200, $s2['status'] );
			$id_b = (int) $wpdb->get_var(
				$wpdb->prepare( "SELECT id FROM {$t_tt} WHERE class_id = %d AND day_of_week = 4 AND period_number = 8", $target_class )
			);
			$t->assertTrue( $id_b > 0 );
			$created_ids[] = $id_b;

			// 1. Move slot A to empty cell (day=3, period=7) -> moved=true, swapped=false.
			$mv = $t->restCall( $scheduler_id, 'POST', "/rowad/v1/timetable/{$id_a}/move", array(
				'day_of_week'   => 3,
				'period_number' => 7,
			) );
			$t->assertSame( 200, $mv['status'] );
			$t->assertTrue( true === $mv['data']['moved'] );
			$t->assertFalse( $mv['data']['swapped'] );

			$row_a = $wpdb->get_row( $wpdb->prepare( "SELECT day_of_week, period_number, start_time FROM {$t_tt} WHERE id = %d", $id_a ), ARRAY_A );
			$t->assertSame( 3, (int) $row_a['day_of_week'] );
			$t->assertSame( 7, (int) $row_a['period_number'] );
			$t->assertSame( '13:10:00', $row_a['start_time'] );

			// 2. Drop slot A onto occupied slot B (day=4, period=8) -> swapped=true.
			$sw = $t->restCall( $scheduler_id, 'POST', "/rowad/v1/timetable/{$id_a}/move", array(
				'day_of_week'   => 4,
				'period_number' => 8,
			) );
			$t->assertSame( 200, $sw['status'] );
			$t->assertTrue( true === $sw['data']['moved'] );
			$t->assertTrue( true === $sw['data']['swapped'] );

			$row_a2 = $wpdb->get_row( $wpdb->prepare( "SELECT day_of_week, period_number, start_time FROM {$t_tt} WHERE id = %d", $id_a ), ARRAY_A );
			$row_b2 = $wpdb->get_row( $wpdb->prepare( "SELECT day_of_week, period_number, start_time FROM {$t_tt} WHERE id = %d", $id_b ), ARRAY_A );
			$t->assertSame( 4, (int) $row_a2['day_of_week'] );
			$t->assertSame( 8, (int) $row_a2['period_number'] );
			$t->assertSame( '14:00:00', $row_a2['start_time'] );
			$t->assertSame( 3, (int) $row_b2['day_of_week'] );
			$t->assertSame( 7, (int) $row_b2['period_number'] );
			$t->assertSame( '13:10:00', $row_b2['start_time'] );

			// 3. Moving slot A to the exact day & period where busy teacher teaches another class -> HTTP 409.
			$c409 = $t->restCall( $scheduler_id, 'POST', "/rowad/v1/timetable/{$id_a}/move", array(
				'day_of_week'   => (int) $busy['day_of_week'],
				'period_number' => (int) $busy['period_number'],
			) );
			$t->assertSame( 409, $c409['status'], 'Conflicting move must return HTTP 409' );
			$c_detail = $c409['data']['data']['conflict'] ?? null;
			$t->assertTrue( is_array( $c_detail ) && ! empty( $c_detail['teacher_name'] ), 'Move 409 should include conflict teacher_name' );
			$t->assertArrayHasKey( 'free_slots', $c_detail );
		} finally {
			foreach ( $created_ids as $cid ) {
				$wpdb->delete( $t_tt, array( 'id' => $cid ), array( '%d' ) );
			}
		}
	} );

	$t->test( 'GET /timetable supports teacher_id filter for admin/scheduler and isolates teacher role', function ( RowadTestRunner $t ) {
		$admin_id     = $t->userId( 'admin_rowad' );
		$scheduler_id = $t->userId( 'scheduler_rowad' );
		$t1_id        = $t->userId( 'teacher_rowad' );
		$t2_id        = $t->userId( 'teacher_science' );

		$adm_res = $t->restCall( $admin_id, 'GET', '/rowad/v1/timetable', array( 'teacher_id' => $t1_id ) );
		$t->assertSame( 200, $adm_res['status'] );
		$t->assertTrue( count( $adm_res['data'] ) > 0 );
		foreach ( $adm_res['data'] as $slot ) {
			$t->assertSame( $t1_id, (int) $slot['teacher_id'] );
		}

		$sch_res = $t->restCall( $scheduler_id, 'GET', '/rowad/v1/timetable', array( 'teacher_id' => $t2_id ) );
		$t->assertSame( 200, $sch_res['status'] );
		foreach ( $sch_res['data'] as $slot ) {
			$t->assertSame( $t2_id, (int) $slot['teacher_id'] );
		}

		// teacher_science trying to query teacher_rowad must still only receive teacher_science's slots.
		$t2_self = $t->restCall( $t2_id, 'GET', '/rowad/v1/timetable', array( 'teacher_id' => $t1_id ) );
		$t->assertSame( 200, $t2_self['status'] );
		foreach ( $t2_self['data'] as $slot ) {
			$t->assertSame( $t2_id, (int) $slot['teacher_id'], 'Teacher role must remain pinned to own timetable' );
		}
	} );

	$t->test( 'Teacher specialties catalog, filtering, assignment enforcement & auto-teacher timetable creation work end-to-end', function ( RowadTestRunner $t ) {
		global $wpdb;
		$admin_id     = $t->userId( 'admin_rowad' );
		$scheduler_id = $t->userId( 'scheduler_rowad' );
		$t_math_id    = $t->userId( 'teacher_rowad' );
		$t_sci_id     = $t->userId( 'teacher_science' );

		$orig_math_specs = get_user_meta( $t_math_id, Rowad_REST_Admin::META_TEACHER_SPECIALTIES, true );
		$orig_sci_specs  = get_user_meta( $t_sci_id, Rowad_REST_Admin::META_TEACHER_SPECIALTIES, true );
		$t_tt            = Rowad_Database::table( 'timetable' );
		$t_cs            = Rowad_Database::table( 'class_subjects' );
		$t_sub           = Rowad_Database::table( 'subjects' );
		$created_slot_id = 0;

		try {
			// 1. Canonical specialties catalog returns 9 entries.
			$specs_res = $t->restCall( $scheduler_id, 'GET', '/rowad/v1/specialties' );
			$t->assertSame( 200, $specs_res['status'] );
			$t->assertSame( 9, count( $specs_res['data'] ) );

			// 2. Pin specialties cleanly via REST endpoint & verify filtering.
			$set_math = $t->restCall( $admin_id, 'POST', "/rowad/v1/users/{$t_math_id}/specialty", array(
				'specialties'   => array( 'math' ),
				'teacher_track' => 'both',
			) );
			$t->assertSame( 200, $set_math['status'] );

			$set_sci = $t->restCall( $admin_id, 'POST', "/rowad/v1/users/{$t_sci_id}/specialty", array(
				'specialties'   => array( 'science' ),
				'teacher_track' => 'both',
			) );
			$t->assertSame( 200, $set_sci['status'] );

			$sci_teachers = $t->restCall( $scheduler_id, 'GET', '/rowad/v1/users', array(
				'role'      => 'school_teacher',
				'specialty' => 'science',
				'limit'     => 100,
			) );
			$t->assertSame( 200, $sci_teachers['status'] );
			$sci_ids = array_map( function ( $row ) { return (int) $row['id']; }, $sci_teachers['data'] );
			$t->assertTrue( in_array( $t_sci_id, $sci_ids, true ), 'Science filter should include teacher_science' );
			$t->assertTrue( ! in_array( $t_math_id, $sci_ids, true ), 'Science filter must exclude math-only teacher_rowad' );

			// 3. Enforce specialty_mismatch on /class-subjects when assigning a math teacher to a Science subject.
			$sci_assign = $wpdb->get_row(
				"SELECT cs.class_id, cs.subject_id FROM {$t_cs} cs INNER JOIN {$t_sub} s ON s.id = cs.subject_id WHERE s.code = 'SCI-5' LIMIT 1",
				ARRAY_A
			);
			$t->assertTrue( is_array( $sci_assign ), 'Expected a seeded SCI-5 assignment row' );
			$mismatch = $t->restCall( $scheduler_id, 'POST', '/rowad/v1/class-subjects', array(
				'class_id'   => (int) $sci_assign['class_id'],
				'subject_id' => (int) $sci_assign['subject_id'],
				'teacher_id' => $t_math_id,
			) );
			$t->assertSame( 400, $mismatch['status'], 'Assigning wrong-specialty teacher must return HTTP 400' );
			$t->assertSame( 'specialty_mismatch', $mismatch['data']['code'] ?? '' );

			// 4. POST /timetable without teacher_id automatically resolves the assigned teacher from class_subjects.
			$nat_cs = $wpdb->get_row(
				$wpdb->prepare( "SELECT class_id, subject_id FROM {$t_cs} WHERE teacher_id = %d LIMIT 1", $t_sci_id ),
				ARRAY_A
			);
			$t->assertTrue( is_array( $nat_cs ), 'Expected at least 1 class_subject for teacher_science' );

			$free_day    = -1;
			$free_period = -1;
			$busy_rows   = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT day_of_week, period_number FROM {$t_tt} WHERE teacher_id = %d OR class_id = %d",
					$t_sci_id,
					(int) $nat_cs['class_id']
				),
				ARRAY_A
			);
			$occupied = array();
			foreach ( (array) $busy_rows as $br ) {
				$occupied[ (int) $br['day_of_week'] . '_' . (int) $br['period_number'] ] = true;
			}
			for ( $d = 0; $d < 5 && $free_day < 0; $d++ ) {
				for ( $p = 1; $p <= 8; $p++ ) {
					if ( empty( $occupied[ $d . '_' . $p ] ) ) {
						$free_day    = $d;
						$free_period = $p;
						break;
					}
				}
			}
			$t->assertTrue( $free_day >= 0, 'Expected a free period 1..8 for auto-teacher test' );

			$auto_res = $t->restCall( $scheduler_id, 'POST', '/rowad/v1/timetable', array(
				'class_id'      => (int) $nat_cs['class_id'],
				'subject_id'    => (int) $nat_cs['subject_id'],
				'day_of_week'   => $free_day,
				'period_number' => $free_period,
			) );
			$t->assertSame( 200, $auto_res['status'], 'Timetable POST without teacher_id should auto-resolve teacher' );
			$saved_row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT id, teacher_id FROM {$t_tt} WHERE class_id = %d AND day_of_week = %d AND period_number = %d LIMIT 1",
					(int) $nat_cs['class_id'],
					$free_day,
					$free_period
				),
				ARRAY_A
			);
			$created_slot_id = (int) ( $saved_row['id'] ?? 0 );
			$saved_tid       = (int) ( $saved_row['teacher_id'] ?? 0 );
			$t->assertTrue( $created_slot_id > 0, 'Saved timetable slot should exist in DB' );
			$t->assertSame( $t_sci_id, $saved_tid, 'Auto-resolved teacher_id must match class_subjects teacher' );
		} finally {
			if ( $created_slot_id > 0 ) {
				$wpdb->delete( $t_tt, array( 'id' => $created_slot_id ), array( '%d' ) );
			}
			if ( empty( $orig_math_specs ) ) {
				delete_user_meta( $t_math_id, Rowad_REST_Admin::META_TEACHER_SPECIALTIES );
			} else {
				update_user_meta( $t_math_id, Rowad_REST_Admin::META_TEACHER_SPECIALTIES, $orig_math_specs );
			}
			if ( empty( $orig_sci_specs ) ) {
				delete_user_meta( $t_sci_id, Rowad_REST_Admin::META_TEACHER_SPECIALTIES );
			} else {
				update_user_meta( $t_sci_id, Rowad_REST_Admin::META_TEACHER_SPECIALTIES, $orig_sci_specs );
			}
		}
	} );
};
