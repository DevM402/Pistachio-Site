-- =====================================================================
-- schema.sql — ساختار کامل دیتابیس فروشگاه پسته ایرانی (MySQL/MariaDB)
-- {{prefix}} توسط نصاب با پیشوند انتخابی جایگزین می‌شود.
-- Engine: InnoDB | Charset: utf8mb4 (پشتیبانی کامل فارسی)
-- =====================================================================

-- ---------- تنظیمات سایت / site settings ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}settings` (
  `k` VARCHAR(80) NOT NULL,
  `v` TEXT NULL,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- مدیران / admins ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `name` VARCHAR(100) NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` VARCHAR(20) NOT NULL DEFAULT 'superadmin' COMMENT 'superadmin=مدیر سایت | admin=ادمین',
  `status` TINYINT NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  `last_login` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_username` (`username`),
  UNIQUE KEY `uq_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- مشتریان / customers ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `status` TINYINT NOT NULL DEFAULT 1,
  `remember_selector` VARCHAR(24) NULL,
  `remember_validator` VARCHAR(64) NULL,
  `remember_expires` DATETIME NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_username` (`username`),
  UNIQUE KEY `uq_user_email` (`email`),
  KEY `k_user_selector` (`remember_selector`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- دسته‌بندی محصولات / product categories ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `name_fa` VARCHAR(120) NOT NULL,
  `name_en` VARCHAR(120) NOT NULL,
  `image` VARCHAR(120) NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `footer_order` INT NULL,
  `status` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cat_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- محصولات / products ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(190) NOT NULL,
  `title_fa` VARCHAR(190) NOT NULL,
  `title_en` VARCHAR(190) NOT NULL,
  `short_fa` VARCHAR(400) NULL,
  `short_en` VARCHAR(400) NULL,
  `desc_fa` MEDIUMTEXT NULL,
  `desc_en` MEDIUMTEXT NULL,
  `price` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'تومان',
  `price_usd` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'دلار',
  `image` VARCHAR(120) NULL,
  `gallery` TEXT NULL COMMENT 'JSON array',
  `category_id` INT UNSIGNED NULL,
  `brand_fa` VARCHAR(80) NULL,
  `brand_en` VARCHAR(80) NULL,
  `variety_fa` VARCHAR(80) NULL,
  `variety_en` VARCHAR(80) NULL,
  `weight_g` INT UNSIGNED NOT NULL DEFAULT 0,
  `attrs_fa` TEXT NULL COMMENT 'JSON [{label,value}]',
  `attrs_en` TEXT NULL,
  `specs_fa` TEXT NULL COMMENT 'JSON [[th,td],...]',
  `specs_en` TEXT NULL,
  `is_new` TINYINT NOT NULL DEFAULT 0,
  `is_sale` TINYINT NOT NULL DEFAULT 0,
  `is_hot` TINYINT NOT NULL DEFAULT 0,
  `is_special` TINYINT NOT NULL DEFAULT 0 COMMENT 'شگفت‌انگیز',
  `is_bestseller` TINYINT NOT NULL DEFAULT 0,
  `home_special_order` INT NULL,
  `home_best_order` INT NULL,
  `home_bulk_order` INT NULL,
  `home_gaz_order` INT NULL,
  `home_cat_order` INT NULL,
  `shop_order` INT NULL,
  `stock` INT NOT NULL DEFAULT 0,
  `views` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` TINYINT NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_product_slug` (`slug`),
  KEY `k_product_cat` (`category_id`),
  KEY `k_product_special` (`is_special`, `home_special_order`),
  KEY `k_product_best` (`is_bestseller`, `home_best_order`),
  KEY `k_product_status` (`status`, `shop_order`),
  CONSTRAINT `fk_product_cat` FOREIGN KEY (`category_id`) REFERENCES `{{prefix}}categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- نظرات محصولات / product reviews ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}product_reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `name` VARCHAR(100) NOT NULL,
  `rating` TINYINT NOT NULL DEFAULT 5,
  `body` TEXT NOT NULL,
  `status` TINYINT NOT NULL DEFAULT 0 COMMENT '0=pending 1=approved',
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `k_review_product` (`product_id`, `status`),
  CONSTRAINT `fk_review_product` FOREIGN KEY (`product_id`) REFERENCES `{{prefix}}products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- دسته‌های مقالات / post categories ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}post_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `name_fa` VARCHAR(120) NOT NULL,
  `name_en` VARCHAR(120) NOT NULL,
  `image` VARCHAR(120) NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `status` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_postcat_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- مقالات / posts ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}posts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(190) NOT NULL,
  `cat_id` INT UNSIGNED NULL,
  `title_fa` VARCHAR(190) NOT NULL,
  `title_en` VARCHAR(190) NOT NULL,
  `excerpt_fa` VARCHAR(500) NULL,
  `excerpt_en` VARCHAR(500) NULL,
  `body_fa` MEDIUMTEXT NULL,
  `body_en` MEDIUMTEXT NULL,
  `image` VARCHAR(120) NULL,
  `comment_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `views` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_featured` TINYINT NOT NULL DEFAULT 0,
  `status` TINYINT NOT NULL DEFAULT 1,
  `published_at` DATE NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_post_slug` (`slug`),
  KEY `k_post_cat` (`cat_id`),
  KEY `k_post_pub` (`status`, `published_at`),
  CONSTRAINT `fk_post_cat` FOREIGN KEY (`cat_id`) REFERENCES `{{prefix}}post_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- دیدگاه‌های مقاله / post comments ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}post_comments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `post_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NULL,
  `body` TEXT NOT NULL,
  `status` TINYINT NOT NULL DEFAULT 0 COMMENT '0=pending 1=approved',
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `k_comment_post` (`post_id`, `status`),
  CONSTRAINT `fk_comment_post` FOREIGN KEY (`post_id`) REFERENCES `{{prefix}}posts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- نظرات مشتریان درباره ما / testimonials ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}testimonials` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name_fa` VARCHAR(100) NOT NULL,
  `name_en` VARCHAR(100) NOT NULL,
  `role_fa` VARCHAR(100) NULL,
  `role_en` VARCHAR(100) NULL,
  `avatar` VARCHAR(120) NULL,
  `stars` TINYINT NOT NULL DEFAULT 5,
  `body_fa` TEXT NOT NULL,
  `body_en` TEXT NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `status` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- کارت‌های دسته صفحه اصلی / home category cards ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}home_cards` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lang` VARCHAR(2) NOT NULL,
  `position` INT NOT NULL DEFAULT 0,
  `title` VARCHAR(120) NOT NULL,
  `image` VARCHAR(120) NOT NULL,
  `category_slug` VARCHAR(60) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `k_home_card` (`lang`, `position`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- سفارش‌ها / orders ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `email` VARCHAR(150) NULL,
  `city` VARCHAR(60) NOT NULL,
  `address` VARCHAR(500) NOT NULL,
  `postal_code` VARCHAR(15) NULL,
  `note` VARCHAR(500) NULL,
  `subtotal` INT UNSIGNED NOT NULL DEFAULT 0,
  `shipping` INT UNSIGNED NOT NULL DEFAULT 0,
  `discount` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'مبلغ تخفیف کد (تومان)',
  `coupon_code` VARCHAR(40) NULL COMMENT 'کد تخفیف استفاده‌شده',
  `total` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_order_code` (`code`),
  KEY `k_order_user` (`user_id`),
  KEY `k_order_status` (`status`, `created_at`),
  CONSTRAINT `fk_order_user` FOREIGN KEY (`user_id`) REFERENCES `{{prefix}}users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- اقلام سفارش / order items ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NULL,
  `title_fa` VARCHAR(190) NOT NULL,
  `title_en` VARCHAR(190) NOT NULL,
  `price` INT UNSIGNED NOT NULL DEFAULT 0,
  `qty` INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `k_item_order` (`order_id`),
  CONSTRAINT `fk_item_order` FOREIGN KEY (`order_id`) REFERENCES `{{prefix}}orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- پیام‌های تماس / contact messages ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `subject` VARCHAR(120) NOT NULL,
  `message` TEXT NOT NULL,
  `ip` VARCHAR(45) NULL,
  `is_read` TINYINT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `k_msg_read` (`is_read`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- خبرنامه / newsletter subscribers ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}subscribers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(150) NOT NULL,
  `ip` VARCHAR(45) NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sub_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- کدهای تخفیف / discount coupons ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}coupons` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(40) NOT NULL,
  `type` VARCHAR(20) NOT NULL DEFAULT 'percent' COMMENT 'percent=درصد | free_shipping=ارسال رایگان',
  `value` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'درصد تخفیف برای نوع percent (۱ تا ۹۰)',
  `min_order` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'حداقل مبلغ سبد (تومان)؛ صفر = بدون حد',
  `max_uses` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'سقف کل استفاده؛ صفر = نامحدود',
  `used_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `expires_at` DATETIME NULL COMMENT 'تاریخ انقضا؛ NULL = بدون انقضا',
  `status` TINYINT NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_coupon_code` (`code`),
  KEY `k_coupon_status` (`status`, `expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- دانش دستیار هوشمند / chatbot FAQ knowledge base ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}chat_faq` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lang` VARCHAR(2) NOT NULL DEFAULT 'fa',
  `question` VARCHAR(190) NOT NULL,
  `answer` TEXT NOT NULL,
  `keywords` VARCHAR(255) NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `status` TINYINT NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `k_faq` (`lang`, `status`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- گزارش گفتگوهای دستیار هوشمند / chatbot conversation logs ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}chat_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` VARCHAR(64) NULL,
  `lang` VARCHAR(2) NOT NULL DEFAULT 'fa',
  `message` VARCHAR(500) NOT NULL,
  `reply` TEXT NULL,
  `source` VARCHAR(20) NOT NULL DEFAULT 'fallback',
  `ip` VARCHAR(45) NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `k_chatlog_date` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- تلاش‌های ورود (محدودسازی نرخ) / login attempts ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}login_attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `attempt_key` VARCHAR(190) NOT NULL,
  `ip` VARCHAR(45) NULL,
  `attempted_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `k_attempt` (`attempt_key`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- توکن‌های بازیابی گذرواژه / password resets ----------
CREATE TABLE IF NOT EXISTS `{{prefix}}password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` VARCHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used` TINYINT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `k_reset_hash` (`token_hash`),
  CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_id`) REFERENCES `{{prefix}}users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
