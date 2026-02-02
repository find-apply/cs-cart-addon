-- v1.0.2 — Checkpoint support (tables already in install.sql, this is a no-op for fresh installs)
CREATE TABLE IF NOT EXISTS `?:vc_backfill_checkpoint` (
    `job_key` VARCHAR(64) NOT NULL,
    `last_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`job_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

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
