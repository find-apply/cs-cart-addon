-- ============================================================
-- pod_rendering v1.0.0 — Phase-2 frozen schema
-- ============================================================

CREATE TABLE IF NOT EXISTS `?:pod_render_jobs` (
    `job_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `fulfillment_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `product_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `design_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `render_spec_json` LONGTEXT COMMENT 'Frozen RenderJobSpec JSON contract',
    `input_files_json` TEXT,
    `output_files_json` TEXT,
    `status` VARCHAR(32) NOT NULL DEFAULT 'queued',
    `error_message` TEXT,
    `priority` INT UNSIGNED NOT NULL DEFAULT 100,
    `attempts` INT UNSIGNED NOT NULL DEFAULT 0,
    `max_attempts` INT UNSIGNED NOT NULL DEFAULT 3,
    `started_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `completed_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`job_id`),
    KEY `idx_order` (`order_id`),
    KEY `idx_fulfillment` (`fulfillment_id`),
    KEY `idx_status` (`status`),
    KEY `idx_priority` (`priority`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
