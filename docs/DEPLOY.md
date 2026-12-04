# Deploy Guide (CloudPanel + Supabase PostgreSQL)

This guide is based on what the repo does today. Anything the repo does not show is marked `verify:`.

Production runs on a CloudPanel server. The database is Supabase PostgreSQL, schema `himpun`.

## 1. How deployment works

- `.github/workflows/deploy.yaml` runs on every push to `main`, and on pull requests to `main` (tests only, no deploy).
- Job 1 (`laravel-tests`) runs the PHP tests on PostgreSQL 16, the JS tests, and Pint on changed PHP files.
- Job 2 (`deploy`) only runs if job 1 passes. It:
  1. Builds `vendor/` with `composer install --no-dev` and `public/build/` with `npm run build` on the GitHub runner.
  2. Copies `vendor.tar.gz` and `build.tar.gz` to the server with SCP.
  3. Over SSH, runs `git pull origin main`, swaps in the new `vendor/` and `public/build/`, then runs:
     - `php artisan optimize:clear`
     - `php artisan migrate --force`
     - `php artisan config:cache`
- The server does not run Composer or npm. Everything it needs is shipped by the workflow.
- The workflow does not create or edit `.env`. The server `.env` must already exist (see section 4).
- The workflow does not run any seeder.

Server path used by the workflow:
`/home/gambitneverfold-himpun/htdocs/himpun.gambitneverfold.web.id`

## 2. Server requirements

- Linux server managed with CloudPanel.
- PHP 8.5 (CI uses 8.5; `composer.json` needs `^8.3`). Set the CloudPanel site to PHP 8.5.
- PHP extensions:
  - Used by the deploy job: `mbstring`, `xml`, `ctype`, `iconv`, `bcmath`, `filter`, `zip`.
  - Needed at runtime for Supabase: `pdo_pgsql` and `pgsql`. The deploy job does not install these. verify: that they are enabled on the CloudPanel PHP 8.5 install.
- `git` installed, and the repo cloned at the path above with `origin` pointing to this GitHub repo. verify: the clone already exists on the server.
- The web root should be the `public/` folder of the app. verify: the CloudPanel document root.
- `storage/` and `bootstrap/cache/` must be writable by the PHP user. verify: file ownership on the server.
- HTTPS with a certificate (CloudPanel can issue Let's Encrypt). verify: the certificate is set up.
- Node.js is not needed on the server.

## 3. GitHub secrets used by the workflow

Set these in the GitHub repo under Settings > Secrets and variables > Actions:

| Secret | Used by | What it is |
|---|---|---|
| `SSH_HOST` | deploy job (SCP and SSH) | Server host name or IP |
| `SSH_USERNAME` | deploy job (SCP and SSH) | SSH user on the server |
| `SSH_PASSWORD` | deploy job (SCP and SSH) | SSH password for that user |

The workflow uses password SSH login. verify: whether the server allows password login.

The test job does not use any secrets. The test database is the PostgreSQL service container in the workflow.

## 4. The `.env` file on the server

Create `.env` in the app root on the server. Start from `.env.example` and set these keys. Never commit `.env`.

Safe example values (replace the placeholders with your real values from Supabase and CloudPanel):

```
APP_NAME=Himpun
APP_ENV=production
APP_DEBUG=false
APP_URL=https://himpun.gambitneverfold.web.id
APP_KEY=base64:<generate, see below>

DB_CONNECTION=pgsql
DB_HOST=<supabase session pooler host>
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=<supabase pooler username>
DB_PASSWORD=<supabase database password>
DB_SCHEMA=himpun
DB_SSLMODE=require

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
SESSION_DOMAIN=
SESSION_ENCRYPT=false

CACHE_STORE=database
QUEUE_CONNECTION=database
LOG_LEVEL=error

# Optional: AI proker summary (hidden while the key is empty)
GEMINI_API_KEY=<your Gemini API key>
GEMINI_MODEL=gemini-3.5-flash-lite
```

Notes on these keys:

- `APP_ENV=production` and `APP_DEBUG=false` are required for a public site. Do not show debug pages.
- `APP_KEY`: generate it on any machine with PHP and Composer, with `php artisan key:generate --show`, and paste the value. Do not reuse a key from a dev machine. Keep the key secret, because it encrypts sessions and cookies.
- `DB_SCHEMA=himpun` tells Laravel to use the `himpun` schema (`config/database.php` reads `DB_SCHEMA` into `search_path`). The default is `public`. The CI test job uses `public`, so the test DB and production DB differ on purpose.
- `DB_SSLMODE=require`: Supabase needs TLS. The CI job uses `disable`, but that is only for the CI container.
- `DB_PORT=5432` is the Supabase Session pooler port, as used in this project. verify: the host and username come from the Supabase "Connect" panel (the pooler username format is set by Supabase).
- `DB_DATABASE=postgres` is the usual Supabase database name. verify: in your Supabase project.
- `SESSION_SECURE_COOKIE=true` makes the session cookie HTTPS only. Only use it if the site is served over HTTPS.
- `SESSION_DRIVER=database` needs the `sessions` table. It is created by the first migration (`0001_01_01_000000_create_users_table.php`).
- `CACHE_STORE=database` and `QUEUE_CONNECTION=database` need the `cache` and `jobs` tables, created by the first migrations.
- `GEMINI_API_KEY`: only needed for the AI summary on the proker page (create the key in Google AI Studio). Limited to 5 summaries per minute per user. It sends the proker name, status, divisions, jobdescs and deadlines to Google, never the member list. On the free tier Google may use this data to improve its products; the paid tier does not.
- Timezone is set in `config/app.php` to `Asia/Jakarta`. You do not need an `APP_TIMEZONE` key.
- Keys in `.env.example` that are not listed above (mail, Redis, AWS, Slack, Resend, Postmark) are not needed for the core app.

After changing `.env` on the server, run:

```
php artisan config:clear
php artisan config:cache
```

Because the deploy runs `config:cache`, the cached config overrides `.env` until it is cleared again.

## 5. First deploy steps

1. Create the schema in Supabase (SQL editor, as the database owner):
   ```
   CREATE SCHEMA IF NOT EXISTS himpun;
   ```
   The repo does not create the schema. Laravel will not create it for you. verify: the Supabase user has permission to create schemas.
2. In CloudPanel, create the site, set PHP 8.5, set the document root to `public/`, and issue the SSL certificate.
3. Clone the repo to the path in section 1, and check out `main`.
4. Create `.env` on the server (section 4).
5. Set the three GitHub secrets (section 3).
6. Push to `main` (or re-run the workflow). Watch the Actions tab until both jobs pass.
7. On the server, check the migrations ran:
   ```
   php artisan migrate:status
   ```
8. Open the site and log in with a test account. Only do this if you have seeded accounts (section 7).

Because the deploy job runs `migrate --force` after the swap, the first deploy also creates all tables in `himpun`.

## 6. Migrations

- Migrations live in `database/migrations/`. They run automatically on every deploy (`migrate --force`).
- Never edit a migration that has already been deployed. Add a new one.
- Migration files are grouped by owner timestamp. See `CLAUDE.md`.
- To check status on the server: `php artisan migrate:status`.

## 7. Seeders

Seeders are not run by the deploy. Run them by hand, and only when you want the demo data.

| Seeder | What it does | Run in production? |
|---|---|---|
| `OrganisationSeeder` | Creates organisation `su-imt`, term `2025/2026`, six standing divisions, jobdescs, and one user per member from `database/seeders/data/members.php`, each with a membership. | Only for demo/first setup. See the WARNING below. |
| `ProkerSeeder` | Creates baseline prokers and their assignments from `database/seeders/data/prokers.php`. Needs `OrganisationSeeder` first (it warns and stops if the organisation is missing). | Only for demo/first setup. |
| `RequestSeeder` | Creates a real test proker `Techfest UC 2026` and sample division requests. Does nothing if the organisation or active term is missing. | Only for demo/first setup. |
| `DatabaseSeeder` | Creates one user `test@example.com` with the factory's default password. | **No. Never run in production.** |

Suggested order for demo data: `OrganisationSeeder`, then `ProkerSeeder`, then `RequestSeeder`. verify: whether `RequestSeeder` depends on `ProkerSeeder` having run first.

Run one seeder at a time, with the class name. Do not run `db:seed` with no class, because that runs `DatabaseSeeder`:

```
php artisan db:seed --class=OrganisationSeeder --force
php artisan db:seed --class=ProkerSeeder --force
php artisan db:seed --class=RequestSeeder --force
```

`--force` is needed when `APP_ENV=production`. verify: the command runs on the server.

### WARNING: default passwords

`OrganisationSeeder` gives every newly created member the password `password`. Running it again leaves existing passwords, resets and removed students alone.

Before the site is public:

- After a first run on a public site, change the new passwords right away.
- Reset or change every seeded account's password, or delete the seeded accounts.
- Do not share the `password` login with users.

### DatabaseSeeder

`DatabaseSeeder` creates `test@example.com`. Do not run `php artisan db:seed` on production. If the test user exists in production, delete it. verify: the factory's password.

## 8. Assigning the advisor (Dosen Pembina)

The dosen (advisor) role comes from `organisations.advisor_user_id`. It is not a membership. A user who is set as the advisor gets the `dosen` role (`App\Support\Access`).

1. Make sure the dosen has a user account in the `users` table. verify: how dosen accounts are created (register or seeded).
2. Find the user id:
   ```
   php artisan tinker
   >>> App\Models\User::where('email', 'dosen@example.com')->value('id');
   ```
3. Set the advisor on the organisation:
   ```
   >>> App\Models\Organisation::where('slug', 'su-imt')->update(['advisor_user_id' => <user id>]);
   ```
4. To remove the advisor, set `advisor_user_id` to `null` with the same command.

The foreign key is `ON DELETE SET NULL`, so deleting the user clears the advisor link.

## 9. Rollback and `.deploy-old`

- The deploy does not keep a copy of the old app. Rolling back the code means reverting the bad commit on `main` and pushing it. The workflow then deploys the reverted code.
- Rebuilding the previous `vendor/` and `public/build/` happens automatically when the workflow re-runs on an older commit. verify: that re-running an older workflow run rebuilds those folders as expected.
- Database rollback: `php artisan migrate:rollback --step=1` undoes the last migration by its `down()` method. It can drop columns or tables and lose data. Check the migration's `down()` first, and take a Supabase backup before running it. verify: whether the `down()` methods are safe for your data.

What `.deploy-old` means:

- The deploy writes the old `vendor/` and `public/build/` into `.deploy-old/` during the swap, and deletes it at the end of a successful run.
- If you see a `.deploy-old/` folder on the server, the last deploy stopped in the middle of the swap. Its contents are the old `vendor/` and/or `public/build/`. Check that the site works, then copy them back or fix the failed step.
- The next deploy deletes `.deploy-old/` at the start. Copy anything you need out of it before the next deploy.
- `.deploy-stage/` works the same way for the new files. A leftover `.deploy-stage/` means the extract step failed.

## 10. Realtime (`realtime/server.js`)

Supabase Realtime tells a small Node server about database changes; the server tells open browsers over `/events`, and the page reloads (or asks, if someone is typing). Only the table name is sent, never row data.

**Settings in `.env`** (the secret key stays on the server; never put it in browser code or Git):

```
SUPABASE_URL=https://<project-ref>.supabase.co
SUPABASE_SECRET_KEY=
```

**Database:** the migrations `2026_12_01_200700` and `200800` turn Realtime on for the 21 app tables and let `service_role` read them (`users`: id only). `sessions`, `cache` and other framework tables are left out on purpose. `php artisan migrate` is enough.

**Local:** with `composer run dev` already running, in a second terminal:

```
cd realtime
npm install      # once
npm start        # then open http://localhost:3000
```

Opening port 8000 directly still works, just without live updates.

**Server (not set up or tested yet):** needs Node 22+, `npm ci` in `realtime/`, `npm start` under a process manager (systemd or PM2), and this in the nginx vhost so only `/events` reaches Node:

```
location = /events {
    proxy_pass http://127.0.0.1:3000;
    proxy_buffering off;
    proxy_read_timeout 1h;
}
```

The deploy workflow does not install or restart it.

## 11. Unverified items (summary)

- PHP `pdo_pgsql` and `pgsql` are enabled on the server.
- The CloudPanel document root is `public/`, and the site is cloned at the workflow path.
- The Supabase pooler host, username, and database name.
- The Supabase user can create the `himpun` schema.
- SSH password login is allowed on the server.
- The server `.env` is created by hand (the workflow does not create it).
- Whether `RequestSeeder` must run after `ProkerSeeder`.
- The factory password used by `DatabaseSeeder`.
- How dosen accounts are created.
- Whether `migrate:rollback` is safe for each migration.
- Whether any optional `.env` key (mail, AI, Slack) is needed in production.
