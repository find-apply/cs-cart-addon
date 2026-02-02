-- ============================================================
-- pod_designer v1.0.0 — Phase-2 frozen schema
-- ============================================================

-- Design assets (images, videos, copy, prompts, bundles)
CREATE TABLE IF NOT EXISTS `?:pod_design_assets` (
    `asset_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `asset_type` VARCHAR(32) NOT NULL DEFAULT '',
    `creator_participant_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `owner_merchant_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `commissioned_by_merchant_id` INT UNSIGNED DEFAULT NULL,
    `origin_asset_id` INT UNSIGNED DEFAULT NULL,
    `license_type` VARCHAR(32) NOT NULL DEFAULT 'private',
    `derivative_allowed` TINYINT(1) NOT NULL DEFAULT 0,
    `file_url` VARCHAR(512) NOT NULL DEFAULT '',
    `metadata_json` TEXT,
    `status` VARCHAR(16) NOT NULL DEFAULT 'active',
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`asset_id`),
    KEY `idx_creator` (`creator_participant_id`),
    KEY `idx_owner` (`owner_merchant_id`),
    KEY `idx_origin` (`origin_asset_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Creative mappings (asset -> product)
CREATE TABLE IF NOT EXISTS `?:pod_creative_mappings` (
    `mapping_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `asset_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `base_product_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `base_type` VARCHAR(32) NOT NULL DEFAULT 'blank_product',
    `factory_company_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `merchant_company_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `derivative_type` VARCHAR(32) NOT NULL DEFAULT 'original',
    `status` VARCHAR(16) NOT NULL DEFAULT 'active',
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`mapping_id`),
    KEY `idx_asset` (`asset_id`),
    KEY `idx_product` (`base_product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Creative outputs
CREATE TABLE IF NOT EXISTS `?:pod_creative_outputs` (
    `output_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `mapping_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `output_type` VARCHAR(32) NOT NULL DEFAULT '',
    `file_url` VARCHAR(512) NOT NULL DEFAULT '',
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`output_id`),
    KEY `idx_mapping` (`mapping_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Business participants (settlement beneficiaries)
CREATE TABLE IF NOT EXISTS `?:pod_business_participants` (
    `participant_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `participant_type` VARCHAR(32) NOT NULL DEFAULT '',
    `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `merchant_company_id` INT UNSIGNED DEFAULT NULL,
    `display_name` VARCHAR(255) NOT NULL DEFAULT '',
    `status` VARCHAR(16) NOT NULL DEFAULT 'active',
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`participant_id`),
    KEY `idx_user` (`user_id`),
    KEY `idx_type` (`participant_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Settlement rules
CREATE TABLE IF NOT EXISTS `?:pod_settlement_rules` (
    `rule_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `version` INT UNSIGNED NOT NULL DEFAULT 1,
    `scope` VARCHAR(64) NOT NULL DEFAULT '',
    `rules_json` TEXT NOT NULL,
    `effective_from` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` VARCHAR(16) NOT NULL DEFAULT 'active',
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`rule_id`),
    KEY `idx_scope` (`scope`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Ledger entries (immutable settlement records)
CREATE TABLE IF NOT EXISTS `?:pod_ledger_entries` (
    `entry_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `participant_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `order_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `rule_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `currency_code` CHAR(3) NOT NULL DEFAULT 'USD',
    `entry_type` VARCHAR(32) NOT NULL DEFAULT '',
    `status` VARCHAR(32) NOT NULL DEFAULT 'pending',
    `description` TEXT,
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`entry_id`),
    KEY `idx_participant` (`participant_id`),
    KEY `idx_order` (`order_id`),
    KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Designs (design records linking assets to products)
CREATE TABLE IF NOT EXISTS `?:pod_designs` (
    `design_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `designer_participant_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `merchant_company_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `base_product_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `design_name` VARCHAR(255) NOT NULL DEFAULT '',
    `design_data_json` LONGTEXT,
    `status` VARCHAR(16) NOT NULL DEFAULT 'draft',
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`design_id`),
    KEY `idx_designer` (`designer_participant_id`),
    KEY `idx_merchant` (`merchant_company_id`),
    KEY `idx_product` (`base_product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
