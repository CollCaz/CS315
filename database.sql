CREATE DATABASE IF NOT EXISTS inventory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE inventory;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'employee') NOT NULL
);

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    price DECIMAL(10,2) UNSIGNED NOT NULL,
    image VARCHAR(100) NOT NULL,
    category_id INT NOT NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

INSERT INTO users (username, password_hash, role) VALUES
('admin', '$2y$12$aNto0DDNEDJE2FYxQE1Ll.jxlj/oqqJGiB6NGWaRBVhCWelKlOOra', 'admin'),
('employee', '$2y$12$qGag0X81k9gDQ6bd91VkTeyhEP0el1r9cIAeQiDaj2zX7oelGZc.y', 'employee');

INSERT INTO categories (name) VALUES ('Food'), ('Electronics'), ('Stationery');
