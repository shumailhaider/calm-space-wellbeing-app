-- =====================================================================
-- COM6011 Mental Wellbeing App - Database schema
-- Run this in phpMyAdmin (SQL tab) with your app database selected.
-- Safe to re-run: tables are dropped in dependency order first.
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS breathing_sessions;
DROP TABLE IF EXISTS breathing_patterns;
DROP TABLE IF EXISTS diary_entries;
DROP TABLE IF EXISTS activities;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- users: registered accounts. role decides access to /admin/.
-- password_hash stores the output of PHP password_hash(), never plain text.
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username      VARCHAR(50)  NOT NULL,
    email         VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- categories: groups of activities (e.g. Mindfulness, Sleep).
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(80)  NOT NULL,
    description TEXT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- activities: the wellbeing content managed by admins.
-- ON DELETE RESTRICT: a category cannot be deleted while activities use it.
-- is_published lets an admin hide an activity without deleting it.
-- ---------------------------------------------------------------------
CREATE TABLE activities (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id      INT UNSIGNED NOT NULL,
    title            VARCHAR(120) NOT NULL,
    summary          VARCHAR(255) NOT NULL,
    description      TEXT NOT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    image_path       VARCHAR(255) NULL,   -- local file under assets/images/ only
    video_url        VARCHAR(255) NULL,   -- CDN embed (e.g. YouTube) allowed by brief
    external_link    VARCHAR(255) NULL,   -- off-site info source (link only)
    is_published     TINYINT(1) NOT NULL DEFAULT 1,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_activities_category (category_id),
    CONSTRAINT fk_activities_category
        FOREIGN KEY (category_id) REFERENCES categories (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- diary_entries: each user's plan/diary.
-- user deleted   -> their entries go too (CASCADE).
-- activity deleted -> entry survives as a free-text note (SET NULL).
-- ---------------------------------------------------------------------
CREATE TABLE diary_entries (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED NOT NULL,
    activity_id  INT UNSIGNED NULL,
    planned_date DATE NOT NULL,
    status       ENUM('planned', 'done', 'skipped') NOT NULL DEFAULT 'planned',
    notes        TEXT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_diary_user_date (user_id, planned_date),
    CONSTRAINT fk_diary_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_diary_activity
        FOREIGN KEY (activity_id) REFERENCES activities (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- breathing_patterns: managed by admins. Each phase length is in seconds;
-- a hold of 0 means that phase is skipped.
-- is_active lets an admin hide a pattern that already has sessions.
-- ---------------------------------------------------------------------
CREATE TABLE breathing_patterns (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name             VARCHAR(60)  NOT NULL,
    description      VARCHAR(255) NULL,
    inhale_seconds   TINYINT UNSIGNED NOT NULL,
    hold_in_seconds  TINYINT UNSIGNED NOT NULL DEFAULT 0,
    exhale_seconds   TINYINT UNSIGNED NOT NULL,
    hold_out_seconds TINYINT UNSIGNED NOT NULL DEFAULT 0,
    default_cycles   TINYINT UNSIGNED NOT NULL DEFAULT 5,
    is_active        TINYINT(1) NOT NULL DEFAULT 1,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_breathing_patterns_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- breathing_sessions: one row per session a logged-in user completes.
-- duration_seconds is calculated by the server from the pattern, not
-- trusted from the browser.
-- user deleted    -> their sessions go too (CASCADE).
-- pattern deleted -> blocked while sessions use it (RESTRICT).
-- ---------------------------------------------------------------------
CREATE TABLE breathing_sessions (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id          INT UNSIGNED NOT NULL,
    pattern_id       INT UNSIGNED NOT NULL,
    cycles_completed SMALLINT UNSIGNED NOT NULL,
    duration_seconds SMALLINT UNSIGNED NOT NULL,
    completed_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_breathing_user_date (user_id, completed_at),
    KEY idx_breathing_pattern (pattern_id),
    CONSTRAINT fk_breathing_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_breathing_pattern
        FOREIGN KEY (pattern_id) REFERENCES breathing_patterns (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
