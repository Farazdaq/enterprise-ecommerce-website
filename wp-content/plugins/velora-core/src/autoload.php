<?php
/**
 * PSR-4 autoloader for the Velora\ namespace: Velora\Foo\Bar -> src/Foo/Bar.php
 *
 * Shared by velora-core.php and uninstall.php, so both resolve classes the same way.
 * Kept free of modern syntax so it loads even on very old PHP versions.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

spl_autoload_register(
	static function ( $class ) {
		$prefix = 'Velora\\';
		if ( strncmp( $class, $prefix, strlen( $prefix ) ) !== 0 ) {
			return;
		}
		$relative = substr( $class, strlen( $prefix ) );
		$file     = __DIR__ . '/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);