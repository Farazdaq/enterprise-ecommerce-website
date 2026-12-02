# Database Access Layer

## Rule
Only `src/Shared/Database` touches `$wpdb`. Feature code uses repositories.

## Components
| Class | Role |
|---|---|
| `Tables` | Allow-list of table keys and the only source of table names (`{prefix}velora_{key}`). |
| `Database` | Safe wrapper: prepared reads and writes, transactions, errors become `DatabaseException`. |
| `Schema` | Table definitions, `install()` (dbDelta + verification), `drop_all()`, `status()`. |
| `AbstractRepository` | CRUD base class with column allow-lists, capped limits, safe ORDER BY. |
| `EventRepository` | Example repository: append-only activity trail. |

## Safety rules
1. Identifiers (tables, columns, ORDER BY) are never built from input: they come from `Tables` and `columns()`.
2. Values always use %s / %d / %f placeholders. A literal percent sign is %%.
3. `delete_where()` refuses empty conditions.
4. Query text is logged only in development environments.
5. Never store secrets in event context.

## Errors
- `DatabaseException`: the database failed (logged, then thrown).
- `\InvalidArgumentException`: the calling code is wrong (unknown column, bad type).
Request-time code (REST, AJAX, forms) must catch `DatabaseException` and respond gracefully.

## Adding a table
1. Add a key to `Tables::KEYS`.
2. Add its definition to `Schema::definition()` (dbDelta formatting rules!).
3. Bump `VELORA_CORE_DB_VERSION` and add an `Upgrader` routine calling `Schema::install()`.
4. Create a repository extending `AbstractRepository`.

## Changing a table
Edit the definition, bump the DB version, add a routine calling `Schema::install()`.
dbDelta adds columns and indexes. Dropping or renaming needs an explicit statement in the routine.

## Lifecycle
- Activation: runs the upgrader, so tables exist immediately.
- Every request: `Upgrader::maybe_upgrade()` applies pending routines.
- Deactivation: data is kept.
- Uninstall (opt-in constant only): tables are dropped.

## Transactions
`Database::transaction( fn )` requires InnoDB (our tables are created as InnoDB).
Nested calls join the outermost transaction. No savepoints.