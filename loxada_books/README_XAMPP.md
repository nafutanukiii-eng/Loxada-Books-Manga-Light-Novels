# Loxada Books — XAMPP Edition

A local PHP + MySQL capstone prototype combining a manga storefront, creator publishing workflow, manga reader, merchandise operations, and a Merchandise BI/OLAP dashboard. No Supabase or hosted service is used.

## Requirements
- Windows + XAMPP (Apache and MySQL)
- PHP 8.1+ recommended; MySQL/MariaDB supplied by XAMPP
- Browser

## Install (automatic)
1. Extract the project folder into `C:\xampp\htdocs\loxada-books`.
2. Open XAMPP Control Panel and start **Apache** and **MySQL**.
3. Open `http://localhost/loxada-books/`. The app creates the `loxada_books` database and all tables by itself and applies the migrations - **no SQL import needed**.
4. Choose **Create account**. The first account automatically becomes the **admin**.
5. Reload the site. The two original sample titles and the five ready-made manga (Blade of the Last Dawn, Starlight Cafe Diaries, Neon Circuit Zero, Ghost Hunters Club, Pixel Kingdom Champions) install automatically. Each manga has a cover, 5 chapters of 10 pages (1-2 free, 3-5 paid), CBZ/PDF downloads, inventory and pricing.

If something cannot be set up, the admin sees a red message at the top of the page explaining why (for example, MySQL is not running or the database user in `config.php` is wrong). To reinstall the sample content, delete `uploads/.manga_library_installed` and reload. The SQL files in `sql/` can still be imported manually in phpMyAdmin if you prefer.

Optional: import `sql/demo_seed.sql` or `sql/bi_seed_3_years_simulated.sql` only if you want the separate demo catalog / BI training records. Review the seed SQL before importing both, since `demo_seed.sql` inserts additional sample products.

If your MySQL root account has a password, update `DB_PASS` in `config.php`.

## First account / administrator
- The first account registered through the website automatically becomes the administrator.
- Every later account starts as a reader/customer; nobody can select the author role during registration.
- Readers apply through **Become an author**. Only an administrator can accept the application and promote the account to author.
- Keep the first admin login credentials private.

## Interface
The UI keeps the original warm Loxada look (cream, terracotta, DM Sans + Playfair Display) with a MangaDex-inspired layout: left sidebar navigation (collapsible), top search bar, a featured banner, Latest Updates and Recently Added rows, cover-grid store, and MangaDex-style series pages with a chapter list. Styles live in `assets/site.css`; navigation behavior is in `assets/app-ui.js`.

## Included modules
### Storefront and customer
- Product catalog and product detail pages
- Physical and digital edition order placement with server-side price, quantity, stock and shipping validation
- Orders begin unpaid; demo GCash/bank-transfer selections do not fake a payment success. Admin confirmation is required before digital access is granted
- COD orders use an awaiting-COD state; physical stock is reserved atomically and restored when an eligible order is cancelled
- Admin order workflow: confirm payment, processing, packed, shipped, delivered, or cancel
- Customer registration/login, orders, digital library
- Published free manga/light novel chapters are public; paid chapters require an authenticated library entitlement or creator/admin access
- Manga page images and downloadable PDF/EPUB/CBZ files are stored in protected folders and served through authorization-checking PHP endpoints
- Admin maps published manga/light novel chapters to digital products; successful admin payment confirmation grants mapped chapter access and unlocks paid digital-file downloads

### Publishing Department / Creator Studio
- Reader accounts apply for author access with a pen name, biography, and optional portfolio/sample-work links. Admin acceptance is required before Creator Studio access is granted.
- Admin can accept or reject author applications with a review note; rejected applicants may reapply.
- Approved standalone authors can create Manga or Light Novel series and submit their own work; every series/chapter still requires admin content approval before public release.
- Submit manga series with cover, synopsis and genre
- Submit manga chapter metadata and multiple page images; submit light novel chapters as formatted text
- Submission states and admin approval/rejection/publishing with review notes; chapters cannot be published before the parent series is approved and page images exist
- Published series/chapter listing, vertical manga reader, and light novel text reader
- Creator ownership checks on submissions

### Merchandise Department
- Product/SKU setup with price, digital price, acquisition cost, opening stock, and optional PDF/EPUB/CBZ file upload
- Inventory adjustments with movement records, row locking, and negative-stock prevention
- Supplier and warehouse master data
- Purchase-order and receiving tables included in schema (workflow UI can be extended)
- Operating expense capture

### BI & Analytics / OLAP
- Descriptive measures: units, revenue, acquisition cost, operating expenses, refunds, estimated profit
- Diagnostic comparison dataset and category/supplier/warehouse dimensions
- Predictive monthly 2027 forecast table, separate from historical actuals
- Prescriptive restocking and purchase decision workflows are prepared for extension; do not interpret sample forecasts as commitments
- OLAP dimensions: Time (year/quarter/month/day), category, product, supplier, warehouse
- Slice/dice filters; drill-down and roll-up grouping; pivot can be done by exporting query output to a spreadsheet
- Draft sales target table; targets are deliberately not finalized
- 3 years of simulated historical data (2024–2026)

## Important academic / production notes
- Demo products, transactions, supplier identities and BI history are synthetic. Do not present them as actual company records.
- Payment options are simulations. No GCash, bank, card or courier integration is connected. Admin payment confirmation is a manual classroom/demo step, not proof of an external transfer.
- Local XAMPP is suitable for development and classroom demonstration, not public production hosting.
- Before public deployment add HTTPS, password reset and email verification, stronger role/permission management, rate limiting, secure payment gateway, order tax/shipping rules, privacy/retention controls, malware scanning for uploads, content moderation, backup/restore, audit review, and comprehensive automated tests.
- The BI historical dataset is simulated. Actual sales reports should be based on completed/paid transactions and a documented accounting policy for refunds, COD, taxes, shipping, and cost recognition.
- Forecast method is an illustrative moving-average scenario, not a validated demand model. Forecast accuracy should be measured against future actuals.

## Folder map
- `index.php` — application routes and server-side workflows
- `config.php` — database connection, session, CSRF and access helpers
- `sql/schema.sql` — normalized relational schema
- `sql/migrations/2026_12_system_logic.sql` — system logic upgrade for existing databases
- `sql/migrations/2026_12_author_publishing_digital.sql` — author applications, light novel chapters, and secure digital asset tables
- `sql/seed_original_titles.sql` — two original sample titles and their demo content/digital editions
- `AUTHOR_AND_DIGITAL_CONTENT.md` — author approval workflow, digital download setup, and test checklist
- `download.php` / `page.php` — entitlement-checked file/page delivery
- `SYSTEM_LOGIC_UPGRADE.md` — implemented rules, migration steps, test checklist and limitations
- `sql/demo_seed.sql` — fictional catalog and three-year BI sample data
- `setup.php` — one-time demo user creation
- `uploads/covers` — public cover art; `uploads/pages` — protected manga pages
- `private_downloads` — protected PDF/EPUB/CBZ editions; direct web access is denied

## Troubleshooting
- Apache/MySQL won't start: resolve XAMPP port conflicts (commonly 80/443 for Apache, 3306 for MySQL).
- Database connection error: verify `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` in `config.php`.
- Upload error: ensure `uploads/covers`, `uploads/pages`, and `private_downloads` are writable. For digital files, set `upload_max_filesize=50M` and `post_max_size=55M` in `php.ini`, then restart Apache.
- Blank page: check `C:\xampp\php\logs\php_error_log` or Apache logs. Enable PHP errors only in local development.


## Merchandise Department + BI & Analytics upgrade

After applying `sql/migrations/2026_12_system_logic.sql`, import `sql/migrations/2026_12_merchandise_bi_analytics.sql` in phpMyAdmin. This adds supplier-product links, warehouse balances, variant-aware BI sales facts and a paid-order trigger. Then visit **Merchandise** to manage suppliers, warehouses and purchase orders, and **BI & Analytics** to use date/product/supplier/warehouse filters, OLAP groupings, pivot reports, diagnostics, forecasts and restock recommendations.

Optional: import `sql/bi_seed_3_years_simulated.sql` only when you want 36 months of clearly labelled synthetic sample history per active product. Do not import it if you want the reports to begin with actual activity only. Sales targets are intentionally left unset/draft until finalized.

## Shopping flow (Shopee-style)

- **Product page**: price banner, edition pills (Physical / Digital), quantity stepper with stock count, **Add To Cart** and **Buy Now**.
- **Cart** (`?page=cart`): select items, change quantity, delete, live total, **Check Out**.
- **Checkout**: delivery address, products ordered, payment method, total. Cash on Delivery is blocked when the order has a digital item.
- **My Purchases** (`?page=orders`): tabs for To Pay · To Ship · To Receive · Completed · Cancelled, order detail with progress tracker, customer **Cancel Order** (before payment/shipping) and **Order Received**.
- Cash on Delivery orders become *paid* (and are counted in BI) when delivered / received.
- The cart uses a new table `cart_items`; it is created automatically (`sql/migrations/2026_12_shopping_cart.sql`).

## Genre filter

Genres written as "Action Fantasy" or "Science Fiction / Light Novel" are split into single tags, so clicking *Fantasy*, *Light Novel*, *Romance* … on the home page, a series page or the Titles page now returns every matching title.


## Phase 1 feature pack (December 2026)

On an existing installation, reload the site while MySQL is running. The installer automatically applies `sql/migrations/2026_12_feature_pack.sql`; no existing user, order, product, chapter, or inventory rows are deleted. Fresh installs also include the additive table definitions in `sql/schema.sql`. Back up `loxada_books` before upgrading.

The feature pack adds follow/bookmark, reading progress and Continue reading, free-chapter discovery in the Library, order event history and printable invoices, series reviews, administrator user management, password-reset token handling, notifications, chapter comments, daily series view counts, login attempt throttling, and a user reader-preference table. The existing long-scroll reader remains the default.

Password reset messages are written to `storage/mail.log` by default. Apache access to that folder is denied by `storage/.htaccess`. `APP_ENV` defaults to `local`; only local mode exposes the generated reset URL on the login screen. `MAIL_DRIVER` defaults to `log`. The SMTP adapter expects a deployment-provided `loxada_smtp_send()` function; no SMTP library is bundled.

Run `php tests/checkout_flow.php` from the project folder using the PHP CLI bundled with XAMPP. The script creates and drops a uniquely named throwaway database and tests real checkout functions. It requires the PDO MySQL extension and a MySQL account permitted to create/drop databases.

### Phase 2 reader and review features

- Product detail pages include verified-purchase reviews and an average rating.
- The manga reader includes Long scroll / Single page, LTR / RTL, page jump and previous/next page controls. Signed-in reader preferences can be saved.
- Author approval is refreshed from the database on the next request, so the approved creator can open Creator Studio without signing out.
- For local password-reset testing, open `storage/mail.log` after submitting Forgot password. Configure a real SMTP transport before production; the default local log driver is not email delivery.
- Refunds/returns are not yet implemented as an end-to-end accounting workflow. See `FEATURE_PACK.md` before using the existing legacy refunds table.
