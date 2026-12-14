<?php
/**
 * Admin Portal Pagination & Backward-Compatibility Tests (`/users`, `/parent-links`).
 */

return function ( RowadTestRunner $t ) {

	$t->test( 'GET /users supports server-side pagination and preserves unpaginated array mode', function ( RowadTestRunner $t ) {
		$admin_id = $t->userId( 'admin_rowad' );

		$paged = $t->restCall( $admin_id, 'GET', '/rowad/v1/users', array(
			'page'     => 1,
			'per_page' => 12,
		) );
		$t->assertSame( 200, $paged['status'] );
		$t->assertSame( 12, count( $paged['data']['items'] ) );
		$t->assertTrue( (int) $paged['data']['total'] >= 1500, 'Expected >= 1500 total users' );
		$t->assertTrue( (int) $paged['data']['total_pages'] > 100 );

		$search_par = $t->restCall( $admin_id, 'GET', '/rowad/v1/users', array(
			'page'     => 1,
			'per_page' => 12,
			'role'     => 'school_parent',
			'q'        => 'par_0001',
		) );
		$t->assertSame( 200, $search_par['status'] );
		$t->assertSame( 1, (int) $search_par['data']['total'] );
		$t->assertSame( 'par_0001', $search_par['data']['items'][0]['username'] );

		// Legacy unpaginated call used by mountUserPicker & Scheduler portal.
		$teachers = $t->restCall( $admin_id, 'GET', '/rowad/v1/users', array(
			'role'  => 'school_teacher',
			'limit' => 50,
		) );
		$t->assertSame( 200, $teachers['status'] );
		$t->assertTrue( is_array( $teachers['data'] ) && isset( $teachers['data'][0]['id'] ), 'Unpaginated /users must return indexed array' );
		$t->assertTrue( count( $teachers['data'] ) >= 12 );
	} );

	$t->test( 'GET /parent-links supports server-side pagination and search by student code', function ( RowadTestRunner $t ) {
		$admin_id = $t->userId( 'admin_rowad' );

		$paged = $t->restCall( $admin_id, 'GET', '/rowad/v1/parent-links', array(
			'page'     => 1,
			'per_page' => 12,
		) );
		$t->assertSame( 200, $paged['status'] );
		$t->assertSame( 12, count( $paged['data']['items'] ) );
		$t->assertTrue( (int) $paged['data']['total'] >= 1000, 'Expected >= 1000 parent links' );

		$search = $t->restCall( $admin_id, 'GET', '/rowad/v1/parent-links', array(
			'page'     => 1,
			'per_page' => 12,
			'q'        => 'RAO-2026-1001',
		) );
		$t->assertSame( 200, $search['status'] );
		$t->assertSame( 1, (int) $search['data']['total'] );
		$t->assertSame( 'RAO-2026-1001', $search['data']['items'][0]['student_code'] );
	} );

	$t->test( 'GET /users supports class_id drill-down & role_group=staff filtering', function ( RowadTestRunner $t ) {
		global $wpdb;
		$admin_id  = $t->userId( 'admin_rowad' );
		$t_sp      = Rowad_Database::table( 'student_profiles' );
		$sample    = $wpdb->get_row( "SELECT class_id, COUNT(*) AS cnt FROM {$t_sp} WHERE class_id > 0 GROUP BY class_id ORDER BY cnt DESC LIMIT 1", ARRAY_A );
		$class_id  = (int) ( $sample['class_id'] ?? 0 );
		$class_cnt = (int) ( $sample['cnt'] ?? 0 );
		$t->assertTrue( $class_id > 0 && $class_cnt > 0, 'Expected at least one seeded class with students' );

		$by_class = $t->restCall( $admin_id, 'GET', '/rowad/v1/users', array(
			'role'     => 'school_student',
			'class_id' => $class_id,
			'page'     => 1,
			'per_page' => 10,
		) );
		$t->assertSame( 200, $by_class['status'] );
		$t->assertSame( $class_cnt, (int) $by_class['data']['total'] );
		$t->assertTrue( count( $by_class['data']['items'] ) > 0 );
		foreach ( $by_class['data']['items'] as $stu ) {
			$t->assertSame( 'school_student', $stu['role'] );
			$t->assertSame( $class_id, (int) $stu['profile']['class_id'] );
		}

		$staff = $t->restCall( $admin_id, 'GET', '/rowad/v1/users', array(
			'role_group' => 'staff',
			'page'       => 1,
			'per_page'   => 20,
		) );
		$t->assertSame( 200, $staff['status'] );
		$t->assertTrue( (int) $staff['data']['total'] >= 15, 'Expected >= 15 staff users' );
		foreach ( $staff['data']['items'] as $member ) {
			$t->assertTrue( ! in_array( $member['role'], array( 'school_student', 'school_parent' ), true ), 'Staff group must exclude students & parents' );
		}
	} );

	$t->test( 'GET /classes, /subjects, /class-subjects support paginated mode and keep unpaginated array mode, and /admin/overview returns role counts', function ( RowadTestRunner $t ) {
		delete_transient( Rowad_REST_Admin::ADMIN_OVERVIEW_TRANSIENT );
		$admin_id = $t->userId( 'admin_rowad' );

		$overview = $t->restCall( $admin_id, 'GET', '/rowad/v1/admin/overview' );
		$t->assertSame( 200, $overview['status'] );
		$t->assertTrue( isset( $overview['data']['students'], $overview['data']['staff'], $overview['data']['parents'], $overview['data']['links'], $overview['data']['teachers'], $overview['data']['classes'] ) );
		$t->assertTrue( (int) $overview['data']['students'] >= 1000 );
		$t->assertTrue( (int) $overview['data']['links'] >= 1000 );

		$cls_paged = $t->restCall( $admin_id, 'GET', '/rowad/v1/classes', array(
			'page'     => 1,
			'per_page' => 5,
		) );
		$t->assertSame( 200, $cls_paged['status'] );
		$t->assertSame( 5, count( $cls_paged['data']['items'] ) );
		$t->assertTrue( (int) $cls_paged['data']['total'] >= 40 );

		$cls_flat = $t->restCall( $admin_id, 'GET', '/rowad/v1/classes' );
		$t->assertSame( 200, $cls_flat['status'] );
		$t->assertTrue( isset( $cls_flat['data'][0]['id'] ), 'Unpaginated /classes must return indexed array' );

		$sub_paged = $t->restCall( $admin_id, 'GET', '/rowad/v1/subjects', array(
			'page'     => 1,
			'per_page' => 5,
		) );
		$t->assertSame( 200, $sub_paged['status'] );
		$t->assertSame( 5, count( $sub_paged['data']['items'] ) );
		$t->assertTrue( (int) $sub_paged['data']['total'] >= 10 );

		$asg_paged = $t->restCall( $admin_id, 'GET', '/rowad/v1/class-subjects', array(
			'page'     => 1,
			'per_page' => 5,
		) );
		$t->assertSame( 200, $asg_paged['status'] );
		$t->assertSame( 5, count( $asg_paged['data']['items'] ) );
		$t->assertTrue( (int) $asg_paged['data']['total'] >= 10 );
	} );
};
