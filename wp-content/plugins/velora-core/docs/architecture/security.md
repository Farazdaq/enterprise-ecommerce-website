# Security Foundation

## Request pipeline
Authentication (WordPress) → Authorization (Capabilities) → Intent (Nonce)
→ Validation (Input) → Escaping (esc_* at output).

## Helpers (src/Shared/Security)
| Class | Use |
|---|---|
| `Capabilities` | `Capabilities::can( Capabilities::VIEW_LOGS )`. Maps permissions to WP capabilities. Unknown = denied. |
| `Nonce` | `Nonce::render( 'name' )` in forms, `Nonce::url()` for links, `Nonce::verify_request()`. |
| `Input` | `Input::post()`, `Input::query()`, `Input::sanitize()`, `Input::one_of()`. |
| `Guard` | `Guard::authorize( $permission, $nonce_action )` at the top of every state-changing handler. |

## Rules
1. Never read `$_GET`, `$_POST`, `$_REQUEST` or `$_COOKIE` outside `Input` / `Nonce`.
2. Every state-changing handler (admin-post, AJAX, form) starts with `Guard::authorize()`.
3. Never write `current_user_can( 'manage_options' )` in feature code. Use `Capabilities`.
4. Hiding a button is UX, not security. Always enforce on the server.
5. Sanitize on input, validate against allow-lists (`one_of`), escape late on output
   (`esc_html`, `esc_attr`, `esc_url`, `esc_js`, `wp_kses_post`).
6. Check capabilities on or after `init`, not earlier.
7. REST routes must define a `permission_callback` that uses `Capabilities`
   (never `__return_true` for private data).
8. SQL: always `$wpdb->prepare()` (see the Database Access Layer issue).
9. Never log secrets. The Logger redacts keys that look secret, but do not rely on it.
10. Redirect only with `wp_safe_redirect()`.

## Adding a new permission
1. Add a constant to `Capabilities` and an entry in `DEFAULT_MAP`.
2. Use it with `Capabilities::can()` / `Guard::authorize()`.

## Hooks
- `velora/security/capability_map` (filter): adjust permission → capability map.