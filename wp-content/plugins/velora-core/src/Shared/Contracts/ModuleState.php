<?php
declare( strict_types=1 );

namespace Velora\Shared\Contracts;

/**
 * The states a module can report. Part of the module contract: the registry produces
 * them and the admin UI consumes them.
 */
final class ModuleState {

	public const ACTIVE  = 'active';
	public const SKIPPED = 'skipped'; // Not available in this environment.
	public const FAILED  = 'failed';  // boot() threw.
}