<?php
declare( strict_types=1 );

namespace Velora\Shared\Security;

/**
 * Thin wrapper around WordPress nonces: consistent prefix and field name.
 *
 * A nonce proves the user MEANT to perform an action (CSRF protection).
 * It does not prove the user is ALLOWED to. Always pair it with a capability check.
 */
final class Nonce {

	/** Own field name so we never collide with other forms on the same page. */
	public const FIELD = '_velora_nonce';

	/** "clear_logs" becomes "velora_clear_logs". */
	public static function action( string $name ): string {
		return 'velora_' . $name;
	}

	/** Prints the hidden nonce field inside a form. */
	public static function render( string $name ): void {
		wp_nonce_field( self::action( $name ), self::FIELD, false, true );
	}

	/** Adds a nonce to a URL (for GET links such as "Delete"). Returns an unescaped URL. */
	public static function url( string $url, string $name ): string {
		return wp_nonce_url( $url, self::action( $name ), self::FIELD );
	}

	public static function verify( string $nonce, string $name ): bool {
		return '' !== $nonce && false !== wp_verify_nonce( $nonce, self::action( $name ) );
	}

	/** Verifies the nonce sent with the current request (POST first, then GET). */
	public static function verify_request( string $name ): bool {
		// phpcs:disable WordPress.Security.NonceVerification
		$raw = $_POST[ self::FIELD ] ?? $_GET[ self::FIELD ] ?? '';
		// phpcs:enable WordPress.Security.NonceVerification

		if ( ! is_string( $raw ) ) {
			return false;
		}

		return self::verify( sanitize_text_field( wp_unslash( $raw ) ), $name );
	}
}