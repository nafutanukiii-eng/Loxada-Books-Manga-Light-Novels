# Loxada Books — System Logic Upgrade

This update strengthens the existing PHP/MySQL XAMPP application without rebuilding its UI or adding the cancelled Bulk Manga Importer.

## Implemented rules

### Accounts and sessions
- Registration validates name/email and requires an 8-character minimum password.
- The first registered account remains the only automatic administrator; later users can only choose customer or author.
- Session IDs are regenerated after registration/login; session cookies use HttpOnly and SameSite=Lax.
- Existing CSRF protection remains required for POST actions.

### Creator publishing
- Series and chapter submissions are validated and remain pending.
- Uploaded cover/page files must be real JPG, PNG, or WEBP images and are size-limited.
- A chapter must contain at least one uploaded page.
- Admins approve/reject submissions and publish approved series/chapters.
- A chapter cannot be published unless its parent series is approved/published and it has at least one page.

### Digital access
- Public reading is limited to published free chapters.
- Paid chapters require a user-library entitlement, or creator/admin access.
- Admins can map published chapters to a digital product in Merchandise → Digital chapter access.
- A digital order is not marked paid automatically. Once the administrator manually confirms payment, mapped chapters are granted to that buyer.

### Orders and inventory
- Server-side checks validate edition, price, quantity, payment choice, and required shipping fields.
- Digital orders cannot use COD and do not request shipping details.
- Digital and non-COD physical orders remain pending until manually confirmed; COD orders use awaiting_cod.
- Physical stock is reserved atomically only if enough stock exists; negative inventory is blocked.
- Cancelling an eligible unpaid/unshipped order restores physical stock and writes an inventory movement.
- Paid orders cannot be cancelled through the simple cancellation action; a documented refund workflow is required instead.
- Admin order management supports payment confirmation and processing/packed/shipped/delivered/cancelled statuses.

### Analytics and audit
- When an order is marked paid, its units, sales and acquisition costs are written to the historical-actual analytics table.
- Important account, publishing, stock, and order actions are written to the audit log.

## Database update

For a new database, import the updated `sql/schema.sql`.

For an existing database, select `loxada_books` in phpMyAdmin and import `sql/migrations/2026_12_system_logic.sql`.

This creates the `product_chapters` mapping table required to grant digital chapter access after manual payment confirmation.

## Local test checklist

1. Register the first account and verify it becomes admin.
2. Register a second account as author and submit a series.
3. As admin, approve then publish the series.
4. As the author, submit a chapter with page images; approve then publish it.
5. Verify a free published chapter opens without purchase.
6. Verify a paid published chapter is blocked for a customer without a library entitlement.
7. Add a digital product, map its published chapters, and place a digital order.
8. Verify the digital order remains pending and the reader still cannot open the paid chapter.
9. As admin, confirm payment; verify the mapped chapter appears in the buyer's library.
10. Place a physical order and verify stock decreases; cancel an eligible unpaid order and verify stock is restored.
11. Confirm payment on a test order and verify sales analytics increases once.

## Important limitations

- GCash and bank transfer are demo payment methods. Manual admin confirmation is not a payment gateway integration or independent proof of payment.
- This is still a local academic prototype. It does not include live PayMongo/GCash, courier integrations, email notifications, a multi-item cart, automatic refunds, tax calculation, or a full purchase-order receiving interface.
- Sales history seeded by `demo_seed.sql` is simulated. New order actuals are recorded only when the order is manually marked paid.
- Run this on local XAMPP and back up your database/files before applying changes. A live MySQL/MariaDB runtime test was not possible in this environment.


## Merchandise Department + BI & Analytics extension

Run `sql/migrations/2026_12_merchandise_bi_analytics.sql` after the system-logic migration. It adds supplier-to-product sourcing, warehouse inventory balances, and a BI fact table with separate `actual`, `simulated`, and `projected` classifications. A database trigger captures paid order items once as actual BI facts. Existing legacy analytics are backfilled as simulated because their transaction-level provenance is not available.

### Merchandise Department
- Create suppliers and warehouses.
- Create purchase orders for a supplier and product, including order and expected dates, quantity and unit acquisition cost.
- Receive full or partial PO quantities. Receiving updates product stock, records an inventory movement and, when selected, updates the warehouse balance.
- Supplier/product associations retain the latest unit cost.

### BI & Analytics
- Descriptive: revenue, units, acquisition costs, expenses, returns and estimated contribution profit.
- Diagnostic: 90-day sales and stock signals for shortage risk and possible excess inventory.
- Predictive: a transparent three-month moving-average baseline for next-month demand and sales value.
- Prescriptive: suggested replenishment quantity using supplier lead time plus a 14-day safety buffer.
- OLAP: group by day, month, quarter, year, category, product, supplier or warehouse; apply date, product, supplier and warehouse filters; pivot category against month.
- Targets are not prefilled or assumed. Existing target rows retain draft/approved status. Forecasts are not mixed into actual revenue.

### Optional 3-year sample history
Import `sql/bi_seed_3_years_simulated.sql` only if you want synthetic classroom data. It creates 36 monthly simulated records per active product. It is explicitly labelled simulated and is not real sales history. Do not run it if you want a clean dashboard.

### Notes and limitations
- The forecast is a simple baseline, not a validated statistical forecast. Restock recommendations are decision support and should be reviewed against open POs, supplier minimum order quantities and actual lead times.
- PO creation/receiving currently supports one product per PO in the UI. Warehouse inventory is tracked at product level; variant is retained as an optional dimension for future detailed allocations.
- Sales targets are intentionally left unfinalized. Configure them only after business owners provide approved values.
- Backfilled rows from legacy `analytics_history` are marked simulated/unverified. New paid order-item facts are marked actual by a trigger.
