<?php
/**
 * Public Submissions Security & School News Lifecycle Tests.
 */

return function ( RowadTestRunner $t ) {

	$t->test( 'Public submission enforces honeypot, required fields, 16KB cap & clean persistence', function ( RowadTestRunner $t ) {
		global $wpdb;
		$t_sub    = Rowad_Database::table( 'submissions' );
		$orig_ip  = $_SERVER['REMOTE_ADDR'] ?? null;
		$test_ip  = '198.51.100.77';
		$rl_key   = 'rowad_pub_rl_' . md5( $test_ip );
		$created_refs = array();

		$_SERVER['REMOTE_ADDR'] = $test_ip;
		delete_transient( $rl_key );

		try {
			// Honeypot triggered -> 400.
			$spam = $t->restCall( 0, 'POST', '/rowad/v1/public/submission', array(
				'form_type'      => 'contact',
				'applicant_name' => 'Bot',
				'phone'          => '0500000000',
				'website_url'    => 'https://spam.example.com',
			) );
			$t->assertSame( 400, $spam['status'], 'Honeypot field should reject submission' );

			// Missing required fields -> 400.
			$missing = $t->restCall( 0, 'POST', '/rowad/v1/public/submission', array(
				'form_type'      => 'admission',
				'track'          => 'international',
				'applicant_name' => '',
				'phone'          => '',
			) );
			$t->assertSame( 400, $missing['status'], 'Missing applicant_name/phone rejected' );

			// Payload > 16KB -> 400.
			$oversize = $t->restCall( 0, 'POST', '/rowad/v1/public/submission', array(
				'form_type'      => 'contact',
				'applicant_name' => 'Test User',
				'phone'          => '0551234567',
				'fields'         => array( 'message' => str_repeat( 'A', 17000 ) ),
			) );
			$t->assertSame( 400, $oversize['status'], 'Payload exceeding 16KB rejected' );

			// Valid admission submission -> 200 with REG-YYYY- ref_code.
			$valid = $t->restCall( 0, 'POST', '/rowad/v1/public/submission', array(
				'form_type'      => 'admission',
				'track'          => 'national',
				'applicant_name' => '__UNIT_TEST_APPLICANT__',
				'phone'          => '0559998887',
				'email'          => 'unit.test@example.com',
				'fields'         => array( 'student_name' => 'طالب اختبار', 'grade' => 'الأول الابتدائي' ),
			) );
			$t->assertSame( 200, $valid['status'] );
			$t->assertTrue( true === $valid['data']['saved'] );
			$ref = (string) $valid['data']['ref_code'];
			$t->assertTrue( 0 === strpos( $ref, 'REG-' . gmdate( 'Y' ) . '-' ), 'Expected REG-YYYY- prefix' );
			$created_refs[] = $ref;

			$db_row = $wpdb->get_row( $wpdb->prepare( "SELECT form_type, track, status FROM {$t_sub} WHERE ref_code = %s", $ref ), ARRAY_A );
			$t->assertTrue( is_array( $db_row ) );
			$t->assertSame( 'admission', $db_row['form_type'] );
			$t->assertSame( 'national', $db_row['track'] );
			$t->assertSame( 'new', $db_row['status'] );
		} finally {
			foreach ( $created_refs as $ref ) {
				$wpdb->delete( $t_sub, array( 'ref_code' => $ref ), array( '%s' ) );
			}
			delete_transient( $rl_key );
			if ( null === $orig_ip ) {
				unset( $_SERVER['REMOTE_ADDR'] );
			} else {
				$_SERVER['REMOTE_ADDR'] = $orig_ip;
			}
		}
	} );

	$t->test( 'School News CRUD enforces admin role, public query visibility & soft-trash', function ( RowadTestRunner $t ) {
		global $wpdb;
		$admin_id   = $t->userId( 'admin_rowad' );
		$teacher_id = $t->userId( 'teacher_rowad' );
		$affairs_id = $t->userId( 'affairs_rowad' );

		$t_audit      = Rowad_Database::table( 'audit_log' );
		$max_audit_id = (int) $wpdb->get_var( "SELECT COALESCE(MAX(id), 0) FROM {$t_audit}" );
		$post_id      = 0;

		try {
			// Non-admin blocked.
			$t_res = $t->restCall( $teacher_id, 'POST', '/rowad/v1/admin/news', array(
				'title'   => 'Unauthorized',
				'content' => 'Test',
			) );
			$t->assertSame( 403, $t_res['status'], 'Teacher blocked from creating news' );

			$a_res = $t->restCall( $affairs_id, 'POST', '/rowad/v1/admin/news', array(
				'title'   => 'Unauthorized',
				'content' => 'Test',
			) );
			$t->assertSame( 403, $a_res['status'], 'Student Affairs blocked from creating news' );

			// Admin creates news post.
			$created = $t->restCall( $admin_id, 'POST', '/rowad/v1/admin/news', array(
				'title'    => '__UNIT_TEST_NEWS_ARTICLE__',
				'track'    => 'national',
				'category' => 'إعلان اختبار',
				'status'   => 'publish',
				'content'  => 'محتوى تجريبي لاختبار وحدة الأخبار المدرسية.',
			) );
			$t->assertSame( 201, $created['status'] );
			$post_id = (int) $created['data']['item']['id'];
			$t->assertTrue( $post_id > 0 );

			// Listed in admin/news & rowad_get_news_items().
			$list = $t->restCall( $admin_id, 'GET', '/rowad/v1/admin/news', array( 'track' => 'national' ) );
			$t->assertSame( 200, $list['status'] );
			$ids = array_map( function ( $it ) { return (int) $it['id']; }, $list['data']['items'] );
			$t->assertContains( $post_id, $ids, 'Created news should appear in admin/news list' );

			$pub_items = rowad_get_news_items( 'national', 20 );
			$pub_titles = array_map( function ( $it ) { return $it['title'] ?? ''; }, $pub_items );
			$t->assertContains( '__UNIT_TEST_NEWS_ARTICLE__', $pub_titles, 'Published news appears in rowad_get_news_items' );

			// Update title.
			$updated = $t->restCall( $admin_id, 'POST', "/rowad/v1/admin/news/{$post_id}", array(
				'title'   => '__UNIT_TEST_NEWS_UPDATED__',
				'track'   => 'national',
				'status'  => 'publish',
				'content' => 'محتوى محدث.',
			) );
			$t->assertSame( 200, $updated['status'] );
			$t->assertSame( '__UNIT_TEST_NEWS_UPDATED__', $updated['data']['item']['title'] );

			// Soft delete moves to trash.
			$deleted = $t->restCall( $admin_id, 'DELETE', "/rowad/v1/admin/news/{$post_id}" );
			$t->assertSame( 200, $deleted['status'] );
			$t->assertSame( 'trash', get_post_status( $post_id ), 'DELETE /admin/news/{id} should soft-trash post' );
		} finally {
			if ( $post_id > 0 ) {
				wp_delete_post( $post_id, true );
			}
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$t_audit} WHERE id > %d AND entity_type = %s AND entity_id = %d",
					$max_audit_id,
					'post',
					$post_id
				)
			);
		}
	} );
};
