<?php
declare( strict_types=1 );

namespace Velora\Modules\Customer;

use Velora\Shared\Support\AbstractModule;

final class CustomerModule extends AbstractModule {

	public function id(): string {
		return 'customer';
	}

	public function name(): string {
		return __( 'Customer Portal', 'velora-core' );
	}

	public function boot(): void {
		// Customer hooks go here later.
	}
}