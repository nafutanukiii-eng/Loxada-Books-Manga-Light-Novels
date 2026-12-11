# Loxada Books — Vercel + Supabase conversion

This branch adds the Next.js App Router foundation while preserving the existing `assets/site.css` visual system and legacy PHP files for reference. Vercel project root must be `loxada_books`.

## Stack
- Next.js App Router on Vercel
- Supabase PostgreSQL, Auth, and Storage
- `@supabase/ssr` cookie-based browser/server clients
- Existing cream/terracotta Loxada CSS

## Setup
1. Copy `.env.example` to `.env.local`.
2. Set `NEXT_PUBLIC_SUPABASE_URL` and `NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY` from the Supabase project.
3. Apply `supabase/migrations/20261212_vercel_postgres_foundation.sql` in the Supabase SQL Editor after reviewing it.
4. Configure Supabase Auth email redirect URLs for localhost and the deployed Vercel domain.
5. Install dependencies with `npm install`, then run `npm run dev` or `npm run build`.
6. In Vercel, import this GitHub repository and set Root Directory to `loxada_books`; add the same public Supabase environment variables.

## Storage
Buckets: `loxada-covers` (public), `loxada-pages` (should be private if any paid chapter images are stored there), and `loxada-digital` (private). Private files must be served only after server-side entitlement checks using short-lived signed URLs. Do not expose Supabase secret/service-role keys to the browser.

## Conversion status
This is a staged conversion foundation, not yet a complete feature-for-feature replacement of the PHP application. Authentication, catalog reads, route shell, and initial Creator Studio view are scaffolded. Checkout/payment, full manga/novel readers, author moderation, admin dashboards, inventory, and BI still require dedicated Next.js server actions/routes and end-to-end testing before production use. The schema migration creates no manga/light-novel seed records; the catalog starts empty.
