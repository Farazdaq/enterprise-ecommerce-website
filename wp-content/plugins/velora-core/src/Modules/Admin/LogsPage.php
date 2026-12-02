<?php
declare( strict_types=1 );

namespace Velora\Modules\Admin;

use Velora\Shared\Security\Capabilities;
use Velora\Shared\Security\Guard;
use Velora\Shared\Security\Input;
use Velora\Shared\Security\Nonce;
use Velora\Shared\Support\Logger;
use Velora\Shared\Support\LogStorage;

/**
 * Read-only log viewer plus a protected "clear logs" action.
 */
final class LogsPage {

	private const SLUG              = 'velora-logs';
	private const ADMIN_POST_ACTION = 'velora_clear_logs';
	private const NONCE             = 'clear_logs';

	public function register(): void {
		// Priority 11: the parent "Velora" menu is added at 10.
		add_action( 'admin_menu', array( $this, 'register_menu' ), 11 );
		add_action( 'admin_post_' . self::ADMIN_POST_ACTION, array( $this, 'handle_clear' ) );
	}

	public function register_menu(): void {
		add_submenu_page(
			'velora',
			__( 'Logs', 'velora-core' ),
			__( 'Logs', 'velora-core' ),
			Capabilities::wp_capability( Capabilities::VIEW_LOGS ),
			self::SLUG,
			array( $this, 'render' )
		);
	}

	public function handle_clear(): void {
		Guard::authorize( Capabilities::CLEAR_LOGS, self::NONCE );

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
		if ( ! Capabilities::can( Capabilities::VIEW_LOGS ) ) {
			return;
		}

		$files    = LogStorage::files();
		$selected = $this->selected_file( $files );
		$lines    = '' !== $selected ? array_reverse( LogStorage::tail( $selected, 300 ) ) : array();
		$cleared  = Input::query( 'cleared', 'absint', null );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Velora Logs', 'velora-core' ); ?></h1>

			<?php if ( null !== $cleared ) : ?>
				<div class="notice notice-success is-dismissible"><p>
					<?php
					printf(
						/* translators: %d: number of files */
						esc_html__( 'Removed %d log file(s).', 'velora-core' ),
						(int) $cleared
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

				<?php if ( Capabilities::can( Capabilities::CLEAR_LOGS ) ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
						onsubmit="return confirm('<?php echo esc_js( __( 'Delete all Velora log files?', 'velora-core' ) ); ?>');">
						<input type="hidden" name="action" value="<?php echo esc_attr( self::ADMIN_POST_ACTION ); ?>">
						<?php Nonce::render( self::NONCE ); ?>
						<?php submit_button( __( 'Clear all logs', 'velora-core' ), 'delete' ); ?>
					</form>
				<?php endif; ?>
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
		$requested = (string) Input::query( 'file', 'filename', '' );

		return (string) Input::one_of( $requested, $names, $names[0] ?? '' );
	}
}