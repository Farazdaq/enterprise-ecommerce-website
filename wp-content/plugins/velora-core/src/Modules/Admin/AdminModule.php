<?php
declare( strict_types=1 );

namespace Velora\Modules\Admin;

use Velora\Shared\Support\AbstractModule;
use Velora\Shared\Support\Config;
use Velora\Shared\Support\Environment;

final class AdminModule extends AbstractModule {

	public function id(): string {
		return 'admin';
	}

	public function name(): string {
		return __( 'Admin Dashboard', 'velora-core' );
	}

	public function boot(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
	}

	public function register_menu(): void {
		add_menu_page(
			__( 'Velora', 'velora-core' ),
			__( 'Velora', 'velora-core' ),
			'manage_options',
			'velora',
			array( $this, 'render_page' ),
			'dashicons-admin-multisite',
			3
		);
	}

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$modules = apply_filters( 'velora/modules/status', array() );

		$env_rows = array(
			__( 'Velora Core', 'velora-core' )  => (string) Config::get( 'version' ),
			__( 'DB version', 'velora-core' )   => (string) Config::get( 'db_version' ),
			__( 'Environment', 'velora-core' )  => Environment::type(),
			__( 'Debug', 'velora-core' )        => Environment::is_debug() ? 'on' : 'off',
			__( 'Debug log', 'velora-core' )    => Environment::is_debug_log() ? 'on' : 'off',
			__( 'PHP', 'velora-core' )          => Environment::php_version(),
			__( 'WordPress', 'velora-core' )    => Environment::wp_version(),
			__( 'WooCommerce', 'velora-core' )  => Environment::has_woocommerce() ? Environment::woocommerce_version() : __( 'not active', 'velora-core' ),
		);
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Velora Platform', 'velora-core' ); ?></h1>

			<h2><?php esc_html_e( 'Environment', 'velora-core' ); ?></h2>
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