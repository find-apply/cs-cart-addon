CREATE TABLE IF NOT EXISTS `?:pod_order_pipeline` (
    `pipeline_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` INT UNSIGNED NOT NULL,
    `company_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `current_state` VARCHAR(32) NOT NULL DEFAULT 'created',
    `previous_state` VARCHAR(32) NOT NULL DEFAULT '',
    `error_message` TEXT,
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`pipeline_id`),
    UNIQUE KEY `uk_order` (`order_id`),
    KEY `idx_state` (`current_state`),
    KEY `idx_company` (`company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `?:pod_pipeline_state_log` (
    `log_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `pipeline_id` INT UNSIGNED NOT NULL,
    `from_state` VARCHAR(32) NOT NULL DEFAULT '',
    `to_state` VARCHAR(32) NOT NULL DEFAULT '',
    `trigger_event` VARCHAR(64) NOT NULL DEFAULT '',
    `actor_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `metadata_json` TEXT,
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`log_id`),
    KEY `idx_pipeline` (`pipeline_id`),
    KEY `idx_state` (`to_state`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `?:pod_fulfillment_orders` (
    `fulfillment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` INT UNSIGNED NOT NULL,
    `factory_company_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` VARCHAR(32) NOT NULL DEFAULT 'pending',
    `shipped_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `tracking_number` VARCHAR(128) NOT NULL DEFAULT '',
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`fulfillment_id`),
    KEY `idx_order` (`order_id`),
    KEY `idx_factory` (`factory_company_id`),
    KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `?:pod_fulfillment_items` (
    `item_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `fulfillment_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `amount` INT UNSIGNED NOT NULL DEFAULT 1,
    `factory_product_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` VARCHAR(32) NOT NULL DEFAULT 'pending',
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`item_id`),
    KEY `idx_fulfillment` (`fulfillment_id`),
    KEY `idx_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `?:pod_order_snapshots` (
    `snapshot_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `seller_company_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `factory_ids_json` TEXT,
    `participant_ids_json` TEXT,
    `settlement_rule_version` INT UNSIGNED NOT NULL DEFAULT 0,
    `snapshot_data_json` LONGTEXT,
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`snapshot_id`),
    UNIQUE KEY `uk_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
