CREATE TABLE IF NOT EXISTS `?:pod_webhook_logs` (
    `log_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `platform` VARCHAR(32) NOT NULL DEFAULT '',
    `event_type` VARCHAR(64) NOT NULL DEFAULT '',
    `raw_payload` LONGTEXT,
    `hmac_valid` TINYINT(1) NOT NULL DEFAULT 0,
    `idempotency_key` VARCHAR(128) NOT NULL DEFAULT '',
    `processing_result` VARCHAR(32) NOT NULL DEFAULT '',
    `error_message` TEXT,
    `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`log_id`),
    KEY `idx_platform` (`platform`),
    KEY `idx_idempotency` (`idempotency_key`),
    KEY `idx_result` (`processing_result`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `?:pod_idempotency_cache` (
    `idempotency_key` VARCHAR(128) NOT NULL,
    `platform` VARCHAR(32) NOT NULL DEFAULT '',
    `result_data` TEXT,
    `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `expires_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`idempotency_key`),
    KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
