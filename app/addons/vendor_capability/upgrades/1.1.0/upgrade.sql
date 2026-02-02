-- v1.1.0 — Item-level fulfillment (Phase-2)
CREATE TABLE IF NOT EXISTS `?:vc_order_item_ext` (
    `item_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `fulfiller_vendor_id` INT UNSIGNED NOT NULL,
    `fulfill_status` VARCHAR(32) DEFAULT 'WAITING',
    KEY `idx_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
