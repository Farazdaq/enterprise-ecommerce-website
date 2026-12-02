<?php
declare( strict_types=1 );

namespace Velora\Core;

use Velora\Shared\Support\LogStorage;
use Velora\Shared\Support\Options;
use Velora\Shared\Security\Capabilities;

final class Plugin {

	private static ?Plugin $instance = null;

	private ModuleRegistry $registry;

	private bool $booted = false;

	private function __construct() {
		$this->registry = new ModuleRegistry();
	}

	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function registry(): ModuleRegistry {
		return $this->registry;
	}

	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		// First: so even failures during boot are recorded.
		ErrorHandler::register();

		// Upgrade next: modules must always see a current schema.
		( new Upgrader() )->maybe_upgrade();

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( Lifecycle::class, 'maybe_flush_rewrite_rules' ), 99 );
		add_action( 'init', array( LogStorage::class, 'schedule_purge' ) );
		add_action( LogStorage::CRON_HOOK, array( LogStorage::class, 'purge_expired' ) );
		add_action( 'admin_notices', array( $this, 'render_notices' ) );

		Bootstrap::register_modules( $this->registry );
		$this->registry->boot_all();

		do_action( 'velora/core/loaded', $this );
	}

	public function load_textdomain(): void {
		load_plugin_textdomain(
			'velora-core',
			false,
			dirname( VELORA_CORE_BASENAME ) . '/languages'
		);
	}

	/**
	 * Warn administrators about failed upgrades and skipped or failed modules.
	 */
	public function render_notices(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$upgrade_error = (string) Options::get( 'upgrade_error', '' );
		if ( '' !== $upgrade_error ) {
			printf(
				'<div class="notice notice-error"><p><strong>Velora:</strong> database upgrade failed. %s</p></div>',
				esc_html( $upgrade_error )
			);
		}

		foreach ( $this->registry->get_status() as $module ) {
			if ( 'active' === $module['state'] ) {
				continue;
			}

			printf(
				'<div class="notice notice-%1$s"><p><strong>Velora:</strong> %2$s module is %3$s. %4$s</p></div>',
				'failed' === $module['state'] ? 'error' : 'warning',
				esc_html( $module['name'] ),
				esc_html( $module['state'] ),
				esc_html( $module['reason'] )
			);
		}
	}
}