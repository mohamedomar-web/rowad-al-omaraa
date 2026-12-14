<?php
/**
 * Rowad Al-Omaraa PHP Test Runner.
 */

require_once __DIR__ . '/bootstrap.php';

$t = new RowadTestRunner();
$files = glob( __DIR__ . '/cases/test-*.php' );
sort( $files );

foreach ( $files as $file ) {
	$t->setSuite( basename( $file ) );
	$fn = require $file;
	if ( is_callable( $fn ) ) {
		$fn( $t );
	}
}

exit( $t->summary() );
