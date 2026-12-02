<?php
declare( strict_types=1 );

namespace Velora\Shared\Security;

/**
 * Typed access to request data. Every value is unslashed AND sanitized.
 *
 * Types: text, textarea, email, url, int, absint, float, bool, key, slug,
 *        filename, html, ids (list of positive ints), texts (list of strings).
 *
 * Sanitizing is not validating: it cleans a value, it does not prove the value is
 * acceptable. For fixed choices use one_of(). Missing keys return $default untouched.
 */
final class Input {

	/**
	 * @param mixed $default
	 * @return mixed
	 */
	public static function post( string $key, string $type = 'text', $default = null ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput
		if ( ! isset( $_POST[ $key ] ) ) {
			return $default; // Callers verify the nonce with Guard before reading POST data.
		}
		return self::sanitize( wp_unslash( $_POST[ $key ] ), $type );
		// phpcs:enable
	}

	/**
	 * @param mixed $default
	 * @return mixed
	 */
	public static function query( string $key, string $type = 'text', $default = null ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput
		if ( ! isset( $_GET[ $key ] ) ) {
			return $default;
		}
		return self::sanitize( wp_unslash( $_GET[ $key ] ), $type );
		// phpcs:enable
	}

	/**
	 * Sanitizes any value (request data, REST params, option values) by type.
	 *
	 * @param mixed $value
	 * @return mixed
	 */
	public static function sanitize( $value, string $type = 'text' ) {
		if ( 'ids' === $type ) {
			return self::ids( $value );
		}
		if ( 'texts' === $type ) {
			return self::texts( $value );
		}

		// Scalar types never accept arrays or objects.
		if ( ! is_scalar( $value ) ) {
			return match ( $type ) {
				'int', 'absint' => 0,
				'float'         => 0.0,
				'bool'          => false,
				default         => '',
			};
		}

		$string = (string) $value;

		return match ( $type ) {
			'textarea' => sanitize_textarea_field( $string ),
			'email'    => sanitize_email( $string ),
			'url'      => esc_url_raw( $string, array( 'http', 'https' ) ),
			'int'      => (int) $string,
			'absint'   => absint( $string ),
			'float'    => (float) $string,
			'bool'     => filter_var( $string, FILTER_VALIDATE_BOOLEAN ),
			'key'      => sanitize_key( $string ),
			'slug'     => sanitize_title( $string ),
			'filename' => sanitize_file_name( $string ),
			'html'     => wp_kses_post( $string ),
			default    => sanitize_text_field( $string ),
		};
	}

	/**
	 * Allow-list check: returns $value only if it is one of $allowed (strict comparison).
	 *
	 * @param mixed   $value
	 * @param mixed[] $allowed
	 * @param mixed   $default
	 * @return mixed
	 */
	public static function one_of( $value, array $allowed, $default = null ) {
		return in_array( $value, $allowed, true ) ? $value : $default;
	}

	/** @param mixed $value */
	private static function ids( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$ids = array();
		foreach ( $value as $item ) {
			if ( is_numeric( $item ) && absint( $item ) > 0 ) {
				$ids[] = absint( $item );
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/** @param mixed $value */
	private static function texts( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$texts = array();
		foreach ( $value as $item ) {
			if ( is_scalar( $item ) ) {
				$texts[] = sanitize_text_field( (string) $item );
			}
		}

		return $texts;
	}
}