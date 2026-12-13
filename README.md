# LIMS-APP

## Database

The API supports PostgreSQL (`pdo_pgsql`) and MySQL (`pdo_mysql`). Set
`DB_CONNECTION` to `pgsql` or `mysql`, then configure `DB_HOST`, `DB_PORT`,
`DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`. Alternatively, provide a
`DATABASE_URL` such as `postgresql://user:password@host:5432/database` or
`mysql://user:password@host:3306/database`. The URL scheme selects the driver
unless `DB_CONNECTION` is set.

MySQL connections use `utf8mb4` and enable `ANSI_QUOTES` for the connection
because the API quotes identifiers with double quotes. The destination database
must use a schema compatible with the existing table and column names; changing
the connection does not migrate data or create tables.

Before using the standalone parameter catalog, apply the migration that matches
the configured database:

- PostgreSQL: `database/migrations/20261212_create_parameter_katalog.pgsql.sql`
- MySQL: `database/migrations/20261212_create_parameter_katalog.mysql.sql`

Alternatively, after deploying these files, sign in with an account that has
the **Master Parameter** module and run this POST request from the browser
console on the application:

```js
fetch('api/migrate_parameter_katalog.php', { method: 'POST' })
  .then(response => response.json())
  .then(console.log);
```

The endpoint requires a logged-in session and Master Parameter access; opening
the URL directly in a browser is rejected because that sends a GET request.
The migration is safe to call again because it creates the table only if absent.

Existing parameters in packages are available in the catalog and as options
when adding parameters to another package. Search and select one or more
parameters; each package entry copies the source's current name, unit, quality
standard, method, and price.
The catalog's edit action updates the selected standalone or package parameter;
delete deactivates it so it is no longer offered for new selections while
existing order records remain intact.

Both PDO drivers are declared in `composer.json` so Railway's PHP/Nixpacks
builder installs them. Keep them enabled when switching `DB_CONNECTION` between
PostgreSQL and MySQL.

Login uses a PHP session with `HttpOnly` and `SameSite=Lax` cookies. Sessions
expire after 60 minutes without activity; requests from an active session
refresh the idle timeout.