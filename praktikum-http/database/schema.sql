CREATE DATABASE IF NOT EXISTS praktikum_http;
USE praktikum_http;

CREATE TABLE IF NOT EXISTS produk (
    id VARCHAR(50) PRIMARY KEY,
    nama VARCHAR(255) NOT NULL,
    harga INT NOT NULL,
    stok INT NOT NULL
);

INSERT INTO produk (id, nama, harga, stok) VALUES
('P001', 'Laptop ASUS', 7500000, 10),
('P002', 'Mouse Logitech', 250000, 25),
('P003', 'Keyboard Mechanical', 650000, 15),
('P004', 'Monitor LG 24 Inch', 1800000, 8),
('P005', 'Headset Gaming', 450000, 20)
ON DUPLICATE KEY UPDATE
    nama = VALUES(nama),
    harga = VALUES(harga),
    stok = VALUES(stok);
