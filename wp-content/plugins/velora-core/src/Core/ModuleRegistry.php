<?php
declare( strict_types=1 );

namespace Velora\Core;

use Velora\Shared\Contracts\ModuleInterface;
use Velora\Shared\Contracts\ModuleState;
use Velora\Shared\Exceptions\ModuleException;
use Velora\Shared\Support\Logger;

/**
 * Holds modules and boots them safely. One failing module never takes the site down.
 */
final class ModuleRegistry {

	/** @var array<string, ModuleInterface> */
	private array $modules = array();

	/** @var array<string, array{state:string,reason:string}> */
	private array $status = array();

	public function __construct() {
		// Read-only status feed so modules (e.g. Admin) don't need to know the registry class.
		add_filter( 'velora/modules/status', array( $this, 'get_status' ) );
	}

	public function add( ModuleInterface $module ): void {
		$id = $module->id();
		if ( isset( $this->modules[ $id ] ) ) {
			throw new ModuleException( sprintf( 'Module "%s" is already registered.', $id ) );
		}
		$this->modules[ $id ] = $module;
	}

	/** @return array<string, ModuleInterface> */
	public function all(): array {
		return $this->modules;
	}

	public function get( string $id ): ?ModuleInterface {
		return $this->modules[ $id ] ?? null;
	}

	public function boot_all(): void {
		foreach ( $this->modules as $id => $module ) {
			if ( ! $module->is_available() ) {
				$this->status[ $id ] = array(
					'state'  => ModuleState::SKIPPED,
					'reason' => '', // Resolved lazily (translations load on "init").
				);
				Logger::info( 'Module {module} skipped: not available.', array( 'module' => $id ) );
				continue;
			}

			$state  = ModuleState::ACTIVE;
			$reason = '';

			try {
				$module->boot();
				do_action( "velora/module/{$id}/booted", $module );
			} catch ( \Throwable $e ) {
				$state  = ModuleState::FAILED;
				$reason = $e->getMessage();
				Logger::error(
					'Module {module} failed to boot.',
					array(
						'module'    => $id,
						'exception' => $e,
					)
				);
			}

			$this->status[ $id ] = array(
				'state'  => $state,
				'reason' => $reason,
			);
		}
	}

	/**
	 * Status feed. Names and reasons are translated at read time (after init).
	 *
	 * @param array $current Existing filter value (ignored).
	 * @return array<string, array{name:string,state:string,reason:string}>
	 */
	public function get_status( $current = array() ): array {
		$out = array();
		foreach ( $this->status as $id => $entry ) {
			$module     = $this->modules[ $id ];
			$out[ $id ] = array(
				'name'   => $module->name(),
				'state'  => $entry['state'],
				'reason' => ModuleState::SKIPPED === $entry['state'] ? $module->unavailable_reason() : $entry['reason'],
			);
		}
		return $out;
	}
}