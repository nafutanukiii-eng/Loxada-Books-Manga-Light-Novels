-- Loxada Books Merchandise Department + BI/Analytics extension
-- Run after 2026_12_system_logic.sql. Does not overwrite existing sales or targets.
USE loxada_books;

CREATE TABLE IF NOT EXISTS supplier_products (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 supplier_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,
 supplier_sku VARCHAR(80) NULL,
 lead_time_days SMALLINT UNSIGNED NOT NULL DEFAULT 14,
 last_unit_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
 is_preferred TINYINT(1) NOT NULL DEFAULT 0,
 UNIQUE KEY uq_supplier_product(supplier_id,product_id),
 CONSTRAINT fk_sp_supplier FOREIGN KEY(supplier_id) REFERENCES suppliers(id) ON DELETE CASCADE,
 CONSTRAINT fk_sp_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS warehouse_inventory (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 warehouse_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,
 variant_id BIGINT UNSIGNED NULL,
 quantity_on_hand INT NOT NULL DEFAULT 0,
 reorder_point INT NOT NULL DEFAULT 5,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_wh_product(warehouse_id,product_id),
 CONSTRAINT fk_wi_warehouse FOREIGN KEY(warehouse_id) REFERENCES warehouses(id) ON DELETE CASCADE,
 CONSTRAINT fk_wi_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE,
 CONSTRAINT fk_wi_variant FOREIGN KEY(variant_id) REFERENCES product_variants(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bi_sales_facts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 fact_date DATE NOT NULL,
 product_id BIGINT UNSIGNED NULL,
 variant_id BIGINT UNSIGNED NULL,
 category_name VARCHAR(100) NOT NULL DEFAULT 'Uncategorized',
 supplier_id BIGINT UNSIGNED NULL,
 warehouse_id BIGINT UNSIGNED NULL,
 units_sold INT NOT NULL DEFAULT 0,
 revenue DECIMAL(14,2) NOT NULL DEFAULT 0,
 acquisition_cost DECIMAL(14,2) NOT NULL DEFAULT 0,
 operating_expense DECIMAL(14,2) NOT NULL DEFAULT 0,
 returns_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
 data_class ENUM('actual','simulated','projected') NOT NULL DEFAULT 'actual',
 source_order_item_id BIGINT UNSIGNED NULL,
 source_note VARCHAR(190) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_bi_order_item(source_order_item_id),
 KEY idx_bi_date_class(fact_date,data_class),
 KEY idx_bi_product_date(product_id,fact_date),
 CONSTRAINT fk_bi_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE SET NULL,
 CONSTRAINT fk_bi_variant FOREIGN KEY(variant_id) REFERENCES product_variants(id) ON DELETE SET NULL,
 CONSTRAINT fk_bi_supplier FOREIGN KEY(supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
 CONSTRAINT fk_bi_warehouse FOREIGN KEY(warehouse_id) REFERENCES warehouses(id) ON DELETE SET NULL,
 CONSTRAINT fk_bi_order_item FOREIGN KEY(source_order_item_id) REFERENCES order_items(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Add the optional product-variant key to order lines for variant-level BI.
ALTER TABLE order_items ADD COLUMN variant_id BIGINT UNSIGNED NULL AFTER product_id;
ALTER TABLE order_items ADD CONSTRAINT fk_order_item_variant FOREIGN KEY(variant_id) REFERENCES product_variants(id) ON DELETE SET NULL;

-- Backfill pre-existing analytics history as simulated unless it is tied to an order.
INSERT INTO bi_sales_facts(fact_date,product_id,category_name,units_sold,revenue,acquisition_cost,operating_expense,returns_amount,data_class,source_note)
SELECT h.record_date,h.product_id,COALESCE(NULLIF(h.category_name,''),'Uncategorized'),h.units_sold,h.revenue,h.acquisition_cost,h.operating_expense,h.returns_amount,
       CASE WHEN h.data_type='projected' THEN 'projected' ELSE 'simulated' END,
       'Backfilled from legacy analytics_history; provenance not order-linked'
FROM analytics_history h
WHERE NOT EXISTS (SELECT 1 FROM bi_sales_facts b WHERE b.fact_date=h.record_date AND b.product_id <=> h.product_id AND b.revenue=h.revenue AND b.units_sold=h.units_sold AND b.source_note='Backfilled from legacy analytics_history; provenance not order-linked');

-- When an administrator confirms payment, capture each order item once as an actual fact.
DROP TRIGGER IF EXISTS trg_bi_paid_order_facts;
DELIMITER $$
CREATE TRIGGER trg_bi_paid_order_facts AFTER UPDATE ON orders FOR EACH ROW
BEGIN
 IF NEW.payment_status='paid' AND OLD.payment_status<>'paid' THEN
  INSERT IGNORE INTO bi_sales_facts(fact_date,product_id,variant_id,category_name,supplier_id,warehouse_id,units_sold,revenue,acquisition_cost,data_class,source_order_item_id,source_note)
  SELECT DATE(NEW.created_at),oi.product_id,oi.variant_id,COALESCE(NULLIF(p.genre,''),'Uncategorized'),
         (SELECT sp.supplier_id FROM supplier_products sp WHERE sp.product_id=oi.product_id ORDER BY sp.is_preferred DESC,sp.id LIMIT 1),
         (SELECT wi.warehouse_id FROM warehouse_inventory wi WHERE wi.product_id=oi.product_id AND wi.quantity_on_hand>0 ORDER BY wi.quantity_on_hand DESC,wi.id LIMIT 1),
         oi.quantity,oi.quantity*oi.unit_price,oi.quantity*oi.unit_cost,'actual',oi.id,CONCAT('Paid order ',NEW.order_number)
  FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=NEW.id;
 END IF;
END$$
DELIMITER ;

-- Historical simulation is intentionally separate from actual transactions.
-- Execute this optional seed only on an empty BI fact table, after products exist.
