-- LOXADA BOOKS: RESET DEMO / ADMIN DASHBOARD DATA
-- This clears sample business data so the dashboard starts at PHP 0.00.
-- It PRESERVES user accounts (including the first admin account) and table structure.
-- Run this only when you intentionally want to erase existing catalog, orders,
-- publishing submissions, inventory, BI history, forecasts, expenses and targets.

USE loxada_books;
SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE refunds;
TRUNCATE TABLE user_library;
TRUNCATE TABLE order_items;
TRUNCATE TABLE orders;
TRUNCATE TABLE purchase_order_items;
TRUNCATE TABLE purchase_orders;
TRUNCATE TABLE inventory_movements;
TRUNCATE TABLE chapter_pages;
TRUNCATE TABLE chapters;
TRUNCATE TABLE manga_series;
TRUNCATE TABLE product_variants;
TRUNCATE TABLE products;
TRUNCATE TABLE analytics_history;
TRUNCATE TABLE sales_forecasts;
TRUNCATE TABLE sales_targets;
TRUNCATE TABLE operating_expenses;
TRUNCATE TABLE suppliers;
TRUNCATE TABLE warehouses;
TRUNCATE TABLE categories;
TRUNCATE TABLE audit_logs;

SET FOREIGN_KEY_CHECKS = 1;

-- User accounts intentionally remain untouched.
-- New admin dashboard totals should show PHP 0.00 until real records are entered.
