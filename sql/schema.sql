-- database creation script
CREATE DATABASE IF NOT EXISTS token_generator;
USE token_generator;

DROP TABLE IF EXISTS user_upgrades, game_state, upgrades, categories, users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(20) NOT NULL UNIQUE,
  password VARCHAR(100) NOT NULL,
  role varchar(6) NOT NULL DEFAULT 'player' CHECK (role IN ('admin','player')),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE game_state (
  user_id INT PRIMARY KEY,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  tokens DOUBLE NOT NULL DEFAULT 0,
  run_generated DOUBLE NOT NULL DEFAULT 0,
  total_generated DOUBLE NOT NULL DEFAULT 0,
  rebirths INT NOT NULL DEFAULT 0,
  last_tick TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
  id TINYINT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(30) NOT NULL UNIQUE,
  effect varchar(5) NOT NULL CHECK (effect IN ('click','auto'))
);

CREATE TABLE upgrades (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id TINYINT NOT NULL,
  FOREIGN KEY (category_id) REFERENCES categories(id),
  name VARCHAR(40) NOT NULL,
  description VARCHAR(120) NOT NULL,
  base_cost INT NOT NULL CHECK (base_cost > 0),
  cost_growth DECIMAL(4,2) NOT NULL DEFAULT 1.15,
  power DOUBLE NOT NULL
);

CREATE TABLE user_upgrades (
  user_id INT NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  upgrade_id INT NOT NULL,
  FOREIGN KEY (upgrade_id) REFERENCES upgrades(id) ON DELETE CASCADE,
  level INT NOT NULL DEFAULT 0,
  total_bought INT NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id, upgrade_id)
);

INSERT INTO users (username, password, role) VALUES
  ('admin', 'admin123', 'admin'),
  ('demo',  'demo123',  'player');
INSERT INTO game_state (user_id) SELECT id FROM users;

INSERT INTO categories (name, effect) VALUES ('Clicking', 'click'), ('Generator', 'auto');

INSERT INTO upgrades (category_id, name, description, base_cost, cost_growth, power) VALUES
  (1, 'Clicking Finger', '+1 tokens per click', 15, 1.15, 1),
  (1, 'Mechanical Keyboard', '+5 tokens per click', 150, 1.20, 5),
  (1, 'Quantum Clicker', '+30 tokens per click', 2000, 1.25, 30),
  (2, 'Freelancer', '+1 tokens per second', 100, 1.15, 1),
  (2, 'Mining Rig', '+8 tokens per second', 1100, 1.15, 8),
  (2, 'Token Farm', '+47 tokens per second', 12000, 1.15, 47);
