-- Loxada Books system logic migration
-- Run once on an existing loxada_books database. Safe to skip if product_chapters already exists.
CREATE TABLE IF NOT EXISTS product_chapters (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  chapter_id BIGINT UNSIGNED NOT NULL,
  UNIQUE KEY uq_product_chapter (product_id, chapter_id),
  CONSTRAINT fk_product_chapters_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_product_chapters_chapter FOREIGN KEY (chapter_id) REFERENCES chapters(id) ON DELETE CASCADE
) ENGINE=InnoDB;
