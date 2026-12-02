<?php
declare( strict_types=1 );

namespace Velora\Shared\Security;

/**
 * Velora's permission names, mapped to WordPress capabilities in one place.
 *
 * Code asks "can this user VIEW_LOGS?", never "is this user an administrator?".
 * Today every permission maps to manage_options. Later we can map them to custom
 * capabilities or roles by editing the map (or via the filter) without touching callers.
 */
final class Capabilities {

	public const MANAGE_PLATFORM = 'manage_platform';
	public const VIEW_LOGS       = 'view_logs';
	public const CLEAR_LOGS      = 'clear_logs';

	private const DEFAULT_MAP = array(
		self::MANAGE_PLATFORM => 'manage_options',
		self::VIEW_LOGS       => 'manage_options',
		self::CLEAR_LOGS      => 'manage_options',
	);

	/**
	 * The WordPress capability behind a Velora permission.
	 * Unknown permissions map to "do_not_allow", which WordPress always denies.
	 */
	public static function wp_capability( string $permission ): string {
		$map = apply_filters( 'velora/security/capability_map', self::DEFAULT_MAP );

		if ( ! is_array( $map ) ) {
			$map = self::DEFAULT_MAP; // A broken filter must not open or crash anything.
		}

		$capability = $map[ $permission ] ?? '';

		return ( is_string( $capability ) && '' !== $capability ) ? $capability : 'do_not_allow';
	}

	/**
	 * Does the current user hold this permission?
	 * Call on or after "init" (the current user is not reliable earlier).
	 *
	 * @param mixed ...$args Optional object IDs for meta capabilities.
	 */
	public static function can( string $permission, ...$args ): bool {
		return current_user_can( self::wp_capability( $permission ), ...$args );
	}
}