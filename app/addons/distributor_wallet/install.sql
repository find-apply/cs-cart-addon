CREATE TABLE IF NOT EXISTS `?:pod_distributor_wallets` (
    `wallet_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `distributor_id` INT UNSIGNED NOT NULL,
    `balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `currency_code` CHAR(3) NOT NULL DEFAULT 'USD',
    `status` VARCHAR(16) NOT NULL DEFAULT 'active',
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`wallet_id`),
    UNIQUE KEY `uk_distributor` (`distributor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `?:pod_wallet_transactions` (
    `transaction_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `wallet_id` INT UNSIGNED NOT NULL,
    `order_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `transaction_type` VARCHAR(32) NOT NULL DEFAULT '',
    `amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `before_balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `after_balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `currency_code` CHAR(3) NOT NULL DEFAULT 'USD',
    `reference_id` VARCHAR(128) NOT NULL DEFAULT '',
    `description` TEXT,
    `status` VARCHAR(16) NOT NULL DEFAULT 'completed',
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`transaction_id`),
    KEY `idx_wallet` (`wallet_id`),
    KEY `idx_order` (`order_id`),
    KEY `idx_type` (`transaction_type`),
    KEY `idx_reference` (`reference_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
