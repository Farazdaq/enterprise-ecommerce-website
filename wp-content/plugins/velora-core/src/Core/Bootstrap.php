<?php
declare( strict_types=1 );

namespace Velora\Core;

use Velora\Modules\Admin\AdminModule;
use Velora\Modules\Corporate\CorporateModule;
use Velora\Modules\Customer\CustomerModule;
use Velora\Modules\Store\StoreModule;

final class Bootstrap {

	public static function register_modules( ModuleRegistry $registry ): void {
		$registry->add( new CorporateModule() );
		$registry->add( new StoreModule() );
		$registry->add( new CustomerModule() );
		$registry->add( new AdminModule() );

		// Extension point: other plugins can add modules.
		do_action( 'velora/modules/register', $registry );
	}
}