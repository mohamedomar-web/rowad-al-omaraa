<?php
/**
 * Bilingual SEO unit & integration tests (Rowad_SEO).
 */

return function ( RowadTestRunner $t ) {

	$t->test( 'Rowad_SEO::get_route_meta returns unique metadata for public routes and noindex for private routes', function ( RowadTestRunner $t ) {
		$nat = Rowad_SEO::get_route_meta( 'national' );
		$int = Rowad_SEO::get_route_meta( 'international-programs' );
		$adm = Rowad_SEO::get_route_meta( 'portal-admin' );
		$log = Rowad_SEO::get_route_meta( 'login' );

		$t->assertFalse( $nat['noindex'] );
		$t->assertFalse( $int['noindex'] );
		$t->assertTrue( $adm['noindex'], 'Portal routes must be noindex' );
		$t->assertTrue( $log['noindex'], 'Login route must be noindex' );
		$t->assertTrue( ! empty( $nat['description'] ) && ! empty( $int['description'] ) );
		$t->assertTrue( $nat['title'] !== $int['title'], 'Routes must have distinct titles' );
		$t->assertTrue( isset( $nat['hreflang']['ar-SA'] ) && isset( $nat['hreflang']['en-SA'] ) );
	} );

	$t->test( 'Rowad_SEO::render_head_tags outputs meta description, canonical, hreflang, OG, Twitter & JSON-LD', function ( RowadTestRunner $t ) {
		ob_start();
		Rowad_SEO::render_head_tags( 'international-programs' );
		$html = ob_get_clean();

		$t->assertTrue( false !== strpos( $html, '<meta name="description"' ) );
		$t->assertTrue( false !== strpos( $html, '<link rel="canonical"' ) );
		$t->assertTrue( false !== strpos( $html, 'hreflang="ar-SA"' ) );
		$t->assertTrue( false !== strpos( $html, 'hreflang="en-SA"' ) );
		$t->assertTrue( false !== strpos( $html, '<meta property="og:title"' ) );
		$t->assertTrue( false !== strpos( $html, '<meta name="twitter:card"' ) );
		$t->assertTrue( false !== strpos( $html, '<script type="application/ld+json">' ) );
		$t->assertTrue( false !== strpos( $html, '"@type":"School"' ) );
		$t->assertTrue( false !== strpos( $html, '"@type":"BreadcrumbList"' ) );

		ob_start();
		Rowad_SEO::render_head_tags( 'login' );
		$login_html = ob_get_clean();
		$t->assertTrue( false !== strpos( $login_html, '<meta name="robots" content="noindex, nofollow">' ) );
		$t->assertTrue( false === strpos( $login_html, '<link rel="canonical"' ) );
	} );

	$t->test( 'Rowad_SEO::build_sitemap_xml produces valid XML with public routes and excludes private routes', function ( RowadTestRunner $t ) {
		$xml_str = Rowad_SEO::build_sitemap_xml();
		$xml     = @simplexml_load_string( $xml_str );
		$t->assertTrue( false !== $xml, 'Sitemap must be valid XML' );
		$t->assertTrue( false !== strpos( $xml_str, '/national/' ) );
		$t->assertTrue( false !== strpos( $xml_str, '/international/' ) );
		$t->assertTrue( false !== strpos( $xml_str, '/national/tuition/' ) );
		$t->assertTrue( false === strpos( $xml_str, '/portal/' ), 'Sitemap must exclude /portal/' );
		$t->assertTrue( false === strpos( $xml_str, '/login/' ), 'Sitemap must exclude /login/' );
	} );

	$t->test( 'Rowad_SEO::filter_robots_txt disallows /portal/ and /login/ and advertises sitemap', function ( RowadTestRunner $t ) {
		$robots = Rowad_SEO::filter_robots_txt( "User-agent: *\nDisallow: /wp-admin/\n", '1' );
		$t->assertTrue( false !== strpos( $robots, 'Disallow: /portal/' ) );
		$t->assertTrue( false !== strpos( $robots, 'Disallow: /login/' ) );
		$t->assertTrue( false !== strpos( $robots, 'Sitemap:' ) && false !== strpos( $robots, 'sitemap-rowad.xml' ) );
	} );
};
