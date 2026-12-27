# Neon Market

A small PHP and MySQL storefront demonstrating product browsing, account registration and sign-in, a session cart, demo-balance checkout, and administrator tools for products, categories, and orders. It does **not** process real payments.

The repository previously contained two divergent copies of the app and a database export with test accounts, password hashes, old orders, and unrealistic balances. The root directory is now the sole application; old product images are retained under `uploads/`, and the database script creates an empty schema without sample credentials or customer data.

## Stack and requirements

- PHP 8.3+ with PDO MySQL, Fileinfo, and mbstring extensions
- MySQL 8.0+ (or compatible MariaDB)
- Docker Compose v2 for the quickest setup, or a local PHP/MySQL installation

## Quick start with Docker

1. Copy the local development settings and replace the example passwords:

   ```sh
   cp .env.example .env
   ```

2. Build and start the web app and database:

   ```sh
   docker compose up --build -d
   ```

3. Open <http://localhost:8080>, register an account, and use that email to grant administrator access:

   ```sh
   docker compose exec app php bin/promote-admin.php you@example.test
   ```

   Sign out and back in to refresh the account's role in the session. The admin dashboard then provides product, category, order, and demo-balance management.

4. Stop the services without deleting local database data:

   ```sh
   docker compose down
   ```

The first database startup initializes the `mysql_data` volume from `neon_market.sql`. Later starts preserve that volume and its data. **Do not** run `docker compose down -v` unless you intend to permanently delete the local database and uploaded images.

Change both database passwords in `.env` before sharing a development environment. Generate alphanumeric values that work consistently with PHP's `.env` parser and Compose, for example with `openssl rand -hex 24`. The sample values are for local development only and must never be used in a deployed environment.

## Local PHP and MySQL setup

1. Install PHP 8.3+ and enable `pdo_mysql`, `fileinfo`, and `mbstring`; install and start MySQL.
2. Create the database and an application user (replace the example password with the `DB_PASSWORD` value from `.env`):

   ```sql
   CREATE DATABASE neon_market CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'shop_app'@'localhost' IDENTIFIED BY 'change-this-local-password';
   GRANT ALL PRIVILEGES ON neon_market.* TO 'shop_app'@'localhost';
   ```

3. Import the schema and set the local connection values:

   ```sh
   mysql -u root -p neon_market < neon_market.sql
   cp .env.example .env
   ```

   Set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` in `.env` to match the local MySQL setup.

4. Start PHP's development server:

   ```sh
   php -S 127.0.0.1:8000
   ```

   Visit <http://127.0.0.1:8000>. Register an account, then grant admin access from the repository root:

   ```sh
   php bin/promote-admin.php you@example.test
   ```

`neon_market.sql` defines the tables and constraints only; it creates no sample users, products, or credentials. Existing databases and their records are not modified by the schema's `CREATE TABLE IF NOT EXISTS` statements. Back up any database before making schema changes.

## Development checks

Run the dependency-free helper smoke tests and PHP syntax checks:

```sh
php tests/smoke.php
find . -path './.git' -prune -o -path './uploads/*' -prune -o -name '*.php' -print0 | xargs -0 -n1 php -l
```

Docker builds the application image as part of setup; build it again after changing the Dockerfile or runtime configuration:

```sh
docker compose build
```

## Environment variables

`.env.example` documents the supported local settings. The PHP app reads `.env` directly or the process environment; Compose injects the database service hostname (`db`) into the app container.

| Variable | Purpose |
| --- | --- |
| `APP_ENV` | Environment label; use `production` for a deployment. |
| `APP_PORT` | Host port for the Compose web service (default `8080`). |
| `DB_HOST` | MySQL hostname (`db` in Compose, usually `127.0.0.1` locally). |
| `DB_NAME` | Application database (default `neon_market`). |
| `DB_USER` | Restricted application database user. |
| `DB_PASSWORD` | Application database password. |
| `DB_ROOT_PASSWORD` | MySQL root password used only by the Compose database container. |

Never commit `.env` or use development credentials in production. Product uploads are stored separately in `uploads/`; the Compose named volume persists them across container rebuilds.

## Deployment and security notes

This is a learning/demo storefront, not a production commerce or payments system. Before deploying publicly, configure HTTPS, replace all development credentials, provide a production database and backups, add operational monitoring, and integrate a payment provider rather than using the demo balance controls. Do not expose the admin role-promotion CLI to web requests; it is intended for a trusted operator with shell access.

The app uses prepared SQL statements, password hashing, session ID rotation on login, CSRF tokens for state-changing forms, server-side input validation, and image MIME/content checks for uploads. Uploaded content is not executable under the included Apache upload-directory rules.

## Troubleshooting

- **Database connection failed:** Confirm MySQL is running and `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` match. For Compose, check `docker compose ps` and `docker compose logs db`.
- **Missing PDO MySQL driver:** Enable `pdo_mysql` for local PHP, or use the provided Compose image, which installs it.
- **Changes to the schema did not appear:** Compose initializes SQL files only when creating a new database volume. Back up and migrate existing data explicitly; never remove a volume to force initialization if it contains data you need.
- **Uploads fail:** Ensure the local `uploads/` directory is writable by the PHP/Apache user and PHP's upload limit is at least 5 MB.
- For local PHP, set `upload_max_filesize=6M` and `post_max_size=8M` in `php.ini`; the Docker image applies these limits already.
- **Admin page denies access:** Register and sign in first, run `bin/promote-admin.php` from a trusted shell for that account, then sign out and back in.

## Project

The original project credits Engjull0 and records 2nd Place at Ferizaj CodeFest 2026. See [the author's GitHub profile](https://github.com/Engjull0).
