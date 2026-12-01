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

		Bootstrap::register_modules( $this->registry );
		$this->registry->boot_all();

		do_action( 'velora/core/loaded', $this );
	}

	public function load_textdomain(): void {
		load_plugin_textdomain(
			'velora-core',
			false,
			dirname( plugin_basename( VELORA_CORE_FILE ) ) . '/languages'
		);
	}
}