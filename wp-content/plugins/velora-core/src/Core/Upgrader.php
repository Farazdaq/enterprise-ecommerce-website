<?php
declare( strict_types=1 );

namespace Velora\Core;

use Velora\Shared\Support\Config;
use Velora\Shared\Support\Logger;
use Velora\Shared\Support\Options;
use Velora\Shared\Database\Schema;
/**
 * Version-based upgrade engine.
 *
 * Compares the stored DB version with VELORA_CORE_DB_VERSION and runs every
 * routine in between, in order. Routines must be idempotent (safe to re-run).
 */
final class Upgrader {

	public function maybe_upgrade(): void {
		$installed = (string) Options::get( 'db_version', '0' );
		$target    = (string) Config::get( 'db_version' );

		if ( version_compare( $installed, $target, '<' ) ) {
			$this->run( $installed, $target );
		}

		$this->sync_plugin_version();
	}

	/**
	 * Map of "db version" => routine.
	 * To ship a change: add a new entry and bump VELORA_CORE_DB_VERSION.
	 *
	 * @return array<string, callable>
	 */
	private function routines(): array {
	return array(
		'1' => array( $this, 'upgrade_to_1' ),
		'2' => array( $this, 'upgrade_to_2' ),
		// '3' => array( $this, 'upgrade_to_3' ),
	);
}
	private function run( string $installed, string $target ): void {
		// Lock: prevents two simultaneous requests from upgrading at once.
		if ( get_transient( Options::LOCK_TRANSIENT ) ) {
			return;
		}
		set_transient( Options::LOCK_TRANSIENT, 1, 5 * MINUTE_IN_SECONDS );

		try {
			foreach ( $this->routines() as $version => $routine ) {
				$version = (string) $version;

				if ( version_compare( $installed, $version, '>=' ) ) {
					continue; // Already applied.
				}
				if ( version_compare( $version, $target, '>' ) ) {
					continue; // Newer than this code expects.
				}

				call_user_func( $routine );

				// Save progress after each step, so a later failure doesn't redo earlier work.
				Options::update( 'db_version', $version );
				Logger::info( "Upgraded to DB version {$version}." );
			}

			Options::update( 'db_version', $target );
			Options::delete( 'upgrade_error' );
		} catch ( \Throwable $e ) {
			Options::update( 'upgrade_error', $e->getMessage() );
			Logger::error( 'Upgrade failed.', array( 'exception' => $e ) );
		} finally {
			delete_transient( Options::LOCK_TRANSIENT );
		}
	}

	/** Record plugin version changes and tell the rest of the platform. */
	private function sync_plugin_version(): void {
		$previous = (string) Options::get( 'version', '0' );

		if ( $previous === VELORA_CORE_VERSION ) {
			return;
		}

		Options::update( 'version', VELORA_CORE_VERSION );

		/**
		 * Fires when the plugin version changes.
		 *
		 * @param string $previous Version that ran before.
		 * @param string $current  Version running now.
		 */
		do_action( 'velora/core/version_changed', $previous, VELORA_CORE_VERSION );
	}

	/* ------------------------------------------------------------------
	 * Routines
	 * ---------------------------------------------------------------- */

	/** Baseline: makes a plugin deployed without activation self-sufficient. */
	public function upgrade_to_1(): void {
		if ( false === Options::get( 'installed_at', false ) ) {
			Options::update( 'installed_at', time() );
		}
	}


/** Creates the platform tables. Idempotent: dbDelta only adds what is missing. */
public function upgrade_to_2(): void {
	Schema::install();
}
public function upgrade_to_3(): void {
	throw new \RuntimeException( 'Simulated failure in step 3' );
}
}