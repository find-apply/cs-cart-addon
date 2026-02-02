-- v1.0.1 — Timestamp hardening
UPDATE `?:vendor_capability`
SET `created_at` = IF(`created_at` = 0, UNIX_TIMESTAMP(), `created_at`),
    `updated_at` = UNIX_TIMESTAMP()
WHERE `created_at` = 0 OR `updated_at` = 0;
