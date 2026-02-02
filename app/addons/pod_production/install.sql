-- ============================================================
-- pod_production v1.0.0 — Phase-2 frozen schema
-- ============================================================

CREATE TABLE IF NOT EXISTS `?:pod_production_batches` (
    `batch_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `factory_company_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `batch_name` VARCHAR(128) NOT NULL DEFAULT '',
    `status` VARCHAR(32) NOT NULL DEFAULT 'open',
    `merge_rule` VARCHAR(64) NOT NULL DEFAULT 'same_product',
    `item_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `priority` INT UNSIGNED NOT NULL DEFAULT 100,
    `started_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `completed_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`batch_id`),
    KEY `idx_factory` (`factory_company_id`),
    KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `?:pod_production_batch_items` (
    `item_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `batch_id` INT UNSIGNED NOT NULL,
    `fulfillment_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `order_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `product_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `design_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
    `status` VARCHAR(32) NOT NULL DEFAULT 'queued',
    `render_job_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`item_id`),
    KEY `idx_batch` (`batch_id`),
    KEY `idx_fulfillment` (`fulfillment_id`),
    KEY `idx_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
