<?php
declare( strict_types=1 );

namespace Velora\Core;

use Velora\Shared\Support\Logger;

/**
 * Records fatal errors that originate inside this plugin.
 *
 * It does NOT replace WordPress's error handling and does not install
 * set_error_handler(): hijacking errors globally would hide other plugins' problems.
 */
final class ErrorHandler {

	private static bool $registered = false;

	public static function register(): void {
		if ( self::$registered ) {
			return;
		}
		self::$registered = true;

		register_shutdown_function( array( self::class, 'handle_shutdown' ) );
	}

	public static function handle_shutdown(): void {
		$error = error_get_last();
		if ( null === $error ) {
			return;
		}

		$fatal = array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR );
		if ( ! in_array( $error['type'], $fatal, true ) ) {
			return;
		}

		// Only our own files. Other plugins' fatals are not our business.
		$file = wp_normalize_path( (string) $error['file'] );
		if ( 0 !== strpos( $file, wp_normalize_path( VELORA_CORE_PATH ) ) ) {
			return;
		}

		Logger::critical(
			'Fatal error: {message}',
			array(
				'message' => $error['message'],
				'file'    => Logger::relative_path( $file ),
				'line'    => $error['line'],
			)
		);
	}
}