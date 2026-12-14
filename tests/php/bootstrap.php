<?php
/**
 * Rowad Al-Omaraa PHP Unit & REST Integration Test Bootstrap.
 */

if ( ! defined( 'ABSPATH' ) ) {
	$_SERVER['HTTP_HOST']   = 'schools.local';
	$_SERVER['REQUEST_URI'] = '/';
	$wp_load = 'C:/Users/hamoe/Local Sites/schools/app/public/wp-load.php';
	if ( ! file_exists( $wp_load ) ) {
		fwrite( STDERR, "wp-load.php not found at {$wp_load}\n" );
		exit( 1 );
	}
	require_once $wp_load;
}

class RowadAssertionError extends RuntimeException {}

class RowadTestRunner {

	private $suite = '';
	private $passed = 0;
	private $failed = 0;
	private $assertions = 0;
	private $failures = array();

	public function setSuite( $name ) {
		$this->suite = (string) $name;
		echo "\n[SUITE] {$this->suite}\n";
	}

	public function test( $name, callable $fn ) {
		$t0 = microtime( true );
		try {
			$fn( $this );
			$ms = round( ( microtime( true ) - $t0 ) * 1000, 1 );
			$this->passed++;
			echo "  PASS  {$name} ({$ms}ms)\n";
		} catch ( Throwable $e ) {
			$ms = round( ( microtime( true ) - $t0 ) * 1000, 1 );
			$this->failed++;
			$msg = $e->getMessage() . ' @ ' . basename( $e->getFile() ) . ':' . $e->getLine();
			$this->failures[] = array(
				'suite' => $this->suite,
				'test'  => $name,
				'error' => $msg,
			);
			echo "  FAIL  {$name} ({$ms}ms) -> {$msg}\n";
		} finally {
			wp_set_current_user( 0 );
		}
	}

	public function assertTrue( $cond, $msg = 'Expected true' ) {
		$this->assertions++;
		if ( true !== $cond ) {
			throw new RowadAssertionError( $msg . ' (got ' . var_export( $cond, true ) . ')' );
		}
	}

	public function assertFalse( $cond, $msg = 'Expected false' ) {
		$this->assertions++;
		if ( false !== $cond ) {
			throw new RowadAssertionError( $msg . ' (got ' . var_export( $cond, true ) . ')' );
		}
	}

	public function assertSame( $expected, $actual, $msg = '' ) {
		$this->assertions++;
		if ( $expected !== $actual ) {
			$prefix = $msg ? $msg . ': ' : '';
			throw new RowadAssertionError(
				$prefix . 'expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true )
			);
		}
	}

	public function assertEquals( $expected, $actual, $msg = '' ) {
		$this->assertions++;
		if ( $expected != $actual ) { // phpcs:ignore WordPress.PHP.StrictComparisons.LooseComparison
			$prefix = $msg ? $msg . ': ' : '';
			throw new RowadAssertionError(
				$prefix . 'expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true )
			);
		}
	}

	public function assertContains( $needle, $haystack, $msg = '' ) {
		$this->assertions++;
		$ok = is_array( $haystack ) ? in_array( $needle, $haystack, true ) : ( false !== strpos( (string) $haystack, (string) $needle ) );
		if ( ! $ok ) {
			$prefix = $msg ? $msg . ': ' : '';
			throw new RowadAssertionError( $prefix . "expected haystack to contain '" . $needle . "'" );
		}
	}

	public function assertNotContains( $needle, $haystack, $msg = '' ) {
		$this->assertions++;
		$found = is_array( $haystack ) ? in_array( $needle, $haystack, true ) : ( false !== strpos( (string) $haystack, (string) $needle ) );
		if ( $found ) {
			$prefix = $msg ? $msg . ': ' : '';
			throw new RowadAssertionError( $prefix . "expected haystack NOT to contain '" . $needle . "'" );
		}
	}

	public function assertArrayHasKey( $key, $arr, $msg = '' ) {
		$this->assertions++;
		if ( ! is_array( $arr ) || ! array_key_exists( $key, $arr ) ) {
			$prefix = $msg ? $msg . ': ' : '';
			throw new RowadAssertionError( $prefix . "missing key '{$key}'" );
		}
	}

	public function assertArrayNotHasKey( $key, $arr, $msg = '' ) {
		$this->assertions++;
		if ( is_array( $arr ) && array_key_exists( $key, $arr ) ) {
			$prefix = $msg ? $msg . ': ' : '';
			throw new RowadAssertionError( $prefix . "unexpected key '{$key}'" );
		}
	}

	public function userId( $login ) {
		$u = get_user_by( 'login', $login );
		$this->assertTrue( $u instanceof WP_User && $u->ID > 0, "Expected user '{$login}' to exist" );
		return (int) $u->ID;
	}

	public function restCall( $user_id, $method, $route, $params = array() ) {
		wp_set_current_user( (int) $user_id );
		$req = new WP_REST_Request( $method, $route );
		foreach ( $params as $k => $v ) {
			$req->set_param( $k, $v );
		}
		$res = rest_do_request( $req );
		return array(
			'status' => (int) $res->get_status(),
			'data'   => $res->get_data(),
		);
	}

	public function summary() {
		$total = $this->passed + $this->failed;
		echo "\n----------------------------------------\n";
		echo "PHP Tests: {$this->passed}/{$total} passed, {$this->failed} failed ({$this->assertions} assertions)\n";
		if ( ! empty( $this->failures ) ) {
			echo "\nFailures:\n";
			foreach ( $this->failures as $f ) {
				echo " - [{$f['suite']}] {$f['test']}: {$f['error']}\n";
			}
		}
		return 0 === $this->failed ? 0 : 1;
	}
}
