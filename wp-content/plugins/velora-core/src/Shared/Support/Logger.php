<?php
declare( strict_types=1 );

namespace Velora\Shared\Support;
use Velora\Shared\Helpers\Paths;

/**
 * Leveled logger.
 *
 *   Logger::error( 'Module {module} failed.', array( 'module' => 'store', 'exception' => $e ) );
 *
 * Placeholders like {module} are filled from the context. Unused context is
 * appended as JSON. Logging never throws: a broken logger must not break the site.
 */
final class Logger {

	public static function debug( string $message, array $context = array() ): void {
		self::log( LogLevel::DEBUG, $message, $context );
	}

	public static function info( string $message, array $context = array() ): void {
		self::log( LogLevel::INFO, $message, $context );
	}

	public static function notice( string $message, array $context = array() ): void {
		self::log( LogLevel::NOTICE, $message, $context );
	}

	public static function warning( string $message, array $context = array() ): void {
		self::log( LogLevel::WARNING, $message, $context );
	}

	public static function error( string $message, array $context = array() ): void {
		self::log( LogLevel::ERROR, $message, $context );
	}

	public static function critical( string $message, array $context = array() ): void {
		self::log( LogLevel::CRITICAL, $message, $context );
	}

	/** Lowest level that is recorded in the current environment. */
	public static function minimum_level(): string {
		$defaults = array(
			'local'       => LogLevel::DEBUG,
			'development' => LogLevel::DEBUG,
			'staging'     => LogLevel::INFO,
			'production'  => LogLevel::WARNING,
		);

		$level = $defaults[ Environment::type() ] ?? LogLevel::WARNING;
		$level = (string) apply_filters( 'velora/log/min_level', $level );

		return LogLevel::is_valid( $level ) ? $level : LogLevel::WARNING;
	}

	public static function log( string $level, string $message, array $context = array() ): void {
		try {
			if ( LogLevel::priority( $level ) < LogLevel::priority( self::minimum_level() ) ) {
				return;
			}

			$line    = self::format( $level, $message, $context );
			$written = LogStorage::write( $line );

			// Fall back to PHP's log if our file is not writable, and mirror serious
			// problems there when the site owner enabled WP_DEBUG_LOG.
			$serious = LogLevel::priority( $level ) >= LogLevel::priority( LogLevel::ERROR );
			if ( ! $written || ( $serious && Environment::is_debug_log() ) ) {
				error_log( '[VELORA] ' . $line ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
		} catch ( \Throwable $e ) {
			// Intentionally silent.
			unset( $e );
		}
	}

	private static function format( string $level, string $message, array $context ): string {
		$context = self::normalize( self::redact( $context ) );
		$text    = self::interpolate( $message, $context );

		// Remove line breaks so one entry is always one line (prevents log forging).
		$text = (string) preg_replace( '/[\r\n]+/', ' ', $text );

		// Keep only context that the message did not already print.
		$extra = array();
		foreach ( $context as $key => $value ) {
			if ( false === strpos( $message, '{' . $key . '}' ) ) {
				$extra[ $key ] = $value;
			}
		}

		$json = array() === $extra
			? ''
			: ' ' . wp_json_encode( $extra, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR );

		return sprintf(
			'[%s] [%s] [%s] %s%s',
			gmdate( 'Y-m-d H:i:s' ), // UTC
			strtoupper( $level ),
			Environment::type(),
			$text,
			$json
		);
	}

	/** Replaces {key} with scalar context values. */
	private static function interpolate( string $message, array $context ): string {
		$replace = array();
		foreach ( $context as $key => $value ) {
			if ( null === $value || is_scalar( $value ) ) {
				$replace[ '{' . $key . '}' ] = (string) $value;
			}
		}
		return strtr( $message, $replace );
	}

	/** Turns Throwables into safe arrays. */
	private static function normalize( array $context ): array {
		foreach ( $context as $key => $value ) {
			if ( $value instanceof \Throwable ) {
				$context[ $key ] = self::exception_data( $value );
			}
		}
		return $context;
	}

	private static function exception_data( \Throwable $e ): array {
		$data = array(
			'class'   => get_class( $e ),
			'message' => $e->getMessage(),
			'file'    => Paths::relative( $e->getFile() ),
			'line'    => $e->getLine(),
		);

		// Stack traces are great for developers and noisy or sensitive elsewhere.
		if ( Environment::is_development() ) {
			$data['trace'] = substr( $e->getTraceAsString(), 0, 1500 );
		}

		return $data;
	}

	/** Masks values whose key suggests a secret. */
	private static function redact( array $context ): array {
		foreach ( $context as $key => $value ) {
			if ( 1 === preg_match( '/pass|secret|token|api[_-]?key|authorization|cookie|card|cvv/i', (string) $key ) ) {
				$context[ $key ] = '[redacted]';
			} elseif ( is_array( $value ) ) {
				$context[ $key ] = self::redact( $value );
			}
		}
		return $context;
	}

	public static function relative_path( string $path ): string {
		return str_replace( wp_normalize_path( ABSPATH ), '', wp_normalize_path( $path ) );
	}
}