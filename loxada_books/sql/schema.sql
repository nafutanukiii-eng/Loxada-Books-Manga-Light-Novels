CREATE DATABASE IF NOT EXISTS loxada_books CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE loxada_books;
CREATE TABLE users(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(120) NOT NULL,email VARCHAR(190) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,role ENUM('customer','author','admin') NOT NULL DEFAULT 'customer',status ENUM('active','suspended') NOT NULL DEFAULT 'active',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE categories(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(80) UNIQUE NOT NULL);
CREATE TABLE suppliers(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(160) NOT NULL,contact_name VARCHAR(120),email VARCHAR(190),phone VARCHAR(40),address TEXT,terms VARCHAR(120),status ENUM('active','inactive') DEFAULT 'active',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE warehouses(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,name VARCHAR(120) NOT NULL,location VARCHAR(255));
CREATE TABLE products(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,sku VARCHAR(50) UNIQUE,title VARCHAR(200) NOT NULL,slug VARCHAR(220) UNIQUE,author VARCHAR(160),publisher VARCHAR(160),category_id INT NULL,genre VARCHAR(80),format ENUM('Manga','Light Novel','Merchandise') DEFAULT 'Manga',synopsis TEXT,cover_path VARCHAR(255),price DECIMAL(12,2) DEFAULT 0,digital_price DECIMAL(12,2) DEFAULT 0,acquisition_cost DECIMAL(12,2) DEFAULT 0,stock INT DEFAULT 0,status ENUM('draft','active','archived') DEFAULT 'active',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE SET NULL) ENGINE=InnoDB;
CREATE TABLE product_variants(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,product_id BIGINT UNSIGNED NOT NULL,variant_name VARCHAR(120) NOT NULL,sku VARCHAR(60) UNIQUE,price DECIMAL(12,2) NOT NULL,stock INT DEFAULT 0,FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE);
CREATE TABLE manga_series(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,creator_id BIGINT UNSIGNED NOT NULL,title VARCHAR(200) NOT NULL,slug VARCHAR(220) UNIQUE, synopsis TEXT,genre VARCHAR(100),cover_path VARCHAR(255),publication_status ENUM('draft','pending','approved','published','rejected','unpublished') DEFAULT 'draft',review_note TEXT,approved_by BIGINT UNSIGNED NULL,approved_at DATETIME NULL,release_schedule VARCHAR(120),created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,FOREIGN KEY(creator_id) REFERENCES users(id),FOREIGN KEY(approved_by) REFERENCES users(id));
CREATE TABLE chapters(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,series_id BIGINT UNSIGNED NOT NULL,chapter_number DECIMAL(8,2) NOT NULL,title VARCHAR(200), synopsis TEXT,access_type ENUM('free','paid') DEFAULT 'free',price DECIMAL(10,2) DEFAULT 0,status ENUM('draft','pending','approved','published','rejected') DEFAULT 'draft',release_at DATETIME NULL,review_note TEXT,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(series_id) REFERENCES manga_series(id) ON DELETE CASCADE,UNIQUE(series_id,chapter_number));
CREATE TABLE chapter_pages(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,chapter_id BIGINT UNSIGNED NOT NULL,page_number INT NOT NULL,image_path VARCHAR(255) NOT NULL,FOREIGN KEY(chapter_id) REFERENCES chapters(id) ON DELETE CASCADE,UNIQUE(chapter_id,page_number));
CREATE TABLE inventory_movements(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,product_id BIGINT UNSIGNED NOT NULL,warehouse_id BIGINT UNSIGNED NULL,movement_type ENUM('opening','purchase','sale','return','adjustment','transfer_in','transfer_out') NOT NULL,quantity_change INT NOT NULL,unit_cost DECIMAL(12,2) DEFAULT 0,reference VARCHAR(100),note TEXT,created_by BIGINT UNSIGNED NULL,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(product_id) REFERENCES products(id),FOREIGN KEY(warehouse_id) REFERENCES warehouses(id),FOREIGN KEY(created_by) REFERENCES users(id));
CREATE TABLE purchase_orders(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,po_number VARCHAR(40) UNIQUE NOT NULL,supplier_id BIGINT UNSIGNED NOT NULL,status ENUM('draft','ordered','partially_received','received','cancelled') DEFAULT 'draft',order_date DATE NOT NULL,expected_date DATE NULL,notes TEXT,created_by BIGINT UNSIGNED,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(supplier_id) REFERENCES suppliers(id),FOREIGN KEY(created_by) REFERENCES users(id));
CREATE TABLE purchase_order_items(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,purchase_order_id BIGINT UNSIGNED NOT NULL,product_id BIGINT UNSIGNED NOT NULL,quantity INT NOT NULL,received_quantity INT DEFAULT 0,unit_cost DECIMAL(12,2) NOT NULL,FOREIGN KEY(purchase_order_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,FOREIGN KEY(product_id) REFERENCES products(id));
CREATE TABLE orders(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,order_number VARCHAR(40) UNIQUE NOT NULL,user_id BIGINT UNSIGNED NOT NULL,subtotal DECIMAL(12,2) NOT NULL,shipping_fee DECIMAL(12,2) DEFAULT 0,total DECIMAL(12,2) NOT NULL,payment_method VARCHAR(50),payment_status ENUM('pending','paid','failed','refunded','awaiting_cod') DEFAULT 'pending',order_status ENUM('placed','processing','packed','shipped','delivered','cancelled') DEFAULT 'placed',recipient VARCHAR(160),phone VARCHAR(40),shipping_address TEXT,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id));
CREATE TABLE order_items(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,order_id BIGINT UNSIGNED NOT NULL,product_id BIGINT UNSIGNED NOT NULL,title_snapshot VARCHAR(200),quantity INT NOT NULL,unit_price DECIMAL(12,2) NOT NULL,unit_cost DECIMAL(12,2) NOT NULL,edition ENUM('physical','digital') DEFAULT 'physical',FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,FOREIGN KEY(product_id) REFERENCES products(id));
CREATE TABLE operating_expenses(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,category VARCHAR(100),amount DECIMAL(12,2) NOT NULL,expense_date DATE NOT NULL,reference VARCHAR(160),created_by BIGINT UNSIGNED,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(created_by) REFERENCES users(id));
CREATE TABLE sales_targets(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,target_year SMALLINT NOT NULL,target_month TINYINT NULL,target_revenue DECIMAL(14,2) NOT NULL DEFAULT 0,target_units INT NOT NULL DEFAULT 0,status ENUM('draft','approved') DEFAULT 'draft',notes TEXT,UNIQUE(target_year,target_month));
CREATE TABLE sales_forecasts(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,forecast_year SMALLINT NOT NULL,forecast_month TINYINT NOT NULL,product_id BIGINT UNSIGNED NULL,projected_units DECIMAL(12,2) NOT NULL,projected_revenue DECIMAL(14,2) NOT NULL,method VARCHAR(100) DEFAULT 'Moving average simulation',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(product_id) REFERENCES products(id));
CREATE TABLE refunds(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,order_item_id BIGINT UNSIGNED NOT NULL,quantity INT NOT NULL,amount DECIMAL(12,2) NOT NULL,reason VARCHAR(255),status ENUM('requested','approved','rejected','completed') DEFAULT 'requested',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(order_item_id) REFERENCES order_items(id));
CREATE TABLE user_library(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,chapter_id BIGINT UNSIGNED NOT NULL,order_item_id BIGINT UNSIGNED NULL,granted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE(user_id,chapter_id),FOREIGN KEY(user_id) REFERENCES users(id),FOREIGN KEY(chapter_id) REFERENCES chapters(id),FOREIGN KEY(order_item_id) REFERENCES order_items(id));
CREATE TABLE product_chapters(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,product_id BIGINT UNSIGNED NOT NULL,chapter_id BIGINT UNSIGNED NOT NULL,UNIQUE(product_id,chapter_id),FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE,FOREIGN KEY(chapter_id) REFERENCES chapters(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE audit_logs(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NULL,action VARCHAR(160),entity_type VARCHAR(80),entity_id BIGINT UNSIGNED NULL,details TEXT,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id));
CREATE TABLE analytics_history(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,record_date DATE NOT NULL,product_id BIGINT UNSIGNED NULL,category_name VARCHAR(80),supplier_name VARCHAR(160),warehouse_name VARCHAR(120),units_sold INT DEFAULT 0,revenue DECIMAL(14,2) DEFAULT 0,acquisition_cost DECIMAL(14,2) DEFAULT 0,operating_expense DECIMAL(14,2) DEFAULT 0,returns_amount DECIMAL(14,2) DEFAULT 0,inventory_balance INT DEFAULT 0,data_type ENUM('historical_actual','projected') NOT NULL DEFAULT 'historical_actual',FOREIGN KEY(product_id) REFERENCES products(id));
-- Loxada Books Phase 1 feature pack. Additive/idempotent; existing rows are preserved.
CREATE TABLE IF NOT EXISTS series_follows (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, series_id BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_follow_user_series(user_id,series_id), KEY ix_follow_series(series_id),
 CONSTRAINT fk_follow_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_follow_series FOREIGN KEY(series_id) REFERENCES manga_series(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS reading_progress (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, series_id BIGINT UNSIGNED NOT NULL,
 chapter_id BIGINT UNSIGNED NOT NULL, page_number INT UNSIGNED NOT NULL DEFAULT 1, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_progress_user_series(user_id,series_id), KEY ix_progress_chapter(chapter_id),
 CONSTRAINT fk_progress_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_progress_series FOREIGN KEY(series_id) REFERENCES manga_series(id) ON DELETE CASCADE,
 CONSTRAINT fk_progress_chapter FOREIGN KEY(chapter_id) REFERENCES chapters(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS order_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id BIGINT UNSIGNED NOT NULL, event VARCHAR(40) NOT NULL,
 note VARCHAR(500) NULL, created_by BIGINT UNSIGNED NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 KEY ix_order_events_order(order_id,created_at), KEY ix_order_events_actor(created_by),
 CONSTRAINT fk_order_events_order FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,
 CONSTRAINT fk_order_events_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
INSERT INTO order_events(order_id,event,note,created_by,created_at)
 SELECT o.id,'placed','Order placed',o.user_id,o.created_at FROM orders o
 WHERE NOT EXISTS(SELECT 1 FROM order_events e WHERE e.order_id=o.id AND e.event='placed');
INSERT INTO order_events(order_id,event,note,created_by,created_at)
 SELECT o.id,'payment_confirmed','Legacy paid status imported; original event time unavailable',o.user_id,CURRENT_TIMESTAMP FROM orders o
 WHERE o.payment_status='paid' AND NOT EXISTS(SELECT 1 FROM order_events e WHERE e.order_id=o.id AND e.event='payment_confirmed');
INSERT INTO order_events(order_id,event,note,created_by,created_at)
 SELECT o.id,o.order_status,'Legacy order status imported; original event time unavailable',o.user_id,CURRENT_TIMESTAMP FROM orders o
 WHERE o.order_status<>'placed' AND NOT EXISTS(SELECT 1 FROM order_events e WHERE e.order_id=o.id AND e.event=o.order_status);
CREATE TABLE IF NOT EXISTS reviews (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, series_id BIGINT UNSIGNED NULL,
 product_id BIGINT UNSIGNED NULL, rating TINYINT UNSIGNED NOT NULL, body TEXT NOT NULL,
 status ENUM('visible','hidden') NOT NULL DEFAULT 'visible', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_review_user_series(user_id,series_id), UNIQUE KEY uq_review_user_product(user_id,product_id), KEY ix_reviews_series(series_id,status), KEY ix_reviews_product(product_id,status),
 CONSTRAINT fk_review_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_review_series FOREIGN KEY(series_id) REFERENCES manga_series(id) ON DELETE CASCADE,
 CONSTRAINT fk_review_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS password_resets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,token_hash CHAR(64) NOT NULL UNIQUE,
 expires_at DATETIME NOT NULL,used_at DATETIME NULL,request_ip VARCHAR(45) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 KEY ix_password_reset_user(user_id),KEY ix_password_reset_expiry(expires_at),KEY ix_password_reset_ip(request_ip,created_at),
 CONSTRAINT fk_password_reset_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS notifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,type VARCHAR(40) NOT NULL,
 title VARCHAR(180) NOT NULL,body VARCHAR(500) NOT NULL,link VARCHAR(255) NULL,read_at DATETIME NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 KEY ix_notifications_user(user_id,read_at,created_at),CONSTRAINT fk_notifications_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS chapter_comments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,chapter_id BIGINT UNSIGNED NOT NULL,user_id BIGINT UNSIGNED NOT NULL,
 body VARCHAR(2000) NOT NULL,status ENUM('visible','hidden') NOT NULL DEFAULT 'visible',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 KEY ix_comments_chapter(chapter_id,status,created_at),KEY ix_comments_user(user_id,created_at),
 CONSTRAINT fk_comments_chapter FOREIGN KEY(chapter_id) REFERENCES chapters(id) ON DELETE CASCADE,
 CONSTRAINT fk_comments_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS login_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,email VARCHAR(190) NOT NULL,ip VARCHAR(45) NOT NULL,success TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,KEY ix_login_email(email,success,created_at),KEY ix_login_ip(ip,success,created_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS series_views (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,series_id BIGINT UNSIGNED NOT NULL,view_date DATE NOT NULL,views INT UNSIGNED NOT NULL DEFAULT 0,
 UNIQUE KEY uq_series_view_day(series_id,view_date),KEY ix_series_views_date(view_date,views),
 CONSTRAINT fk_series_views_series FOREIGN KEY(series_id) REFERENCES manga_series(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS user_reader_preferences (
 user_id BIGINT UNSIGNED PRIMARY KEY,reader_mode VARCHAR(20) NOT NULL DEFAULT 'long',direction VARCHAR(5) NOT NULL DEFAULT 'ltr',updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_reader_pref_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS password_reset_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,email VARCHAR(190) NOT NULL,ip VARCHAR(45) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 KEY ix_reset_attempt_email(email,created_at),KEY ix_reset_attempt_ip(ip,created_at)
) ENGINE=InnoDB;
