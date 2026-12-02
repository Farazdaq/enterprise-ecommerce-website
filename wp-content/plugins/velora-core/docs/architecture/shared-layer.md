# Shared Layer

## Sub-layers and dependency rule
| Folder | Contains | May depend on |
|---|---|---|
| `Shared\Helpers` | Stateless utilities: `Paths`, `Filesystem`, `AdminNotice` | PHP, WordPress, other Helpers |
| `Shared\Support` | Plugin services: `Config`, `Environment`, `Options`, `Logger`, `LogStorage`, `AbstractModule` | Helpers |
| `Shared\Security` | `Capabilities`, `Nonce`, `Input`, `Guard` | Helpers, Support |
| `Shared\Contracts` | Interfaces and shared vocabulary: `ModuleInterface`, `ModuleState` | nothing |
| `Shared\Exceptions` | Exception types | nothing |

Dependencies point downward only. Shared never depends on Core or Modules.

## Rules
- Raw filesystem functions (`unlink`, `fopen`, `file_put_contents`, `rmdir`) and `@` suppression
  live ONLY in `Helpers\Filesystem`.
- Path containment checks use `Paths::is_inside()`, never `strpos`.
- Admin notices use `AdminNotice` (pass plain text, it escapes).
- Module states use `ModuleState` constants, never string literals.
- Both `velora-core.php` and `uninstall.php` load classes through `src/autoload.php`.

## Adding a helper
Add one only when real code needs it (second or third repeat).
It must be stateless, must not log, and must not read options.