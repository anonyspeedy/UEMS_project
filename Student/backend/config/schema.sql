-- ============================================================
--  University Event Management System — Database Schema
--  Run this file once:  mysql -u root -p < schema.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS uni_events
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE uni_events;

-- ── Users ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120)  NOT NULL,
    email       VARCHAR(150)  NOT NULL UNIQUE,
    password    VARCHAR(255)  NOT NULL,          -- bcrypt hash
    role        ENUM('student','faculty_advisor','admin') NOT NULL DEFAULT 'student',
    department  VARCHAR(100)  DEFAULT NULL,
    status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    is_rep      TINYINT(1)    NOT NULL DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reset_token VARCHAR(255) DEFAULT NULL,
    reset_token_expiry DATETIME DEFAULT NULL
);

-- ── Events (proposals) ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS events (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    title            VARCHAR(200) NOT NULL,
    description      TEXT,
    category         VARCHAR(80)  DEFAULT 'General',
    date             DATE         NOT NULL,
    time             TIME         DEFAULT '09:00:00',
    location         VARCHAR(200) DEFAULT '',
    expected_size    INT          DEFAULT 0,
    organizer_id     INT          NOT NULL,        -- FK → users.id (student)
    faculty_advisor  VARCHAR(120) DEFAULT '',      -- free-text name
    advisor_id       INT          DEFAULT NULL,    -- FK → users.id (faculty)
    status           ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    rejection_reason TEXT         DEFAULT NULL,
    updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (organizer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (advisor_id)   REFERENCES users(id) ON DELETE SET NULL
);

-- ── Event Registrations ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS registrations (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    event_id   INT NOT NULL,
    user_id    INT NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_reg (event_id, user_id),
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
);

-- ── System Logs ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS system_logs (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          DEFAULT NULL,
    role       VARCHAR(50)  DEFAULT 'system',
    action     VARCHAR(100) NOT NULL,
    description TEXT,
    level      ENUM('info','warn','error') NOT NULL DEFAULT 'info',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ── Seed: Default Admin Account ──────────────────────────────
-- Password: Admin@1234  (bcrypt hash below)
INSERT IGNORE INTO users (name, email, password, role, department) VALUES
('System Admin',        'admin@uni.edu',        '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',           'IT Department'),
('Dr. Alem',            'alem@fac.uni.edu',     '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'faculty_advisor',  'Engineering'),
('Abebe Kebede',        'abebe@std.uni.edu',    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student',          'Computer Science');
-- Default password for all seed accounts: password

-- ── Seed: Sample Events ──────────────────────────────────────
INSERT IGNORE INTO events (title, description, category, date, location, expected_size, organizer_id, faculty_advisor, advisor_id, status) VALUES
('Annual Tech Talk',     'A seminar on modern web development and AI.', 'Technology', '2026-10-15', 'Main Hall D',    150, 3, 'Dr. Alem', 2, 'pending'),
('Cultural Festival',    'Multi-day festival celebrating diverse cultures.','Cultural',  '2026-11-02', 'Campus Ground', 500, 3, 'Dr. Alem', 2, 'approved'),
('Career Fair Prep Talk','Helping students prepare for the annual career fair.','Career','2026-10-12','Lecture Room 3', 80, 3, 'Dr. Alem', 2, 'approved');

-- ── Careers / Remote Jobs ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS careers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    external_id VARCHAR(100) DEFAULT NULL,
    title VARCHAR(255) NOT NULL,
    company VARCHAR(255) DEFAULT NULL,
    source VARCHAR(255) DEFAULT NULL,
    category VARCHAR(100) DEFAULT NULL,
    posted_at DATETIME DEFAULT NULL,
    link TEXT,
    raw JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY ux_careers_source_external (source, external_id)
);

-- ── Scholarships ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS scholarships (
    id INT AUTO_INCREMENT PRIMARY KEY,
    external_id VARCHAR(100) DEFAULT NULL,
    title VARCHAR(255) NOT NULL,
    source VARCHAR(255) DEFAULT NULL,
    tag VARCHAR(100) DEFAULT NULL,
    posted_at DATETIME DEFAULT NULL,
    link TEXT,
    raw JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY ux_scholarships_source_external (source, external_id)
);
