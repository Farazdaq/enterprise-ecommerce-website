<?php
declare( strict_types=1 );

namespace Velora\Shared\Support;

use Velora\Shared\Helpers\Filesystem;
use Velora\Shared\Helpers\Paths;

/**
 * Where and how logs are stored on disk. The only class that knows the log file name format.
 */
final class LogStorage {

	public const CRON_HOOK = 'velora_core_purge_logs';

	private const DIR_NAME   = 'velora-logs';
	private const NAME_REGEX = '/^velora-\d{4}-\d{2}-\d{2}-[a-f0-9]{8}\.log$/';

	/** Absolute directory path (no trailing slash). Not cached: multisite switches blogs. */
	public static function directory(): string {
		$uploads = wp_upload_dir( null, false );
		$base    = ! empty( $uploads['basedir'] ) ? $uploads['basedir'] : WP_CONTENT_DIR . '/uploads';
		$dir     = Paths::join( $base, self::DIR_NAME );

		/**
		 * Lets production move logs outside the web root.
		 * Note: uninstall.php does not see this filter.
		 */
		return rtrim( (string) apply_filters( 'velora/log/directory', $dir ), '/\\' );
	}

	/** Creates the directory (protected against web access on first creation). */
	private static function ensure_directory(): bool {
		$dir    = self::directory();
		$is_new = ! is_dir( $dir );

		if ( ! Filesystem::ensure_directory( $dir ) ) {
			return false;
		}

		if ( $is_new ) {
			Filesystem::protect_directory( $dir );
		}

		return true;
	}

	/** One file per UTC day. A salted hash makes the file name unguessable. */
	public static function current_file_name(): string {
		$date = gmdate( 'Y-m-d' );
		$salt = defined( 'AUTH_SALT' ) ? AUTH_SALT : 'velora';
		$hash = substr( hash_hmac( 'sha256', $date, $salt ), 0, 8 );

		return "velora-{$date}-{$hash}.log";
	}

	public static function is_valid_name( string $name ): bool {
		return 1 === preg_match( self::NAME_REGEX, $name );
	}

	public static function write( string $line ): bool {
		if ( ! self::ensure_directory() ) {
			return false;
		}

		return Filesystem::append(
			Paths::join( self::directory(), self::current_file_name() ),
			$line . PHP_EOL
		);
	}

	/**
	 * @return array<int, array{name:string,date:string,size:int,modified:int}> Newest first.
	 */
	public static function files(): array {
		$files = array();

		foreach ( Filesystem::matching( Paths::join( self::directory(), 'velora-*.log' ) ) as $path ) {
			$name = basename( $path );
			if ( self::is_valid_name( $name ) ) {
				$files[] = array(
					'name'     => $name,
					'date'     => substr( $name, 7, 10 ), // YYYY-MM-DD, straight from the name format.
					'size'     => (int) filesize( $path ),
					'modified' => (int) filemtime( $path ),
				);
			}
		}

		usort(
			$files,
			static function ( $a, $b ) {
				return strcmp( $b['name'], $a['name'] ); // Date is first in the name.
			}
		);

		return $files;
	}

	/**
	 * Last N lines of a log file, oldest first.
	 *
	 * @return string[]
	 */
	public static function tail( string $name, int $max_lines = 300 ): array {
		if ( ! self::is_valid_name( $name ) ) {
			return array();
		}

		return Filesystem::tail( Paths::join( self::directory(), $name ), $max_lines );
	}

	/** Deletes every log file. Returns how many were removed. */
	public static function clear(): int {
		$count = 0;
		foreach ( self::files() as $file ) {
			if ( Filesystem::delete( Paths::join( self::directory(), $file['name'] ) ) ) {
				++$count;
			}
		}
		return $count;
	}

	/** Cron callback: removes files older than the retention period. */
	public static function purge_expired(): void {
		$days   = max( 1, (int) apply_filters( 'velora/log/retention_days', 14 ) );
		$cutoff = time() - ( $days * DAY_IN_SECONDS );

		foreach ( self::files() as $file ) {
			if ( $file['modified'] < $cutoff ) {
				Filesystem::delete( Paths::join( self::directory(), $file['name'] ) );
			}
		}
	}

	public static function schedule_purge(): void {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	/** Used by uninstall.php: removes files, protection files and the folder. */
	public static function delete_everything(): void {
		self::clear();

		$dir = self::directory();
		Filesystem::delete( Paths::join( $dir, 'index.php' ) );
		Filesystem::delete( Paths::join( $dir, '.htaccess' ) );
		Filesystem::remove_directory( $dir );
	}
}