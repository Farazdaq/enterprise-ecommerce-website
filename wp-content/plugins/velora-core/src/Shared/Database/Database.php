<?php
declare( strict_types=1 );

namespace Velora\Shared\Database;

use Velora\Shared\Exceptions\DatabaseException;
use Velora\Shared\Support\Environment;
use Velora\Shared\Support\Logger;

/**
 * The ONLY class (with Tables and Schema) that talks to $wpdb.
 *
 * Rules for SQL passed to get_row/get_results/get_var/execute:
 *   - build it only from literals and Database::table() names (backtick-quoted);
 *   - every value goes through %s / %d / %f placeholders in $args;
 *   - a literal percent sign is written %%.
 *
 * Failures are logged and thrown as DatabaseException.
 */
final class Database {

	private static int $transaction_depth = 0;

	public static function wpdb(): \wpdb {
		global $wpdb;

		return $wpdb;
	}

	/** Full table name for a known table key. */
	public static function table( string $key ): string {
		return Tables::name( $key );
	}

	/* ------------------------------------------------------------------
	 * Writes (values are escaped by wpdb using the given formats)
	 * ---------------------------------------------------------------- */

	/**
	 * @param array<string,mixed> $data    column => value
	 * @param string[]            $formats one of %d %s %f per column, same order as $data
	 * @return int The new row ID.
	 */
	public static function insert( string $table_key, array $data, array $formats ): int {
		$table = self::table( $table_key );

		self::run(
			static function ( \wpdb $db ) use ( $table, $data, $formats ) {
				return $db->insert( $table, $data, $formats );
			},
			'insert'
		);

		return (int) self::wpdb()->insert_id;
	}

	/**
	 * @param array<string,mixed> $data
	 * @param array<string,mixed> $where
	 * @param string[]            $formats
	 * @param string[]            $where_formats
	 * @return int Rows changed (0 when the values were already identical).
	 */
	public static function update( string $table_key, array $data, array $where, array $formats, array $where_formats ): int {
		$table = self::table( $table_key );

		return (int) self::run(
			static function ( \wpdb $db ) use ( $table, $data, $where, $formats, $where_formats ) {
				return $db->update( $table, $data, $where, $formats, $where_formats );
			},
			'update'
		);
	}

	/**
	 * Runs any statement (DELETE, DROP, START TRANSACTION ...).
	 *
	 * @param array<int,mixed> $args
	 */
	public static function execute( string $sql, array $args = array() ): int {
		$query = self::prepared( $sql, $args );

		return (int) self::run(
			static function ( \wpdb $db ) use ( $query ) {
				return $db->query( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- prepared above.
			},
			'query'
		);
	}

	/* ------------------------------------------------------------------
	 * Reads
	 * ---------------------------------------------------------------- */

	/**
	 * @param array<int,mixed> $args
	 * @return array<string,mixed>|null
	 */
	public static function get_row( string $sql, array $args = array() ): ?array {
		$query = self::prepared( $sql, $args );

		$row = self::run(
			static function ( \wpdb $db ) use ( $query ) {
				return $db->get_row( $query, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			},
			'get_row'
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * @param array<int,mixed> $args
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_results( string $sql, array $args = array() ): array {
		$query = self::prepared( $sql, $args );

		$rows = self::run(
			static function ( \wpdb $db ) use ( $query ) {
				return $db->get_results( $query, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			},
			'get_results'
		);

		return is_array( $rows ) ? $rows : array();
	}

	/** @param array<int,mixed> $args */
	public static function get_var( string $sql, array $args = array() ): ?string {
		$query = self::prepared( $sql, $args );

		$value = self::run(
			static function ( \wpdb $db ) use ( $query ) {
				return $db->get_var( $query ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			},
			'get_var'
		);

		return null === $value ? null : (string) $value;
	}

	public static function table_exists( string $table_key ): bool {
		$name  = self::table( $table_key );
		$found = self::get_var( 'SHOW TABLES LIKE %s', array( self::wpdb()->esc_like( $name ) ) );

		// Case-insensitive: Windows MySQL lower-cases table names.
		return null !== $found && 0 === strcasecmp( $found, $name );
	}

	/* ------------------------------------------------------------------
	 * Transactions (InnoDB only)
	 * ---------------------------------------------------------------- */

	/**
	 * Runs $callback atomically. Any exception rolls everything back and is re-thrown.
	 * Nested calls join the outermost transaction (no savepoints).
	 *
	 * @template T
	 * @param callable():T $callback
	 * @return T
	 */
	public static function transaction( callable $callback ) {
		if ( self::$transaction_depth > 0 ) {
			++self::$transaction_depth;
			try {
				return $callback();
			} finally {
				--self::$transaction_depth;
			}
		}

		self::execute( 'START TRANSACTION' );
		self::$transaction_depth = 1;

		try {
			$result = $callback();
			self::execute( 'COMMIT' );

			return $result;
		} catch ( \Throwable $e ) {
			try {
				self::execute( 'ROLLBACK' );
			} catch ( \Throwable $rollback_error ) {
				unset( $rollback_error ); // Already failing. The original exception matters most.
			}
			throw $e;
		} finally {
			self::$transaction_depth = 0;
		}
	}

	/* ------------------------------------------------------------------
	 * Internals
	 * ---------------------------------------------------------------- */

	/** @param array<int,mixed> $args */
	private static function prepared( string $sql, array $args ): string {
		if ( array() === $args ) {
			return $sql;
		}

		$query = self::wpdb()->prepare( $sql, $args ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders

		if ( ! is_string( $query ) || '' === $query ) {
			throw new \InvalidArgumentException( 'Could not prepare SQL: check the placeholders and arguments.' );
		}

		return $query;
	}

	/**
	 * Executes $operation with wpdb's own error printing switched off, then converts
	 * any error into an exception.
	 *
	 * @param callable(\wpdb):mixed $operation
	 * @return mixed
	 */
	private static function run( callable $operation, string $name ) {
		$wpdb     = self::wpdb();
		$previous = $wpdb->suppress_errors( true );

		$wpdb->last_error = '';

		try {
			$result = $operation( $wpdb );
		} finally {
			$wpdb->suppress_errors( $previous );
		}

		if ( false === $result || '' !== $wpdb->last_error ) {
			throw self::failure( $name, $wpdb );
		}

		return $result;
	}

	private static function failure( string $operation, \wpdb $wpdb ): DatabaseException {
		$error   = '' !== $wpdb->last_error ? $wpdb->last_error : 'Unknown database error.';
		$context = array(
			'operation' => $operation,
			'db_error'  => $error,
		);

		// The query text can contain data: log it only on developer machines.
		if ( Environment::is_development() ) {
			$context['query'] = $wpdb->last_query;
		}

		Logger::error( 'Database {operation} failed: {db_error}', $context );

		return new DatabaseException( sprintf( 'Database %s failed: %s', $operation, $error ) );
	}
}