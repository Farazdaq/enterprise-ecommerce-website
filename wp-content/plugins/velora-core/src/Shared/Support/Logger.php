<?php
declare( strict_types=1 );

namespace Velora\Shared\Support;

final class Logger {

	public static function error( string $message ): void {
		self::write( 'ERROR', $message );
	}

	public static function info( string $message ): void {
		self::write( 'INFO', $message );
	}

	private static function write( string $level, string $message ): void {
		if ( Environment::is_debug_log() ) {
			error_log( sprintf( '[VELORA][%s][%s] %s', Environment::type(), $level, $message ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}
}