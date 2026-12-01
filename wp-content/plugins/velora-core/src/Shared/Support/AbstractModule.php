<?php
declare( strict_types=1 );

namespace Velora\Shared\Support;

use Velora\Shared\Contracts\ModuleInterface;

abstract class AbstractModule implements ModuleInterface {

	public function is_available(): bool {
		return true;
	}

	public function unavailable_reason(): string {
		return '';
	}
}