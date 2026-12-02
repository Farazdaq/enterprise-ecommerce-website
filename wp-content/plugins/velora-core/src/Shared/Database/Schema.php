<?php
declare( strict_types=1 );

namespace Velora\Shared\Database;

use Velora\Shared\Exceptions\DatabaseException;
use Velora\Shared\Support\Logger;

/**
 * Table definitions and their installation. Run from an Upgrader routine.
 *
 * To change a table: edit its definition below, bump VELORA_CORE_DB_VERSION and add an
 * Upgrader routine that calls Schema::install(). dbDelta can ADD columns and indexes.
 * It cannot drop or rename them: use an explicit statement in the routine for that.
 */
final class Schema {

	/**
	 * Creates or updates all tables, then verifies they exist. Safe to run repeatedly.
	 *
	 * @throws DatabaseException When a table is still missing afterwards.
	 */
	public static function install(): void {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php'; // Not loaded on front-end requests.

		$wpdb    = Database::wpdb();
		$charset = $wpdb->get_charset_collate();
		$before  = self::error_count();

		$previous = $wpdb->suppress_errors( true );
		try {
			foreach ( Tables::keys() as $key ) {
				dbDelta( self::definition( $key, Tables::name( $key ), $charset ) );
			}
		} finally {
			$wpdb->suppress_errors( $previous );
		}

		// dbDelta fails quietly, so check the result ourselves.
		$missing = array();
		foreach ( Tables::keys() as $key ) {
			if ( ! Database::table_exists( $key ) ) {
				$missing[] = Tables::name( $key );
			}
		}

		if ( array() !== $missing ) {
			throw new DatabaseException(
				trim( sprintf( 'Table(s) not created: %s. %s', implode( ', ', $missing ), self::errors_since( $before ) ) )
			);
		}

		Logger::info( 'Database schema installed.' );
	}

	/** Removes every Velora table. Used by uninstall when data removal is enabled. */
	public static function drop_all(): void {
		foreach ( Tables::keys() as $key ) {
			Database::execute( 'DROP TABLE IF EXISTS `' . Tables::name( $key ) . '`' );
		}
	}

	/** @return array<string,array{name:string,exists:bool}> */
	public static function status(): array {
		$out = array();

		foreach ( Tables::keys() as $key ) {
			try {
				$exists = Database::table_exists( $key );
			} catch ( DatabaseException $e ) {
				$exists = false;
				unset( $e );
			}

			$out[ $key ] = array(
				'name'   => Tables::name( $key ),
				'exists' => $exists,
			);
		}

		return $out;
	}

	/* ------------------------------------------------------------------
	 * Definitions
	 * dbDelta is picky: one field per line, two spaces after PRIMARY KEY,
	 * KEY (not INDEX), no trailing comma before the closing parenthesis.
	 * ---------------------------------------------------------------- */

	private static function definition( string $key, string $table, string $charset ): string {
		return match ( $key ) {
			Tables::EVENTS => "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  type varchar(100) NOT NULL,
  object_type varchar(50) NOT NULL DEFAULT '',
  object_id bigint(20) unsigned NOT NULL DEFAULT 0,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  context longtext NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY type_created (type,created_at),
  KEY object_ref (object_type,object_id),
  KEY user_id (user_id)
) ENGINE=InnoDB {$charset};",
			default => throw new \InvalidArgumentException( sprintf( 'No definition for table "%s".', $key ) ),
		};
	}

	/* ------------------------------------------------------------------
	 * Error reporting for failed installs (wpdb keeps every error in $EZSQL_ERROR)
	 * ---------------------------------------------------------------- */

	private static function error_count(): int {
		return isset( $GLOBALS['EZSQL_ERROR'] ) && is_array( $GLOBALS['EZSQL_ERROR'] ) ? count( $GLOBALS['EZSQL_ERROR'] ) : 0;
	}

	private static function errors_since( int $before ): string {
		$errors = isset( $GLOBALS['EZSQL_ERROR'] ) && is_array( $GLOBALS['EZSQL_ERROR'] ) ? $GLOBALS['EZSQL_ERROR'] : array();
		$new    = array_slice( $errors, $before );
		$last   = end( $new );

		return ( is_array( $last ) && ! empty( $last['error_str'] ) ) ? (string) $last['error_str'] : '';
	}
}