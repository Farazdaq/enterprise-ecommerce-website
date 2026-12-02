<?php
declare( strict_types=1 );

namespace Velora\Shared\Exceptions;

/**
 * A database operation failed (SQL error, missing table, failed migration).
 * Programming mistakes (unknown column, bad arguments) throw \InvalidArgumentException instead.
 */
class DatabaseException extends \RuntimeException {}