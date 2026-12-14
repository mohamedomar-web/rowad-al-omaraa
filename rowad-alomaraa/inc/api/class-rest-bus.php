<?php
/**
 * Live Bus GPS Tracking & Student Boarding REST API.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rowad_REST_Bus extends Rowad_REST_Base {

	public static function register() {
		$driver_perm = function () {
			return self::check_roles( array( Rowad_Roles::ROLE_BUS_DRIVER, Rowad_Roles::ROLE_ADMIN ) );
		};

		register_rest_route( self::NS, '/buses/my-bus', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_my_bus' ),
			'permission_callback' => $driver_perm,
		) );

		register_rest_route( self::NS, '/buses/(?P<id>\d+)/trip', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'update_trip_status' ),
			'permission_callback' => $driver_perm,
		) );

		register_rest_route( self::NS, '/buses/(?P<id>\d+)/location', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'update_location' ),
			'permission_callback' => $driver_perm,
		) );

		register_rest_route( self::NS, '/buses/(?P<id>\d+)/boarding', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'update_boarding' ),
			'permission_callback' => $driver_perm,
		) );

		register_rest_route( self::NS, '/buses/student/(?P<id>\d+)/live', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_student_live_bus' ),
			'permission_callback' => function ( WP_REST_Request $req ) {
				$perm = self::check_roles( array(
					Rowad_Roles::ROLE_ADMIN,
					Rowad_Roles::ROLE_PARENT,
					Rowad_Roles::ROLE_STUDENT,
				) );
				if ( is_wp_error( $perm ) ) {
					return $perm;
				}
				if ( ! self::can_view_student( (int) $req['id'] ) ) {
					return new WP_Error( 'forbidden', 'غير مصرح لك بتتبع حافلة هذا الطالب.', array( 'status' => 403 ) );
				}
				return true;
			},
		) );
	}

	private static function can_drive_bus( $bus_id ) {
		global $wpdb;
		if ( Rowad_Roles::ROLE_ADMIN === Rowad_Roles::get_user_primary_role() ) {
			return true;
		}
		$t_buses   = Rowad_Database::table( 'buses' );
		$driver_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT driver_user_id FROM {$t_buses} WHERE id = %d", (int) $bus_id ) );
		return $driver_id === get_current_user_id();
	}

	public static function get_my_bus( WP_REST_Request $req ) {
		global $wpdb;
		$t_buses = Rowad_Database::table( 'buses' );
		$t_sp    = Rowad_Database::table( 'student_profiles' );
		$t_cl    = Rowad_Database::table( 'classes' );
		$t_logs  = Rowad_Database::table( 'bus_student_logs' );

		$bus_id = (int) $req->get_param( 'bus_id' );
		if ( $bus_id > 0 ) {
			if ( ! self::can_drive_bus( $bus_id ) ) {
				return new WP_Error( 'forbidden', 'غير مصرح لك بعرض بيانات هذه الحافلة.', array( 'status' => 403 ) );
			}
			$bus = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_buses} WHERE id = %d", $bus_id ), ARRAY_A );
		} else {
			$bus = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_buses} WHERE driver_user_id = %d LIMIT 1", get_current_user_id() ), ARRAY_A );
			if ( ! $bus && Rowad_Roles::ROLE_ADMIN === Rowad_Roles::get_user_primary_role() ) {
				$bus = $wpdb->get_row( "SELECT * FROM {$t_buses} ORDER BY id ASC LIMIT 1", ARRAY_A );
			}
		}

		if ( ! $bus ) {
			return rest_ensure_response( array( 'bus' => null, 'passengers' => array() ) );
		}

		$bus['waypoints'] = $bus['route_waypoints_json'] ? json_decode( $bus['route_waypoints_json'], true ) : array();
		unset( $bus['route_waypoints_json'] );

		$today       = current_time( 'Y-m-d' );
		$trip_type   = ( 'active_afternoon' === $bus['status'] ) ? 'afternoon' : 'morning';
		$plan_filter = ( 'afternoon' === $trip_type )
			? "AND (sp.bus_plan IN ('round_trip', 'one_way_afternoon', '') OR sp.bus_plan IS NULL)"
			: "AND (sp.bus_plan IN ('round_trip', 'one_way_morning', '') OR sp.bus_plan IS NULL)";

		$passengers = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT sp.user_id AS student_user_id, sp.student_code, sp.bus_plan, sp.bus_stop_name, sp.bus_stop_lat, sp.bus_stop_lng,
				        u.display_name AS student_name, c.name AS class_name,
				        COALESCE(l.event_status, 'waiting') AS event_status, l.updated_at
				 FROM {$t_sp} sp
				 INNER JOIN {$wpdb->users} u ON u.ID = sp.user_id
				 LEFT JOIN {$t_cl} c ON c.id = sp.class_id
				 LEFT JOIN {$t_logs} l ON l.bus_id = %d AND l.student_user_id = sp.user_id AND l.trip_date = %s AND l.trip_type = %s
				 WHERE sp.bus_id = %d AND sp.enrollment_status = 'active' {$plan_filter}
				 ORDER BY u.display_name ASC",
				(int) $bus['id'],
				$today,
				$trip_type,
				(int) $bus['id']
			),
			ARRAY_A
		);

		return rest_ensure_response(
			array(
				'bus'        => $bus,
				'trip_type'  => $trip_type,
				'passengers' => $passengers ? $passengers : array(),
			)
		);
	}

	public static function update_trip_status( WP_REST_Request $req ) {
		global $wpdb;
		$bus_id = (int) $req['id'];
		if ( ! self::can_drive_bus( $bus_id ) ) {
			return new WP_Error( 'forbidden', 'ليست لديك صلاحية تشغيل هذه الحافلة.', array( 'status' => 403 ) );
		}

		$status  = sanitize_key( (string) $req->get_param( 'status' ) ?: 'idle' );
		$allowed = array( 'idle', 'active_morning', 'active_afternoon' );
		if ( ! in_array( $status, $allowed, true ) ) {
			return new WP_Error( 'invalid_status', 'حالة الرحلة غير صالحة.', array( 'status' => 400 ) );
		}

		$wpdb->update(
			Rowad_Database::table( 'buses' ),
			array(
				'status'          => $status,
				'last_updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => $bus_id )
		);

		return rest_ensure_response( array( 'status' => $status ) );
	}

	public static function update_location( WP_REST_Request $req ) {
		global $wpdb;
		$bus_id = (int) $req['id'];
		if ( ! self::can_drive_bus( $bus_id ) ) {
			return new WP_Error( 'forbidden', 'ليست لديك صلاحية بث موقع هذه الحافلة.', array( 'status' => 403 ) );
		}

		$lat     = (float) $req->get_param( 'lat' );
		$lng     = (float) $req->get_param( 'lng' );
		$speed   = max( 0.0, (float) $req->get_param( 'speed' ) );
		$heading = max( 0, min( 359, (int) $req->get_param( 'heading' ) ) );

		if ( abs( $lat ) < 0.001 || abs( $lng ) < 0.001 ) {
			return new WP_Error( 'invalid_coords', 'إحداثيات GPS غير صالحة.', array( 'status' => 400 ) );
		}

		$wpdb->update(
			Rowad_Database::table( 'buses' ),
			array(
				'current_lat'     => $lat,
				'current_lng'     => $lng,
				'current_speed'   => $speed,
				'heading'         => $heading,
				'last_updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => $bus_id )
		);

		return rest_ensure_response(
			array(
				'lat'             => $lat,
				'lng'             => $lng,
				'speed'           => $speed,
				'last_updated_at' => current_time( 'mysql' ),
			)
		);
	}

	public static function update_boarding( WP_REST_Request $req ) {
		global $wpdb;
		$bus_id = (int) $req['id'];
		if ( ! self::can_drive_bus( $bus_id ) ) {
			return new WP_Error( 'forbidden', 'ليست لديك صلاحية تسجيل ركوب الطلاب لهذه الحافلة.', array( 'status' => 403 ) );
		}

		$student_id   = (int) $req->get_param( 'student_user_id' );
		$trip_type    = ( 'afternoon' === sanitize_key( (string) $req->get_param( 'trip_type' ) ) ) ? 'afternoon' : 'morning';
		$event_status = sanitize_key( (string) $req->get_param( 'event_status' ) );
		$allowed      = array( 'waiting', 'boarded', 'dropped_off', 'absent' );

		if ( ! $student_id || ! in_array( $event_status, $allowed, true ) ) {
			return new WP_Error( 'invalid_boarding', 'بيانات الصعود أو النزول غير صالحة.', array( 'status' => 400 ) );
		}

		$t_sp     = Rowad_Database::table( 'student_profiles' );
		$assigned = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT user_id FROM {$t_sp} WHERE user_id = %d AND bus_id = %d AND enrollment_status = 'active'",
				$student_id,
				$bus_id
			)
		);
		if ( ! $assigned ) {
			return new WP_Error( 'student_not_on_bus', 'هذا الطالب غير مسجل على هذه الحافلة.', array( 'status' => 403 ) );
		}

		$wpdb->replace(
			Rowad_Database::table( 'bus_student_logs' ),
			array(
				'bus_id'          => $bus_id,
				'student_user_id' => $student_id,
				'trip_date'       => current_time( 'Y-m-d' ),
				'trip_type'       => $trip_type,
				'event_status'    => $event_status,
				'updated_by'      => get_current_user_id(),
				'updated_at'      => current_time( 'mysql' ),
			)
		);

		return rest_ensure_response( array( 'event_status' => $event_status ) );
	}

	public static function get_student_live_bus( WP_REST_Request $req ) {
		global $wpdb;
		$student_id = (int) $req['id'];
		$prof       = self::get_student_profile( $student_id );

		if ( ! $prof || empty( $prof['bus_id'] ) ) {
			return rest_ensure_response( array( 'assigned' => false ) );
		}

		$t_buses = Rowad_Database::table( 'buses' );
		$t_logs  = Rowad_Database::table( 'bus_student_logs' );
		$bus     = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t_buses} WHERE id = %d", (int) $prof['bus_id'] ), ARRAY_A );

		if ( ! $bus ) {
			return rest_ensure_response( array( 'assigned' => false ) );
		}

		$bus['waypoints'] = $bus['route_waypoints_json'] ? json_decode( $bus['route_waypoints_json'], true ) : array();
		unset( $bus['route_waypoints_json'] );

		$today     = current_time( 'Y-m-d' );
		$trip_type = ( 'active_afternoon' === $bus['status'] ) ? 'afternoon' : 'morning';
		$log       = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT event_status, trip_type, updated_at
				 FROM {$t_logs}
				 WHERE bus_id = %d AND student_user_id = %d AND trip_date = %s AND trip_type = %s",
				(int) $bus['id'],
				$student_id,
				$today,
				$trip_type
			),
			ARRAY_A
		);

		return rest_ensure_response(
			array(
				'assigned'       => true,
				'bus'            => $bus,
				'student_stop'   => array(
					'name' => $prof['bus_stop_name'],
					'lat'  => $prof['bus_stop_lat'] ? (float) $prof['bus_stop_lat'] : 24.8078,
					'lng'  => $prof['bus_stop_lng'] ? (float) $prof['bus_stop_lng'] : 46.7762,
				),
				'boarding'       => $log ? $log : array(
					'event_status' => 'waiting',
					'trip_type'    => $trip_type,
					'updated_at'   => null,
				),
			)
		);
	}
}
