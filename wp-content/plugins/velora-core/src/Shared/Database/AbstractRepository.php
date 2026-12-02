<?php
declare( strict_types=1 );

namespace Velora\Shared\Database;

/**
 * Base class for table repositories: one class per table, no SQL in feature code.
 *
 * Column names, ORDER BY and WHERE columns are checked against columns(), so identifiers
 * never come from request data. Values always travel through placeholders.
 *
 * WHERE support is deliberately small: equality (AND-ed) and NULL checks.
 * For anything richer, write a method in the concrete repository using Database::get_results().
 */
abstract class AbstractRepository {

	private const MAX_LIMIT = 1000;

	/** Table key from Tables. */
	abstract protected function table(): string;

	/** @return array<string,string> column => %d | %s | %f */
	abstract protected function columns(): array;

	protected function primary_key(): string {
		return 'id';
	}

	/** @return array<string,mixed>|null */
	public function find( int $id ): ?array {
		$key  = $this->primary_key();
		$rows = $this->all( array( $key => $id ), $key, 'ASC', 1 );

		return $rows[0] ?? null;
	}

	/**
	 * @param array<string,mixed> $where     column => value (null means IS NULL)
	 * @param string              $order_by  A column name. Defaults to the primary key.
	 * @param string              $direction ASC or DESC
	 * @return array<int,array<string,mixed>>
	 */
	public function all( array $where = array(), string $order_by = '', string $direction = 'DESC', int $limit = 50, int $offset = 0 ): array {
		$order_by = '' === $order_by ? $this->primary_key() : $order_by;
		$this->assert_column( $order_by );

		$direction = 'ASC' === strtoupper( $direction ) ? 'ASC' : 'DESC';
		$limit     = max( 1, min( self::MAX_LIMIT, $limit ) );
		$offset    = max( 0, $offset );

		list( $where_sql, $args ) = $this->build_where( $where );

		$sql = sprintf(
			'SELECT * FROM `%s`%s ORDER BY `%s` %s LIMIT %d OFFSET %d',
			Database::table( $this->table() ),
			$where_sql,
			$order_by,
			$direction,
			$limit,
			$offset
		);

		return array_map( array( $this, 'cast_row' ), Database::get_results( $sql, $args ) );
	}

	/** @param array<string,mixed> $where */
	public function count( array $where = array() ): int {
		list( $where_sql, $args ) = $this->build_where( $where );

		$sql = sprintf( 'SELECT COUNT(*) FROM `%s`%s', Database::table( $this->table() ), $where_sql );

		return (int) Database::get_var( $sql, $args );
	}

	/**
	 * @param array<string,mixed> $data
	 * @return int The new row ID.
	 */
	public function create( array $data ): int {
		$data = $this->checked_data( $data );

		return Database::insert( $this->table(), $data, $this->formats_for( $data ) );
	}

	/**
	 * @param array<string,mixed> $data
	 * @return bool True when something changed.
	 */
	public function update( int $id, array $data ): bool {
		$key = $this->primary_key();
		$data = $this->checked_data( $data );
		unset( $data[ $key ] ); // The key is never changed.

		if ( array() === $data ) {
			throw new \InvalidArgumentException( 'No data to update.' );
		}

		$affected = Database::update(
			$this->table(),
			$data,
			array( $key => $id ),
			$this->formats_for( $data ),
			array( $this->columns()[ $key ] )
		);

		return $affected > 0;
	}

	public function delete( int $id ): bool {
		return $this->delete_where( array( $this->primary_key() => $id ) ) > 0;
	}

	/**
	 * @param array<string,mixed> $where Must not be empty (no accidental "delete everything").
	 * @return int Rows deleted.
	 */
	public function delete_where( array $where ): int {
		if ( array() === $where ) {
			throw new \InvalidArgumentException( 'Refusing to delete without conditions.' );
		}

		list( $where_sql, $args ) = $this->build_where( $where );

		return Database::execute(
			sprintf( 'DELETE FROM `%s`%s', Database::table( $this->table() ), $where_sql ),
			$args
		);
	}

	/**
	 * Turns database strings into PHP types according to columns().
	 *
	 * @param array<string,mixed> $row
	 * @return array<string,mixed>
	 */
	protected function cast_row( array $row ): array {
		foreach ( $this->columns() as $column => $format ) {
			if ( ! array_key_exists( $column, $row ) || null === $row[ $column ] ) {
				continue;
			}

			if ( '%d' === $format ) {
				$row[ $column ] = (int) $row[ $column ];
			} elseif ( '%f' === $format ) {
				$row[ $column ] = (float) $row[ $column ];
			}
		}

		return $row;
	}

	/* ------------------------------------------------------------------ */

	/**
	 * @param array<string,mixed> $where
	 * @return array{0:string,1:array<int,mixed>} SQL fragment (starts with " WHERE " or is empty) and its arguments.
	 */
	protected function build_where( array $where ): array {
		$parts = array();
		$args  = array();

		foreach ( $where as $column => $value ) {
			$column = (string) $column;
			$this->assert_column( $column );

			if ( null === $value ) {
				$parts[] = "`{$column}` IS NULL";
				continue;
			}

			if ( ! is_scalar( $value ) ) {
				throw new \InvalidArgumentException( "Invalid value for column {$column}." );
			}

			$parts[] = "`{$column}` = " . $this->columns()[ $column ];
			$args[]  = $value;
		}

		return array( array() === $parts ? '' : ' WHERE ' . implode( ' AND ', $parts ), $args );
	}

	protected function assert_column( string $column ): void {
		if ( ! isset( $this->columns()[ $column ] ) ) {
			throw new \InvalidArgumentException( sprintf( 'Unknown column "%s".', $column ) );
		}
	}

	/**
	 * @param array<string,mixed> $data
	 * @return array<string,mixed>
	 */
	private function checked_data( array $data ): array {
		if ( array() === $data ) {
			throw new \InvalidArgumentException( 'No data given.' );
		}

		foreach ( $data as $column => $value ) {
			$this->assert_column( (string) $column );

			if ( null !== $value && ! is_scalar( $value ) ) {
				throw new \InvalidArgumentException( "Invalid value for column {$column}." );
			}
		}

		return $data;
	}

	/**
	 * @param array<string,mixed> $data
	 * @return string[]
	 */
	private function formats_for( array $data ): array {
		$columns = $this->columns();
		$formats = array();

		foreach ( array_keys( $data ) as $column ) {
			$formats[] = $columns[ $column ];
		}

		return $formats;
	}
}