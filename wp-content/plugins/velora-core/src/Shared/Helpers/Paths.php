<?php
declare( strict_types=1 );

namespace Velora\Shared\Helpers;

/**
 * Path utilities. All results use forward slashes (works on Windows and Linux).
 */
final class Paths {

	/** Path relative to the WordPress root, so logs don't reveal the server layout. */
	public static function relative( string $path ): string {
		$path = wp_normalize_path( $path );
		$root = trailingslashit( wp_normalize_path( ABSPATH ) );

		return 0 === strpos( $path, $root ) ? substr( $path, strlen( $root ) ) : $path;
	}

	/** Joins two segments with exactly one slash between them. */
	public static function join( string $base, string $child ): string {
		return untrailingslashit( wp_normalize_path( $base ) ) . '/' . ltrim( wp_normalize_path( $child ), '/' );
	}

	/**
	 * Is $path located below $base?
	 *
	 * - Compares whole directory names: ".../velora-core-evil/x.php" is NOT inside ".../velora-core".
	 * - Rejects any path containing a ".." segment.
	 * - Does not resolve symlinks. For user-supplied paths, call realpath() first.
	 */
	public static function is_inside( string $path, string $base ): bool {
		$path = wp_normalize_path( $path );
		$base = trailingslashit( wp_normalize_path( $base ) );

		if ( false !== strpos( '/' . $path . '/', '/../' ) ) {
			return false;
		}

		return 0 === strpos( $path, $base );
	}
}