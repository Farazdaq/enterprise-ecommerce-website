<?php
/**
 * Plugin Name:       Velora Core
 * Description:       Core platform plugin for Velora: bootstrap, module registry and shared services.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Velora
 * Text Domain:       velora-core
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Block direct access.
}

/*
 * ---------------------------------------------------------------------
 * Identity
 * ---------------------------------------------------------------------
 */
define( 'VELORA_CORE_VERSION', '0.1.0' );
define( 'VELORA_CORE_SLUG', 'velora-core' );

/*
 * ---------------------------------------------------------------------
 * Locations
 * ---------------------------------------------------------------------
 */
define( 'VELORA_CORE_FILE', __FILE__ );
define( 'VELORA_CORE_BASENAME', plugin_basename( __FILE__ ) );
define( 'VELORA_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'VELORA_CORE_URL', plugin_dir_url( __FILE__ ) );

/*
 * ---------------------------------------------------------------------
 * Requirements
 * ---------------------------------------------------------------------
 */
define( 'VELORA_CORE_MIN_PHP', '8.0' );
define( 'VELORA_CORE_MIN_WP', '6.0' );
define( 'VELORA_CORE_MIN_WC', '8.0' ); // Soft requirement: only the Store module needs it.

/*
 * ---------------------------------------------------------------------
 * Data
 * ---------------------------------------------------------------------
 * Bump when the database schema changes. Used by upgrade routines later.
 */
define( 'VELORA_CORE_DB_VERSION', '1' );

/**
 * PSR-4 autoloader: Velora\Foo\Bar -> src/Foo/Bar.php
 */
spl_autoload_register(
	static function ( $class ) {
		$prefix = 'Velora\\';
		if ( strncmp( $class, $prefix, strlen( $prefix ) ) !== 0 ) {
			return;
		}
		$relative = substr( $class, strlen( $prefix ) );
		$file     = VELORA_CORE_PATH . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

/**
 * Activation: refuse to activate when hard requirements are not met.
 */
/**
 * Activation: refuse when hard requirements are not met, otherwise set up.
 */
function velora_core_activate() {
	$requirements = new \Velora\Core\Requirements();
	if ( ! $requirements->met() ) {
		deactivate_plugins( VELORA_CORE_BASENAME );
		wp_die(
			esc_html( implode( ' ', $requirements->errors() ) ),
			'Velora Core',
			array( 'back_link' => true )
		);
	}

	\Velora\Core\Lifecycle::activate();
}
register_activation_hook( __FILE__, 'velora_core_activate' );

/**
 * Deactivation: clean temporary state only.
 */
function velora_core_deactivate() {
	\Velora\Core\Lifecycle::deactivate();
}
register_deactivation_hook( __FILE__, 'velora_core_deactivate' );

/**
 * Runtime: start the platform only if requirements are still met.
 */
function velora_core_run() {
	$requirements = new \Velora\Core\Requirements();
	if ( ! $requirements->met() ) {
		add_action( 'admin_notices', array( $requirements, 'render_notice' ) );
		return;
	}
	\Velora\Core\Plugin::instance()->boot();
}
add_action( 'plugins_loaded', 'velora_core_run', 20 );