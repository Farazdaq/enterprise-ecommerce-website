
# VELORA – Coding Standards & Development Conventions

## 1. Purpose

This document defines the coding standards, naming conventions, architectural rules, and development practices used throughout the VELORA platform.

The objective is to maintain a consistent, secure, readable, and maintainable codebase across all modules and contributors.

All new code and modified code must follow these conventions.

---

## 2. General Development Principles

- Write readable and maintainable code.
- Prefer simplicity over unnecessary complexity.
- Follow the existing project architecture.
- Avoid duplicated business logic.
- Keep classes and methods focused on a single responsibility.
- Reuse shared components where appropriate.
- Do not modify WordPress Core or WooCommerce Core.
- Use official WordPress and WooCommerce APIs whenever possible.
- Avoid unnecessary dependencies.
- Document complex business logic and architectural decisions.

---

## 3. Technology Standards

| Technology | Development Standard |
|---|---|
| PHP | WordPress PHP Coding Standards |
| WordPress | WordPress Coding Standards and APIs |
| WooCommerce | WooCommerce APIs and development guidelines |
| JavaScript | WordPress JavaScript Coding Standards |
| CSS | WordPress CSS Coding Standards |
| HTML | Semantic HTML5 |
| Database | MySQL and WordPress database APIs |
| Documentation | Markdown |
| Version Control | Git and Conventional Commit Prefixes |

Official references:

- WordPress Coding Standards: https://developer.wordpress.org/coding-standards/
- PHP Standards: https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/
- JavaScript Standards: https://developer.wordpress.org/coding-standards/wordpress-coding-standards/javascript/
- PHP Documentation: https://developer.wordpress.org/coding-standards/inline-documentation-standards/php/

---

## 4. PHP Coding Conventions

### 4.1 Naming Conventions

VELORA uses the following project-specific naming conventions:

| Element | Convention | Example |
|---|---|---|
| Classes | PascalCase | `ModuleRegistry` |
| Interfaces | PascalCase | `ModuleInterface` |
| Traits | PascalCase | `LoggerTrait` |
| Methods | camelCase | `registerModules()` |
| Properties | camelCase | `$moduleRegistry` |
| Constants | UPPER_SNAKE_CASE | `PLUGIN_VERSION` |
| Functions | snake_case | `velora_get_settings()` |
| Namespaces | PascalCase segments | `Velora\Core` |
| Hook names | lowercase with prefix | `velora_module_loaded` |
| Files | lowercase with hyphens | `module-registry.php` |

Class and method naming conventions above are VELORA project conventions. PHP formatting and general coding practices should follow WordPress standards.

### 4.2 Formatting

- Use WordPress PHP formatting conventions.
- Use tabs for indentation.
- Use spaces around operators.
- Use single quotes for strings unless interpolation is required.
- Always use braces for control structures.
- Prefer strict comparisons (`===` and `!==`).
- Avoid unnecessary abbreviations.
- Avoid excessively long methods.
- Remove unused variables and imports.
- Omit the closing PHP tag in PHP-only files.

Example:

```php
<?php

namespace Velora\Core;

class ModuleRegistry {

    public function registerModules() {
        if ( ! function_exists( 'add_action' ) ) {
            return;
        }

        // Register platform modules.
    }
}
```

### 4.3 Type Declarations

- Use parameter and return types where appropriate.
- Use nullable types when a value can legitimately be null.
- Use strict typing where compatible with the project's PHP support policy.
- Avoid unnecessary mixed types.

Example:

```php
public function getModule( string $name ): ?object {
    return $this->modules[ $name ] ?? null;
}
```

---

## 5. WordPress Development Conventions

- Use WordPress hooks and filters to extend functionality.
- Use WordPress APIs instead of directly accessing internal implementation details.
- Never modify WordPress Core files.
- Never modify WooCommerce Core files.
- Use `ABSPATH` protection in directly accessible PHP files.
- Follow WordPress plugin lifecycle conventions.
- Use WordPress internationalization functions for translatable text.
- Use unique project prefixes or namespaces to prevent naming conflicts.
- Check dependencies before calling functionality provided by other plugins.

Example:

```php
<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
```

---

## 6. Security Standards

Security must be considered in every feature and module.

### 6.1 Input Sanitization

Sanitize incoming data using appropriate WordPress functions.

Examples:

- `sanitize_text_field()`
- `sanitize_email()`
- `sanitize_key()`
- `absint()`
- `wp_kses_post()`

### 6.2 Input Validation

Validate data against expected types, formats, ranges, and business rules.

### 6.3 Output Escaping

Escape output according to its context.

Examples:

- `esc_html()`
- `esc_attr()`
- `esc_url()`
- `wp_kses_post()`

### 6.4 Nonce Verification

Use WordPress nonces to protect appropriate administrative actions and form submissions against CSRF.

### 6.5 Authorization

Check user capabilities before executing protected operations.

### 6.6 Database Security

- Use `$wpdb->prepare()` for dynamic SQL queries.
- Prefer WordPress database APIs.
- Never concatenate untrusted input into SQL queries.
- Validate database input before processing it.

### 6.7 REST API Security

- Define appropriate permission callbacks.
- Validate and sanitize request parameters.
- Return appropriate HTTP status codes.
- Never expose sensitive information through API responses.

---

## 7. Architecture & Code Organization

The VELORA platform follows a modular monolithic plugin architecture.

Development must respect the established boundaries between modules and shared infrastructure.

### 7.1 Module Responsibilities

| Component | Responsibility |
|---|---|
| Core | Plugin initialization and module registration |
| Corporate | Corporate website functionality |
| Store | Custom WooCommerce extensions |
| Customer | Customer account functionality |
| Admin | Custom administrative interfaces |
| Shared | Reusable services and utilities |
| Theme | Frontend presentation and templates |

### 7.2 Dependency Rules

- Core is responsible for initializing modules.
- Modules must not depend on the internal implementation of other modules.
- Shared components must not contain module-specific business logic.
- Modules should communicate through defined interfaces, WordPress hooks, or other documented contracts.
- WooCommerce functionality must be accessed through supported WooCommerce APIs.
- Presentation logic must remain separate from business logic.

### 7.3 Single Responsibility

Each class should have one clear responsibility.

Avoid large classes that manage unrelated functionality.

### 7.4 Reusability

Before creating a new helper or service, check whether an existing shared component already provides the required functionality.

---

## 8. JavaScript Standards

- Follow WordPress JavaScript Coding Standards.
- Use meaningful variable and function names.
- Prefer `const` and `let` over `var`.
- Use single quotes for strings where appropriate.
- Avoid global variables.
- Keep JavaScript independent of PHP business logic.
- Validate user input before submitting requests.
- Handle API errors and unexpected responses.
- Avoid unnecessary DOM manipulation.
- Keep frontend scripts modular and focused.

---

## 9. CSS Standards

- Follow WordPress CSS Coding Standards.
- Use descriptive class names.
- Use consistent naming conventions.
- Avoid unnecessary ID selectors.
- Avoid excessive specificity.
- Prefer reusable CSS classes.
- Keep responsive styles organized.
- Avoid inline styles unless necessary.
- Do not use CSS to implement application business logic.

---

## 10. HTML Standards

- Use semantic HTML5 elements.
- Maintain accessible page structure.
- Use appropriate labels for form controls.
- Provide meaningful alternative text for informative images.
- Use valid HTML markup.
- Avoid unnecessary nested elements.
- Ensure keyboard accessibility for interactive components.

---

## 11. Database Conventions

- Use WordPress database APIs where appropriate.
- Use `$wpdb->prefix` for custom table names.
- Use descriptive table and column names.
- Define appropriate indexes for frequently queried columns.
- Avoid unnecessary duplication of existing WordPress or WooCommerce data.
- Use database migrations or versioned schema updates when changing custom tables.
- Never assume that a table or column exists without checking the relevant schema/version.

Example:

```php
global $wpdb;

$table_name = $wpdb->prefix . 'velora_logs';
```

---

## 12. Documentation Standards

Documentation should be maintained alongside implementation.

Document:

- Classes and their responsibilities.
- Public methods and their expected behavior.
- Important hooks and filters.
- API endpoints and request/response formats.
- Database structures.
- Complex business rules.
- Configuration requirements.
- Important architectural decisions.

Use clear Markdown headings, tables, examples, and diagrams where they improve understanding.

Avoid comments that simply repeat what the code already expresses.

---

## 13. Git & Commit Conventions

### 13.1 Branch Naming

| Branch Type | Convention | Example |
|---|---|---|
| Feature | `feature/feature-name` | `feature/product-management` |
| Bug Fix | `bugfix/issue-name` | `bugfix/cart-calculation` |
| Hotfix | `hotfix/issue-name` | `hotfix/payment-error` |
| Documentation | `docs/description` | `docs/coding-standards` |
| Refactoring | `refactor/description` | `refactor/module-registry` |

### 13.2 Commit Messages

Use descriptive commit messages with consistent prefixes.

| Prefix | Purpose |
|---|---|
| `feat:` | New functionality |
| `fix:` | Bug fixes |
| `refactor:` | Code restructuring |
| `docs:` | Documentation changes |
| `test:` | Test-related changes |
| `chore:` | Maintenance and configuration |

Examples:

```text
feat: add module registration system
fix: validate customer account permissions
refactor: simplify plugin initialization
docs: define development conventions
test: add module registry tests
chore: update plugin configuration
```

### 13.3 Pull Requests

Every pull request should:

- Have a descriptive title.
- Reference the related GitHub issue.
- Explain the implemented changes.
- Include testing information.
- Avoid unrelated modifications.
- Follow the established coding standards.
- Be reviewed before merging.

---

## 14. Error Handling & Logging

- Handle expected failures explicitly.
- Avoid exposing internal errors to customers.
- Use appropriate WordPress error handling mechanisms, such as `WP_Error`, where suitable.
- Log useful diagnostic information.
- Never log passwords, access tokens, payment credentials, or other sensitive data.
- Avoid silently suppressing errors.
- Use appropriate error levels and messages.

---

## 15. Development & Review Checklist

Before submitting code, verify:

- [ ] Code follows VELORA naming conventions.
- [ ] PHP follows WordPress coding standards.
- [ ] Code respects module boundaries.
- [ ] No duplicated business logic has been introduced.
- [ ] Input is validated and sanitized.
- [ ] Output is properly escaped.
- [ ] Authorization and nonce checks are implemented where required.
- [ ] Database queries are secure.
- [ ] Errors are handled appropriately.
- [ ] Documentation is updated where necessary.
- [ ] Relevant tests have been executed.
- [ ] No unrelated files or changes are included.

---

## 16. Compliance

All contributors are expected to follow this document when implementing or modifying VELORA functionality.

Changes to these conventions should be reviewed and documented before being adopted across the project.

This document serves as the baseline development reference for the VELORA codebase.
