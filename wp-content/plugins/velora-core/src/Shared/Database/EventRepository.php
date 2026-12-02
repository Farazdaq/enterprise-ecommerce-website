<?php
declare( strict_types=1 );

namespace Velora\Shared\Database;

/**
 * Append-only activity trail. Treat rows as immutable: record() and read, do not edit.
 *
 * Never put secrets in $context (passwords, tokens, card data). Events can also contain
 * personal data: store only what you need.
 */
final class EventRepository extends AbstractRepository {

	private const MAX_CONTEXT_BYTES = 65535;
	private const TYPE_PATTERN      = '/^[a-z0-9][a-z0-9_.\-]{0,99}$/';

	protected function table(): string {
		return Tables::EVENTS;
	}

	protected function columns(): array {
		return array(
			'id'          => '%d',
			'type'        => '%s',
			'object_type' => '%s',
			'object_id'   => '%d',
			'user_id'     => '%d',
			'context'     => '%s',
			'created_at'  => '%s',
		);
	}

	/**
	 * @param string              $type        e.g. "order.status_changed" (lowercase, dots allowed)
	 * @param array<string,mixed> $context     Extra data, stored as JSON.
	 * @param string              $object_type e.g. "order"
	 * @param int|null            $user_id     Defaults to the current user.
	 * @return int The new event ID.
	 */
	public function record( string $type, array $context = array(), string $object_type = '', int $object_id = 0, ?int $user_id = null ): int {
		if ( 1 !== preg_match( self::TYPE_PATTERN, $type ) ) {
			throw new \InvalidArgumentException( 'Event type must be lowercase letters, digits, dots, dashes or underscores (max 100).' );
		}

		$json = wp_json_encode( $context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( false === $json || strlen( $json ) > self::MAX_CONTEXT_BYTES ) {
			$json = '{"truncated":true}'; // Keeps the column valid JSON instead of cutting it in half.
		}

		return $this->create(
			array(
				'type'        => $type,
				'object_type' => substr( sanitize_key( $object_type ), 0, 50 ),
				'object_id'   => max( 0, $object_id ),
				'user_id'     => null === $user_id ? get_current_user_id() : max( 0, $user_id ),
				'context'     => $json,
				'created_at'  => gmdate( 'Y-m-d H:i:s' ), // UTC.
			)
		);
	}

	/**
	 * @return array<int,array<string,mixed>> Newest first.
	 */
	public function recent( int $limit = 50, string $type = '' ): array {
		return $this->all( '' === $type ? array() : array( 'type' => $type ), 'id', 'DESC', $limit );
	}

	/** Decodes the JSON context when rows are read. */
	protected function cast_row( array $row ): array {
		$row = parent::cast_row( $row );

		if ( isset( $row['context'] ) && is_string( $row['context'] ) ) {
			$decoded        = json_decode( $row['context'], true );
			$row['context'] = is_array( $decoded ) ? $decoded : array();
		}

		return $row;
	}
}