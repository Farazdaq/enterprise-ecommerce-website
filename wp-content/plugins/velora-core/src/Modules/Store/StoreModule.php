<?php
declare( strict_types=1 );

namespace Velora\Modules\Store;

use Velora\Shared\Support\AbstractModule;

final class StoreModule extends AbstractModule {

	public function id(): string {
		return 'store';
	}

	public function name(): string {
		return __( 'Online Store', 'velora-core' );
	}

	public function is_available(): bool {
		return class_exists( 'WooCommerce' );
	}

	public function unavailable_reason(): string {
		return __( 'WooCommerce is not active.', 'velora-core' );
	}

	public function boot(): void {
		// WooCommerce extensions go here later.
	}
}