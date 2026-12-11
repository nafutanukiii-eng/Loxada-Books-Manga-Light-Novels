-- Loxada Books Phase 1 feature pack. Additive/idempotent; existing rows are preserved.
-- PG: replace AUTO_INCREMENT, UNSIGNED, ENUM, ENGINE=InnoDB and MySQL upsert/date functions during the Postgres port.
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
