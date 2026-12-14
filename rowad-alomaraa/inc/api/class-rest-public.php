<?php
/**
 * Public Forms REST API (Admissions, Contact Messages, Employment Applications).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rowad_REST_Public extends Rowad_REST_Base {

	public static function register() {
		register_rest_route( self::NS, '/public/submission', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'handle_submission' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( self::NS, '/admin/submissions', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'list_submissions' ),
			'permission_callback' => function () {
				return self::check_roles( array( Rowad_Roles::ROLE_ADMIN ) );
			},
		) );
	}

	public static function handle_submission( WP_REST_Request $req ) {
		global $wpdb;

		if ( ! empty( $req->get_param( 'website_url' ) ) || ! empty( $req->get_param( 'hp_field' ) ) ) {
			return new WP_Error( 'spam_detected', 'تم رفض الطلب.', array( 'status' => 400 ) );
		}

		$ip     = sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? 'unknown' ) );
		$rl_key = 'rowad_pub_rl_' . md5( $ip );
		$hits   = (int) get_transient( $rl_key );
		if ( $hits >= 8 ) {
			return new WP_Error( 'rate_limited', 'تم تجاوز الحد المسموح للإرسال، يرجى المحاولة بعد دقائق.', array( 'status' => 429 ) );
		}

		$form_type = sanitize_key( (string) $req->get_param( 'form_type' ) );
		if ( ! in_array( $form_type, array( 'admission', 'contact', 'employment' ), true ) ) {
			$form_type = 'contact';
		}

		$track          = self::sanitize_track( (string) $req->get_param( 'track' ) );
		$applicant_name = sanitize_text_field( (string) $req->get_param( 'applicant_name' ) );
		$phone          = sanitize_text_field( (string) $req->get_param( 'phone' ) );
		$email          = sanitize_email( (string) $req->get_param( 'email' ) );
		$fields         = $req->get_param( 'fields' );

		if ( '' === $applicant_name || '' === $phone ) {
			return new WP_Error(
				'missing_fields',
				( 'international' === $track ) ? 'Please fill in all required fields.' : 'يرجى تعبئة الحقول المطلوبة.',
				array( 'status' => 400 )
			);
		}

		set_transient( $rl_key, $hits + 1, 600 );

		$clean_fields = array();
		if ( is_array( $fields ) ) {
			foreach ( $fields as $k => $v ) {
				$key = sanitize_key( (string) $k );
				if ( is_array( $v ) ) {
					$clean_fields[ $key ] = array_map( 'sanitize_text_field', $v );
				} else {
					$clean_fields[ $key ] = sanitize_textarea_field( (string) $v );
				}
			}
		}

		$payload_json = wp_json_encode( $clean_fields );
		if ( strlen( (string) $payload_json ) > 16384 ) {
			return new WP_Error( 'payload_too_large', 'حجم البيانات المرسلة يتجاوز الحد المسموح.', array( 'status' => 400 ) );
		}

		$t_sub    = Rowad_Database::table( 'submissions' );
		$prefix   = ( 'admission' === $form_type ) ? 'REG' : ( ( 'employment' === $form_type ) ? 'JOB' : 'MSG' );
		$ref_code = Rowad_REST_Student_Affairs::generate_unique_code( $t_sub, 'ref_code', $prefix . '-' . gmdate( 'Y' ) . '-' );

		$inserted = $wpdb->insert(
			$t_sub,
			array(
				'ref_code'       => $ref_code,
				'form_type'      => $form_type,
				'track'          => $track,
				'applicant_name' => $applicant_name,
				'phone'          => $phone,
				'email'          => $email,
				'payload_json'   => $payload_json,
				'status'         => 'new',
			)
		);
		if ( false === $inserted ) {
			return new WP_Error( 'db_error', 'تعذر حفظ الطلب في قاعدة البيانات، يرجى المحاولة لاحقاً.', array( 'status' => 500 ) );
		}

		return rest_ensure_response(
			array(
				'saved'          => true,
				'ref_code'       => $ref_code,
				'form_type'      => $form_type,
				'applicant_name' => $applicant_name,
				'phone'          => $phone,
				'email'          => $email,
				'fields'         => $clean_fields,
				'created_at'     => current_time( 'mysql' ),
			)
		);
	}

	public static function list_submissions() {
		global $wpdb;
		$t_sub = Rowad_Database::table( 'submissions' );
		$rows  = $wpdb->get_results( "SELECT * FROM {$t_sub} ORDER BY id DESC LIMIT 100", ARRAY_A );
		return rest_ensure_response( $rows ? $rows : array() );
	}
}
