<?php
declare( strict_types=1 );

namespace Velora\Core;

use Velora\Shared\Contracts\ModuleInterface;
use Velora\Shared\Exceptions\ModuleException;
use Velora\Shared\Support\Logger;

final class ModuleRegistry {

	/** @var array<string, ModuleInterface> */
	private array $modules = array();

	/** @var array<string, array{state:string,reason:string}> */
	private array $status = array();

	public function __construct() {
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
			$entry = array( 'state' => 'active', 'reason' => '' );

			if ( ! $module->is_available() ) {
				$entry['state']      = 'skipped';
				$this->status[ $id ] = $entry;
				// catch branch
Logger::error(
	'Module {module} failed to boot.',
	array(
		'module'    => $id,
		'exception' => $e,
	)
);
				continue;
			}

			try {
				$module->boot();
				do_action( "velora/module/{$id}/booted", $module );
			} catch ( \Throwable $e ) {
				$entry['state']  = 'failed';
				$entry['reason'] = $e->getMessage();
				Logger::error( "Module {$id} failed: " . $e->getMessage() );
			}

			$this->status[ $id ] = $entry;
		}
	}

	/**
	 * Names are resolved here (not at boot) because translations load on "init".
	 *
	 * @param array $current Existing filter value (ignored).
	 */
	public function get_status( $current = array() ): array {
		$out = array();
		foreach ( $this->status as $id => $entry ) {
			$module     = $this->modules[ $id ];
			$out[ $id ] = array(
				'name'   => $module->name(),
				'state'  => $entry['state'],
				'reason' => 'skipped' === $entry['state'] ? $module->unavailable_reason() : $entry['reason'],
			);
		}
		return $out;
	}
}