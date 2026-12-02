<?php
declare( strict_types=1 );

namespace Velora\Core;

/**
 * Checks hard requirements. Written with conservative syntax so it still
 * loads on older PHP versions and can show a clear message.
 */
final class Requirements {

	/** @var array|null */
	private $errors = null;

	/** @return string[] Human readable problems. Empty when everything is fine. */
	public function errors(): array {
		if ( null !== $this->errors ) {
			return $this->errors;
		}

		$this->errors = array();

		if ( version_compare( PHP_VERSION, VELORA_CORE_MIN_PHP, '<' ) ) {
			$this->errors[] = sprintf(
				'Velora Core requires PHP %s or higher (current: %s).',
				VELORA_CORE_MIN_PHP,
				PHP_VERSION
			);
		}

		$wp_version = (string) get_bloginfo( 'version' );
		if ( version_compare( $wp_version, VELORA_CORE_MIN_WP, '<' ) ) {
			$this->errors[] = sprintf(
				'Velora Core requires WordPress %s or higher (current: %s).',
				VELORA_CORE_MIN_WP,
				$wp_version
			);
		}

		return $this->errors;
	}

	public function met(): bool {
		return array() === $this->errors();
	}

	/** Admin notice shown when the plugin cannot start. */
	public function render_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-error"><p><strong>Velora Core</strong> is inactive: %s</p></div>',
			esc_html( implode( ' ', $this->errors() ) )
		);
	}
}