-- ============================================================
-- vendor_capability v1.0.0 — Foundation tables
-- ============================================================

-- Capability flags per vendor
CREATE TABLE IF NOT EXISTS `?:vendor_capability` (
    `company_id` INT UNSIGNED NOT NULL,
    `can_sell` TINYINT(1) NOT NULL DEFAULT 1,
    `can_fulfill` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- P-SKU (factory) vs V-SKU (merchant) product extension
CREATE TABLE IF NOT EXISTS `?:vc_product_ext` (
    `product_id` INT UNSIGNED NOT NULL,
    `product_type` ENUM('P','V') NOT NULL DEFAULT 'V',
    `owner_factory_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `owner_merchant_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `base_product_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`product_id`),
    KEY `idx_type_owner` (`product_type`, `owner_factory_id`, `owner_merchant_id`),
    KEY `idx_base` (`base_product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Dual-actor order extension (seller + fulfiller)
CREATE TABLE IF NOT EXISTS `?:vc_order_ext` (
    `order_id` INT UNSIGNED NOT NULL,
    `seller_vendor_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `fulfiller_vendor_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `sales_status` VARCHAR(32) NOT NULL DEFAULT '',
    `fulfill_status` VARCHAR(32) NOT NULL DEFAULT 'WAITING',
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`order_id`),
    KEY `idx_seller` (`seller_vendor_id`),
    KEY `idx_fulfiller` (`fulfiller_vendor_id`),
    KEY `idx_fulfill_status` (`fulfill_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Manufacturing orders (one per order in Phase-1)
CREATE TABLE IF NOT EXISTS `?:vc_manufacturing_orders` (
    `mo_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` INT UNSIGNED NOT NULL,
    `fulfiller_vendor_id` INT UNSIGNED NOT NULL,
    `status` VARCHAR(32) NOT NULL DEFAULT 'WAITING',
    `production_files` TEXT NULL,
    `shipped_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`mo_id`),
    UNIQUE KEY `uq_order` (`order_id`),
    KEY `idx_fulfiller_status` (`fulfiller_vendor_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Backfill checkpoint (CLI resumable batching)
CREATE TABLE IF NOT EXISTS `?:vc_backfill_checkpoint` (
    `job_key` VARCHAR(64) NOT NULL,
    `last_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`job_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Backfill error log
CREATE TABLE IF NOT EXISTS `?:vc_backfill_errors` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `job_key` VARCHAR(64) NOT NULL DEFAULT '',
    `entity_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `err_code` VARCHAR(32) NOT NULL DEFAULT '',
    `err_msg` TEXT,
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_job` (`job_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ============================================================
-- Api2Cart integration tables (Doc 6)
-- ============================================================

-- Store connections (Api2Cart credentials + token lifecycle)
CREATE TABLE IF NOT EXISTS `?:vc_store_connection` (
    `store_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `merchant_id` INT UNSIGNED NOT NULL,
    `platform_type` VARCHAR(32) NOT NULL DEFAULT '',
    `api2cart_store_key` VARCHAR(256) NOT NULL DEFAULT '',
    `store_url` VARCHAR(512) NOT NULL DEFAULT '',
    `status` VARCHAR(16) NOT NULL DEFAULT 'pending',
    `token_expires_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`store_id`),
    KEY `idx_merchant` (`merchant_id`),
    KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- External orders (immutable fact layer from Api2Cart)
CREATE TABLE IF NOT EXISTS `?:vc_external_order` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `store_id` BIGINT UNSIGNED NOT NULL,
    `external_order_id` VARCHAR(128) NOT NULL,
    `raw_payload` JSON,
    `external_status` VARCHAR(64) NOT NULL DEFAULT '',
    `customer_json` JSON,
    `shipping_json` JSON,
    `imported_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_store_ext` (`store_id`, `external_order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- External SKUs (read-only catalog from Api2Cart)
CREATE TABLE IF NOT EXISTS `?:vc_external_sku` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `store_id` BIGINT UNSIGNED NOT NULL,
    `external_sku` VARCHAR(128) NOT NULL,
    `external_product_id` VARCHAR(128) NOT NULL DEFAULT '',
    `title` VARCHAR(512) NOT NULL DEFAULT '',
    `raw_payload` JSON,
    `tombstone` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_store_sku` (`store_id`, `external_sku`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Platform orders (internal source of truth)
CREATE TABLE IF NOT EXISTS `?:vc_platform_order` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `external_order_ref_id` BIGINT UNSIGNED NOT NULL,
    `cs_order_id` INT UNSIGNED DEFAULT NULL,
    `merchant_id` INT UNSIGNED NOT NULL,
    `status` VARCHAR(32) NOT NULL DEFAULT 'imported',
    `locked_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_external` (`external_order_ref_id`),
    KEY `idx_merchant` (`merchant_id`),
    KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Platform order lines (four-tuple binding)
CREATE TABLE IF NOT EXISTS `?:vc_platform_order_line` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `platform_order_id` BIGINT UNSIGNED NOT NULL,
    `external_line_id` VARCHAR(128) NOT NULL DEFAULT '',
    `external_sku_id` BIGINT UNSIGNED NOT NULL,
    `merchant_sku_id` BIGINT UNSIGNED DEFAULT NULL,
    `pod_sku_id` BIGINT UNSIGNED DEFAULT NULL,
    `design_id` INT UNSIGNED DEFAULT NULL,
    `factory_id` INT UNSIGNED DEFAULT NULL,
    `qty` INT UNSIGNED NOT NULL DEFAULT 1,
    `sell_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `fulfill_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `line_hash` VARCHAR(64) NOT NULL DEFAULT '',
    PRIMARY KEY (`id`),
    KEY `idx_platform_order` (`platform_order_id`),
    UNIQUE KEY `uk_order_line` (`platform_order_id`, `external_line_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Merchant orders (seller-side view)
CREATE TABLE IF NOT EXISTS `?:vc_merchant_order` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `platform_order_id` BIGINT UNSIGNED NOT NULL,
    `merchant_id` INT UNSIGNED NOT NULL,
    `status` VARCHAR(32) NOT NULL DEFAULT 'pending',
    `created_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_platform` (`platform_order_id`),
    KEY `idx_merchant` (`merchant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Factory jobs (fulfiller work units)
CREATE TABLE IF NOT EXISTS `?:vc_factory_job` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `platform_order_id` BIGINT UNSIGNED NOT NULL,
    `factory_id` INT UNSIGNED NOT NULL,
    `status` VARCHAR(32) NOT NULL DEFAULT 'pending',
    `production_files` TEXT,
    `shipped_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_platform` (`platform_order_id`),
    KEY `idx_factory_status` (`factory_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Merchant SKUs (sales-side pricing)
CREATE TABLE IF NOT EXISTS `?:vc_merchant_sku` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `merchant_id` INT UNSIGNED NOT NULL,
    `external_sku_id` BIGINT UNSIGNED NOT NULL,
    `internal_name` VARCHAR(256) NOT NULL DEFAULT '',
    `sell_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `status` VARCHAR(16) NOT NULL DEFAULT 'active',
    `created_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_merchant` (`merchant_id`),
    KEY `idx_external` (`external_sku_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- SKU mapping (merchant_sku <-> pod_sku <-> design)
CREATE TABLE IF NOT EXISTS `?:vc_sku_mapping` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `merchant_sku_id` BIGINT UNSIGNED NOT NULL,
    `pod_sku_id` INT UNSIGNED NOT NULL,
    `design_id` INT UNSIGNED DEFAULT NULL,
    `factory_id` INT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_merchant_pod` (`merchant_sku_id`, `pod_sku_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Finance snapshots (immutable event-based accounting)
CREATE TABLE IF NOT EXISTS `?:vc_finance_snapshot` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `platform_order_id` BIGINT UNSIGNED NOT NULL,
    `snapshot_type` VARCHAR(32) NOT NULL DEFAULT '',
    `merchant_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `fulfill_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `platform_fee` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `snapshot_data` JSON,
    `created_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_platform_order` (`platform_order_id`),
    KEY `idx_type` (`snapshot_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- External event log (cancel/address_change/price_change)
CREATE TABLE IF NOT EXISTS `?:vc_external_event_log` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `external_order_ref_id` BIGINT UNSIGNED NOT NULL,
    `event_type` VARCHAR(32) NOT NULL DEFAULT '',
    `event_data` JSON,
    `processed` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_order` (`external_order_ref_id`),
    KEY `idx_type` (`event_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Import concurrency lock
CREATE TABLE IF NOT EXISTS `?:vc_import_lock` (
    `lock_key` VARCHAR(128) NOT NULL,
    `locked_by` VARCHAR(64) NOT NULL DEFAULT '',
    `expires_at` DATETIME NOT NULL,
    PRIMARY KEY (`lock_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dead Letter Queue for failed imports
CREATE TABLE IF NOT EXISTS `?:vc_import_dlq` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `store_id` BIGINT UNSIGNED NOT NULL,
    `external_order_id` VARCHAR(128) NOT NULL DEFAULT '',
    `raw_payload` JSON,
    `error_code` VARCHAR(32) NOT NULL DEFAULT '',
    `error_msg` TEXT,
    `retries` INT UNSIGNED NOT NULL DEFAULT 0,
    `resolved` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_store` (`store_id`),
    KEY `idx_resolved` (`resolved`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sync cursor per store/entity
CREATE TABLE IF NOT EXISTS `?:vc_store_sync_cursor` (
    `store_id` BIGINT UNSIGNED NOT NULL,
    `entity_type` VARCHAR(32) NOT NULL DEFAULT 'order',
    `cursor_value` VARCHAR(256) NOT NULL DEFAULT '',
    `last_sync_at` DATETIME NOT NULL,
    PRIMARY KEY (`store_id`, `entity_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sync run audit log
CREATE TABLE IF NOT EXISTS `?:vc_sync_run_log` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `store_id` BIGINT UNSIGNED NOT NULL,
    `entity_type` VARCHAR(32) NOT NULL DEFAULT '',
    `records_fetched` INT UNSIGNED NOT NULL DEFAULT 0,
    `records_imported` INT UNSIGNED NOT NULL DEFAULT 0,
    `records_failed` INT UNSIGNED NOT NULL DEFAULT 0,
    `cursor_before` VARCHAR(256) NOT NULL DEFAULT '',
    `cursor_after` VARCHAR(256) NOT NULL DEFAULT '',
    `started_at` DATETIME NOT NULL,
    `finished_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_store` (`store_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Safe defaults: backfill existing data
-- ============================================================

-- All existing vendors -> Merchant (can_sell=1, can_fulfill=0)
INSERT IGNORE INTO `?:vendor_capability` (`company_id`, `can_sell`, `can_fulfill`, `created_at`, `updated_at`)
SELECT `company_id`, 1, 0, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() FROM `?:companies` WHERE `company_id` > 0;

-- All existing products -> V-SKU
INSERT IGNORE INTO `?:vc_product_ext` (`product_id`, `product_type`, `owner_merchant_id`, `created_at`, `updated_at`)
SELECT p.`product_id`, 'V', p.`company_id`, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() FROM `?:products` p;

-- All existing orders -> seller=fulfiller (same vendor)
INSERT IGNORE INTO `?:vc_order_ext` (`order_id`, `seller_vendor_id`, `fulfiller_vendor_id`, `created_at`, `updated_at`)
SELECT o.`order_id`, o.`company_id`, o.`company_id`, UNIX_TIMESTAMP(), UNIX_TIMESTAMP() FROM `?:orders` o WHERE o.`company_id` > 0;
