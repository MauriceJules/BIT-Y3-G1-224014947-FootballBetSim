-- Online Football Betting Simulation — schema (MySQL 5.7+/8, MariaDB 10.3+)
-- Student: UWIZEYIMANA Jules Maurice (224014947)
-- Run:  mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS football_sim
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE football_sim;

DROP TABLE IF EXISTS leaderboard;
DROP TABLE IF EXISTS predictions;
DROP TABLE IF EXISTS matches;
DROP TABLE IF EXISTS users;

-- 1) users ---------------------------------------------------------------
CREATE TABLE users (
  user_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(24)  NOT NULL,
  email         VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,            -- password_hash() output
  role          ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- 2) matches -------------------------------------------------------------
CREATE TABLE matches (
  match_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  home_team   VARCHAR(50)  NOT NULL,
  away_team   VARCHAR(50)  NOT NULL,
  match_date  DATETIME     NOT NULL,
  home_score  TINYINT UNSIGNED NULL,
  away_score  TINYINT UNSIGNED NULL,
  status      ENUM('scheduled','finished') NOT NULL DEFAULT 'scheduled',
  PRIMARY KEY (match_id),
  KEY idx_matches_date (match_date),
  CONSTRAINT chk_teams_differ CHECK (home_team <> away_team)
) ENGINE=InnoDB;

-- 3) predictions (user x match) -------------------------------------------
CREATE TABLE predictions (
  prediction_id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  match_id          INT UNSIGNED NOT NULL,
  user_id           INT UNSIGNED NOT NULL,
  predicted_outcome ENUM('home','draw','away') NOT NULL,
  points            TINYINT UNSIGNED NOT NULL DEFAULT 0,
  submitted_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (prediction_id),
  UNIQUE KEY uq_prediction_user_match (user_id, match_id),   -- one pick per user per match
  KEY idx_predictions_match (match_id),
  CONSTRAINT fk_pred_match FOREIGN KEY (match_id) REFERENCES matches(match_id) ON DELETE CASCADE,
  CONSTRAINT fk_pred_user  FOREIGN KEY (user_id)  REFERENCES users(user_id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4) leaderboard (one row per user) ---------------------------------------
-- total_points is a cached aggregate of predictions.points, maintained by the app
-- whenever a result is recorded (required by the assignment's entity list).
CREATE TABLE leaderboard (
  board_id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED NOT NULL,
  total_points INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (board_id),
  UNIQUE KEY uq_leaderboard_user (user_id),
  CONSTRAINT fk_board_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;
