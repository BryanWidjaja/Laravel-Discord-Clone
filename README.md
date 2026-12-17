# Discord Clone

A Discord-style chat app built with Laravel for a university web programming course.

Live site: https://webprogchat.alwaysdata.net

## Features

- Servers with text channels, invite links, custom roles with permissions, member management and kicks
- Direct messages and group chats
- Friends with requests, online and pending lists
- Messages with replies, edits, deletes, mentions, emoji reactions and pins
- Message search inside a server
- Image, video, audio and file attachments
- Live updates for messages, typing, presence, unread markers and member changes
- English and Indonesian
- A phone layout with one screen at a time, a bottom user bar and a hold-to-open message menu

## Stack

Laravel 11, PHP 8.2+, Blade, Bootstrap 5 with Sass through Vite, plain JavaScript modules, MySQL or MariaDB, Laravel Echo with Reverb locally and Pusher on the live site, Socialite for Google sign-in.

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

2. Set the `DB_*` values in `.env`.
3. Create the tables and build:

```bash
php artisan migrate --seed
npm run build
```

4. Run both, each in its own terminal:

```bash
php artisan serve
php artisan reverb:start
```

The seeder creates two accounts: `bryan@discord.com` / `bryan123` and `tester@discord.com` / `tester123`.

## Google Sign-In (optional)

Set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` in `.env`, with `http://127.0.0.1:8000/auth/google/callback` as the redirect URI.
