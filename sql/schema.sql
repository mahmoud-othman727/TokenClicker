-- Cookie Clicker: database schema + sample data (MySQL 8 / MariaDB 10.4+)
CREATE DATABASE IF NOT EXISTS cookie_clicker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cookie_clicker;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS user_upgrades, game_state, upgrades, categories, users;
SET FOREIGN_KEY_CHECKS = 1;

-- Accounts. role decides who can open admin.php
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(20)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','player') NOT NULL DEFAULT 'player',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- One row per player: currency, rebirth count, last save time
CREATE TABLE game_state (
  user_id     INT UNSIGNED PRIMARY KEY,
  cookies     DOUBLE NOT NULL DEFAULT 0,          -- current balance
  run_baked   DOUBLE NOT NULL DEFAULT 0,          -- baked since last rebirth
  total_baked DOUBLE NOT NULL DEFAULT 0,          -- baked all-time
  rebirths    INT UNSIGNED NOT NULL DEFAULT 0,
  last_tick   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- effect = what the upgrades in this category boost
CREATE TABLE categories (
  id     TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name   VARCHAR(30) NOT NULL UNIQUE,
  effect ENUM('click','auto') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE upgrades (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id TINYINT UNSIGNED NOT NULL,
  name        VARCHAR(40)  NOT NULL,
  description VARCHAR(120) NOT NULL,
  base_cost   INT UNSIGNED NOT NULL,
  cost_growth DECIMAL(4,2) NOT NULL DEFAULT 1.15,  -- cost = base_cost * growth^level
  power       DOUBLE NOT NULL,                     -- per level: cookies/click or cookies/sec
  FOREIGN KEY (category_id) REFERENCES categories(id),
  CHECK (base_cost > 0)
) ENGINE=InnoDB;

-- level        = owned in the current run (reset by rebirth)
-- total_bought = owned across ALL runs (kept through rebirth)
CREATE TABLE user_upgrades (
  user_id      INT UNSIGNED NOT NULL,
  upgrade_id   INT UNSIGNED NOT NULL,
  level        INT UNSIGNED NOT NULL DEFAULT 0,
  total_bought INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id, upgrade_id),
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (upgrade_id) REFERENCES upgrades(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Sample data ----------
-- Passwords: admin -> admin123, demo -> demo123
INSERT INTO users (username, password_hash, role) VALUES
  ('admin', '$2y$12$qAnRD3y5zNj0pIJIDIiwjef14rc1Wx3ZfM9ag5YMSIdNpbfWWzMha', 'admin'),
  ('demo',  '$2y$12$irZe7m5.d8KoiMuNXXcC.uivOVbOOfXobx6Ts3NG.HIlQVaDWGz6.',  'player');
INSERT INTO game_state (user_id) SELECT id FROM users;

INSERT INTO categories (name, effect) VALUES ('Clicking', 'click'), ('Bakery', 'auto');

INSERT INTO upgrades (category_id, name, description, base_cost, cost_growth, power) VALUES
  (1, 'Sturdy Spatula', '+1 cookie per click',   15,    1.15, 1),
  (1, 'Rolling Pin',    '+5 cookies per click',  150,   1.20, 5),
  (1, 'Golden Gloves',  '+30 cookies per click', 2000,  1.25, 30),
  (2, 'Grandma',        '+1 cookie per second',  100,   1.15, 1),
  (2, 'Oven',           '+8 cookies per second', 1100,  1.15, 8),
  (2, 'Factory',        '+47 cookies per second',12000, 1.15, 47);
