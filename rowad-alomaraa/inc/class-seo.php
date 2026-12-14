<?php
/**
 * Bilingual Dual-Track SEO Manager (Meta, Canonical, Hreflang, Open Graph,
 * Twitter Cards, JSON-LD Structured Data, robots.txt & XML Sitemap).
 *
 * @package Rowad_AlOmaraa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rowad_SEO {

	const SITEMAP_QUERY_VAR = 'rowad_sitemap';

	/**
	 * Register WordPress SEO hooks.
	 */
	public static function init() {
		add_filter( 'pre_get_document_title', array( __CLASS__, 'filter_document_title' ), 20 );
		add_action( 'wp_head', array( __CLASS__, 'render_head_tags' ), 1 );
		add_action( 'init', array( __CLASS__, 'register_sitemap_rewrite' ) );
		add_filter(
			'query_vars',
			function ( $vars ) {
				$vars[] = self::SITEMAP_QUERY_VAR;
				return $vars;
			}
		);
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render_sitemap' ) );
		add_filter( 'robots_txt', array( __CLASS__, 'filter_robots_txt' ), 20, 2 );
	}

	/**
	 * Register rewrite rule for `/sitemap-rowad.xml`.
	 */
	public static function register_sitemap_rewrite() {
		add_rewrite_rule(
			'^sitemap-rowad\.xml$',
			'index.php?' . self::SITEMAP_QUERY_VAR . '=1',
			'top'
		);
	}

	/**
	 * Serve XML Sitemap when `rowad_sitemap=1` is requested.
	 */
	public static function maybe_render_sitemap() {
		if ( ! get_query_var( self::SITEMAP_QUERY_VAR ) ) {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex, follow', true );
		echo self::build_sitemap_xml(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Append portal/login Disallow rules and XML Sitemap URL to `robots.txt`.
	 */
	public static function filter_robots_txt( $output, $public ) {
		$lines = array(
			'',
			'# Rowad Al-Omaraa Schools',
			'Disallow: /portal/',
			'Disallow: /login/',
			'Sitemap: ' . esc_url_raw( home_url( '/sitemap-rowad.xml' ) ),
		);
		return rtrim( (string) $output ) . "\n" . implode( "\n", $lines ) . "\n";
	}

	/**
	 * Return the 17 indexable public route slugs.
	 */
	public static function public_routes() {
		return array(
			'gateway',
			'national',
			'national-about',
			'national-curriculum',
			'national-facilities',
			'national-news',
			'national-admissions',
			'national-tuition',
			'national-contact',
			'national-careers',
			'international',
			'international-about',
			'international-facilities',
			'international-programs',
			'international-behaviours',
			'international-applications',
			'international-contact',
		);
	}

	/**
	 * Paired Arabic (`ar-SA`) and English (`en-SA`) routes for `hreflang`.
	 */
	public static function hreflang_pairs() {
		return array(
			'gateway' => array(
				'x-default' => 'gateway',
				'ar-SA'     => 'national',
				'en-SA'     => 'international',
			),
			'national' => array(
				'ar-SA'     => 'national',
				'en-SA'     => 'international',
				'x-default' => 'gateway',
			),
			'international' => array(
				'ar-SA'     => 'national',
				'en-SA'     => 'international',
				'x-default' => 'gateway',
			),
			'national-about' => array(
				'ar-SA' => 'national-about',
				'en-SA' => 'international-about',
			),
			'international-about' => array(
				'ar-SA' => 'national-about',
				'en-SA' => 'international-about',
			),
			'national-curriculum' => array(
				'ar-SA' => 'national-curriculum',
				'en-SA' => 'international-programs',
			),
			'international-programs' => array(
				'ar-SA' => 'national-curriculum',
				'en-SA' => 'international-programs',
			),
			'national-facilities' => array(
				'ar-SA' => 'national-facilities',
				'en-SA' => 'international-facilities',
			),
			'international-facilities' => array(
				'ar-SA' => 'national-facilities',
				'en-SA' => 'international-facilities',
			),
			'national-admissions' => array(
				'ar-SA' => 'national-admissions',
				'en-SA' => 'international-applications',
			),
			'international-applications' => array(
				'ar-SA' => 'national-admissions',
				'en-SA' => 'international-applications',
			),
			'national-contact' => array(
				'ar-SA' => 'national-contact',
				'en-SA' => 'international-contact',
			),
			'international-contact' => array(
				'ar-SA' => 'national-contact',
				'en-SA' => 'international-contact',
			),
		);
	}

	/**
	 * Filter `<title>` via WordPress `pre_get_document_title`.
	 */
	public static function filter_document_title( $title ) {
		$meta = self::get_route_meta();
		return ! empty( $meta['title'] ) ? $meta['title'] : $title;
	}

	/**
	 * Resolve complete SEO metadata for the current or given route.
	 */
	public static function get_route_meta( $route = null ) {
		$route = ( null !== $route ) ? (string) $route : (string) get_query_var( Rowad_Router::QUERY_VAR, '' );
		if ( '' === $route && is_front_page() ) {
			$route = 'gateway';
		}

		$uri           = get_template_directory_uri();
		$nat_img       = $uri . '/assets/media/kg-activity.jpg';
		$intl_img      = $uri . '/assets/media/intl-early-years.jpeg';
		$is_intl       = ( 0 === strpos( $route, 'international' ) );
		$track         = $is_intl ? 'international' : 'national';
		$locale        = $is_intl ? 'en_US' : 'ar_SA';
		$alt_locale    = $is_intl ? 'ar_SA' : 'en_US';
		$og_image      = $is_intl ? $intl_img : $nat_img;

		$catalog = array(
			'gateway' => array(
				'title'       => 'مدارس رواد الأمراء الأهلية والدولية بالرياض | Rowad Al-Omaraa Schools',
				'description' => 'البوابة الرسمية لمدارس رواد الأمراء في حي إشبيلية بالرياض: اختر المسار الأهلي (من رياض الأطفال حتى الثانوي) أو المسار الدولي المعتمد من كوجنيا.',
				'breadcrumbs' => array(),
			),
			'national' => array(
				'title'       => 'مدارس رواد الأمراء الأهلية بالرياض | تعليم وطني متكامل',
				'description' => 'مدارس رواد الأمراء الأهلية بالرياض (تأسست ١٤٢٩هـ) — تعليم وطني معتمد لمرحلة رياض الأطفال والابتدائي والمتوسط والثانوي بنين وبنات في حي إشبيلية.',
				'breadcrumbs' => array(
					array( 'name' => 'الرئيسية', 'url' => Rowad_Router::get_url( 'gateway' ) ),
					array( 'name' => 'المدارس الأهلية', 'url' => Rowad_Router::get_url( 'national' ) ),
				),
			),
			'national-about' => array(
				'title'       => 'من نحن | مدارس رواد الأمراء الأهلية بالرياض',
				'description' => 'تعرّف على رسالة ورؤية وقيم مدارس رواد الأمراء الأهلية بالرياض ومسيرتها التربوية منذ عام ١٤٢٩هـ في إعداد جيل متميز علمياً وخلقياً.',
				'breadcrumbs' => array(
					array( 'name' => 'المدارس الأهلية', 'url' => Rowad_Router::get_url( 'national' ) ),
					array( 'name' => 'من نحن', 'url' => Rowad_Router::get_url( 'national-about' ) ),
				),
			),
			'national-curriculum' => array(
				'title'       => 'المناهج التعليمية وبرامج STEM | مدارس رواد الأمراء الأهلية',
				'description' => 'استكشف المناهج الوطنية السعودية وبرامج STEM واللغة الإنجليزية والمهارات الرقمية في مدارس رواد الأمراء الأهلية بالرياض.',
				'breadcrumbs' => array(
					array( 'name' => 'المدارس الأهلية', 'url' => Rowad_Router::get_url( 'national' ) ),
					array( 'name' => 'المناهج التعليمية', 'url' => Rowad_Router::get_url( 'national-curriculum' ) ),
				),
			),
			'national-facilities' => array(
				'title'       => 'مرافق المدرسة والمختبرات | مدارس رواد الأمراء الأهلية',
				'description' => 'فصول ذكية، معامل علوم وحاسب آلي، ملاعب رياضية، عيادة مدرسية، وحافلات آمنة مزودة بالتتبع المباشر في مدارس رواد الأمراء بالرياض.',
				'breadcrumbs' => array(
					array( 'name' => 'المدارس الأهلية', 'url' => Rowad_Router::get_url( 'national' ) ),
					array( 'name' => 'مرافق المدرسة', 'url' => Rowad_Router::get_url( 'national-facilities' ) ),
				),
			),
			'national-news' => array(
				'title'       => 'أخبار وفعاليات المدرسة | مدارس رواد الأمراء الأهلية',
				'description' => 'تابع أحدث أخبار وفعاليات وإنجازات طلاب مدارس رواد الأمراء الأهلية بالرياض والإعلانات المدرسية الرسمية.',
				'breadcrumbs' => array(
					array( 'name' => 'المدارس الأهلية', 'url' => Rowad_Router::get_url( 'national' ) ),
					array( 'name' => 'الأخبار', 'url' => Rowad_Router::get_url( 'national-news' ) ),
				),
			),
			'national-admissions' => array(
				'title'       => 'التسجيل والقبول | مدارس رواد الأمراء الأهلية بالرياض',
				'description' => 'قدّم طلب تسجيل ابنك أو ابنتك إلكترونياً في مدارس رواد الأمراء الأهلية بالرياض وتعرّف على شروط القبول والمستندات المطلوبة.',
				'breadcrumbs' => array(
					array( 'name' => 'المدارس الأهلية', 'url' => Rowad_Router::get_url( 'national' ) ),
					array( 'name' => 'التسجيل والقبول', 'url' => Rowad_Router::get_url( 'national-admissions' ) ),
				),
			),
			'national-tuition' => array(
				'title'       => 'الرسوم الدراسية وخطط السداد | مدارس رواد الأمراء الأهلية',
				'description' => 'تفاصيل الرسوم الدراسية السنوية لجميع المراحل في مدارس رواد الأمراء الأهلية بالرياض، شاملة خصومات الأشقاء وخدمة النقل المدرسي.',
				'breadcrumbs' => array(
					array( 'name' => 'المدارس الأهلية', 'url' => Rowad_Router::get_url( 'national' ) ),
					array( 'name' => 'الرسوم الدراسية', 'url' => Rowad_Router::get_url( 'national-tuition' ) ),
				),
			),
			'national-contact' => array(
				'title'       => 'تواصل معنا والموقع الجغرافي | مدارس رواد الأمراء الأهلية',
				'description' => 'تواصل مع إدارة مدارس رواد الأمراء الأهلية في حي إشبيلية بالرياض عبر الهاتف أو البريد الإلكتروني أو نموذج التواصل المباشر.',
				'breadcrumbs' => array(
					array( 'name' => 'المدارس الأهلية', 'url' => Rowad_Router::get_url( 'national' ) ),
					array( 'name' => 'تواصل معنا', 'url' => Rowad_Router::get_url( 'national-contact' ) ),
				),
			),
			'national-careers' => array(
				'title'       => 'التوظيف والفرص الوظيفية | مدارس رواد الأمراء الأهلية',
				'description' => 'انضم إلى الكادر التعليمي والإداري في مدارس رواد الأمراء بالرياض وقدّم سيرتك الذاتية إلكترونياً.',
				'breadcrumbs' => array(
					array( 'name' => 'المدارس الأهلية', 'url' => Rowad_Router::get_url( 'national' ) ),
					array( 'name' => 'التوظيف', 'url' => Rowad_Router::get_url( 'national-careers' ) ),
				),
			),
			'international' => array(
				'title'       => 'Rowad Al-Omaraa International Schools | Riyadh',
				'description' => 'Cognia & MOE accredited international curriculum in Ishbiliyah, Riyadh for KG1–KG3 and Primary Grades 1–3 (Boys & Girls).',
				'breadcrumbs' => array(
					array( 'name' => 'Gateway', 'url' => Rowad_Router::get_url( 'gateway' ) ),
					array( 'name' => 'International School', 'url' => Rowad_Router::get_url( 'international' ) ),
				),
			),
			'international-about' => array(
				'title'       => 'Who Are We | Rowad Al-Omaraa International Schools',
				'description' => 'Discover the mission, vision, and Cognia-accredited educational leadership of Rowad Al-Omaraa International Schools in Riyadh.',
				'breadcrumbs' => array(
					array( 'name' => 'International School', 'url' => Rowad_Router::get_url( 'international' ) ),
					array( 'name' => 'Who Are We', 'url' => Rowad_Router::get_url( 'international-about' ) ),
				),
			),
			'international-facilities' => array(
				'title'       => 'School Facilities | Rowad Al-Omaraa International Schools',
				'description' => 'Explore smart classrooms, science & robotics labs, safe play areas, medical clinic, and GPS-tracked school buses at Rowad International.',
				'breadcrumbs' => array(
					array( 'name' => 'International School', 'url' => Rowad_Router::get_url( 'international' ) ),
					array( 'name' => 'School Facilities', 'url' => Rowad_Router::get_url( 'international-facilities' ) ),
				),
			),
			'international-programs' => array(
				'title'       => 'Studies Programs | Rowad Al-Omaraa International Schools',
				'description' => 'American & international inquiry-based studies programs for Early Years (KG1–KG3) and Primary Grades in Riyadh.',
				'breadcrumbs' => array(
					array( 'name' => 'International School', 'url' => Rowad_Router::get_url( 'international' ) ),
					array( 'name' => 'Studies Programs', 'url' => Rowad_Router::get_url( 'international-programs' ) ),
				),
			),
			'international-behaviours' => array(
				'title'       => 'Behaviours Basics | Rowad Al-Omaraa International Schools',
				'description' => 'Learn about student character development, positive behaviour guidelines, and family-school partnership at Rowad International.',
				'breadcrumbs' => array(
					array( 'name' => 'International School', 'url' => Rowad_Router::get_url( 'international' ) ),
					array( 'name' => 'Behaviours Basics', 'url' => Rowad_Router::get_url( 'international-behaviours' ) ),
				),
			),
			'international-applications' => array(
				'title'       => 'Admissions & Applications | Rowad Al-Omaraa International Schools',
				'description' => 'Apply online for KG1–KG3 and Primary Grades at Rowad Al-Omaraa International Schools in Ishbiliyah, Riyadh.',
				'breadcrumbs' => array(
					array( 'name' => 'International School', 'url' => Rowad_Router::get_url( 'international' ) ),
					array( 'name' => 'Applications', 'url' => Rowad_Router::get_url( 'international-applications' ) ),
				),
			),
			'international-contact' => array(
				'title'       => 'Contact Us | Rowad Al-Omaraa International Schools',
				'description' => 'Reach Rowad Al-Omaraa International Schools admissions and administration in Ishbiliyah, Riyadh by phone, email, or inquiry form.',
				'breadcrumbs' => array(
					array( 'name' => 'International School', 'url' => Rowad_Router::get_url( 'international' ) ),
					array( 'name' => 'Contact', 'url' => Rowad_Router::get_url( 'international-contact' ) ),
				),
			),
		);

		$is_private = ( 'login' === $route || 0 === strpos( $route, 'portal' ) );
		if ( $is_private ) {
			return array(
				'route'       => $route,
				'title'       => $is_intl ? 'School Portal | Rowad Al-Omaraa Schools' : 'البوابة التعليمية | مدارس رواد الأمراء',
				'description' => $is_intl ? 'Unified digital portal for Rowad Al-Omaraa Schools.' : 'البوابة الرقمية الموحدة لمدارس رواد الأمراء.',
				'canonical'   => Rowad_Router::get_url( $route ),
				'og_type'     => 'website',
				'og_image'    => $og_image,
				'locale'      => $locale,
				'alt_locale'  => $alt_locale,
				'noindex'     => true,
				'track'       => $track,
				'breadcrumbs' => array(),
				'hreflang'    => array(),
			);
		}

		// Dynamic single news post support.
		if ( '' === $route && is_singular( 'post' ) ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post ) {
				$raw_excerpt = $post->post_excerpt ? $post->post_excerpt : wp_strip_all_tags( $post->post_content );
				$desc        = wp_trim_words( $raw_excerpt, 28, '...' );
				$thumb       = get_the_post_thumbnail_url( $post->ID, 'large' );
				return array(
					'route'       => 'post',
					'title'       => get_the_title( $post ) . ' | مدارس رواد الأمراء',
					'description' => $desc ? $desc : $catalog['national-news']['description'],
					'canonical'   => get_permalink( $post ),
					'og_type'     => 'article',
					'og_image'    => $thumb ? $thumb : $nat_img,
					'locale'      => 'ar_SA',
					'alt_locale'  => 'en_US',
					'noindex'     => false,
					'track'       => 'national',
					'breadcrumbs' => array(
						array( 'name' => 'المدارس الأهلية', 'url' => Rowad_Router::get_url( 'national' ) ),
						array( 'name' => 'الأخبار', 'url' => Rowad_Router::get_url( 'national-news' ) ),
						array( 'name' => get_the_title( $post ), 'url' => get_permalink( $post ) ),
					),
					'hreflang'    => array(),
					'post'        => $post,
				);
			}
		}

		if ( ! isset( $catalog[ $route ] ) ) {
			$route = 'gateway';
		}

		$entry    = $catalog[ $route ];
		$pairs    = self::hreflang_pairs();
		$hreflang = array();
		if ( isset( $pairs[ $route ] ) ) {
			foreach ( $pairs[ $route ] as $hl => $target_route ) {
				$hreflang[ $hl ] = Rowad_Router::get_url( $target_route );
			}
		}

		return array(
			'route'       => $route,
			'title'       => $entry['title'],
			'description' => $entry['description'],
			'canonical'   => Rowad_Router::get_url( $route ),
			'og_type'     => 'website',
			'og_image'    => $og_image,
			'locale'      => $locale,
			'alt_locale'  => $alt_locale,
			'noindex'     => false,
			'track'       => $track,
			'breadcrumbs' => $entry['breadcrumbs'],
			'hreflang'    => $hreflang,
		);
	}

	/**
	 * Output SEO meta tags, Open Graph, Twitter Cards, and JSON-LD in `<head>`.
	 */
	public static function render_head_tags( $route = null ) {
		$meta        = self::get_route_meta( $route );
		$track_meta  = Rowad_I18n::get_track_meta( $meta['track'] );
		$theme_color = ( 'international' === $meta['track'] ) ? '#74256D' : '#0C7177';
		$site_name   = ( 'international' === $meta['track'] ) ? 'Rowad Al-Omaraa International Schools' : 'مدارس رواد الأمراء';

		echo '<meta name="description" content="' . esc_attr( $meta['description'] ) . '">' . "\n";
		echo '<meta name="theme-color" content="' . esc_attr( $theme_color ) . '">' . "\n";
		echo '<link rel="icon" href="' . esc_url( $track_meta['logo'] ) . '">' . "\n";
		echo '<link rel="apple-touch-icon" href="' . esc_url( $track_meta['logo'] ) . '">' . "\n";

		if ( ! empty( $meta['noindex'] ) ) {
			echo '<meta name="robots" content="noindex, nofollow">' . "\n";
			return;
		}

		echo '<meta name="robots" content="index, follow, max-image-preview:large">' . "\n";
		echo '<link rel="canonical" href="' . esc_url( $meta['canonical'] ) . '">' . "\n";

		foreach ( $meta['hreflang'] as $hl => $href ) {
			echo '<link rel="alternate" hreflang="' . esc_attr( $hl ) . '" href="' . esc_url( $href ) . '">' . "\n";
		}

		// Open Graph.
		echo '<meta property="og:type" content="' . esc_attr( $meta['og_type'] ) . '">' . "\n";
		echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $meta['title'] ) . '">' . "\n";
		echo '<meta property="og:description" content="' . esc_attr( $meta['description'] ) . '">' . "\n";
		echo '<meta property="og:url" content="' . esc_url( $meta['canonical'] ) . '">' . "\n";
		echo '<meta property="og:image" content="' . esc_url( $meta['og_image'] ) . '">' . "\n";
		echo '<meta property="og:locale" content="' . esc_attr( $meta['locale'] ) . '">' . "\n";
		echo '<meta property="og:locale:alternate" content="' . esc_attr( $meta['alt_locale'] ) . '">' . "\n";

		// Twitter Card.
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		echo '<meta name="twitter:title" content="' . esc_attr( $meta['title'] ) . '">' . "\n";
		echo '<meta name="twitter:description" content="' . esc_attr( $meta['description'] ) . '">' . "\n";
		echo '<meta name="twitter:image" content="' . esc_url( $meta['og_image'] ) . '">' . "\n";

		// JSON-LD Structured Data.
		$schema = self::build_json_ld( $meta );
		if ( ! empty( $schema ) ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
		}
	}

	/**
	 * Build JSON-LD `@graph` for School, WebSite, BreadcrumbList, and NewsArticle.
	 */
	public static function build_json_ld( $meta ) {
		$track_meta = Rowad_I18n::get_track_meta( $meta['track'] );
		$home_url   = home_url( '/' );
		$school_id  = $home_url . '#school';
		$site_id    = $home_url . '#website';

		$graph = array(
			array(
				'@type'       => 'School',
				'@id'         => $school_id,
				'name'        => $track_meta['name'],
				'url'         => $home_url,
				'logo'        => $track_meta['logo'],
				'image'       => $meta['og_image'],
				'telephone'   => $track_meta['phone'],
				'email'       => $track_meta['email'],
				'address'     => array(
					'@type'           => 'PostalAddress',
					'streetAddress'   => $track_meta['address'],
					'addressLocality' => 'Riyadh',
					'addressCountry'  => 'SA',
				),
			),
			array(
				'@type'     => 'WebSite',
				'@id'       => $site_id,
				'url'       => $home_url,
				'name'      => 'مدارس رواد الأمراء | Rowad Al-Omaraa Schools',
				'publisher' => array( '@id' => $school_id ),
			),
		);

		if ( ! empty( $meta['breadcrumbs'] ) ) {
			$items = array();
			foreach ( $meta['breadcrumbs'] as $idx => $crumb ) {
				$items[] = array(
					'@type'    => 'ListItem',
					'position' => $idx + 1,
					'name'     => $crumb['name'],
					'item'     => $crumb['url'],
				);
			}
			$graph[] = array(
				'@type'           => 'BreadcrumbList',
				'itemListElement' => $items,
			);
		}

		if ( ! empty( $meta['post'] ) && $meta['post'] instanceof WP_Post ) {
			$post    = $meta['post'];
			$graph[] = array(
				'@type'         => 'NewsArticle',
				'headline'      => get_the_title( $post ),
				'description'   => $meta['description'],
				'image'         => array( $meta['og_image'] ),
				'datePublished' => get_the_date( DATE_W3C, $post ),
				'dateModified'  => get_the_modified_date( DATE_W3C, $post ),
				'publisher'     => array( '@id' => $school_id ),
				'mainEntityOfPage' => $meta['canonical'],
			);
		}

		return array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		);
	}

	/**
	 * Build XML Sitemap string for all 17 public routes and published school news.
	 */
	public static function build_sitemap_xml() {
		$pairs  = self::hreflang_pairs();
		$routes = self::public_routes();

		$xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

		foreach ( $routes as $route ) {
			$loc      = Rowad_Router::get_url( $route );
			$priority = in_array( $route, array( 'gateway', 'national', 'international' ), true ) ? '1.0' : '0.8';
			$xml     .= "  <url>\n";
			$xml     .= '    <loc>' . esc_url( $loc ) . "</loc>\n";
			$xml     .= "    <changefreq>weekly</changefreq>\n";
			$xml     .= "    <priority>{$priority}</priority>\n";
			if ( isset( $pairs[ $route ] ) ) {
				foreach ( $pairs[ $route ] as $hl => $target ) {
					$xml .= '    <xhtml:link rel="alternate" hreflang="' . esc_attr( $hl ) . '" href="' . esc_url( Rowad_Router::get_url( $target ) ) . "\" />\n";
				}
			}
			$xml .= "  </url>\n";
		}

		$news_posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'meta_key'       => '_rowad_is_school_news',
				'meta_value'     => '1',
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		foreach ( (array) $news_posts as $post ) {
			$xml .= "  <url>\n";
			$xml .= '    <loc>' . esc_url( get_permalink( $post ) ) . "</loc>\n";
			$xml .= '    <lastmod>' . esc_html( get_the_modified_date( 'Y-m-d', $post ) ) . "</lastmod>\n";
			$xml .= "    <changefreq>monthly</changefreq>\n";
			$xml .= "    <priority>0.6</priority>\n";
			$xml .= "  </url>\n";
		}

		$xml .= '</urlset>' . "\n";
		return $xml;
	}
}
