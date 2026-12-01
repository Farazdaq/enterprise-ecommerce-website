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

if ( ! defined('ABSPATH')) {
    exit; // Block direct access to the plugin file for security reasons.
}

define('VELORA_CORE_VERSION', '0.1.0');
define('VELORA_CORE_FILE', __FILE__);
define('VELORA_CORE_PATH', plugin_dir_path(__FILE__));
define('VELORA_CORE_URL', plugin_dir_url(__FILE__));
define('VELORA_CORE_MIN_PHP', '8.0');


/**
 * PSR-4 autoloader: Velora\Foo\Bar -> src/Foo/Bar.php
 */

spl_autoload_register(static function ($class) {
    $prefix = 'Velora\\';
    if(strncmp( $class,$prefix , strlen($prefix)) !== 0) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = VELORA_CORE_PATH . 'src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_readable($file)) {
        require_once $file;
    }

});

function velora_core_activate() {
	if ( version_compare( PHP_VERSION, VELORA_CORE_MIN_PHP, '<' ) ) {
		deactivate_plugins( plugin_basename( VELORA_CORE_FILE ) );
		wp_die( esc_html( 'Velora Core requires PHP ' . VELORA_CORE_MIN_PHP . ' or higher.' ) );
	}
}


register_activation_hook( __FILE__, 'velora_core_activate' );

function velora_core_run() {
	if ( version_compare( PHP_VERSION, VELORA_CORE_MIN_PHP, '<' ) ) {
		return;
	}
	\Velora\Core\Plugin::instance()->boot();
}


add_action( 'plugins_loaded', 'velora_core_run', 20 );