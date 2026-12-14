<?php

/**
 * Dual-track HTML head & sticky modern Header (rendered across all public pages).
 *
 * @package Rowad_AlOmaraa
 */

if (! defined('ABSPATH')) {
	exit;
}

$track = Rowad_I18n::get_track();
$meta  = Rowad_I18n::get_track_meta($track);
$route = get_query_var(Rowad_Router::QUERY_VAR, '');
$is_en = ('en' === $meta['lang']);
$is_gateway = ('' === $route || 'gateway' === $route);
?>
<!doctype html>
<html lang="<?php echo esc_attr($meta['lang']); ?>" dir="<?php echo esc_attr($meta['dir']); ?>" data-track="<?php echo esc_attr($track); ?>">

<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?> data-track="<?php echo esc_attr($track); ?>">
	<?php wp_body_open(); ?>

	<div class="rao-utility-bar">
		<div class="rao-container rao-utility-inner">
			<div class="rao-utility-meta">
				<span class="rao-utility-item">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
						<path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10z" />
						<circle cx="12" cy="11" r="2.2" />
					</svg>
					<?php echo esc_html($meta['address']); ?>
				</span>
				<a class="rao-utility-item tabular-nums" href="tel:<?php echo esc_attr($meta['phone']); ?>">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
						<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.58 2.81.7A2 2 0 0 1 22 16.92z" />
					</svg>
					<?php echo esc_html($meta['phone_label'] . ': ' . $meta['phone']); ?>
				</a>
			</div>
			<div class="rao-utility-actions">
				<a class="rao-utility-item" href="mailto:<?php echo esc_attr($meta['email']); ?>">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
						<rect x="2" y="4" width="20" height="16" rx="2" />
						<polyline points="22,6 12,13 2,6" />
					</svg>
					<?php echo esc_html($meta['email']); ?>
				</a>
			</div>
		</div>
	</div>

	<?php if ('login' !== $route) : ?>
		<?php
		$current_route = ('' === $route) ? 'gateway' : $route;
		$portal_url    = is_user_logged_in() ? Rowad_Roles::get_user_portal_url() : Rowad_Router::get_url('login', array('track' => $track));
		$portal_label  = is_user_logged_in() ? ($is_en ? 'My Portal' : 'بوابتي') : ($is_en ? 'Sign In' : 'تسجيل الدخول');

		if ($is_gateway) {
			$nav_items = array(
				array(
					'label' => 'الرئيسية',
					'url'   => Rowad_Router::get_url('gateway'),
					'route' => 'gateway',
				),
				array(
					'label' => 'المسارات',
					'url'   => '#tracks',
					'route' => '',
				),
				array(
					'label' => 'البوابات',
					'url'   => '#portals',
					'route' => '',
				),
				array(
					'label' => 'تواصل معنا',
					'url'   => '#contact',
					'route' => '',
				),
			);
		} elseif ($is_en) {
			$nav_items = array(
				array(
					'label' => 'Home',
					'url'   => Rowad_Router::get_url('international'),
					'route' => 'international',
				),
				array(
					'label'    => 'About Us',
					'children' => array(
						array(
							'label' => 'Who Are We',
							'url'   => Rowad_Router::get_url('international-about'),
							'route' => 'international-about',
						),
						array(
							'label' => 'School Facilities',
							'url'   => Rowad_Router::get_url('international-facilities'),
							'route' => 'international-facilities',
						),
						array(
							'label' => 'Behaviours Basics',
							'url'   => Rowad_Router::get_url('international-behaviours'),
							'route' => 'international-behaviours',
						),
					),
				),
				array(
					'label' => 'Programs',
					'url'   => Rowad_Router::get_url('international-programs'),
					'route' => 'international-programs',
				),
				array(
					'label' => 'Admissions',
					'url'   => Rowad_Router::get_url('international-applications'),
					'route' => 'international-applications',
				),
				array(
					'label' => 'Contact',
					'url'   => Rowad_Router::get_url('international-contact'),
					'route' => 'international-contact',
				),
			);
		} else {
			$nav_items = array(
				array(
					'label' => 'الرئيسية',
					'url'   => Rowad_Router::get_url('national'),
					'route' => 'national',
				),
				array(
					'label'    => 'عن المدرسة',
					'children' => array(
						array(
							'label' => 'من نحن',
							'url'   => Rowad_Router::get_url('national-about'),
							'route' => 'national-about',
						),
						array(
							'label' => 'مرافق المدرسة',
							'url'   => Rowad_Router::get_url('national-facilities'),
							'route' => 'national-facilities',
						),
						array(
							'label' => 'الأخبار',
							'url'   => Rowad_Router::get_url('national-news'),
							'route' => 'national-news',
						),
						array(
							'label' => 'التوظيف',
							'url'   => Rowad_Router::get_url('national-careers'),
							'route' => 'national-careers',
						),
					),
				),
				array(
					'label'    => 'القبول والدراسة',
					'children' => array(
						array(
							'label' => 'المناهج التعليمية',
							'url'   => Rowad_Router::get_url('national-curriculum'),
							'route' => 'national-curriculum',
						),
						array(
							'label' => 'التسجيل والقبول',
							'url'   => Rowad_Router::get_url('national-admissions'),
							'route' => 'national-admissions',
						),
						array(
							'label' => 'الرسوم الدراسية',
							'url'   => Rowad_Router::get_url('national-tuition'),
							'route' => 'national-tuition',
						),
					),
				),
				array(
					'label' => 'تواصل معنا',
					'url'   => Rowad_Router::get_url('national-contact'),
					'route' => 'national-contact',
				),
			);
		}
		?>
		<header class="rao-site-header">
			<div class="rao-container rao-header-inner">
				<a class="rao-brand-lockup" href="<?php echo esc_url(Rowad_Router::get_url('gateway')); ?>" title="<?php echo esc_attr(Rowad_I18n::t('gateway_home', $track)); ?>">
					<img src="<?php echo esc_url($meta['logo']); ?>" alt="<?php echo esc_attr($meta['name']); ?>">
					<span>
						<span class="rao-brand-title"><?php echo esc_html($is_en ? 'Rowad Al-Omaraa' : 'مدارس رواد الأمراء'); ?></span>
						<span class="rao-brand-sub"><?php echo esc_html($is_en ? 'Schools · Riyadh' : 'الرياض · حي إشبيلية'); ?></span>
					</span>
				</a>

				<nav aria-label="Main Navigation">
					<ul class="rao-nav-list">
						<?php foreach ($nav_items as $item) : ?>
							<?php if (! empty($item['children'])) : ?>
								<?php
								$group_active = false;
								foreach ($item['children'] as $child) {
									if (! empty($child['route']) && $child['route'] === $current_route) {
										$group_active = true;
										break;
									}
								}
								?>
								<li class="rao-nav-dropdown" data-nav-dropdown>
									<button type="button" class="rao-nav-trigger<?php echo $group_active ? ' is-active' : ''; ?>" aria-expanded="false" aria-haspopup="true">
										<span><?php echo esc_html($item['label']); ?></span>
										<svg class="rao-nav-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
											<polyline points="6 9 12 15 18 9" />
										</svg>
									</button>
									<ul class="rao-nav-submenu" role="menu">
										<?php foreach ($item['children'] as $child) : ?>
											<?php $child_active = ! empty($child['route']) && $child['route'] === $current_route; ?>
											<li role="none">
												<a role="menuitem" class="<?php echo $child_active ? 'is-active' : ''; ?>" href="<?php echo esc_url($child['url']); ?>" <?php echo $child_active ? ' aria-current="page"' : ''; ?>><?php echo esc_html($child['label']); ?></a>
											</li>
										<?php endforeach; ?>
									</ul>
								</li>
							<?php else : ?>
								<?php $is_active = ! empty($item['route']) && $item['route'] === $current_route; ?>
								<li>
									<a class="<?php echo $is_active ? 'is-active' : ''; ?>" href="<?php echo esc_url($item['url']); ?>" <?php echo $is_active ? ' aria-current="page"' : ''; ?>><?php echo esc_html($item['label']); ?></a>
								</li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
				</nav>

				<div class="rao-header-actions">
					<a class="rao-btn rao-btn-primary rao-btn-sm" href="<?php echo esc_url($portal_url); ?>">
						<?php echo esc_html($portal_label); ?>
					</a>

					<button type="button" id="rao-public-menu-toggle" class="rao-btn rao-btn-ghost rao-btn-sm rao-mobile-menu-btn" aria-expanded="false" aria-controls="rao-public-mobile-nav" aria-label="Toggle Menu">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
							<line x1="3" y1="6" x2="21" y2="6" />
							<line x1="3" y1="12" x2="21" y2="12" />
							<line x1="3" y1="18" x2="21" y2="18" />
						</svg>
					</button>
				</div>
			</div>

			<div id="rao-public-mobile-nav" class="rao-mobile-nav">
				<ul class="rao-mobile-nav-list">
					<?php foreach ($nav_items as $item) : ?>
						<?php if (! empty($item['children'])) : ?>
							<li class="rao-mobile-nav-group">
								<span class="rao-mobile-nav-group-label"><?php echo esc_html($item['label']); ?></span>
								<ul class="rao-mobile-nav-sublist">
									<?php foreach ($item['children'] as $child) : ?>
										<?php $child_active = ! empty($child['route']) && $child['route'] === $current_route; ?>
										<li>
											<a class="<?php echo $child_active ? 'is-active' : ''; ?>" href="<?php echo esc_url($child['url']); ?>" <?php echo $child_active ? ' aria-current="page"' : ''; ?>><?php echo esc_html($child['label']); ?></a>
										</li>
									<?php endforeach; ?>
								</ul>
							</li>
						<?php else : ?>
							<?php $is_active = ! empty($item['route']) && $item['route'] === $current_route; ?>
							<li>
								<a class="<?php echo $is_active ? 'is-active' : ''; ?>" href="<?php echo esc_url($item['url']); ?>" <?php echo $is_active ? ' aria-current="page"' : ''; ?>><?php echo esc_html($item['label']); ?></a>
							</li>
						<?php endif; ?>
					<?php endforeach; ?>
					<li><a href="<?php echo esc_url($portal_url); ?>"><?php echo esc_html(is_user_logged_in() ? $portal_label : Rowad_I18n::t('portal_login', $track)); ?></a></li>
				</ul>
			</div>
		</header>
	<?php endif; ?>