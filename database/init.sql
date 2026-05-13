-- =============================================
-- SERA BOOSTER - Database Schema
-- assets/backend/database/init.sql
-- Made by Andhika Pratama Putra
-- =============================================

PRAGMA journal_mode = WAL;
PRAGMA foreign_keys = ON;

-- ===== USERS TABLE =====
CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    username      TEXT    NOT NULL UNIQUE,
    password      TEXT    NOT NULL,
    token         TEXT    DEFAULT NULL,
    created_at    DATETIME DEFAULT (datetime('now','localtime')),
    expire_date   DATETIME NOT NULL,
    duration_days INTEGER NOT NULL DEFAULT 7,
    is_banned     INTEGER DEFAULT 0,
    ban_reason    TEXT    DEFAULT NULL,
    ban_until     DATETIME DEFAULT NULL,
    ban_permanent INTEGER DEFAULT 0,
    last_login    DATETIME DEFAULT NULL,
    device_id     TEXT    DEFAULT NULL,
    notes         TEXT    DEFAULT NULL
);

-- ===== ADMINS TABLE =====
CREATE TABLE IF NOT EXISTS admins (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    username   TEXT NOT NULL UNIQUE,
    password   TEXT NOT NULL,
    created_at DATETIME DEFAULT (datetime('now','localtime')),
    last_login DATETIME DEFAULT NULL
);

-- ===== APP STATUS TABLE =====
CREATE TABLE IF NOT EXISTS app_status (
    id          INTEGER PRIMARY KEY,
    status      TEXT NOT NULL DEFAULT 'active',
    message     TEXT DEFAULT NULL,
    app_version TEXT DEFAULT NULL,
    updated_at  DATETIME DEFAULT (datetime('now','localtime'))
);

-- ===== REDEEM CODES TABLE =====
CREATE TABLE IF NOT EXISTS redeem_codes (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    code         TEXT NOT NULL UNIQUE,
    days         INTEGER NOT NULL DEFAULT 7,
    max_uses     INTEGER NOT NULL DEFAULT 1,
    used_count   INTEGER DEFAULT 0,
    status       TEXT DEFAULT 'available',
    created_at   DATETIME DEFAULT (datetime('now','localtime')),
    expire_at    DATETIME DEFAULT NULL,
    created_by   TEXT DEFAULT 'admin',
    notes        TEXT DEFAULT NULL
);

-- ===== REDEEM LOG TABLE =====
CREATE TABLE IF NOT EXISTS redeem_log (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    username   TEXT NOT NULL,
    code       TEXT NOT NULL,
    days       INTEGER NOT NULL,
    redeemed_at DATETIME DEFAULT (datetime('now','localtime')),
    ip         TEXT DEFAULT NULL
);

-- ===== LOGIN LOG TABLE =====
CREATE TABLE IF NOT EXISTS login_log (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    username   TEXT NOT NULL,
    status     TEXT NOT NULL,
    ip         TEXT DEFAULT NULL,
    device_id  TEXT DEFAULT NULL,
    message    TEXT DEFAULT NULL,
    logged_at  DATETIME DEFAULT (datetime('now','localtime'))
);

-- ===== BAN LOG TABLE =====
CREATE TABLE IF NOT EXISTS ban_log (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    username   TEXT NOT NULL,
    action     TEXT NOT NULL,
    reason     TEXT DEFAULT NULL,
    admin      TEXT DEFAULT 'SERAMIN',
    logged_at  DATETIME DEFAULT (datetime('now','localtime'))
);

-- ===== WARNINGS TABLE =====
CREATE TABLE IF NOT EXISTS warnings (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    target      TEXT DEFAULT 'all',
    message     TEXT NOT NULL,
    level       TEXT DEFAULT 'info',
    is_active   INTEGER DEFAULT 1,
    created_at  DATETIME DEFAULT (datetime('now','localtime')),
    created_by  TEXT DEFAULT 'SERAMIN'
);

-- ===== ADMIN LOG TABLE =====
CREATE TABLE IF NOT EXISTS admin_log (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    admin      TEXT NOT NULL,
    action     TEXT NOT NULL,
    target     TEXT DEFAULT NULL,
    details    TEXT DEFAULT NULL,
    logged_at  DATETIME DEFAULT (datetime('now','localtime')),
    ip         TEXT DEFAULT NULL
);

-- ===== ERROR LOG TABLE =====
CREATE TABLE IF NOT EXISTS error_log (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    source     TEXT DEFAULT NULL,
    message    TEXT NOT NULL,
    logged_at  DATETIME DEFAULT (datetime('now','localtime'))
);

-- ===== DEFAULT DATA =====

-- Default admin (password: MINSERA616, hashed with SHA-256)
-- In PHP: password_hash('MINSERA616', PASSWORD_BCRYPT)
INSERT OR IGNORE INTO admins (username, password)
VALUES ('SERAMIN', '$2y$10$defaulthashwillbereplacedbyphp');

-- App status (default active)
INSERT OR IGNORE INTO app_status (id, status, message)
VALUES (1, 'active', NULL);

-- Sample redeem codes
INSERT OR IGNORE INTO redeem_codes (code, days, max_uses, status)
VALUES
    ('SERA-TRIAL', 1, 10, 'available'),
    ('SERA-7DAYS', 7, 1, 'available'),
    ('SERA-30DAY', 30, 1, 'available');
