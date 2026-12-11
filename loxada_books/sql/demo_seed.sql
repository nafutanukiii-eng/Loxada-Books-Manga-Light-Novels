USE loxada_books;
INSERT IGNORE INTO categories(name) VALUES ('Shonen'),('Seinen'),('Shojo'),('Josei'),('Isekai'),('Light Novel'),('Merchandise');
INSERT IGNORE INTO warehouses(name,location) VALUES ('Main Warehouse','Demo · Philippines'),('Digital Library','Local digital content repository');
INSERT IGNORE INTO suppliers(name,contact_name,email,phone,address,terms) VALUES ('Northstar Comics Distribution (DEMO)','Sales Desk','sales@example.test','+63 900 000 0001','Manila, Philippines','Net 30'),('Paper Lantern Books Trading (DEMO)','Purchasing Desk','orders@example.test','+63 900 000 0002','Quezon City, Philippines','Prepaid');
-- Admin and author demo users are created by setup.php with password_hash().
-- No sample manga or light novel products are inserted. Add your own catalog after deployment.
-- Three years of synthetic actuals. These are explicitly simulated training records, not real transactions.
INSERT INTO analytics_history(record_date,product_id,category_name,supplier_name,warehouse_name,units_sold,revenue,acquisition_cost,operating_expense,returns_amount,inventory_balance,data_type)
SELECT DATE(CONCAT(y,'-',LPAD(m,2,'0'),'-15')), p.id, p.genre, IF(p.id=1,'Northstar Comics Distribution (DEMO)','Paper Lantern Books Trading (DEMO)'), 'Main Warehouse',
  (8 + ((y*7+m*3+p.id*5) % 29)), (8 + ((y*7+m*3+p.id*5) % 29))*p.price,
  (8 + ((y*7+m*3+p.id*5) % 29))*p.acquisition_cost, 1200 + (m*95), ((m+p.id)%5)*p.price*.08,
  GREATEST(0,p.stock-((m*2+p.id*3)%18)), 'historical_actual'
FROM products p CROSS JOIN (SELECT 2024 y UNION ALL SELECT 2025 UNION ALL SELECT 2026) years CROSS JOIN (SELECT 1 m UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12) months;
-- Forecasts are separate records and never mixed with historical_actual.
INSERT INTO sales_forecasts(forecast_year,forecast_month,product_id,projected_units,projected_revenue,method)
SELECT 2027,m,p.id,ROUND(AVG(h.units_sold)*1.06,1),ROUND(AVG(h.revenue)*1.06,2),'3-year monthly average + 6% scenario (simulated)'
FROM products p CROSS JOIN (SELECT 1 m UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12) months
JOIN analytics_history h ON h.product_id=p.id AND MONTH(h.record_date)=m AND h.data_type='historical_actual' GROUP BY p.id,m;
