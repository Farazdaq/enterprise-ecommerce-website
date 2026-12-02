<?php
declare( strict_types=1 );

namespace Velora\Shared\Support;

/**
 * Single read-only access point for plugin settings and locations.
 */
final class Config {

	/**
	 * @param string $key     version | slug | text_domain | min_php | min_wp | min_wc | db_version | basename
	 * @param mixed  $default Returned when the key is unknown.
	 * @return mixed
	 */
	public static function get( string $key, $default = null ) {
		$map = array(
			'version'     => VELORA_CORE_VERSION,
			'slug'        => VELORA_CORE_SLUG,
			'text_domain' => 'velora-core',
			'basename'    => VELORA_CORE_BASENAME,
			'min_php'     => VELORA_CORE_MIN_PHP,
			'min_wp'      => VELORA_CORE_MIN_WP,
			'min_wc'      => VELORA_CORE_MIN_WC,
			'db_version'  => VELORA_CORE_DB_VERSION,
		);

		return $map[ $key ] ?? $default;
	}

	/** Absolute filesystem path inside the plugin. */
	public static function path( string $relative = '' ): string {
		return VELORA_CORE_PATH . ltrim( $relative, '/\\' );
	}

	/** Public URL inside the plugin (for CSS, JS, images). */
	public static function url( string $relative = '' ): string {
		return VELORA_CORE_URL . ltrim( $relative, '/\\' );
	}
}