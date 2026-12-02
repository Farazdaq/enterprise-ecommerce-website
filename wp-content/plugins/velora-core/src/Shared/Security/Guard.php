<?php
declare( strict_types=1 );

namespace Velora\Shared\Security;

use Velora\Shared\Support\Logger;

/**
 * One call that protects a state-changing request.
 *
 *   Guard::authorize( Capabilities::CLEAR_LOGS, 'clear_logs' );
 *
 * Returns normally only when BOTH checks pass. Otherwise it logs and ends the
 * request with HTTP 403.
 */
final class Guard {

	public static function authorize( string $permission, string $nonce_action ): void {
		// Capability first: users without permission learn nothing about nonce validity.
		if ( ! Capabilities::can( $permission ) ) {
			self::deny( 'capability', $permission, $nonce_action );
			return;
		}

		if ( ! Nonce::verify_request( $nonce_action ) ) {
			self::deny( 'nonce', $permission, $nonce_action );
		}
	}

	private static function deny( string $reason, string $permission, string $nonce_action ): void {
		Logger::warning(
			'Security check failed ({reason}) for {permission}.',
			array(
				'reason'       => $reason,
				'permission'   => $permission,
				'nonce_action' => $nonce_action,
				'user_id'      => get_current_user_id(),
			)
		);

		wp_die(
			esc_html__( 'You are not allowed to do this.', 'velora-core' ),
			esc_html__( 'Forbidden', 'velora-core' ),
			array(
				'response'  => 403,
				'back_link' => true,
			)
		);

		exit; // wp_die() already stops execution. This protects against a filtered handler.
	}
}