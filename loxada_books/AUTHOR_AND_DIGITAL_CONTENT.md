# Loxada Books — Author Applications & Original Digital Titles

## Included original sample works

- **The Clockwork Tide** — original fantasy-adventure manga demo. Includes a cover, one sample chapter with three illustrated page images, a CBZ edition, and a PDF edition.
- **Letters from the Last Star** — original science-fiction light novel demo. Includes a cover, two text chapters (one free and one paid), an EPUB edition, and a PDF edition.

These are short demonstration samples, not complete commercial-length volumes. The characters, plots, and sample art were created for this Loxada Books demonstration. The store records and prices are demo data.

## Database setup

For an existing Loxada Books database, apply migrations in this order if they have not already been applied:

1. `sql/migrations/2026_12_system_logic.sql`
2. `sql/migrations/2026_12_merchandise_bi_analytics.sql`
3. `sql/migrations/2026_12_author_publishing_digital.sql`

Then create the first administrator account if the installation has no users. Import `sql/seed_original_titles.sql` after an administrator account exists. The product rows and digital assets are seeded idempotently; series rows require the administrator account as creator. If you imported the seed before creating an administrator, run it again afterwards.

## Author approval workflow

1. Every new account after the first administrator is a **Reader / Customer**. Registration does not allow self-selection of the author role.
2. A reader signs in and opens **Become an author**.
3. They submit a pen name, biography, and optional portfolio/sample-work links.
4. The application is stored as `pending`; the account remains a customer and cannot access Creator Studio.
5. The administrator opens **Author applications**, checks the submission, and chooses **Accept** or **Reject** with an optional note.
6. Accepting changes the account role to `author`. The account role is refreshed from the database on the next request, so the approved author can open Creator Studio without signing out.
7. Approved authors can create Manga or Light Novel series, submit manga page images or text chapters, and manage only their own series. Each work still goes through admin content review before it becomes public. After a series is published, the author can submit a digital store edition (PDF, EPUB, or CBZ) linked to that series; the product stays hidden until an administrator approves its listing.

Rejected applicants can revise and resubmit. Pending applications cannot be submitted repeatedly. When this migration is applied, legacy accounts that previously selected the author role without an approved application are changed back to reader/customer and must apply through the new workflow.

## Digital edition workflow

- Authors with approved accounts can submit a digital product for one of their published series from Creator Studio. The listing starts as a draft/pending review and is not visible in the public store until an administrator approves it in Merchandise. On approval, published chapters from that selected series are linked to the product for library entitlement grants.


- Administrators add a product in Merchandise and can attach one PDF, EPUB, or CBZ file (up to 50 MB) in the Digital file field.
- Additional formats for a product can be added as rows in `product_digital_assets` (or seeded using the included SQL).
- Digital files are stored in `private_downloads`, not as public product URLs. `.htaccess` blocks direct HTTP access.
- The `download.php` endpoint checks that the signed-in user has a matching digital order with `payment_status='paid'` before streaming a file. A creator can submit a digital product only for one of their own published series; it remains a draft until the administrator approves the listing in Merchandise.
- For demo payment methods, the administrator manually confirms payment from Orders. This is a local academic simulation, not a live payment gateway.
- For text light novel chapters, admins map published chapters to the appropriate digital product in Merchandise. Payment confirmation adds those chapters to `novel_library`.

## Manga page protection

Chapter page images are stored under `uploads/pages`, where `.htaccess` denies direct web requests. The reader loads pages through `page.php`, which verifies that the chapter and parent series are published and that the visitor is entitled to read the chapter. Do not remove the folder's `.htaccess` file.

## Local PHP settings

For digital uploads up to 50 MB, set in XAMPP `php.ini`:

```ini
upload_max_filesize=50M
post_max_size=55M
```

Restart Apache after changing `php.ini`. Apache must allow `.htaccess` overrides for the private folders. Ensure `private_downloads`, `uploads/covers`, and `uploads/pages` are writable by the local Apache/PHP process.

## Acceptance test checklist

- Register a reader account; confirm no author role selector exists.
- Apply to become an author; confirm Creator Studio is not available while pending.
- As admin, accept the application; reload the applicant session and confirm Creator Studio appears without signing out.
- Submit a Manga series and a Light Novel series; confirm both are pending until admin review.
- Submit manga page images and a text novel chapter; confirm both appear in the admin review queue.
- Confirm unpublished works do not appear in the public store/series listings.
- Confirm direct requests to `/private_downloads/` and `/uploads/pages/` are denied.
- Place a digital order with a demo payment method; confirm download is denied while pending.
- Mark the order paid as admin; confirm the purchased digital asset can now be downloaded by that buyer only.
- Confirm a paid light novel chapter is added to the buyer's library after the order is marked paid.

This is a local capstone prototype. Before public deployment, add malware scanning, upload quotas, more extensive file-signature validation, legal rights checks, payment gateway/webhook verification, privacy controls, rate limiting, and security testing.
