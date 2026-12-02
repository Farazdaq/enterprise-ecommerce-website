# Environment & Constants

## Constants (defined in velora-core.php)
| Constant | Purpose |
|---|---|
| VELORA_CORE_VERSION | Plugin version |
| VELORA_CORE_SLUG | Plugin slug |
| VELORA_CORE_FILE / BASENAME / PATH / URL | Plugin locations |
| VELORA_CORE_MIN_PHP / MIN_WP | Hard requirements (plugin will not run) |
| VELORA_CORE_MIN_WC | Soft requirement (only the Store module is disabled) |
| VELORA_CORE_DB_VERSION | Database schema version for upgrade routines |

## Access rules
- Modules read settings through `Velora\Shared\Support\Config`, not raw constants.
- Environment facts come from `Velora\Shared\Support\Environment`.
- Environment type is set with `WP_ENVIRONMENT_TYPE` in wp-config.php
  (local, development, staging, production).

## Requirements
- Hard (PHP, WordPress): checked at activation and at runtime by `Core\Requirements`.
- Soft (WooCommerce): handled by the module's `is_available()`.