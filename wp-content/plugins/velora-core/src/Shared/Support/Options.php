<?php
declare( strict_types=1 );

namespace Velora\Shared\Support;

/**
 * Central registry of the plugin's option names.
 * Contains no business logic, so uninstall.php can load it directly.
 */
final class Options {

	public const PREFIX = 'velora_core_';

	/** Transient used as an upgrade lock. */
	public const LOCK_TRANSIENT = 'velora_core_upgrade_lock';

	/** Every option key the plugin owns (without prefix). */
	public const KEYS = array(
		'version',        // Plugin version that last ran.
		'db_version',     // Schema/data version that last completed.
		'installed_at',   // Unix timestamp of first install.
		'flush_rewrite',  // 'yes' when rewrite rules need a flush.
		'upgrade_error',  // Message of the last failed upgrade.
	);

	public static function name( string $key ): string {
		return self::PREFIX . $key;
	}

	/** @return string[] Full option names, for cleanup. */
	public static function names(): array {
		return array_map( array( self::class, 'name' ), self::KEYS );
	}

	/**
	 * @param mixed $default
	 * @return mixed
	 */
	public static function get( string $key, $default = false ) {
		return get_option( self::name( $key ), $default );
	}

	/** @param mixed $value */
	public static function update( string $key, $value ): bool {
		return update_option( self::name( $key ), $value );
	}

	public static function delete( string $key ): bool {
		return delete_option( self::name( $key ) );
	}
}