-- Weekly Message App schema
-- MySQL 5.7+/8.0+

CREATE TABLE IF NOT EXISTS authors (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_author_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  author_id INT UNSIGNED NOT NULL,
  iso_year INT NOT NULL,
  iso_week TINYINT UNSIGNED NOT NULL,
  message_text MEDIUMTEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_author_week (author_id, iso_year, iso_week),
  KEY idx_week (iso_year, iso_week),
  CONSTRAINT fk_messages_author
    FOREIGN KEY (author_id) REFERENCES authors(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(64) NOT NULL,
  setting_value TEXT NOT NULL,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings(setting_key, setting_value) VALUES
('base_url', 'https://example.com'),
('footer_text', '© lazdu.com'),
('reminder_enabled', '1'),
('reminder_weekday', '1'),  -- 1=Mon ... 7=Sun
('reminder_hour', '9'),     -- 0..23
('warnings_enabled', '1'),
('token_ttl_days', '30'),
('backup_enabled', '1'),
('backup_dom', '1'),
('backup_hour', '2'),
('backup_to_email', 'lazdu@lazdu.com');

CREATE TABLE IF NOT EXISTS link_tokens (
  token CHAR(64) NOT NULL,
  author_id INT UNSIGNED NOT NULL,
  iso_year INT NOT NULL,
  iso_week TINYINT UNSIGNED NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (token),
  KEY idx_token_author_week (author_id, iso_year, iso_week),
  CONSTRAINT fk_tokens_author
    FOREIGN KEY (author_id) REFERENCES authors(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_log (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  author_id INT UNSIGNED NOT NULL,
  iso_year INT NOT NULL,
  iso_week TINYINT UNSIGNED NOT NULL,
  email_type ENUM('weekly_reminder','daily_warning') NOT NULL,
  sent_on DATE NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_send (author_id, iso_year, iso_week, email_type, sent_on),
  CONSTRAINT fk_email_author
    FOREIGN KEY (author_id) REFERENCES authors(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Monthly SQL backup log (one per month)
CREATE TABLE IF NOT EXISTS backup_log (
  sent_month CHAR(7) NOT NULL, -- YYYY-MM
  sent_on DATE NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (sent_month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
