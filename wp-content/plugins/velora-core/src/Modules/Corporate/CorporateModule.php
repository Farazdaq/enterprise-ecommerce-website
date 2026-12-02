<?php
declare( strict_types=1 );

namespace Velora\Modules\Corporate;

use Velora\Shared\Support\AbstractModule;
\Velora\Shared\Support\Logger::warning(
	'Hello {name}',
	array( 'name' => 'Velora', 'password' => 'secret123', 'order_id' => 42 )
);

final class CorporateModule extends AbstractModule {
	

	public function id(): string {
		return 'corporate';
	}

	public function name(): string {
		return __( 'Corporate Website', 'velora-core' );
	}

	public function boot(): void {
		// Corporate hooks go here later.
	}
}