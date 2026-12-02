# Logging & Error Handling

## Logger
`Velora\Shared\Support\Logger` - levels: debug, info, notice, warning, error, critical.

    Logger::error( 'Order {order} failed.', array( 'order' => 123, 'exception' => $e ) );

- `{key}` placeholders are filled from context; remaining context is appended as JSON.
- Keys that look secret (password, token, api_key, card, ...) are redacted.
- Logging never throws.

## Thresholds (minimum level recorded)
| Environment | Level |
|---|---|
| local, development | debug |
| staging | info |
| production | warning |

Override with filter `velora/log/min_level`.

## Storage
- `wp-content/uploads/velora-logs/velora-YYYY-MM-DD-<hash>.log` (UTC, one file per day)
- Protected by `.htaccess` (Apache) and `index.php`. On Nginx, deny the folder or move it with
  the `velora/log/directory` filter.
- Retention: 14 days by default (`velora/log/retention_days`), purged daily by WP-Cron.

## Error layers
| Failure | Handled by |
|---|---|
| Module throws in boot() | ModuleRegistry (module marked failed, site continues) |
| Upgrade routine throws | Upgrader (error stored, admin notice) |
| Fatal error in plugin files | ErrorHandler (shutdown handler logs CRITICAL) |

## Rules
- Never log secrets, full card numbers or personal data beyond what is needed.
- Use context, not string concatenation.
- Log levels: error = operation failed; warning = handled problem; info = notable event.

## Admin
Velora > Logs (administrators only): view, clear (nonce-protected).