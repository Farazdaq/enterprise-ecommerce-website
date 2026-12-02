<?php
declare( strict_types=1 );

namespace Velora\Modules\Store;

use Velora\Shared\Support\AbstractModule;
use Velora\Shared\Support\Config;
use Velora\Shared\Support\Environment;

final class StoreModule extends AbstractModule {

	public function id(): string {
		return 'store';
	}

	public function name(): string {
		return __( 'Online Store', 'velora-core' );
	}

	public function is_available(): bool {
		return Environment::has_woocommerce()
			&& version_compare( Environment::woocommerce_version(), (string) Config::get( 'min_wc' ), '>=' );
	}

	public function unavailable_reason(): string {
		if ( ! Environment::has_woocommerce() ) {
			return __( 'WooCommerce is not active.', 'velora-core' );
		}

		return sprintf(
			/* translators: 1: required version, 2: installed version */
			__( 'WooCommerce %1$s or higher is required (installed: %2$s).', 'velora-core' ),
			(string) Config::get( 'min_wc' ),
			Environment::woocommerce_version()
		);
	}

	public function boot(): void {
		// WooCommerce extensions go here later.
	}
}