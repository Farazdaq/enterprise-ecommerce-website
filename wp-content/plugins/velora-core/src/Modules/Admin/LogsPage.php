<?php
declare( strict_types=1 );

namespace Velora\Modules\Admin;

use Velora\Shared\Support\LogStorage;
use Velora\Shared\Support\Logger;

/**
 * Read-only log viewer plus a protected "clear logs" action.
 */
final class LogsPage {

	private const SLUG         = 'velora-logs';
	private const ACTION_CLEAR = 'velora_clear_logs';

	public function register(): void {
		// Priority 11: the parent "Velora" menu is added at 10.
		add_action( 'admin_menu', array( $this, 'register_menu' ), 11 );
		add_action( 'admin_post_' . self::ACTION_CLEAR, array( $this, 'handle_clear' ) );
	}

	public function register_menu(): void {
		add_submenu_page(
			'velora',
			__( 'Logs', 'velora-core' ),
			__( 'Logs', 'velora-core' ),
			'manage_options',
			self::SLUG,
			array( $this, 'render' )
		);
	}

	public function handle_clear(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'velora-core' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ACTION_CLEAR );

		$count = LogStorage::clear();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => self::SLUG,
					'cleared' => $count,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$files    = LogStorage::files();
		$selected = $this->selected_file( $files );
		$lines    = '' !== $selected ? array_reverse( LogStorage::tail( $selected, 300 ) ) : array();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Velora Logs', 'velora-core' ); ?></h1>

			<?php if ( isset( $_GET['cleared'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p>
					<?php
					printf(
						/* translators: %d: number of files */
						esc_html__( 'Removed %d log file(s).', 'velora-core' ),
						absint( $_GET['cleared'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					);
					?>
				</p></div>
			<?php endif; ?>

			<p>
				<?php
				printf(
					/* translators: %s: log level */
					esc_html__( 'Minimum level recorded in this environment: %s', 'velora-core' ),
					'<code>' . esc_html( Logger::minimum_level() ) . '</code>'
				);
				?>
			</p>

			<?php if ( array() === $files ) : ?>
				<p><?php esc_html_e( 'No log files yet.', 'velora-core' ); ?></p>
			<?php else : ?>
				<p>
					<?php foreach ( $files as $file ) : ?>
						<?php
						$url = add_query_arg(
							array(
								'page' => self::SLUG,
								'file' => $file['name'],
							),
							admin_url( 'admin.php' )
						);
						?>
						<a href="<?php echo esc_url( $url ); ?>" class="button <?php echo $file['name'] === $selected ? 'button-primary' : ''; ?>">
							<?php echo esc_html( substr( $file['name'], 7, 10 ) . ' (' . size_format( $file['size'] ) . ')' ); ?>
						</a>
					<?php endforeach; ?>
				</p>

				<p><em><?php esc_html_e( 'Newest entries first. Showing up to 300 lines. Times are UTC.', 'velora-core' ); ?></em></p>

				<pre style="max-height:600px;overflow:auto;background:#fff;border:1px solid #ccd0d4;padding:12px;white-space:pre-wrap;word-break:break-word;"><?php echo esc_html( implode( "\n", $lines ) ); ?></pre>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
					onsubmit="return confirm('<?php echo esc_js( __( 'Delete all Velora log files?', 'velora-core' ) ); ?>');">
					<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION_CLEAR ); ?>">
					<?php wp_nonce_field( self::ACTION_CLEAR ); ?>
					<?php submit_button( __( 'Clear all logs', 'velora-core' ), 'delete' ); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * The requested file, only if it is one of our real log files.
	 *
	 * @param array<int, array{name:string}> $files
	 */
	private function selected_file( array $files ): string {
		$names     = array_column( $files, 'name' );
		$requested = isset( $_GET['file'] ) ? sanitize_file_name( wp_unslash( $_GET['file'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( '' !== $requested && in_array( $requested, $names, true ) ) {
			return $requested;
		}

		return $names[0] ?? '';
	}
}