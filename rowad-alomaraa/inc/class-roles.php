<?php
/**
 * Custom WordPress roles, portal redirects, and /wp-admin access guard.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rowad_Roles {

	const ROLE_ADMIN           = 'school_admin';
	const ROLE_SCHEDULER       = 'school_scheduler';
	const ROLE_STUDENT_AFFAIRS = 'school_student_affairs';
	const ROLE_TEACHER         = 'school_teacher';
	const ROLE_STUDENT         = 'school_student';
	const ROLE_PARENT          = 'school_parent';
	const ROLE_BUS_DRIVER      = 'school_bus_driver';

	/**
	 * Register custom roles and capabilities cleanly.
	 */
	public static function register_roles() {
		$roles = array(
			self::ROLE_ADMIN => array(
				'label' => 'مدير المدرسة | School Admin',
				'caps'  => array(
					'read'                  => true,
					'rowad_manage_all'      => true,
					'rowad_schedule_manage' => true,
					'rowad_student_affairs' => true,
					'rowad_teach'           => true,
					'rowad_student'         => false,
					'rowad_parent'          => false,
					'rowad_bus_drive'       => false,
				),
			),
			self::ROLE_SCHEDULER => array(
				'label' => 'مشرف الجداول | Schedule Supervisor',
				'caps'  => array(
					'read'                  => true,
					'rowad_schedule_manage' => true,
				),
			),
			self::ROLE_STUDENT_AFFAIRS => array(
				'label' => 'شؤون الطلاب | Student Affairs',
				'caps'  => array(
					'read'                  => true,
					'rowad_student_affairs' => true,
				),
			),
			self::ROLE_TEACHER => array(
				'label' => 'معلم | School Teacher',
				'caps'  => array(
					'read'        => true,
					'rowad_teach' => true,
				),
			),
			self::ROLE_STUDENT => array(
				'label' => 'طالب | School Student',
				'caps'  => array(
					'read'          => true,
					'rowad_student' => true,
				),
			),
			self::ROLE_PARENT => array(
				'label' => 'ولي أمر | School Parent',
				'caps'  => array(
					'read'         => true,
					'rowad_parent' => true,
				),
			),
			self::ROLE_BUS_DRIVER => array(
				'label' => 'مشرف/سائق باص | Bus Supervisor',
				'caps'  => array(
					'read'            => true,
					'rowad_bus_drive' => true,
				),
			),
		);

		foreach ( $roles as $slug => $data ) {
			if ( ! get_role( $slug ) ) {
				add_role( $slug, $data['label'], $data['caps'] );
			} else {
				$role_obj = get_role( $slug );
				foreach ( $data['caps'] as $cap => $grant ) {
					if ( $grant ) {
						$role_obj->add_cap( $cap );
					}
				}
			}
		}

		// Ensure WP administrator inherits all school admin capabilities.
		$admin_role = get_role( 'administrator' );
		if ( $admin_role ) {
			$admin_role->add_cap( 'rowad_manage_all' );
			$admin_role->add_cap( 'rowad_schedule_manage' );
			$admin_role->add_cap( 'rowad_student_affairs' );
			$admin_role->add_cap( 'rowad_teach' );
		}
	}

	/**
	 * Determine primary Rowad role for a user.
	 */
	public static function get_user_primary_role( $user = null ) {
		if ( ! $user ) {
			$user = wp_get_current_user();
		}
		if ( ! $user || ! $user->ID ) {
			return '';
		}
		$roles = (array) $user->roles;
		if ( in_array( 'administrator', $roles, true ) || in_array( self::ROLE_ADMIN, $roles, true ) ) {
			return self::ROLE_ADMIN;
		}
		foreach ( array( self::ROLE_SCHEDULER, self::ROLE_STUDENT_AFFAIRS, self::ROLE_TEACHER, self::ROLE_STUDENT, self::ROLE_PARENT, self::ROLE_BUS_DRIVER ) as $r ) {
			if ( in_array( $r, $roles, true ) ) {
				return $r;
			}
		}
		return '';
	}

	/**
	 * Return canonical portal route slug for a user's role.
	 */
	public static function get_user_portal_route( $user = null ) {
		$role = self::get_user_primary_role( $user );
		switch ( $role ) {
			case self::ROLE_ADMIN:
				return 'portal-admin';
			case self::ROLE_SCHEDULER:
				return 'portal-scheduler';
			case self::ROLE_STUDENT_AFFAIRS:
				return 'portal-student-affairs';
			case self::ROLE_TEACHER:
				return 'portal-teacher';
			case self::ROLE_STUDENT:
				return 'portal-student';
			case self::ROLE_PARENT:
				return 'portal-parent';
			case self::ROLE_BUS_DRIVER:
				return 'portal-bus';
			default:
				return 'login';
		}
	}

	/**
	 * Return full portal URL for a user.
	 */
	public static function get_user_portal_url( $user = null ) {
		return Rowad_Router::get_url( self::get_user_portal_route( $user ) );
	}

	/**
	 * Check if user has any non-admin school role and block /wp-admin + admin bar.
	 */
	public static function init_guards() {
		add_filter(
			'show_admin_bar',
			function ( $show ) {
				if ( current_user_can( 'manage_options' ) ) {
					return $show;
				}
				return false;
			}
		);

		add_action(
			'admin_init',
			function () {
				if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
					return;
				}
				if ( is_user_logged_in() && ! current_user_can( 'manage_options' ) ) {
					$role = self::get_user_primary_role();
					if ( in_array( $role, array( self::ROLE_SCHEDULER, self::ROLE_STUDENT_AFFAIRS, self::ROLE_TEACHER, self::ROLE_STUDENT, self::ROLE_PARENT, self::ROLE_BUS_DRIVER ), true ) ) {
						wp_safe_redirect( self::get_user_portal_url() );
						exit;
					}
				}
			}
		);

		add_filter(
			'login_redirect',
			function ( $redirect_to, $requested, $user ) {
				if ( is_wp_error( $user ) || ! $user ) {
					return $redirect_to;
				}
				$role = self::get_user_primary_role( $user );
				if ( $role && ! in_array( 'administrator', (array) $user->roles, true ) ) {
					return self::get_user_portal_url( $user );
				}
				return $redirect_to;
			},
			10,
			3
		);
	}
}
