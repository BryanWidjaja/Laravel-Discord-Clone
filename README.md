# Discord Clone

## Setup

Requires PHP 8.2+, Composer, Node 20.19+ and MySQL or MariaDB.

1. Install:

```bash
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan storage:link
```

3. Set the `DB_*` values in `.env`.
4. Create the tables and build:

```bash
php artisan migrate --seed
npm run build
```

5. Run both, each in its own terminal:

```bash
php artisan serve
php artisan reverb:start
```

## Google Sign-In (optional)

Set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` in `.env`, with `http://127.0.0.1:8000/auth/google/callback` as the redirect URI.
