SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS portfolio_cms
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE portfolio_cms;

CREATE TABLE IF NOT EXISTS profile (
  id TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,
  full_name VARCHAR(100) NOT NULL,
  headline VARCHAR(160) NOT NULL,
  bio_short VARCHAR(300) NOT NULL,
  bio_long TEXT NOT NULL,
  location VARCHAR(120) NOT NULL,
  email_primary VARCHAR(120) NOT NULL,
  email_secondary VARCHAR(120) NULL,
  phone VARCHAR(30) NULL,
  photo_url VARCHAR(255) NULL,
  cv_url VARCHAR(255) NULL,
  github_url VARCHAR(255) NULL,
  linkedin_url VARCHAR(255) NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS projects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE,
  status ENUM('live', 'prototype', 'in_progress', 'completed') NOT NULL DEFAULT 'prototype',
  role VARCHAR(100) NOT NULL,
  summary VARCHAR(255) NOT NULL,
  description TEXT NULL,
  period_label VARCHAR(50) NULL,
  thumbnail_url VARCHAR(255) NULL,
  live_url VARCHAR(255) NULL,
  repo_url VARCHAR(255) NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS project_highlights (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id INT UNSIGNED NOT NULL,
  label VARCHAR(80) NOT NULL,
  details VARCHAR(300) NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_highlights_project
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS skills (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  category ENUM('Languages', 'Web & Mobile', 'Databases & DevOps', 'Tools & Concepts') NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS project_skills (
  project_id INT UNSIGNED NOT NULL,
  skill_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (project_id, skill_id),
  CONSTRAINT fk_ps_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_ps_skill FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS experiences (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(120) NOT NULL,
  organization VARCHAR(150) NOT NULL,
  location VARCHAR(120) NULL,
  type ENUM('ojt', 'work', 'venture', 'leadership') NOT NULL,
  period_label VARCHAR(60) NOT NULL,
  description TEXT NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS education (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  degree_or_track VARCHAR(150) NOT NULL,
  institution VARCHAR(150) NOT NULL,
  location VARCHAR(120) NULL,
  period_label VARCHAR(60) NOT NULL,
  notes VARCHAR(200) NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS certifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  issuer VARCHAR(120) NOT NULL,
  year_label VARCHAR(20) NOT NULL,
  credential_url VARCHAR(255) NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sender_name VARCHAR(100) NOT NULL,
  sender_email VARCHAR(120) NOT NULL,
  subject VARCHAR(150) NULL,
  message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS admin_users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(60) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bearer tokens issued by POST /api/auth/login (only a SHA-256 hash is stored)
CREATE TABLE IF NOT EXISTS api_tokens (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_tokens_admin FOREIGN KEY (admin_id) REFERENCES admin_users(id) ON DELETE CASCADE
);

-- Recent failed logins and contact messages per IP; old rows are removed automatically
CREATE TABLE IF NOT EXISTS rate_limits (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  action VARCHAR(20) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_rate_limits (action, ip, created_at)
);

-- Upgrade databases created before the 'completed' status existed
ALTER TABLE projects
  MODIFY status ENUM('live', 'prototype', 'in_progress', 'completed') NOT NULL DEFAULT 'prototype';
