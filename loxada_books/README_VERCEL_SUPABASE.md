# Loxada Books — Next.js + Supabase
Production app: `loxada_books/`, branch: `vercel-supabase-migration`.

## Current delivery
- Supabase Auth signup, login, signout, and password recovery routes.
- Public manga and light-novel catalog shelves with title search.
- Public series detail pages and published chapter listings.
- Creator application and draft-series creation.
- Original PHP implementation retained as a migration reference.

## Database migration
Run `supabase/migrations/20261213_catalog_series_type.sql` in the Supabase SQL Editor before deploying this catalog update. It adds `series_type` and tightens published chapter visibility policies.

## Remaining stages
1. Reader access, progress, follows, and personal library.
2. Product detail, cart, checkout, order history, and payment integration.
3. Creator uploads and moderation.
4. Admin operations and BI dashboards.
5. End-to-end security, accessibility, and production-flow testing.

Do not accept payments until a payment provider, verified webhooks, stock/entitlement transactions, and end-to-end tests are implemented.
