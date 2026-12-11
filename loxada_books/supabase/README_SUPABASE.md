# Loxada Books — Supabase migration package

This folder adds a Supabase integration layer to the supplied PHP/XAMPP project.

## Connected project

- Project URL: `https://khkckboclmjchsaoldev.supabase.co`
- Public key: publishable key (safe for browser use; permissions are controlled by RLS)
- Existing database: 34 public tables were detected, including profiles, products, manga_series, chapters, chapter_pages, orders, cart_items, inventory, and BI tables.

## Included

- `config.example.php`: PHP configuration template.
- `php/SupabaseRest.php`: PHP cURL helper for Supabase Auth, PostgREST, and Storage.
- `js/client-config.js`: browser client bootstrap for supabase-js v2.
- `migrations/20261211_storage_buckets.sql`: optional artwork and private digital-file buckets.
- `.env.example`: environment variable template.

## Important conversion status

The supplied application is a server-rendered PHP application with extensive MySQL-specific SQL, integer user IDs, MySQL functions (`GET_LOCK`, `INSERT IGNORE`, `DATE_ADD`, `DATE_SUB`, `LAST_INSERT_ID`, etc.), and a local `users`/password system. The existing Supabase project instead uses PostgreSQL, UUID identities, Supabase Auth (`auth.users` + `profiles`), and Row Level Security.

Therefore, simply changing the database hostname or adding this client does **not** convert the entire application. The original `index.php`, `shop_lib.php`, `features_lib.php`, and dashboard files still use the MySQL schema and must be ported action-by-action to the existing PostgreSQL schema before this app can run entirely on Supabase. This archive intentionally preserves the original app and does not silently replace its working XAMPP configuration.

## PHP helper quick start

```php
$config = require __DIR__ . '/supabase/config.php';
require_once __DIR__ . '/supabase/php/SupabaseRest.php';
$sb = new SupabaseRest($config, $_SESSION['supabase_access_token'] ?? null);
$products = $sb->select('products', ['status' => 'eq.active', 'order' => 'created_at.desc']);
```

For user-scoped requests, pass the access token returned by `signIn()` to the constructor or `setAccessToken()`. The user's JWT is required for RLS to evaluate that user's permissions. Do not use a service-role key for ordinary customer requests.

## Browser setup

Load Supabase JS v2 before `supabase/js/client-config.js`:

```html
<script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>
<script src="supabase/js/client-config.js"></script>
```

## Storage

Review and run `migrations/20261211_storage_buckets.sql` in Supabase SQL Editor if the buckets are not already present. Covers and chapter pages are public-read; digital downloads are private and should be delivered with short-lived signed URLs after verifying ownership.

## Deployment checklist

1. Back up the current Supabase project before applying schema or policy changes.
2. Keep the publishable key public, but store any service-role key only in server environment variables.
3. Port login/register/reset to Supabase Auth; map `auth.users.id` to `profiles.id` (UUID), and never write passwords into `profiles`.
4. Convert every MySQL query to PostgreSQL/PostgREST or secured SQL RPC; replace MySQL-only locking, date, insert-ignore, and last-insert-ID behavior.
5. Replace local uploads/private_downloads with Supabase Storage; use signed URLs for purchased digital assets.
6. Test every role (guest/customer/author/admin), checkout, inventory transaction, download authorization, and BI report under RLS.
7. Only then switch the production entry point away from MySQL.

The existing project schema and sample records are retained as-is; this package does not modify your live database.
