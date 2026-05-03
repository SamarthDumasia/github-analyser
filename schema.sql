-- GitHub Profile Analyzer Dashboard
-- Database Schema
-- Run: mysql -u root -p < schema.sql

CREATE DATABASE IF NOT EXISTS `github_analyzer`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `github_analyzer`;

-- -------------------------------------------------------
-- Table: favorites
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `favorites` (
  `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `github_username` VARCHAR(100)    NOT NULL,
  `avatar_url`      VARCHAR(512)    NOT NULL DEFAULT '',
  `display_name`    VARCHAR(255)    NOT NULL DEFAULT '',
  `bio`             TEXT,
  `public_repos`    INT UNSIGNED    NOT NULL DEFAULT 0,
  `followers`       INT UNSIGNED    NOT NULL DEFAULT 0,
  `following`       INT UNSIGNED    NOT NULL DEFAULT 0,
  `saved_at`        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_github_username` (`github_username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------
-- Table: search_history  (optional, useful for autocomplete)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS `search_history` (
  `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `github_username` VARCHAR(100)    NOT NULL,
  `searched_at`     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_username` (`github_username`),
  KEY `idx_searched_at` (`searched_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
