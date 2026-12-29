-- Run ONCE on an existing ijts_db (keeps your data). Fresh installs: use schema.sql only.
USE ijts_db;
ALTER TABLE users ADD personal_email VARCHAR(120) NULL AFTER email,
  MODIFY status ENUM('Active','Inactive','Pending') NOT NULL DEFAULT 'Active';
CREATE TABLE email_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  recipient VARCHAR(120) NOT NULL,
  body TEXT NOT NULL,
  status VARCHAR(10) NOT NULL,
  error VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;
