-- ShopMeex marketplace foundations: Algeria delivery, moderation and commission snapshots.
-- Make a database backup first. Run this migration once in phpMyAdmin.
-- It adds columns/tables only; it does not delete or rewrite historical transactions.

CREATE TABLE IF NOT EXISTS marketplace_settings (
    setting_key VARCHAR(64) NOT NULL PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO marketplace_settings (setting_key, setting_value) VALUES
    ('commission_percent', '5'),
    ('currency', 'DZD'),
    ('country', 'DZ');

ALTER TABLE users
    ADD COLUMN is_suspended TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN wilaya_code CHAR(2) DEFAULT NULL,
    ADD KEY idx_users_wilaya_role (wilaya_code, type, is_suspended);

ALTER TABLE placed_orders
    ADD COLUMN buyer_id INT(11) DEFAULT NULL,
    ADD COLUMN billing_wilaya_code CHAR(2) DEFAULT NULL,
    ADD COLUMN delivery_method VARCHAR(32) NOT NULL DEFAULT 'yalidine_manual',
    ADD COLUMN yalidine_tracking_code VARCHAR(100) DEFAULT NULL,
    ADD COLUMN subtotal_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    ADD COLUMN commission_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    ADD COLUMN currency CHAR(3) NOT NULL DEFAULT 'DZD',
    ADD KEY idx_orders_buyer_date (buyer_id, order_date),
    ADD KEY idx_orders_wilaya_status (billing_wilaya_code, order_status);

ALTER TABLE orders_items
    ADD COLUMN unit_price DECIMAL(12,2) DEFAULT NULL,
    ADD COLUMN commission_percent DECIMAL(5,2) NOT NULL DEFAULT 5.00,
    ADD COLUMN commission_amount DECIMAL(12,2) NOT NULL DEFAULT 0;

-- Preserve a snapshot for already-recorded order lines. Historical sales totals
-- can then be estimated from today's product price; these rows remain marked by
-- their pre-existing order dates and should not be mistaken for exact old prices.
UPDATE orders_items oi
LEFT JOIN products p ON p.id = oi.product_id
SET oi.unit_price = COALESCE(oi.unit_price, p.price),
    oi.commission_amount = CASE
        WHEN oi.commission_amount = 0 THEN ROUND(COALESCE(p.price, 0) * oi.quantity * oi.commission_percent / 100, 2)
        ELSE oi.commission_amount
    END;
