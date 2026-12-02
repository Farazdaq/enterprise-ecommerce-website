<?php
declare( strict_types=1 );

namespace Velora\Core;

use Velora\Shared\Support\LogStorage;
use Velora\Shared\Support\Options;

/**
 * Handles activation and deactivation.
 */
final class Lifecycle {

	public static function activate(): void {
		if ( false === Options::get( 'installed_at', false ) ) {
			Options::update( 'installed_at', time() );
		}

		Options::update( 'version', VELORA_CORE_VERSION );
		// Create tables right away, so activation errors are visible immediately.
( new Upgrader() )->maybe_upgrade();
		Options::update( 'flush_rewrite', 'yes' );

		do_action( 'velora/lifecycle/activated' );
	}

	public static function deactivate(): void {
		delete_option( 'rewrite_rules' );
		delete_transient( Options::LOCK_TRANSIENT );
		wp_clear_scheduled_hook( LogStorage::CRON_HOOK );

		do_action( 'velora/lifecycle/deactivated' );
	}

	public static function maybe_flush_rewrite_rules(): void {
		if ( 'yes' !== Options::get( 'flush_rewrite', 'no' ) ) {
			return;
		}

		flush_rewrite_rules();
		Options::delete( 'flush_rewrite' );
	}
}