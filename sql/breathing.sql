-- =====================================================================
-- COM6011 Mental Wellbeing App - Breathing tool (independent contribution)
-- Run ONCE in phpMyAdmin on the live database (SQL tab).
-- Replaces the placeholder breathing_sessions table (it has no data yet)
-- with admin-managed breathing patterns. Safe to re-run.
-- schema.sql and seed.sql contain the same definitions for fresh installs.
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS breathing_sessions;
DROP TABLE IF EXISTS breathing_patterns;
SET FOREIGN_KEY_CHECKS = 1;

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

-- Starter patterns (original descriptions written for this project).
INSERT INTO breathing_patterns
    (name, description, inhale_seconds, hold_in_seconds, exhale_seconds, hold_out_seconds, default_cycles)
VALUES
('Box breathing',      'Equal counts in, hold, out and hold. A steady rhythm for focus.',        4, 4, 4, 4, 5),
('4-7-8 breath',       'A long hold and slow exhale, often used to wind down before sleep.',    4, 7, 8, 0, 4),
('Longer exhale',      'Breathe out for longer than you breathe in to help the body settle.',   4, 0, 6, 0, 6),
('Even breathing',     'Slow, even breaths in and out with no holds. Good for beginners.',      5, 0, 5, 0, 6);
