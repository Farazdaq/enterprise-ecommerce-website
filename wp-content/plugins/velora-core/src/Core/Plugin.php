<?php
declare( strict_types=1 );

namespace Velora\Core;

use Velora\Shared\Contracts\ModuleState;
use Velora\Shared\Helpers\AdminNotice;
use Velora\Shared\Security\Capabilities;
use Velora\Shared\Support\LogStorage;
use Velora\Shared\Support\Options;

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
		if ( ! Capabilities::can( Capabilities::MANAGE_PLATFORM ) ) {
			return;
		}

		$upgrade_error = (string) Options::get( 'upgrade_error', '' );
		if ( '' !== $upgrade_error ) {
			AdminNotice::render(
				AdminNotice::ERROR,
				sprintf(
					/* translators: %s: error message */
					__( 'Database upgrade failed. %s', 'velora-core' ),
					$upgrade_error
				),
				'Velora'
			);
		}

		foreach ( $this->registry->get_status() as $module ) {
			if ( ModuleState::ACTIVE === $module['state'] ) {
				continue;
			}

			AdminNotice::render(
				ModuleState::FAILED === $module['state'] ? AdminNotice::ERROR : AdminNotice::WARNING,
				trim(
					sprintf(
						/* translators: 1: module name, 2: module state, 3: reason */
						__( '%1$s module is %2$s. %3$s', 'velora-core' ),
						$module['name'],
						$module['state'],
						$module['reason']
					)
				),
				'Velora'
			);
		}
	}
}