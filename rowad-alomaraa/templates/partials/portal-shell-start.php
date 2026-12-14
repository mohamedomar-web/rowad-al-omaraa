<?php
/**
 * Shared Operational Shell Start for all 5 Role Portals.
 *
 * Expects $portal_title, $portal_role_label, and $portal_tabs = [ [ 'id', 'label', 'icon_svg' ], ... ].
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$track = Rowad_I18n::get_track();
$meta  = Rowad_I18n::get_track_meta( $track );
$is_en = ( 'en' === $meta['lang'] );
$user  = wp_get_current_user();
$logout_url = wp_nonce_url( add_query_arg( 'rowad_logout', '1', home_url( '/' ) ), 'rowad_logout' );
?><!doctype html>
<html lang="<?php echo esc_attr( $meta['lang'] ); ?>" dir="<?php echo esc_attr( $meta['dir'] ); ?>" data-track="<?php echo esc_attr( $track ); ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
	<meta name="theme-color" content="<?php echo esc_attr( 'international' === $track ? '#74256D' : '#0C7177' ); ?>">
	<title><?php echo esc_html( $portal_title . ' — ' . $meta['name'] ); ?></title>
	<?php wp_head(); ?>
</head>
<body class="rao-portal-body" data-track="<?php echo esc_attr( $track ); ?>">
<?php wp_body_open(); ?>

<div class="rao-portal-shell">
	<div id="rao-sidebar-overlay" class="rao-sidebar-overlay"></div>

	<aside id="rao-sidebar" class="rao-sidebar" aria-label="Portal Navigation">
		<div class="rao-sidebar-head">
			<img src="<?php echo esc_url( $meta['logo'] ); ?>" alt="<?php echo esc_attr( $meta['short_name'] ); ?>">
			<div>
				<div class="rao-sidebar-school"><?php echo esc_html( $meta['short_name'] ); ?></div>
				<div class="rao-sidebar-role"><?php echo esc_html( $portal_role_label ); ?></div>
			</div>
		</div>

		<nav class="rao-sidebar-nav">
			<?php foreach ( $portal_tabs as $idx => $tab ) : ?>
				<button type="button" class="rao-nav-tab <?php echo 0 === $idx ? 'is-active' : ''; ?>" data-tab-target="<?php echo esc_attr( $tab['id'] ); ?>"<?php echo 0 === $idx ? ' aria-current="page"' : ''; ?>>
					<?php echo rowad_kses_svg( $tab['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php echo esc_html( $tab['label'] ); ?></span>
				</button>
			<?php endforeach; ?>
		</nav>

		<div class="rao-sidebar-foot">
			<a class="rao-btn rao-btn-ghost rao-btn-sm" href="<?php echo esc_url( $meta['home_url'] ); ?>">
				<?php echo esc_html( Rowad_I18n::t( 'public_site', $track ) ); ?>
			</a>
			<a class="rao-btn rao-btn-secondary rao-btn-sm" href="<?php echo esc_url( $logout_url ); ?>">
				<?php echo esc_html( Rowad_I18n::t( 'logout', $track ) ); ?>
			</a>
		</div>
	</aside>

	<div class="rao-portal-main">
		<header class="rao-topbar">
			<div class="rao-topbar-left">
				<button type="button" id="rao-sidebar-toggle" class="rao-btn rao-btn-ghost rao-btn-sm rao-sidebar-toggle" aria-label="Menu">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
				</button>
				<h1 class="rao-topbar-title"><?php echo esc_html( $portal_title ); ?></h1>
			</div>

			<div class="rao-topbar-right">
				<button type="button" id="rao-account-settings-btn" class="rao-user-pill" style="cursor:pointer;" title="<?php echo esc_attr( $is_en ? 'Account & Recovery Email Settings' : 'إعدادات الحساب وبريد استعادة كلمة المرور' ); ?>">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
					<span><?php echo esc_html( $user->display_name ); ?></span>
				</button>
			</div>
		</header>

		<main class="rao-workspace">
