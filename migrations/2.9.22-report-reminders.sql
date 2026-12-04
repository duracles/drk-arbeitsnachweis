-- Idempotent: bei fehlenden automatischen DDL-Rechten manuell ausführen.
CREATE TABLE IF NOT EXISTS report_reminder_preferences (
 user_id INT PRIMARY KEY, enabled TINYINT(1) NOT NULL DEFAULT 0,
 weekday TINYINT UNSIGNED NOT NULL DEFAULT 5,
 reminder_time TIME NOT NULL DEFAULT '12:00:00',
 updated_at DATETIME NOT NULL,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS report_reminder_deliveries (
 user_id INT NOT NULL, week_start DATE NOT NULL, sent_at DATETIME NOT NULL,
 PRIMARY KEY(user_id,week_start),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
