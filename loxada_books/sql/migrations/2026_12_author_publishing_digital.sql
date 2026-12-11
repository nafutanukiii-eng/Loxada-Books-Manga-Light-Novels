USE loxada_books;
CREATE TABLE IF NOT EXISTS author_applications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 pen_name VARCHAR(160) NOT NULL,
 bio TEXT NOT NULL,
 portfolio_url VARCHAR(500) NULL,
 sample_work_url VARCHAR(500) NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 admin_note TEXT NULL,
 reviewed_by BIGINT UNSIGNED NULL,
 reviewed_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_author_application_user (user_id),
 CONSTRAINT fk_author_app_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_author_app_reviewer FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='digital_format')=0,'ALTER TABLE products ADD COLUMN digital_format ENUM(\'PDF\',\'EPUB\',\'CBZ\') NULL','SELECT 1'); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='digital_file_path')=0,'ALTER TABLE products ADD COLUMN digital_file_path VARCHAR(500) NULL','SELECT 1'); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='creator_user_id')=0,'ALTER TABLE products ADD COLUMN creator_user_id BIGINT UNSIGNED NULL','SELECT 1'); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='manga_series' AND COLUMN_NAME='story_type')=0,'ALTER TABLE manga_series ADD COLUMN story_type ENUM(\'Manga\',\'Light Novel\') NOT NULL DEFAULT \'Manga\'','SELECT 1'); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='product_review_status')=0,'ALTER TABLE products ADD COLUMN product_review_status ENUM(\'pending\',\'approved\',\'rejected\') NULL','SELECT 1'); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='product_review_note')=0,'ALTER TABLE products ADD COLUMN product_review_note TEXT NULL','SELECT 1'); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='source_series_id')=0,'ALTER TABLE products ADD COLUMN source_series_id BIGINT UNSIGNED NULL','SELECT 1'); PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
-- Legacy self-selected author accounts lose publishing access until an application is approved.
UPDATE users SET role='customer' WHERE role='author' AND id NOT IN (SELECT user_id FROM author_applications WHERE status='approved');
CREATE TABLE IF NOT EXISTS novel_chapters (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 series_id BIGINT UNSIGNED NOT NULL,
 chapter_number DECIMAL(8,2) NOT NULL,
 title VARCHAR(200) NOT NULL,
 body LONGTEXT NOT NULL,
 access_type ENUM('free','paid') NOT NULL DEFAULT 'free',
 price DECIMAL(10,2) NOT NULL DEFAULT 0,
 status ENUM('pending','approved','published','rejected') NOT NULL DEFAULT 'pending',
 review_note TEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_novel_chapter (series_id,chapter_number),
 CONSTRAINT fk_novel_series FOREIGN KEY(series_id) REFERENCES manga_series(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS novel_library (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 novel_chapter_id BIGINT UNSIGNED NOT NULL,
 granted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_novel_access (user_id,novel_chapter_id),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(novel_chapter_id) REFERENCES novel_chapters(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS product_digital_assets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 product_id BIGINT UNSIGNED NOT NULL,
 format ENUM('PDF','EPUB','CBZ') NOT NULL,
 file_path VARCHAR(500) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_product_format (product_id,format),
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS product_novel_chapters (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 product_id BIGINT UNSIGNED NOT NULL,
 novel_chapter_id BIGINT UNSIGNED NOT NULL,
 UNIQUE KEY uq_product_novel_chapter (product_id,novel_chapter_id),
 FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE,
 FOREIGN KEY(novel_chapter_id) REFERENCES novel_chapters(id) ON DELETE CASCADE
) ENGINE=InnoDB;
