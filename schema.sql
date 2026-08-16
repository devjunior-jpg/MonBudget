CREATE DATABASE IF NOT EXISTS `budget_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `budget_db`;

-- Table des utilisateurs
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `currency` VARCHAR(10) DEFAULT 'FCFA',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Table des catégories
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT DEFAULT NULL, -- NULL signifie catégorie système/par défaut
    `name` VARCHAR(50) NOT NULL,
    `type` ENUM('income', 'expense') NOT NULL,
    `icon` VARCHAR(50) DEFAULT 'bi-tag', -- Optionnel: icône Bootstrap/FontAwesome
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Table des transactions
CREATE TABLE IF NOT EXISTS `transactions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `category_id` INT NOT NULL,
    `type` ENUM('income', 'expense') NOT NULL,
    `amount` DECIMAL(12, 2) NOT NULL,
    `description` VARCHAR(255) NULL,
    `transaction_date` DATE NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Données de test / Catégories par défaut
INSERT INTO `categories` (`user_id`, `name`, `type`, `icon`) VALUES
(NULL, 'Salaire', 'income', 'bi-wallet2'),
(NULL, 'Freelance', 'income', 'bi-laptop'),
(NULL, 'Alimentation', 'expense', 'bi-cart'),
(NULL, 'Transport', 'expense', 'bi-bus-front'),
(NULL, 'Logement & Charges', 'expense', 'bi-house'),
(NULL, 'Loisirs & Sorties', 'expense', 'bi-controller'),
(NULL, 'Santé', 'expense', 'bi-heart-pulse');