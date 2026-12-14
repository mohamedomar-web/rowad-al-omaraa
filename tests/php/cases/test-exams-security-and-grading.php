<?php
/**
 * Online Exams Tests: Assignment Ownership, No Answer Leakage, Full-Answer Enforcement, Auto & Manual Grading.
 */

return function ( RowadTestRunner $t ) {

	$t->test( 'Exam ownership, zero-leakage start, completeness check, auto-grading & manual essay sync', function ( RowadTestRunner $t ) {
		global $wpdb;
		$t1_id  = $t->userId( 'teacher_rowad' );
		$t2_id  = $t->userId( 'teacher_science' );
		$stu_id = $t->userId( 'student_rowad' );

		$t_sp  = Rowad_Database::table( 'student_profiles' );
		$t_sub = Rowad_Database::table( 'subjects' );
		$t_ex  = Rowad_Database::table( 'exams' );
		$t_q   = Rowad_Database::table( 'exam_questions' );
		$t_att = Rowad_Database::table( 'exam_attempts' );
		$t_ans = Rowad_Database::table( 'exam_answers' );
		$t_grd = Rowad_Database::table( 'grades' );

		$nat_class_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT class_id FROM {$t_sp} WHERE user_id = %d", $stu_id ) );
		$math_sub_id  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t_sub} WHERE code = %s", 'MATH-5' ) );
		$t->assertTrue( $nat_class_id > 0 && $math_sub_id > 0, 'Base class NAT-G5 and MATH-5 must exist' );

		$exam_id    = 0;
		$attempt_id = 0;

		try {
			// 1. teacher_science does NOT own MATH-5 in NAT-G5 -> 403.
			$unassigned = $t->restCall( $t2_id, 'POST', '/rowad/v1/exams', array(
				'title'      => '__UNIT_TEST_UNAUTHORIZED_EXAM__',
				'class_id'   => $nat_class_id,
				'subject_id' => $math_sub_id,
				'exam_date'  => current_time( 'Y-m-d' ),
				'start_time' => '00:00',
				'end_time'   => '23:59',
				'status'     => 'draft',
			) );
			$t->assertSame( 403, $unassigned['status'], 'Teacher cannot create exam for unassigned subject' );

			// 2. teacher_rowad creates draft exam for MATH-5.
			$created = $t->restCall( $t1_id, 'POST', '/rowad/v1/exams', array(
				'title'            => '__UNIT_TEST_MATH_EXAM__',
				'class_id'         => $nat_class_id,
				'subject_id'       => $math_sub_id,
				'exam_type'        => 'quiz',
				'exam_date'        => current_time( 'Y-m-d' ),
				'start_time'       => '00:00',
				'end_time'         => '23:59',
				'duration_minutes' => 20,
				'status'           => 'draft',
			) );
			$t->assertSame( 200, $created['status'] );
			$exam_id = (int) $created['data']['id'];
			$t->assertTrue( $exam_id > 0 );

			// 3. Cannot publish an empty exam (0 questions).
			$pub_empty = $t->restCall( $t1_id, 'POST', "/rowad/v1/exams/{$exam_id}/status", array( 'status' => 'published' ) );
			$t->assertSame( 400, $pub_empty['status'], 'Cannot publish exam with 0 questions' );

			// 4. Add MCQ (4 pts), True/False (2 pts), Essay (4 pts).
			$q1 = $t->restCall( $t1_id, 'POST', "/rowad/v1/exams/{$exam_id}/questions", array(
				'question_type'  => 'mcq',
				'question_text'  => '2 + 3 = ?',
				'options'        => array( '4', '5', '6', '7' ),
				'correct_answer' => '5',
				'marks'          => 4,
			) );
			$t->assertSame( 200, $q1['status'] );

			$q2 = $t->restCall( $t1_id, 'POST', "/rowad/v1/exams/{$exam_id}/questions", array(
				'question_type'  => 'true_false',
				'question_text'  => '10 is greater than 20.',
				'correct_answer' => 'False',
				'marks'          => 2,
			) );
			$t->assertSame( 200, $q2['status'] );

			$q3 = $t->restCall( $t1_id, 'POST', "/rowad/v1/exams/{$exam_id}/questions", array(
				'question_type' => 'essay',
				'question_text' => 'Explain how to find the area of a square.',
				'marks'         => 4,
			) );
			$t->assertSame( 200, $q3['status'] );

			// Other teacher cannot view questions -> 403.
			$other_q = $t->restCall( $t2_id, 'GET', "/rowad/v1/exams/{$exam_id}/questions" );
			$t->assertSame( 403, $other_q['status'], 'Non-owning teacher blocked from exam questions' );

			// Publish exam.
			$pub_ok = $t->restCall( $t1_id, 'POST', "/rowad/v1/exams/{$exam_id}/status", array( 'status' => 'published' ) );
			$t->assertSame( 200, $pub_ok['status'] );
			$t->assertSame( 'published', $pub_ok['data']['status'] );

			// 5. Student starts exam -> MUST NOT leak correct_answer anywhere in payload.
			$started = $t->restCall( $stu_id, 'POST', "/rowad/v1/exams/{$exam_id}/start" );
			$t->assertSame( 200, $started['status'] );
			$attempt_id = (int) $started['data']['attempt_id'];
			$t->assertTrue( $attempt_id > 0 );
			$serialized = wp_json_encode( $started['data'] );
			$t->assertNotContains( 'correct_answer', $serialized, 'correct_answer must never leak to student' );

			$questions = $started['data']['questions'];
			$t->assertSame( 3, count( $questions ) );
			$qid_mcq   = (int) $questions[0]['id'];
			$qid_tf    = (int) $questions[1]['id'];
			$qid_essay = (int) $questions[2]['id'];

			// 6. Incomplete submission while timer is active -> HTTP 422.
			$incomplete = $t->restCall( $stu_id, 'POST', "/rowad/v1/exams/{$exam_id}/submit", array(
				'answers' => array(
					$qid_mcq => '5',
					$qid_tf  => 'False',
					// Essay intentionally omitted
				),
			) );
			$t->assertSame( 422, $incomplete['status'], 'Incomplete exam answers rejected before timer expiry' );

			// 7. Complete submission: MCQ right (+4), TF wrong (+0), Essay provided.
			$submitted = $t->restCall( $stu_id, 'POST', "/rowad/v1/exams/{$exam_id}/submit", array(
				'answers' => array(
					$qid_mcq   => '5',
					$qid_tf    => 'True',
					$qid_essay => 'Multiply side length by itself.',
				),
			) );
			$t->assertSame( 200, $submitted['status'] );
			$t->assertEquals( 4.0, (float) $submitted['data']['auto_score'] );
			$t->assertSame( 'submitted', $submitted['data']['status'] );
			$t->assertTrue( true === $submitted['data']['needs_review'] );

			// 8. Duplicate submission -> 409.
			$dup = $t->restCall( $stu_id, 'POST', "/rowad/v1/exams/{$exam_id}/submit", array(
				'answers' => array( $qid_mcq => '5', $qid_tf => 'True', $qid_essay => 'retry' ),
			) );
			$t->assertSame( 409, $dup['status'], 'Duplicate exam submission blocked' );

			// 9. Manual essay grading -> total_score = 7.5, status = graded, synced to wp_rao_grades.
			$graded = $t->restCall( $t1_id, 'POST', "/rowad/v1/attempts/{$attempt_id}/grade", array(
				'teacher_feedback' => 'Clear explanation.',
				'grades'           => array(
					array(
						'question_id'   => $qid_essay,
						'awarded_marks' => 3.5,
						'teacher_note'  => 'Well done',
					),
				),
			) );
			$t->assertSame( 200, $graded['status'] );
			$t->assertEquals( 4.0, (float) $graded['data']['auto_score'] );
			$t->assertEquals( 3.5, (float) $graded['data']['manual_score'] );
			$t->assertEquals( 7.5, (float) $graded['data']['total_score'] );
			$t->assertSame( 'graded', $graded['data']['status'] );

			$synced_grade = $wpdb->get_row(
				$wpdb->prepare( "SELECT score, max_score FROM {$t_grd} WHERE exam_id = %d AND student_user_id = %d", $exam_id, $stu_id ),
				ARRAY_A
			);
			$t->assertTrue( is_array( $synced_grade ), 'Grade record should be synced into wp_rao_grades' );
			$t->assertEquals( 7.5, (float) $synced_grade['score'] );
			$t->assertEquals( 10.0, (float) $synced_grade['max_score'] );
		} finally {
			if ( $exam_id > 0 ) {
				$wpdb->delete( $t_grd, array( 'exam_id' => $exam_id ), array( '%d' ) );
				if ( $attempt_id > 0 ) {
					$wpdb->delete( $t_ans, array( 'attempt_id' => $attempt_id ), array( '%d' ) );
				}
				$wpdb->delete( $t_att, array( 'exam_id' => $exam_id ), array( '%d' ) );
				$wpdb->delete( $t_q, array( 'exam_id' => $exam_id ), array( '%d' ) );
				$wpdb->delete( $t_ex, array( 'id' => $exam_id ), array( '%d' ) );
			}
		}
	} );
};
