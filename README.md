# Mrida Arts

Online shop and admin for [mridaarts.in](https://mridaarts.in). Plain PHP 8.3 and MySQL, with no build step.

## How orders work

1. The customer places an order. It is saved as **Payment pending**.
2. Their order page opens WhatsApp to the shop number with the order typed in.
3. The shop replies with a payment QR, then marks the order **Paid** in `/admin`.
4. The customer follows it on their order page or at `/track`.

## Files

| Where | What |
| --- | --- |
| `index.php` | Every request starts here |
| `app/store.php`, `app/admin.php` | Shop and admin pages |
| `app/lib.php` | Database, sessions, photos and shared helpers |
| `app/schema.sql`, `app/seed.php` | Tables and starting catalogue, loaded on first run |
| `views/`, `assets/` | Page templates, styles, scripts and starting photos |

## Server setup

Settings live **outside** the website folder, in `../mrida-data/config.php`, and are never committed:

```php
<?php return [
  'db' => ['dsn' => 'mysql:host=127.0.0.1;dbname=NAME;charset=utf8mb4', 'user' => 'USER', 'pass' => 'PASSWORD'],
  'data_dir' => __DIR__,              // uploaded photos and sessions
  'base_url' => 'https://mridaarts.in',
  'setup_key' => 'a long random key',
];
```

The first visit creates the tables and loads the catalogue. Then open `/admin/setup?key=SETUP_KEY` once to choose the admin login.

**Forgotten password:** delete the row in the `admins` table (hPanel → phpMyAdmin) and open the setup link again.

**Backups:** the database and `mrida-data/uploads` hold everything that is not in Git.

## Run it locally

```sh
MRIDA_CONFIG=/path/to/config.php php -S 127.0.0.1:8437 tools/dev-router.php
node tools/test.mjs http://127.0.0.1:8437 SETUP_KEY assets/products/royal-parandi-1-1200.webp
```

The test creates and deletes data, so point it at an empty local database.
