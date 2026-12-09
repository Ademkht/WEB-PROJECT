-- Gestionnaire d'événements universitaires : schéma MariaDB 10.4+ (XAMPP), utf8mb4, 3NF
-- Exécution : phpMyAdmin (onglet Importer) ou  mysql -u root < db/schema.sql
CREATE DATABASE IF NOT EXISTS events_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE events_manager;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS logs;
DROP TABLE IF EXISTS registrations;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom           VARCHAR(100) NOT NULL,
    email         VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,                 -- résultat de password_hash(), jamais le mot de passe
    role          ENUM('student', 'admin') NOT NULL DEFAULT 'student',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom VARCHAR(60) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE events (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    categorie_id INT UNSIGNED NOT NULL,
    titre        VARCHAR(150) NOT NULL,
    description  TEXT NOT NULL,
    lieu         VARCHAR(120) NOT NULL,
    date_debut   DATETIME NOT NULL,
    date_fin     DATETIME NOT NULL,
    capacite     SMALLINT UNSIGNED NOT NULL,             -- nombre de places
    statut       ENUM('brouillon', 'publie', 'annule') NOT NULL DEFAULT 'brouillon',
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_events_date (date_debut),
    KEY idx_events_categorie (categorie_id),
    CONSTRAINT fk_events_categorie FOREIGN KEY (categorie_id) REFERENCES categories (id),
    CONSTRAINT ck_events_dates CHECK (date_fin >= date_debut),
    CONSTRAINT ck_events_capacite CHECK (capacite > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE registrations (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    event_id   INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_registration (user_id, event_id),      -- une seule inscription par étudiant et par événement
    KEY idx_registrations_event (event_id),
    CONSTRAINT fk_registrations_user  FOREIGN KEY (user_id)  REFERENCES users (id)  ON DELETE CASCADE,
    CONSTRAINT fk_registrations_event FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE logs (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    level      ENUM('INFO', 'WARNING', 'ERROR') NOT NULL,
    message    VARCHAR(255) NOT NULL,
    context    TEXT NULL,                                -- données complémentaires au format JSON
    user_id    INT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_logs_created (created_at),
    CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
