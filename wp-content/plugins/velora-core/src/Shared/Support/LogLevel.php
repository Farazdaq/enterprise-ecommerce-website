<?php
declare( strict_types=1 );

namespace Velora\Shared\Support;

/**
 * Log severities (same names as PSR-3, trimmed to six).
 */
final class LogLevel {

	public const DEBUG    = 'debug';
	public const INFO     = 'info';
	public const NOTICE   = 'notice';
	public const WARNING  = 'warning';
	public const ERROR    = 'error';
	public const CRITICAL = 'critical';

	private const PRIORITY = array(
		self::DEBUG    => 100,
		self::INFO     => 200,
		self::NOTICE   => 250,
		self::WARNING  => 300,
		self::ERROR    => 400,
		self::CRITICAL => 500,
	);

	public static function is_valid( string $level ): bool {
		return isset( self::PRIORITY[ $level ] );
	}

	/** Unknown levels are treated as errors, so they are never silently dropped. */
	public static function priority( string $level ): int {
		return self::PRIORITY[ $level ] ?? self::PRIORITY[ self::ERROR ];
	}
}