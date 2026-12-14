<?php
/**
 * Custom rewrite rules, query-var fallback, and role-guarded portal templates.
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rowad_Router {

	const QUERY_VAR = 'rowad_route';

	/**
	 * Map route slugs to relative path and template file.
	 */
	public static function routes() {
		return array(
			'gateway'                   => array( 'path' => '', 'template' => 'templates/page-gateway.php', 'roles' => array() ),
			'national'                  => array( 'path' => 'national', 'template' => 'templates/page-national.php', 'roles' => array() ),
			'national-about'            => array( 'path' => 'national/about-us', 'template' => 'templates/national-about.php', 'roles' => array() ),
			'national-curriculum'       => array( 'path' => 'national/curriculum', 'template' => 'templates/national-curriculum.php', 'roles' => array() ),
			'national-facilities'       => array( 'path' => 'national/facilities', 'template' => 'templates/national-facilities.php', 'roles' => array() ),
			'national-news'             => array( 'path' => 'national/news', 'template' => 'templates/national-news.php', 'roles' => array() ),
			'national-admissions'       => array( 'path' => 'national/admissions', 'template' => 'templates/national-admissions.php', 'roles' => array() ),
			'national-tuition'          => array( 'path' => 'national/tuition', 'template' => 'templates/national-tuition.php', 'roles' => array() ),
			'national-contact'          => array( 'path' => 'national/contact', 'template' => 'templates/national-contact.php', 'roles' => array() ),
			'national-careers'          => array( 'path' => 'national/careers', 'template' => 'templates/national-careers.php', 'roles' => array() ),
			'international'             => array( 'path' => 'international', 'template' => 'templates/page-international.php', 'roles' => array() ),
			'international-about'       => array( 'path' => 'international/who-are-we', 'template' => 'templates/international-about.php', 'roles' => array() ),
			'international-facilities'  => array( 'path' => 'international/facilities', 'template' => 'templates/international-facilities.php', 'roles' => array() ),
			'international-programs'    => array( 'path' => 'international/programs', 'template' => 'templates/international-programs.php', 'roles' => array() ),
			'international-behaviours'  => array( 'path' => 'international/behaviours', 'template' => 'templates/international-behaviours.php', 'roles' => array() ),
			'international-applications'=> array( 'path' => 'international/applications', 'template' => 'templates/international-applications.php', 'roles' => array() ),
			'international-contact'     => array( 'path' => 'international/contact', 'template' => 'templates/international-contact.php', 'roles' => array() ),
			'login'                     => array( 'path' => 'login', 'template' => 'templates/page-login.php', 'roles' => array() ),
			'portal'                    => array( 'path' => 'portal', 'template' => '', 'roles' => array( 'school_admin', 'school_scheduler', 'school_student_affairs', 'school_teacher', 'school_student', 'school_parent', 'school_bus_driver' ) ),
			'portal-admin'              => array( 'path' => 'portal/admin', 'template' => 'templates/portal-admin.php', 'roles' => array( 'school_admin' ) ),
			'portal-scheduler'          => array( 'path' => 'portal/scheduler', 'template' => 'templates/portal-scheduler.php', 'roles' => array( 'school_scheduler', 'school_admin' ) ),
			'portal-student-affairs'    => array( 'path' => 'portal/student-affairs', 'template' => 'templates/portal-student-affairs.php', 'roles' => array( 'school_student_affairs', 'school_admin' ) ),
			'portal-teacher'            => array( 'path' => 'portal/teacher', 'template' => 'templates/portal-teacher.php', 'roles' => array( 'school_teacher', 'school_admin' ) ),
			'portal-student'            => array( 'path' => 'portal/student', 'template' => 'templates/portal-student.php', 'roles' => array( 'school_student', 'school_admin' ) ),
			'portal-parent'             => array( 'path' => 'portal/parent', 'template' => 'templates/portal-parent.php', 'roles' => array( 'school_parent', 'school_admin' ) ),
			'portal-bus'                => array( 'path' => 'portal/bus', 'template' => 'templates/portal-bus.php', 'roles' => array( 'school_bus_driver', 'school_admin' ) ),
		);
	}

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_rewrites' ) );
		add_filter(
			'query_vars',
			function ( $vars ) {
				$vars[] = self::QUERY_VAR;
				return $vars;
			}
		);
		add_action( 'template_redirect', array( __CLASS__, 'guard_portals' ) );
		add_filter( 'template_include', array( __CLASS__, 'resolve_template' ), 99 );
	}

	/**
	 * Register WordPress rewrite rules for clean public, inner & portal URLs.
	 */
	public static function register_rewrites() {
		foreach ( self::routes() as $slug => $cfg ) {
			if ( empty( $cfg['path'] ) ) {
				continue;
			}
			add_rewrite_rule(
				'^' . preg_quote( $cfg['path'], '/' ) . '/?$',
				'index.php?' . self::QUERY_VAR . '=' . $slug,
				'top'
			);
		}
	}

	/**
	 * Build a safe URL that works with or without pretty permalinks.
	 */
	public static function get_url( $route, $args = array() ) {
		$routes = self::routes();
		if ( ! isset( $routes[ $route ] ) ) {
			return home_url( '/' );
		}

		$permalink_structure = get_option( 'permalink_structure' );
		$path                = $routes[ $route ]['path'];

		if ( empty( $permalink_structure ) && 'gateway' !== $route ) {
			$url = add_query_arg( self::QUERY_VAR, $route, home_url( '/' ) );
		} else {
			$url = $path ? home_url( '/' . trailingslashit( $path ) ) : home_url( '/' );
		}

		if ( ! empty( $args ) ) {
			$url = add_query_arg( $args, $url );
		}

		return $url;
	}

	/**
	 * Guard portal access and redirect `/portal/` to the user's role portal.
	 */
	public static function guard_portals() {
		$route  = get_query_var( self::QUERY_VAR, '' );
		$routes = self::routes();

		if ( ! $route || ! isset( $routes[ $route ] ) ) {
			return;
		}

		$allowed_roles = $routes[ $route ]['roles'];
		if ( empty( $allowed_roles ) ) {
			return;
		}

		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( self::get_url( 'login' ) );
			exit;
		}

		if ( 'portal' === $route ) {
			wp_safe_redirect( Rowad_Roles::get_user_portal_url() );
			exit;
		}

		$user_role = Rowad_Roles::get_user_primary_role();
		if ( ! in_array( $user_role, $allowed_roles, true ) ) {
			wp_safe_redirect( Rowad_Roles::get_user_portal_url() );
			exit;
		}
	}

	/**
	 * Resolve virtual template file when a Rowad route is active.
	 */
	public static function resolve_template( $template ) {
		$route  = get_query_var( self::QUERY_VAR, '' );
		$routes = self::routes();

		if ( $route && isset( $routes[ $route ] ) && ! empty( $routes[ $route ]['template'] ) ) {
			$candidate = get_template_directory() . '/' . $routes[ $route ]['template'];
			if ( file_exists( $candidate ) ) {
				status_header( 200 );
				return $candidate;
			}
		}

		return $template;
	}
}
