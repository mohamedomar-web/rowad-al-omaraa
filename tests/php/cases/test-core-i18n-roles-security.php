<?php
/**
 * Core Tests: Database Schema, I18n Track Precedence, Roles, SVG Sanitizer & Access Control.
 */

return function ( RowadTestRunner $t ) {

	$t->test( 'All 21 wp_rao_* custom tables exist in MySQL', function ( RowadTestRunner $t ) {
		global $wpdb;
		$tables = Rowad_Database::all_table_names();
		$t->assertSame( 21, count( $tables ), 'Expected 21 custom table definitions' );
		foreach ( $tables as $name ) {
			$full = Rowad_Database::table( $name );
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $full ) );
			$t->assertSame( $full, $found, "Table {$full} should exist" );
		}
	} );

	$t->test( 'Rowad_I18n track precedence (query > cookie > default) & track meta', function ( RowadTestRunner $t ) {
		$orig_get    = $_GET;
		$orig_cookie = $_COOKIE;
		try {
			unset( $_GET['track'], $_COOKIE['rowad_track'] );
			$t->assertSame( 'national', Rowad_I18n::get_track(), 'Default track' );
			$t->assertSame( 'ar', Rowad_I18n::get_lang(), 'Default lang' );

			$_COOKIE['rowad_track'] = 'international';
			$t->assertSame( 'international', Rowad_I18n::get_track(), 'Cookie track' );
			$t->assertSame( 'en', Rowad_I18n::get_lang(), 'Cookie lang' );

			$_GET['track'] = 'national';
			$t->assertSame( 'national', Rowad_I18n::get_track(), 'Query param overrides cookie' );

			$_GET['track'] = 'invalid_track_xyz';
			$t->assertSame( 'international', Rowad_I18n::get_track(), 'Invalid query falls back to valid cookie' );

			$_COOKIE['rowad_track'] = 'bad';
			$t->assertSame( 'national', Rowad_I18n::get_track(), 'Invalid query & cookie falls back to national' );

			$nat_meta = Rowad_I18n::get_track_meta( 'national' );
			$int_meta = Rowad_I18n::get_track_meta( 'international' );
			$t->assertSame( '#0C7177', $nat_meta['brand_hex'] );
			$t->assertSame( '#74256D', $int_meta['brand_hex'] );
			$t->assertSame( 'rtl', $nat_meta['dir'] );
		} finally {
			$_GET    = $orig_get;
			$_COOKIE = $orig_cookie;
		}
	} );

	$t->test( 'Rowad_Roles registers all 7 roles and maps primary role + portal routes', function ( RowadTestRunner $t ) {
		$expected = array(
			Rowad_Roles::ROLE_ADMIN           => array( 'admin_rowad', 'portal-admin' ),
			Rowad_Roles::ROLE_SCHEDULER       => array( 'scheduler_rowad', 'portal-scheduler' ),
			Rowad_Roles::ROLE_STUDENT_AFFAIRS => array( 'affairs_rowad', 'portal-student-affairs' ),
			Rowad_Roles::ROLE_TEACHER         => array( 'teacher_rowad', 'portal-teacher' ),
			Rowad_Roles::ROLE_STUDENT         => array( 'student_rowad', 'portal-student' ),
			Rowad_Roles::ROLE_PARENT          => array( 'parent_rowad', 'portal-parent' ),
			Rowad_Roles::ROLE_BUS_DRIVER      => array( 'driver_rowad', 'portal-bus' ),
		);

		foreach ( $expected as $role => $info ) {
			$t->assertTrue( null !== get_role( $role ), "Role {$role} should be registered" );
			$user = get_user_by( 'login', $info[0] );
			$t->assertTrue( $user instanceof WP_User, "Demo user {$info[0]} should exist" );
			$t->assertSame( $role, Rowad_Roles::get_user_primary_role( $user ) );
			$t->assertSame( $info[1], Rowad_Roles::get_user_portal_route( $user ) );
		}

		// WP administrator should resolve to school_admin portal.
		$wp_admin = get_user_by( 'login', 'mohammad' );
		if ( $wp_admin ) {
			$t->assertSame( Rowad_Roles::ROLE_ADMIN, Rowad_Roles::get_user_primary_role( $wp_admin ) );
			$t->assertSame( 'portal-admin', Rowad_Roles::get_user_portal_route( $wp_admin ) );
		}
	} );

	$t->test( 'rowad_kses_svg preserves safe SVG geometry and strips XSS vectors', function ( RowadTestRunner $t ) {
		$dirty = '<svg viewBox="0 0 24 24" onload="alert(1)"><script>alert(2)</script><path d="M0 0h24" onclick="evil()"/></svg>';
		$clean = rowad_kses_svg( $dirty );
		$t->assertContains( '<svg', $clean );
		$t->assertContains( '<path', $clean );
		$t->assertContains( 'd="M0 0h24"', $clean );
		$t->assertNotContains( '<script', $clean );
		$t->assertNotContains( 'onload', $clean );
		$t->assertNotContains( 'onclick', $clean );

		$foreign = rowad_kses_svg( '<svg><foreignObject><body>XSS</body></foreignObject></svg>' );
		$t->assertNotContains( 'foreignObject', $foreign );
		$t->assertNotContains( '<body>', $foreign );
	} );

	$t->test( 'Rowad_REST_Base::check_roles enforces 401 logged-out, 403 wrong role, true allowed role', function ( RowadTestRunner $t ) {
		wp_set_current_user( 0 );
		$r1 = Rowad_REST_Base::check_roles( array( Rowad_Roles::ROLE_ADMIN ) );
		$t->assertTrue( is_wp_error( $r1 ), 'Logged out should return WP_Error' );
		$t->assertSame( 401, $r1->get_error_data()['status'] );

		wp_set_current_user( $t->userId( 'student_rowad' ) );
		$r2 = Rowad_REST_Base::check_roles( array( Rowad_Roles::ROLE_ADMIN ) );
		$t->assertTrue( is_wp_error( $r2 ), 'Wrong role should return WP_Error' );
		$t->assertSame( 403, $r2->get_error_data()['status'] );

		wp_set_current_user( $t->userId( 'admin_rowad' ) );
		$r3 = Rowad_REST_Base::check_roles( array( Rowad_Roles::ROLE_ADMIN ) );
		$t->assertTrue( true === $r3, 'Permitted role should return true' );
	} );

	$t->test( 'Rowad_REST_Base::can_view_student enforces strict ownership isolation', function ( RowadTestRunner $t ) {
		$stu_nat   = $t->userId( 'student_rowad' );
		$stu_int   = $t->userId( 'student_intl' );
		$stu_bulk  = $t->userId( 'stu_0001' );
		$parent    = $t->userId( 'parent_rowad' );
		$teacher   = $t->userId( 'teacher_rowad' );
		$admin     = $t->userId( 'admin_rowad' );
		$affairs   = $t->userId( 'affairs_rowad' );

		wp_set_current_user( $stu_nat );
		$t->assertTrue( Rowad_REST_Base::can_view_student( $stu_nat ), 'Student views self' );
		$t->assertFalse( Rowad_REST_Base::can_view_student( $stu_int ), 'Student blocked from sibling/other' );

		wp_set_current_user( $parent );
		$t->assertTrue( Rowad_REST_Base::can_view_student( $stu_nat ), 'Parent views linked child 1' );
		$t->assertTrue( Rowad_REST_Base::can_view_student( $stu_int ), 'Parent views linked child 2' );
		$t->assertFalse( Rowad_REST_Base::can_view_student( $stu_bulk ), 'Parent blocked from unrelated student' );

		wp_set_current_user( $teacher );
		$t->assertTrue( Rowad_REST_Base::can_view_student( $stu_nat ), 'Teacher views student in assigned class' );

		wp_set_current_user( $admin );
		$t->assertTrue( Rowad_REST_Base::can_view_student( $stu_bulk ), 'Admin views any student' );

		wp_set_current_user( $affairs );
		$t->assertTrue( Rowad_REST_Base::can_view_student( $stu_bulk ), 'Student Affairs views any student' );
	} );
};
