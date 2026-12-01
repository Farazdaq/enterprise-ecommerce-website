<?php
declare( strict_types=1 );

namespace Velora\Shared\Contracts;

interface ModuleInterface {

	public function id(): string;

	public function name(): string;

	public function is_available(): bool;

	public function unavailable_reason(): string;

	public function boot(): void;
}