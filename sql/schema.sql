-- Base de données pour l'application Gestionnaire Personnel de Dépenses (Version Avancée)
-- Importez ce fichier dans une base déjà sélectionnée (phpMyAdmin > votre base > Importer).
-- En local, config/database.php crée la base gestion_depenses automatiquement.

-- Table des utilisateurs
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nom` VARCHAR(100) NOT NULL,
    `prenom` VARCHAR(100) NOT NULL,
    `email` VARCHAR(191) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `devise` VARCHAR(20) DEFAULT 'FCFA',
    `argent_depart` DECIMAL(15, 2) DEFAULT 0.00,
    `role` ENUM('user', 'admin') DEFAULT 'user',
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des catégories
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL, -- NULL = catégorie globale accessible à tous
    `nom` VARCHAR(100) NOT NULL,
    `icone` VARCHAR(50) DEFAULT '🏷️',
    `couleur` VARCHAR(20) DEFAULT '#6c757d',
    `type` ENUM('depense', 'revenu') DEFAULT 'depense',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des dépenses
CREATE TABLE IF NOT EXISTS `depenses` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `categorie_id` INT NULL,
    `montant` DECIMAL(15, 2) NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `date_depense` DATE NOT NULL,
    `moyen_paiement` VARCHAR(50) DEFAULT 'Espèces',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`categorie_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL,
    INDEX `idx_user_date` (`user_id`, `date_depense`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des revenus
CREATE TABLE IF NOT EXISTS `revenus` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `categorie_id` INT NULL,
    `source` VARCHAR(100) NOT NULL,
    `montant` DECIMAL(15, 2) NOT NULL,
    `description` VARCHAR(255) NULL,
    `date_revenu` DATE NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`categorie_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL,
    INDEX `idx_user_date_rev` (`user_id`, `date_revenu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des budgets
CREATE TABLE IF NOT EXISTS `budgets` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `categorie_id` INT NOT NULL,
    `montant` DECIMAL(15, 2) NOT NULL,
    `mois` TINYINT NOT NULL,
    `annee` SMALLINT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`categorie_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `unique_user_cat_month` (`user_id`, `categorie_id`, `mois`, `annee`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des Objectifs d'Épargne / Cagnottes
CREATE TABLE IF NOT EXISTS `objectifs_epargne` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `titre` VARCHAR(150) NOT NULL,
    `montant_cible` DECIMAL(15, 2) NOT NULL,
    `montant_actuel` DECIMAL(15, 2) DEFAULT 0.00,
    `date_cible` DATE NULL,
    `icone` VARCHAR(50) DEFAULT '🎯',
    `couleur` VARCHAR(20) DEFAULT '#2563eb',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des Transactions Récurrentes (Abonnements, Salaires, Loyer...)
CREATE TABLE IF NOT EXISTS `transactions_recurrentes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `categorie_id` INT NULL,
    `type` ENUM('depense', 'revenu') DEFAULT 'depense',
    `montant` DECIMAL(15, 2) NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `frequence` ENUM('mensuel', 'hebdomadaire', 'annuel') DEFAULT 'mensuel',
    `jour_du_mois` TINYINT DEFAULT 1,
    `moyen_paiement` VARCHAR(50) DEFAULT 'Virement',
    `actif` TINYINT(1) DEFAULT 1,
    `derniere_generation` DATE NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`categorie_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertion des catégories globales par défaut
INSERT IGNORE INTO `categories` (`id`, `user_id`, `nom`, `icone`, `couleur`, `type`) VALUES
(1, NULL, 'Alimentation', '🍔', '#e11d48', 'depense'),
(2, NULL, 'Transport', '🚕', '#0284c7', 'depense'),
(3, NULL, 'Téléphone & Internet', '📱', '#059669', 'depense'),
(4, NULL, 'Shopping & Vêtements', '🛍️', '#d946ef', 'depense'),
(5, NULL, 'Maison & Loyer', '🏠', '#f59e0b', 'depense'),
(6, NULL, 'Loisirs & Sorties', '🎮', '#8b5cf6', 'depense'),
(7, NULL, 'Santé & Pharmacie', '💊', '#10b981', 'depense'),
(8, NULL, 'Études & Formation', '🎓', '#3b82f6', 'depense'),
(9, NULL, 'Factures & Eau/Élec', '💡', '#ea580c', 'depense'),
(10, NULL, 'Famille & Enfants', '👨‍👩‍👦', '#ec4899', 'depense'),
(11, NULL, 'Épargne & Investissement', '💰', '#059669', 'depense'),
(12, NULL, 'Autres Dépenses', '📦', '#64748b', 'depense'),
(13, NULL, 'Salaire', '💼', '#059669', 'revenu'),
(14, NULL, 'Freelance & Projets', '💻', '#2563eb', 'revenu'),
(15, NULL, 'Cadeau & Prêt', '🎁', '#ec4899', 'revenu'),
(16, NULL, 'Vente', '🏷️', '#f59e0b', 'revenu'),
(17, NULL, 'Autres Revenus', '💵', '#8b5cf6', 'revenu');
