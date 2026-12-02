<?php
declare( strict_types=1 );

namespace Velora\Modules\Admin;

use Velora\Shared\Support\AbstractModule;
use Velora\Shared\Support\Config;
use Velora\Shared\Support\Environment;
use Velora\Shared\Support\Options;
use Velora\Shared\Security\Capabilities;
use Velora\Shared\Database\Schema;

final class AdminModule extends AbstractModule {

	public function id(): string {
		return 'admin';
	}

	public function name(): string {
		return __( 'Admin Dashboard', 'velora-core' );
	}

public function boot(): void {
	add_action( 'admin_menu', array( $this, 'register_menu' ) );
	( new LogsPage() )->register();
}

	public function register_menu(): void {
	add_menu_page(
		__( 'Velora', 'velora-core' ),
		__( 'Velora', 'velora-core' ),
		Capabilities::wp_capability( Capabilities::MANAGE_PLATFORM ),
		'velora',
		array( $this, 'render_page' ),
		'dashicons-admin-multisite',
		3
	);

	// Rename the auto-created first submenu from "Velora" to "Overview".
	add_submenu_page(
		'velora',
		__( 'Overview', 'velora-core' ),
		__( 'Overview', 'velora-core' ),
		Capabilities::wp_capability( Capabilities::MANAGE_PLATFORM ),
		'velora',
		array( $this, 'render_page' )
	);
}

	public function render_page(): void {
	if ( ! Capabilities::can( Capabilities::MANAGE_PLATFORM ) ) {
	return;
}

		$modules = apply_filters( 'velora/modules/status', array() );
		$tables = Schema::status();

		$$installed_at = (int) Options::get( 'installed_at', 0 );

$env_rows = array(
	__( 'Velora Core', 'velora-core' )        => (string) Config::get( 'version' ),
	__( 'DB version (code)', 'velora-core' )  => (string) Config::get( 'db_version' ),
	__( 'DB version (stored)', 'velora-core' ) => (string) Options::get( 'db_version', '0' ),
	__( 'Installed at', 'velora-core' )       => $installed_at ? wp_date( 'Y-m-d H:i', $installed_at ) : '-',
	__( 'Environment', 'velora-core' )        => Environment::type(),
	__( 'Debug', 'velora-core' )              => Environment::is_debug() ? 'on' : 'off',
	__( 'Debug log', 'velora-core' )          => Environment::is_debug_log() ? 'on' : 'off',
	__( 'PHP', 'velora-core' )                => Environment::php_version(),
	__( 'WordPress', 'velora-core' )          => Environment::wp_version(),
	__( 'WooCommerce', 'velora-core' )        => Environment::has_woocommerce() ? Environment::woocommerce_version() : __( 'not active', 'velora-core' ),
);
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Velora Platform', 'velora-core' ); ?></h1>

			<h2><?php esc_html_e( 'Environment', 'velora-core' ); ?></h2>
			<h2><?php esc_html_e( 'Database', 'velora-core' ); ?></h2>
<table class="widefat striped" style="max-width:720px">
	<thead>
		<tr>
			<th><?php esc_html_e( 'Table', 'velora-core' ); ?></th>
			<th><?php esc_html_e( 'Status', 'velora-core' ); ?></th>
		</tr>
	</thead>
	<tbody>
	<?php foreach ( $tables as $table ) : ?>
		<tr>
			<td><code><?php echo esc_html( $table['name'] ); ?></code></td>
			<td><?php echo $table['exists'] ? esc_html__( 'OK', 'velora-core' ) : esc_html__( 'MISSING', 'velora-core' ); ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
			<table class="widefat striped" style="max-width:720px">
				<tbody>
				<?php foreach ( $env_rows as $label => $value ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $label ); ?></th>
						<td><?php echo esc_html( $value ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<h2><?php esc_html_e( 'Modules', 'velora-core' ); ?></h2>
			<table class="widefat striped" style="max-width:720px">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Module', 'velora-core' ); ?></th>
						<th><?php esc_html_e( 'ID', 'velora-core' ); ?></th>
						<th><?php esc_html_e( 'Status', 'velora-core' ); ?></th>
						<th><?php esc_html_e( 'Note', 'velora-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $modules as $id => $m ) : ?>
					<tr>
						<td><?php echo esc_html( $m['name'] ); ?></td>
						<td><code><?php echo esc_html( $id ); ?></code></td>
						<td><?php echo esc_html( $m['state'] ); ?></td>
						<td><?php echo esc_html( $m['reason'] ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}