<?php
declare( strict_types=1 );

namespace Velora\Modules\Corporate;

use Velora\Shared\Support\AbstractModule;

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