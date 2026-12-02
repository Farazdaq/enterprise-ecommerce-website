<?php
declare( strict_types=1 );

namespace Velora\Core;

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

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'admin_notices', array( $this, 'render_module_notices' ) );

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
	 * Warn administrators when a module is skipped or failed.
	 */
	public function render_module_notices(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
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