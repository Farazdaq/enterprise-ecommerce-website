<?php
declare( strict_types=1 );

namespace Velora\Shared\Helpers;

/**
 * Renders WordPress admin notices. All text is escaped here, so callers pass PLAIN text.
 */
final class AdminNotice {

	public const ERROR   = 'error';
	public const WARNING = 'warning';
	public const SUCCESS = 'success';
	public const INFO    = 'info';

	private const TYPES = array( self::ERROR, self::WARNING, self::SUCCESS, self::INFO );

	/** Echo the notice. Call from an "admin_notices" callback. */
	public static function render( string $type, string $message, string $title = '' ): void {
		echo self::html( $type, $message, $title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in html().
	}

	public static function html( string $type, string $message, string $title = '' ): string {
		$type   = in_array( $type, self::TYPES, true ) ? $type : self::INFO;
		$prefix = '' === $title ? '' : '<strong>' . esc_html( $title ) . ':</strong> ';

		return sprintf(
			'<div class="notice notice-%1$s"><p>%2$s%3$s</p></div>',
			esc_attr( $type ),
			$prefix,
			esc_html( $message )
		);
	}
}