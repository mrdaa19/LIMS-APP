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

Both PDO drivers are declared in `composer.json` so Railway's PHP/Nixpacks
builder installs them. Keep them enabled when switching `DB_CONNECTION` between
PostgreSQL and MySQL.

Login uses a PHP session with `HttpOnly` and `SameSite=Lax` cookies. Sessions
expire after 60 minutes without activity; requests from an active session
refresh the idle timeout.