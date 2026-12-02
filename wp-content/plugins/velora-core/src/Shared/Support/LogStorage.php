<?php
declare( strict_types=1 );

namespace Velora\Shared\Support;

/**
 * Where and how logs are stored on disk.
 * Depends only on WordPress functions used inside methods, so uninstall.php can load it alone.
 */
final class LogStorage {

	public const CRON_HOOK = 'velora_core_purge_logs';

	private const DIR_NAME   = 'velora-logs';
	private const NAME_REGEX = '/^velora-\d{4}-\d{2}-\d{2}-[a-f0-9]{8}\.log$/';

	/** Absolute directory path (no trailing slash). Not cached: multisite switches blogs. */
	public static function directory(): string {
		$uploads = wp_upload_dir( null, false );
		$base    = ! empty( $uploads['basedir'] ) ? $uploads['basedir'] : WP_CONTENT_DIR . '/uploads';
		$dir     = wp_normalize_path( $base ) . '/' . self::DIR_NAME;

		/**
		 * Lets production move logs outside the web root.
		 * Note: uninstall.php does not see this filter.
		 */
		return rtrim( (string) apply_filters( 'velora/log/directory', $dir ), '/\\' );
	}

	/** Creates the directory with web-access protection. Returns true if writable. */
	private static function ensure_directory(): bool {
		$dir = self::directory();

		if ( ! is_dir( $dir ) ) {
			if ( ! wp_mkdir_p( $dir ) ) {
				return false;
			}
			// Silence directory listings and block direct downloads (Apache).
			@file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			@file_put_contents(                                                         // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				$dir . '/.htaccess',
				"<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n"
			);
		}

		return is_writable( $dir );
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

		$path = self::directory() . '/' . self::current_file_name();

		return false !== @file_put_contents( $path, $line . PHP_EOL, FILE_APPEND | LOCK_EX ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}

	/**
	 * @return array<int, array{name:string,size:int,modified:int}> Newest first.
	 */
	public static function files(): array {
		$files = array();
		$paths = glob( self::directory() . '/velora-*.log' );

		foreach ( $paths ? $paths : array() as $path ) {
			$name = basename( $path );
			if ( self::is_valid_name( $name ) ) {
				$files[] = array(
					'name'     => $name,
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
	 * Last N lines of a file, oldest first. Reads at most 256 KB from the end.
	 *
	 * @return string[]
	 */
	public static function tail( string $name, int $max_lines = 300 ): array {
		if ( ! self::is_valid_name( $name ) ) {
			return array();
		}

		$path = self::directory() . '/' . $name;
		if ( ! is_readable( $path ) ) {
			return array();
		}

		$size   = (int) filesize( $path );
		$length = min( $size, 262144 );
		$handle = fopen( $path, 'rb' );
		if ( false === $handle ) {
			return array();
		}

		fseek( $handle, $size - $length );
		$chunk = (string) fread( $handle, $length );
		fclose( $handle );

		$lines = preg_split( '/\r\n|\r|\n/', trim( $chunk ) );
		$lines = false === $lines ? array() : $lines;

		if ( $length < $size ) {
			array_shift( $lines ); // First line is probably cut in half.
		}

		return array_slice( $lines, -$max_lines );
	}

	/** Deletes every log file. Returns how many were removed. */
	public static function clear(): int {
		$count = 0;
		foreach ( self::files() as $file ) {
			if ( @unlink( self::directory() . '/' . $file['name'] ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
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
				@unlink( self::directory() . '/' . $file['name'] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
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
		foreach ( array( '/index.php', '/.htaccess' ) as $extra ) {
			if ( is_file( $dir . $extra ) ) {
				@unlink( $dir . $extra ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			}
		}
		if ( is_dir( $dir ) ) {
			@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}
	}
}