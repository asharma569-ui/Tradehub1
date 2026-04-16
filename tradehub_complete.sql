CREATE DATABASE IF NOT EXISTS `tradehub`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `tradehub`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `rfqs`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `users` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `full_name`  VARCHAR(255) NOT NULL,
  `email`      VARCHAR(255) NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `role`       ENUM('buyer','seller') NOT NULL DEFAULT 'buyer',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_email` (`email`),
  INDEX `idx_role`  (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: products
-- ============================================================
CREATE TABLE `products` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `seller_id`    INT UNSIGNED NOT NULL,
  `product_name` VARCHAR(255) NOT NULL,
  `description`  TEXT,
  `category`     VARCHAR(100),
  `price`        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `quantity`     INT UNSIGNED  NOT NULL DEFAULT 0,
  `sku`          VARCHAR(100),
  `image_url`    VARCHAR(500),
  `status`       ENUM('active','inactive','draft') NOT NULL DEFAULT 'draft',
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_seller_id` (`seller_id`),
  INDEX `idx_category`  (`category`),
  INDEX `idx_status`    (`status`),
  FULLTEXT INDEX `ft_search` (`product_name`, `description`),
  FOREIGN KEY (`seller_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: orders
-- ============================================================
CREATE TABLE `orders` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `buyer_id`     INT UNSIGNED NOT NULL,
  `total_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `status`       ENUM('pending','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `notes`        TEXT,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_buyer_id` (`buyer_id`),
  INDEX `idx_status`   (`status`),
  FOREIGN KEY (`buyer_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: order_items
-- ============================================================
CREATE TABLE `order_items` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `order_id`   INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `quantity`   INT UNSIGNED NOT NULL DEFAULT 1,
  `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  INDEX `idx_order_id`   (`order_id`),
  INDEX `idx_product_id` (`product_id`),
  FOREIGN KEY (`order_id`)   REFERENCES `orders`(`id`)   ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: rfqs (Request For Quotation)
-- ============================================================
CREATE TABLE `rfqs` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `buyer_id`          INT UNSIGNED,
  `seller_id`         INT UNSIGNED,
  `product_id`        INT UNSIGNED,
  `buyer_name`        VARCHAR(200) NOT NULL,
  `buyer_email`       VARCHAR(255) NOT NULL,
  `buyer_company`     VARCHAR(255),
  `product_name`      VARCHAR(255) NOT NULL,
  `category`          VARCHAR(100),
  `quantity`          VARCHAR(100) NOT NULL,
  `unit`              VARCHAR(30)  NOT NULL DEFAULT 'pcs',
  `target_price`      VARCHAR(100),
  `description`       TEXT,
  `destination`       VARCHAR(255),
  `status`            ENUM('open','responded','closed') NOT NULL DEFAULT 'open',
  `created_at`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_buyer_id`  (`buyer_id`),
  INDEX `idx_seller_id` (`seller_id`),
  INDEX `idx_status`    (`status`),
  FOREIGN KEY (`buyer_id`)  REFERENCES `users`(`id`)    ON DELETE SET NULL,
  FOREIGN KEY (`seller_id`) REFERENCES `users`(`id`)    ON DELETE SET NULL,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SAMPLE DATA
-- ============================================================

-- ── Users ──
-- Passwords below are hashed with password_hash($pass, PASSWORD_DEFAULT)
-- Plain text passwords for testing:
--   seller1@tradehub.com  → Seller@123
--   seller2@tradehub.com  → Seller@123
--   buyer1@tradehub.com   → Buyer@123
--   buyer2@tradehub.com   → Buyer@123
--   buyer3@tradehub.com   → Buyer@123

INSERT INTO `users` (`full_name`, `email`, `password`, `role`) VALUES
('Rahul Mehta',     'seller1@tradehub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'seller'),
('Priya Sharma',    'seller2@tradehub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'seller'),
('Arjun Singh',     'buyer1@tradehub.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'buyer'),
('Fatima Al-Hassan','buyer2@tradehub.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'buyer'),
('David Chen',      'buyer3@tradehub.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'buyer');

-- NOTE: The hash above is the Laravel default "password" string hash.
-- To generate real hashes for your own passwords, run this in PHP:
-- echo password_hash('YourPassword@123', PASSWORD_DEFAULT);

-- ── Products (seller_id=1 = Rahul Mehta, seller_id=2 = Priya Sharma) ──
INSERT INTO `products` (`seller_id`,`product_name`,`description`,`category`,`price`,`quantity`,`sku`,`image_url`,`status`) VALUES

-- Rahul Mehta's products (Machinery & Electronics)
(1,'Industrial Hydraulic Pump 50HP','Heavy-duty hydraulic pump for industrial applications. Max pressure 300 bar, flow rate 80 L/min. Includes seal kit and mounting hardware. CE certified, ISO 9001 compliant.','Machinery',4850.00,25,'HYD-PUMP-50HP',NULL,'active'),
(1,'CNC Milling Machine VMC-650','Vertical machining center with 3-axis control, 650×500mm table size, 8000 RPM spindle speed. Fanuc control system included. Ideal for precision manufacturing.','Machinery',85000.00,5,'CNC-VMC-650',NULL,'active'),
(1,'Air Compressor 500L/min Industrial','Oil-free rotary screw air compressor. 500 L/min capacity, 8 bar pressure, 3-phase 415V. Low noise (68 dB), energy efficient, auto drain system.','Machinery',12500.00,12,'AIR-COMP-500',NULL,'active'),
(1,'Industrial LED Panel Light 60W','High-efficiency LED panel for factories and warehouses. 6500 lumens, 4000K neutral white, IP44 rated. 50,000+ hour lifespan, CE/RoHS certified.','Electronics',85.00,500,'LED-PANEL-60W',NULL,'active'),
(1,'Solar Panel 400W Monocrystalline','High-efficiency mono-PERC solar cells. 400W peak output, 21.5% efficiency, 25-year power warranty. Suitable for on/off grid systems, anti-PID.','Electronics',195.00,200,'SOLAR-400W-MONO',NULL,'active'),
(1,'3-Phase Electric Motor 15kW','TEFC IP55 squirrel cage induction motor. 15kW/20HP, 1450 RPM, IE3 efficiency class. IEC frame B3/B35, insulation class F.','Machinery',980.00,40,'MOTOR-15KW-3PH',NULL,'active'),
(1,'PLC Controller Siemens S7-1200','Siemens SIMATIC S7-1200 programmable logic controller. CPU 1214C, 14 DI/10 DO, 2 AI. Ethernet integrated, TIA Portal compatible.','Electronics',620.00,30,'PLC-S7-1200',NULL,'active'),
(1,'Hydraulic Press 100 Ton','C-frame hydraulic press, 100-ton capacity, 300mm stroke, 200mm/min speed. Digital pressure gauge, safety valve, foot pedal control.','Machinery',22000.00,8,'PRESS-100T-HYD',NULL,'draft'),

-- Priya Sharma's products (Textiles, Steel, Safety)
(2,'Organic Cotton Fabric 180GSM','GOTS certified organic cotton, 180 GSM, 150cm width. Available in natural white and custom-dyed colours. Minimum order 500 metres. Suitable for premium apparel manufacturing.','Textiles',3.20,5000,'OCF-180-ORG',NULL,'active'),
(2,'Polyester Spun Yarn 30/1 Ne','High-tenacity polyester spun yarn, 30/1 Ne count. Ring-spun, carded, 5kg cones. Tensile strength >550 cN/tex. Used for weaving, knitting, and embroidery.','Textiles',2.80,10000,'PSY-30-1NE',NULL,'active'),
(2,'SS 304 Stainless Steel Sheet 2mm','Cold-rolled SS304 stainless steel sheet, 2mm thickness, 1250×2500mm standard size. 2B finish, mill edge. ASTM A240/A240M certified.','Steel & Metals',45.00,300,'SS304-2MM-SHT',NULL,'active'),
(2,'MS Seamless Pipe 4 inch SCH40','Mild steel seamless pipe, 4 inch nominal bore, Schedule 40, 6-metre lengths. API 5L Grade B, hydrotested. Suitable for oil, gas, and water applications.','Steel & Metals',120.00,150,'MS-PIPE-4IN-SCH40',NULL,'active'),
(2,'Safety Helmet EN397 White','Industrial safety helmet, EN 397 certified, ABS shell, 6-point suspension, adjustable ratchet. Impact resistant, UV stabilised, peak ventilation slots.','Safety Equipment',8.50,2000,'HELM-EN397-WHT',NULL,'active'),
(2,'Anti-Cut Safety Gloves Level D','Cut-resistant gloves Level D (EN 388:2016). HPPE + glass fibre liner, nitrile foam coating, size M/L/XL. Food safe, reusable, machine washable.','Safety Equipment',4.20,3000,'GLOVE-CUT-D',NULL,'active'),
(2,'FR Cotton Coverall 350GSM','Flame retardant coverall, EN 11612 certified. 350 GSM FR cotton, full zip front, 2-way zip, elastic waist. Available S to 3XL, orange/navy.','Safety Equipment',28.00,800,'FR-CVRL-350-GSM',NULL,'active'),
(2,'Biodegradable Kraft Packaging Box','Single-wall corrugated kraft paper box, 400×300×200mm. 3-ply BC flute, 200 kg burst strength. Recyclable, FSC certified, custom printing available.','Packaging',1.20,5000,'PKG-KRAFT-4030',NULL,'active');

-- ── Orders ──
INSERT INTO `orders` (`buyer_id`,`total_amount`,`status`,`notes`) VALUES
(3, 9700.00,  'delivered',   'Please include test certificates for all items.'),
(3, 1950.00,  'shipped',     NULL),
(4, 16000.00, 'processing',  'Delivery to Dubai port, CIF terms required.'),
(5, 640.00,   'pending',     NULL),
(4, 280.00,   'delivered',   'All items received in good condition.');

-- ── Order Items ──
-- Order 1 (buyer Arjun Singh)
INSERT INTO `order_items` (`order_id`,`product_id`,`quantity`,`unit_price`) VALUES
(1, 1, 2, 4850.00),   -- 2× Hydraulic Pump
(1, 6, 0, 0.00);      -- placeholder (removed for simplicity)

-- fix: replace above with real items
DELETE FROM `order_items` WHERE order_id=1;
INSERT INTO `order_items` (`order_id`,`product_id`,`quantity`,`unit_price`) VALUES
(1, 1, 2, 4850.00);

UPDATE `orders` SET total_amount=9700.00 WHERE id=1;

INSERT INTO `order_items` (`order_id`,`product_id`,`quantity`,`unit_price`) VALUES
(2, 4, 23, 84.78),    -- LED Panels
(3, 2, 0,  0.00);     -- placeholder

DELETE FROM `order_items` WHERE order_id=3;
INSERT INTO `order_items` (`order_id`,`product_id`,`quantity`,`unit_price`) VALUES
(3, 5, 80, 195.00),   -- Solar Panels
(3, 3,  2, 250.00);   -- Air Compressors partial

UPDATE `orders` SET total_amount=(SELECT SUM(quantity*unit_price) FROM order_items WHERE order_id=2) WHERE id=2;
UPDATE `orders` SET total_amount=(SELECT SUM(quantity*unit_price) FROM order_items WHERE order_id=3) WHERE id=3;

INSERT INTO `order_items` (`order_id`,`product_id`,`quantity`,`unit_price`) VALUES
(4, 4, 8, 80.00);     -- LED Panels (discounted)
UPDATE `orders` SET total_amount=640.00 WHERE id=4;

INSERT INTO `order_items` (`order_id`,`product_id`,`quantity`,`unit_price`) VALUES
(5, 13, 32, 8.50),    -- Safety Helmets
(5,  1,  0, 0.00);

DELETE FROM `order_items` WHERE order_id=5 AND product_id=1;
INSERT INTO `order_items` (`order_id`,`product_id`,`quantity`,`unit_price`) VALUES
(5, 14, 40, 2.80);    -- Cut gloves
UPDATE `orders` SET total_amount=(SELECT SUM(quantity*unit_price) FROM order_items WHERE order_id=5) WHERE id=5;

-- ── RFQs ──
INSERT INTO `rfqs` (`buyer_id`,`buyer_name`,`buyer_email`,`buyer_company`,`product_name`,`category`,`quantity`,`unit`,`target_price`,`description`,`destination`,`status`) VALUES
(3,'Arjun Singh',     'buyer1@tradehub.com', 'Singh Industries',   'Industrial Hydraulic Pump 75HP','Machinery',   '5',    'units','$5,500/unit', 'Need 5 hydraulic pumps with max 350 bar pressure. CE/ISO certified. Delivery within 60 days to Chennai port. Please include warranty documentation.', 'Chennai, India',  'open'),
(4,'Fatima Al-Hassan','buyer2@tradehub.com', 'Al-Hassan Trading',  'Solar Panel 500W Bifacial',     'Electronics', '200',  'pcs',  '$220/unit',   'Looking for 500W bifacial solar panels, Tier 1 manufacturer, 25-year warranty. IEC 61215 certified. Delivery to Dubai, UAE. Bulk order potential.', 'Dubai, UAE',      'open'),
(5,'David Chen',      'buyer3@tradehub.com', 'Chen Global Imports','Safety Helmet EN397 + Visor',   'Safety Equipment','500','pcs','$12/unit',  'Need 500 safety helmets with integrated visor, EN397 + EN166 dual certified. ANSI Z89.1 also preferred. Delivery to Los Angeles, USA.', 'Los Angeles, USA','open'),
(3,'Arjun Singh',     'buyer1@tradehub.com', 'Singh Industries',   'Stainless Steel Sheet 3mm',     'Steel & Metals','2000','kg', '$50/kg',      'SS316L grade, 3mm thickness, 1500×3000mm sheets. Mill certified, EN 10204 3.1 certificate required. Delivery to Mumbai.', 'Mumbai, India',   'responded'),
(NULL,'John Walker',  'john.walker@gmail.com',NULL,                 'Cotton Fabric 200GSM Blue Denim','Textiles',   '1000', 'meters','$4.50/m',  '100% cotton denim fabric, 200 GSM, indigo blue, pre-shrunk. Width 150cm. Washed finish preferred. For small clothing brand in UK.', 'London, UK',      'open');

-- ============================================================
-- QUICK-REFERENCE: Test Login Credentials
-- ============================================================
-- All accounts use the Laravel default hash for the string "password"
-- THIS IS FOR TESTING ONLY — change passwords before going live!
--
-- SELLER ACCOUNTS:
--   Email: seller1@tradehub.com  |  Password: password
--   Email: seller2@tradehub.com  |  Password: password
--
-- BUYER ACCOUNTS:
--   Email: buyer1@tradehub.com   |  Password: password
--   Email: buyer2@tradehub.com   |  Password: password
--   Email: buyer3@tradehub.com   |  Password: password
--
-- To create accounts with real passwords, register through the website
-- at pages/signup.php — passwords will be properly hashed.
-- ============================================================
