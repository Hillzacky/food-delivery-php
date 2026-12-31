CREATE DATABASE IF NOT EXISTS pos_delivery CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pos_delivery;

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    platform VARCHAR(20) NOT NULL,
    external_id VARCHAR(100) NOT NULL,
    short_order_no VARCHAR(50) NULL,
    customer_name VARCHAR(100) DEFAULT 'Pelanggan',
    total_amount DECIMAL(12,2) DEFAULT 0,
    items_json JSON NOT NULL,
    raw_payload JSON NOT NULL,
    status ENUM('NEW', 'ACCEPTED', 'READY', 'COMPLETED', 'CANCELLED') DEFAULT 'NEW',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_platform_order (platform, external_id)
);

CREATE TABLE api_outbox (
    id INT AUTO_INCREMENT PRIMARY KEY,
    platform VARCHAR(20) NOT NULL,
    method VARCHAR(10) NOT NULL,
    endpoint VARCHAR(255) NOT NULL,
    payload JSON NULL,
    status ENUM('PENDING', 'SENT', 'FAILED') DEFAULT 'PENDING',
    attempts INT DEFAULT 0,
    last_error TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL
);

CREATE TABLE menu_mapping (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pos_sku VARCHAR(50) NOT NULL,
    item_name VARCHAR(150) NOT NULL,
    stock_qty INT DEFAULT 0,
    grabfood_item_id VARCHAR(100) NULL,
    gofood_item_id VARCHAR(100) NULL,
    shopeefood_item_id VARCHAR(100) NULL,
    UNIQUE KEY uniq_sku (pos_sku)
);

CREATE TABLE store_settings (
    id TINYINT PRIMARY KEY DEFAULT 1,
    is_panic_closed TINYINT(1) DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO store_settings (id, is_panic_closed) VALUES (1, 0);
