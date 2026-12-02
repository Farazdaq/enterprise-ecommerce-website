<?php
declare( strict_types=1 );

namespace Velora\Shared\Database;

/**
 * The only source of table names. Unknown keys are rejected, so a table name can never
 * come from request data.
 */
final class Tables {

	public const EVENTS = 'events';

	/** Every table the plugin owns. Add new keys here. */
	private const KEYS = array( self::EVENTS );

	private const PREFIX = 'velora_';

	/** @return string[] */
	public static function keys(): array {
		return self::KEYS;
	}

	public static function is_known( string $key ): bool {
		return in_array( $key, self::KEYS, true );
	}

	/** Full table name, e.g. "wp_velora_events". Per site on multisite. */
	public static function name( string $key ): string {
		if ( ! self::is_known( $key ) ) {
			throw new \InvalidArgumentException( sprintf( 'Unknown table "%s".', $key ) );
		}

		global $wpdb;

		return $wpdb->prefix . self::PREFIX . $key;
	}
}