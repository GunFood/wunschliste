-- Hochzeitswunschliste Datenbankschema
-- Erstelle zuerst die Datenbank: CREATE DATABASE wedding_wishlist CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `settings` (
  `key` VARCHAR(100) PRIMARY KEY,
  `value` TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Standardeinstellungen
INSERT INTO `settings` (`key`, `value`) VALUES
('header_image', ''),
('couple_names', 'Anna & Max'),
('wedding_date', ''),
('page_title', 'Unsere Wunschliste'),
('intro_text', 'Wir freuen uns über eure Anwesenheit – das ist das schönste Geschenk! Wer uns dennoch eine Freude machen möchte, findet hier ein paar Ideen.');

CREATE TABLE IF NOT EXISTS `items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `type` ENUM('text_block', 'wish') NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `title` VARCHAR(255) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,        -- Rich Text (HTML) für text_block oder Wunsch-Beschreibung
  `price` DECIMAL(10,2) DEFAULT NULL,     -- optional für Wünsche
  `link` VARCHAR(500) DEFAULT NULL,       -- optionaler Link
  `image` VARCHAR(255) DEFAULT NULL,      -- optionales Bild für Wünsche
  `reserved_by` VARCHAR(200) DEFAULT NULL,
  `reserved_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Standard-Admin: Benutzername "admin", Passwort "hochzeit2025" (bitte nach Installation ändern!)
-- Passwort-Hash für "hochzeit2025":
INSERT INTO `admins` (`username`, `password_hash`) VALUES
('admin', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
-- WICHTIG: Passwort nach dem ersten Login unbedingt ändern!
