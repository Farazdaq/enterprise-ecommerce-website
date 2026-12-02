# Plugin Lifecycle

| Event | Handler | Behaviour |
|---|---|---|
| Activate | `Lifecycle::activate()` | Requirements check, record install info, flag rewrite flush |
| Every request | `Upgrader::maybe_upgrade()` | Compare stored vs code DB version, run pending routines |
| Deactivate | `Lifecycle::deactivate()` | Remove temporary state. Never deletes data |
| Delete | `uninstall.php` | Removes data only if `VELORA_REMOVE_DATA_ON_UNINSTALL` is true |

## Adding an upgrade routine
1. Add a method `upgrade_to_N()` in `Core\Upgrader`.
2. Register it in `routines()` as `'N' => array( $this, 'upgrade_to_N' )`.
3. Bump `VELORA_CORE_DB_VERSION` to `N` in `velora-core.php`.
4. Routines must be idempotent.

## Options (see Shared\Support\Options)
version, db_version, installed_at, flush_rewrite, upgrade_error.
Any new option must be added to `Options::KEYS` so uninstall removes it.

## Hooks
- `velora/lifecycle/activated` (action)
- `velora/lifecycle/deactivated` (action)
- `velora/core/version_changed` (action, args: previous, current)