-- OPTIONAL academic demo data: creates 36 monthly simulated records per active product.
-- This is NOT real company history and remains labelled data_class='simulated'.
USE loxada_books;
INSERT INTO bi_sales_facts(fact_date,product_id,category_name,units_sold,revenue,acquisition_cost,data_class,source_note)
SELECT DATE_SUB(DATE_FORMAT(CURDATE(),'%Y-%m-01'), INTERVAL seq.n MONTH), p.id,
       COALESCE(NULLIF(p.genre,''),'Uncategorized'),
       4 + MOD(CRC32(CONCAT(p.id,'-',seq.n)),24),
       (4 + MOD(CRC32(CONCAT(p.id,'-',seq.n)),24)) * p.price,
       (4 + MOD(CRC32(CONCAT(p.id,'-',seq.n)),24)) * p.acquisition_cost,
       'simulated', 'Three-year synthetic classroom dataset; not actual sales'
FROM products p
CROSS JOIN (
 SELECT a.n + b.n*10 AS n FROM
 (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) a
 CROSS JOIN
 (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3) b
) seq
WHERE seq.n < 36 AND p.status='active'
AND NOT EXISTS (SELECT 1 FROM bi_sales_facts WHERE data_class='simulated' AND source_note='Three-year synthetic classroom dataset; not actual sales');
