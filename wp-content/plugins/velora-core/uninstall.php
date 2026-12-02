<?php
/**
 * Runs only when the plugin is DELETED from the Plugins screen.
 * Deactivating the plugin never reaches this file.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/*
 * Opt-in: data is kept unless wp-config.php contains
 *     define( 'VELORA_REMOVE_DATA_ON_UNINSTALL', true );
 */
if ( ! defined( 'VELORA_REMOVE_DATA_ON_UNINSTALL' ) || true !== VELORA_REMOVE_DATA_ON_UNINSTALL ) {
	return;
}

// The plugin is not loaded during uninstall: use the same autoloader the plugin uses.
require_once __DIR__ . '/src/autoload.php';

function velora_core_uninstall_site() {
	foreach ( \Velora\Shared\Support\Options::names() as $option_name ) {
		delete_option( $option_name );
	}
	delete_transient( \Velora\Shared\Support\Options::LOCK_TRANSIENT );

	wp_clear_scheduled_hook( \Velora\Shared\Support\LogStorage::CRON_HOOK );
	\Velora\Shared\Support\LogStorage::delete_everything();

	// Custom tables. A failure here must not stop the rest of the cleanup.
try {
	\Velora\Shared\Database\Schema::drop_all();
} catch ( \Throwable $e ) {
	unset( $e );
}

// Later issues add here: user meta.
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $site_id ) {
		switch_to_blog( $site_id );
		velora_core_uninstall_site();
		restore_current_blog();
	}
} else {
	velora_core_uninstall_site();
}