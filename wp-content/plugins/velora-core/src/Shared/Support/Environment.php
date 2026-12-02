<?php
declare( strict_types=1 );

namespace Velora\Shared\Support;

/**
 * Read-only facts about where the plugin is running.
 */
final class Environment {

	/** local | development | staging | production */
	public static function type(): string {
		return function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production';
	}

	public static function is_local(): bool {
		return 'local' === self::type();
	}

	public static function is_development(): bool {
		return in_array( self::type(), array( 'local', 'development' ), true );
	}

	public static function is_staging(): bool {
		return 'staging' === self::type();
	}

	public static function is_production(): bool {
		return 'production' === self::type();
	}

	public static function is_debug(): bool {
		return defined( 'WP_DEBUG' ) && WP_DEBUG;
	}

	public static function is_debug_log(): bool {
		return self::is_debug() && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG;
	}

	public static function php_version(): string {
		return PHP_VERSION;
	}

	public static function wp_version(): string {
		return (string) get_bloginfo( 'version' );
	}

	public static function has_woocommerce(): bool {
		return class_exists( 'WooCommerce' );
	}

	public static function woocommerce_version(): string {
		return defined( 'WC_VERSION' ) ? (string) WC_VERSION : '';
	}
}