CREATE DATABASE IF NOT EXISTS `dotkey` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `dotkey`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `fullname` VARCHAR(150) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_email` (`email`)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_admins_email` (`email`)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_categories_name` (`name`)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(200) NOT NULL,
  `subtitle` VARCHAR(255) DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `stock` INT NOT NULL DEFAULT 0,
  `image_path` VARCHAR(255) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_products_category` (`category_id`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `wishlists` (
  `user_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `product_id`),
  CONSTRAINT `fk_wishlists_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wishlists_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `fullname` VARCHAR(150) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `address` VARCHAR(255) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `pin` VARCHAR(20) NOT NULL,
  `state` VARCHAR(100) NOT NULL,
  `country` VARCHAR(50) NOT NULL,
  `payment_method` VARCHAR(50) DEFAULT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `shipping` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `total` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `status` VARCHAR(30) NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_orders_user` (`user_id`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED DEFAULT NULL,
  `product_name` VARCHAR(200) NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `quantity` INT NOT NULL,
  `line_total` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_items_order` (`order_id`),
  CONSTRAINT `fk_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO `categories` (`id`,`name`) VALUES
(1,'Serums'),
(2,'Facewash'),
(3,'Sunscreen'),
(4,'Moisturizer');

INSERT IGNORE INTO `products` (`id`,`category_id`,`name`,`subtitle`,`price`,`stock`,`image_path`,`is_active`) VALUES
(1,1,'10% Vitamin C + E Face Serum','Brightening & Anti-aging',299.00,45,'img/Face Serums/face1.webp',1),
(2,1,'Pomegranate Youth Retinol Serum','Anti-aging & Renewal',599.00,8,'img/Face Serums/face2.webp',1),
(3,1,'Watermelon Glycolic Serum','Exfoliating & Brightening',399.00,23,'img/Face Serums/face3.webp',1),
(4,2,'Barrier Repair Face Wash','Gentle cleansing',449.00,3,'img/Facewash/Barrier Repair Gentle Hydrating Face Wash.webp',1),
(5,2,'Cica + Salicylic Acid Face Wash','For Oily Skin',399.00,18,'img/Facewash/Cica + Salicylic Acid Face Wash for Oily Skin.webp',1),
(6,2,'Vitamin C + E Gel Face Wash','Glowing skin',349.00,20,'img/Facewash/Vitamin C + E Gel Face Wash for Glowing Skin.webp',1),
(7,2,'Watermelon Gel Face Wash','Hydrating cleanse',279.00,15,'img/Facewash/Watermelon Gel Face Wash.webp',1),
(8,3,'Cica + Niacinamide Sunscreen','SPF 50+ PA++++',599.00,31,'img/Sunscreen/Cica + Niacinamide Sunscreen, In-Vivo Tested SPF 50+ PA++++.webp',1),
(9,3,'Swim + Sports Sunscreen','SPF 50+ PA++++',699.00,22,'img/Sunscreen/Swim + Sports Sunscreen, In-Vivo Tested SPF 50+ PA++++.webp',1),
(10,3,'Strawberry Sunscreen Face Mist','SPF PA+++',549.00,25,'img/Sunscreen/Strawberry Sunscreen Face Mist In-Vivo Tested SPF 50+ PA+++.webp',1),
(11,4,'Strobe Cream (Moisturizer + Highlighter)','Glow + hydrate',499.00,12,'img/Moisturizer/Strobe Cream (Moisturizer + Highlighter).webp',1);

INSERT IGNORE INTO `admins` (`id`,`name`,`email`,`password_hash`) VALUES
(1,'Admin User','admin@dotandkey.com','$2y$10$4o0iVbE8fKQ3jK7QOaXQ8O5uIYfS1B8gWwqKcMGQ0G4u8IhJmK9iK');
