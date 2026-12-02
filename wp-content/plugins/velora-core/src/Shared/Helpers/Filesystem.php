<?php
declare( strict_types=1 );

namespace Velora\Shared\Helpers;

// This is the ONLY file allowed to call raw PHP filesystem functions and suppress their warnings.
// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.PHP.NoSilencedErrors.Discouraged

/**
 * Small, warning-free filesystem wrappers. Every method returns a result and never throws,
 * because a failing disk must not break a page.
 */
final class Filesystem {

	/** Creates the directory if needed. True when it exists and is writable. */
	public static function ensure_directory( string $dir ): bool {
		if ( is_dir( $dir ) ) {
			return is_writable( $dir );
		}

		return wp_mkdir_p( $dir ) && is_writable( $dir );
	}

	/**
	 * Adds an empty index.php (no directory listing) and an .htaccess (Apache: deny web access).
	 * Existing files are left untouched. Nginx ignores .htaccess: protect the folder in its config.
	 */
	public static function protect_directory( string $dir ): void {
		$index = Paths::join( $dir, 'index.php' );
		if ( ! is_file( $index ) ) {
			self::write( $index, "<?php\n// Silence is golden.\n" );
		}

		$htaccess = Paths::join( $dir, '.htaccess' );
		if ( ! is_file( $htaccess ) ) {
			self::write(
				$htaccess,
				"<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n"
			);
		}
	}

	public static function write( string $path, string $contents ): bool {
		return false !== @file_put_contents( $path, $contents );
	}

	/** Appends with an exclusive lock, so simultaneous requests don't interleave lines. */
	public static function append( string $path, string $contents ): bool {
		return false !== @file_put_contents( $path, $contents, FILE_APPEND | LOCK_EX );
	}

	/** Deletes a FILE (never a directory). */
	public static function delete( string $path ): bool {
		if ( ! is_file( $path ) ) {
			return false;
		}

		wp_delete_file( $path );

		return ! is_file( $path );
	}

	/** Removes an EMPTY directory. A non-empty one is left alone. */
	public static function remove_directory( string $dir ): bool {
		return is_dir( $dir ) && @rmdir( $dir );
	}

	/** glob() that always returns an array. */
	public static function matching( string $pattern ): array {
		$result = glob( $pattern );

		return false === $result ? array() : $result;
	}

	/**
	 * Last lines of a file, oldest first. Reads at most $max_bytes from the end,
	 * so huge files never exhaust memory.
	 *
	 * @return string[]
	 */
	public static function tail( string $path, int $max_lines = 300, int $max_bytes = 262144 ): array {
		$max_lines = max( 1, $max_lines );

		if ( ! is_readable( $path ) ) {
			return array();
		}

		$size = (int) filesize( $path );
		if ( $size < 1 ) {
			return array();
		}

		$length = min( $size, max( 1, $max_bytes ) );
		$handle = @fopen( $path, 'rb' );
		if ( false === $handle ) {
			return array();
		}

		fseek( $handle, $size - $length );
		$chunk = (string) fread( $handle, $length );
		fclose( $handle );

		if ( '' === trim( $chunk ) ) {
			return array();
		}

		$lines = preg_split( '/\r\n|\r|\n/', trim( $chunk ) );
		$lines = false === $lines ? array() : $lines;

		if ( $length < $size ) {
			array_shift( $lines ); // The first line is probably cut in half.
		}

		return array_slice( $lines, -$max_lines );
	}
}