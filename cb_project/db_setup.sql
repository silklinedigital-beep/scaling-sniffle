-- =============================================================
-- Cognitive Blueprint™ Database Schema
-- Run this once on your Hostinger MySQL database
-- =============================================================

CREATE TABLE IF NOT EXISTS users (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  first_name       VARCHAR(100)  NOT NULL,
  last_name        VARCHAR(100)  NOT NULL,
  email            VARCHAR(255)  NOT NULL UNIQUE,
  password_hash    VARCHAR(255)  NOT NULL,
  is_verified      TINYINT(1)    DEFAULT 0,
  verify_token     VARCHAR(64)   DEFAULT NULL,
  token_expires    DATETIME      DEFAULT NULL,
  created_at       DATETIME      DEFAULT CURRENT_TIMESTAMP,
  last_login       DATETIME      DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS assessment_results (
  id                    INT AUTO_INCREMENT PRIMARY KEY,
  user_id               INT          NOT NULL,
  primary_style         VARCHAR(50)  NOT NULL,
  secondary_style       VARCHAR(50)  NOT NULL,
  dominance_clarity     DECIMAL(5,2) DEFAULT 0,
  ordered_scores        JSON,          -- array of [style, score] pairs
  raw_answers           JSON,          -- { q1: "architect", q2: "catalyst", ... }
  profile_payload       JSON,          -- full profile object sent to Render.com
  cheatsheet_path       VARCHAR(500)  DEFAULT NULL,   -- relative path to saved PDF
  cheatsheet_saved_at   DATETIME      DEFAULT NULL,
  completed_at          DATETIME      DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
  id                    INT AUTO_INCREMENT PRIMARY KEY,
  user_id               INT          NOT NULL,
  result_id             INT          NOT NULL,
  stripe_session_id     VARCHAR(255) UNIQUE DEFAULT NULL,
  stripe_payment_intent VARCHAR(255)        DEFAULT NULL,
  amount_paid           INT          DEFAULT 0,   -- in cents (e.g. 4900 = $49.00)
  currency              VARCHAR(10)  DEFAULT 'usd',
  status                ENUM('pending','paid','fulfilled','failed') DEFAULT 'pending',
  created_at            DATETIME     DEFAULT CURRENT_TIMESTAMP,
  paid_at               DATETIME     DEFAULT NULL,
  FOREIGN KEY (user_id)   REFERENCES users(id)               ON DELETE CASCADE,
  FOREIGN KEY (result_id) REFERENCES assessment_results(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS report_deliveries (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  order_id       INT          NOT NULL,
  report_path    VARCHAR(500) DEFAULT NULL,   -- relative path to saved deep-dive PDF
  email_sent     TINYINT(1)   DEFAULT 0,
  email_sent_at  DATETIME     DEFAULT NULL,
  created_at     DATETIME     DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Admin user (change password before deploying)
-- Password: Admin@CB2026  →  run this after setup or change via admin panel
-- INSERT INTO admin_users (username, password_hash) VALUES ('melissa', '$2y$12$...');

-- Indexes for performance
CREATE INDEX idx_results_user ON assessment_results(user_id);
CREATE INDEX idx_orders_session ON orders(stripe_session_id);
CREATE INDEX idx_orders_user ON orders(user_id);
