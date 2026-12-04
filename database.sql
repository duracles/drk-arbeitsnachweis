CREATE TABLE IF NOT EXISTS roles(id INT AUTO_INCREMENT PRIMARY KEY,role_key VARCHAR(40) UNIQUE,role_name VARCHAR(100));
INSERT IGNORE INTO roles(role_key,role_name) VALUES('admin','Administrator'),('supervisor','Ausbilder'),('participant','Teilnehmende Person');
CREATE TABLE IF NOT EXISTS cohorts(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(120) NOT NULL,start_date DATE NULL,end_date DATE NULL,active TINYINT(1) DEFAULT 1,invited_at DATETIME NULL,activated_at DATETIME NULL,created_at DATETIME NOT NULL);
CREATE TABLE IF NOT EXISTS users(id INT AUTO_INCREMENT PRIMARY KEY,first_name VARCHAR(100),last_name VARCHAR(100),email VARCHAR(190) UNIQUE,password_hash VARCHAR(255),weekly_minutes INT DEFAULT 2400,cohort_id INT NULL,supervisor_id INT NULL,active TINYINT(1) DEFAULT 1,invited_at DATETIME NULL,activated_at DATETIME NULL,last_login_at DATETIME NULL,created_at DATETIME NOT NULL,FOREIGN KEY(cohort_id) REFERENCES cohorts(id) ON DELETE SET NULL,FOREIGN KEY(supervisor_id) REFERENCES users(id) ON DELETE SET NULL);


CREATE TABLE IF NOT EXISTS account_activation_tokens(
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_activation_user(user_id),
    INDEX idx_activation_expires(expires_at),
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS password_reset_tokens(
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    request_ip VARCHAR(64) NULL,
    INDEX idx_password_reset_user(user_id),
    INDEX idx_password_reset_expires(expires_at),
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS remember_login_tokens(
    selector CHAR(32) PRIMARY KEY,
    user_id INT NOT NULL,
    validator_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL,
    last_used_at DATETIME NULL,
    INDEX idx_remember_user(user_id),
    INDEX idx_remember_expires(expires_at),
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS user_supervisors(
    participant_id INT NOT NULL,
    supervisor_id INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(participant_id,supervisor_id),
    CONSTRAINT fk_user_supervisors_participant FOREIGN KEY(participant_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_supervisors_supervisor FOREIGN KEY(supervisor_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS user_roles(user_id INT,role_id INT,PRIMARY KEY(user_id,role_id),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(role_id) REFERENCES roles(id) ON DELETE CASCADE);
CREATE TABLE IF NOT EXISTS categories(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(120),description TEXT NULL,color VARCHAR(20) DEFAULT '#002d55',active TINYINT(1) DEFAULT 1,sort_order INT DEFAULT 0,created_at DATETIME NOT NULL);
INSERT INTO categories(name,description,color,active,sort_order,created_at) SELECT * FROM (SELECT 'Ausbildung','Ausbildungs- und Lerninhalte','#e60005',1,10,NOW()) x WHERE NOT EXISTS(SELECT 1 FROM categories);
INSERT INTO categories(name,description,color,active,sort_order,created_at) SELECT 'Verwaltung','Verwaltungsarbeiten','#002d55',1,20,NOW() WHERE NOT EXISTS(SELECT 1 FROM categories WHERE name='Verwaltung');
INSERT INTO categories(name,description,color,active,sort_order,created_at) SELECT 'Organisation','Planung und Organisation','#698caf',1,30,NOW() WHERE NOT EXISTS(SELECT 1 FROM categories WHERE name='Organisation');

CREATE TABLE IF NOT EXISTS planned_activities(
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    participant_id INT NOT NULL,
    planned_date DATE NULL,
    activity_type ENUM('planned','pool') NOT NULL DEFAULT 'planned',
    keep_in_pool TINYINT(1) NOT NULL DEFAULT 1,
    pool_completed_at DATETIME NULL,
    title VARCHAR(190) NOT NULL,
    description TEXT NULL,
    category_id INT NULL,
    estimated_effort VARCHAR(190) NULL,
    recurrence_series_id CHAR(32) NULL,
    created_by INT NOT NULL,
    updated_by INT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    INDEX idx_planned_activities_participant_date(participant_id,planned_date),
    INDEX idx_planned_activities_pool(participant_id,activity_type,pool_completed_at),
    INDEX idx_planned_activities_recurrence(recurrence_series_id),
    FOREIGN KEY(participant_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(updated_by) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS weekly_reports(id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,cohort_id INT NULL,iso_year INT NOT NULL,calendar_week INT NOT NULL,week_start DATE NOT NULL,week_end DATE NOT NULL,target_minutes INT DEFAULT 0,actual_minutes INT DEFAULT 0,status ENUM('open','submitted','revision','approved') DEFAULT 'open',submitted_at DATETIME NULL,reviewed_at DATETIME NULL,reviewed_by INT NULL,locked_at DATETIME NULL,created_at DATETIME NOT NULL,updated_at DATETIME NOT NULL,UNIQUE(user_id,iso_year,calendar_week),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(cohort_id) REFERENCES cohorts(id) ON DELETE SET NULL,FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL);
CREATE TABLE IF NOT EXISTS work_entries(id INT AUTO_INCREMENT PRIMARY KEY,weekly_report_id INT NOT NULL,planned_activity_id INT NULL,work_date DATE NOT NULL,category_id INT NOT NULL,description TEXT NOT NULL,duration_minutes INT NOT NULL,notes TEXT NULL,created_at DATETIME NOT NULL,updated_at DATETIME NOT NULL,INDEX idx_work_entries_planned_activity(planned_activity_id),FOREIGN KEY(weekly_report_id) REFERENCES weekly_reports(id) ON DELETE CASCADE,FOREIGN KEY(category_id) REFERENCES categories(id));
CREATE TABLE IF NOT EXISTS report_comments(id INT AUTO_INCREMENT PRIMARY KEY,weekly_report_id INT NOT NULL,author_user_id INT NOT NULL,comment_text TEXT NOT NULL,visibility ENUM('internal','visible') DEFAULT 'visible',created_at DATETIME NOT NULL,FOREIGN KEY(weekly_report_id) REFERENCES weekly_reports(id) ON DELETE CASCADE,FOREIGN KEY(author_user_id) REFERENCES users(id));
CREATE TABLE IF NOT EXISTS report_status_history(id INT AUTO_INCREMENT PRIMARY KEY,weekly_report_id INT NOT NULL,user_id INT NULL,old_status VARCHAR(30),new_status VARCHAR(30),note TEXT NULL,created_at DATETIME NOT NULL,FOREIGN KEY(weekly_report_id) REFERENCES weekly_reports(id) ON DELETE CASCADE,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL);
CREATE TABLE IF NOT EXISTS settings(setting_key VARCHAR(120) PRIMARY KEY,setting_value TEXT NULL);
INSERT IGNORE INTO settings(setting_key,setting_value) VALUES('organization_name','DRK Musterverband'),('reminder_enabled','0'),('mail_enabled','0'),('mail_event_activation','1'),('mail_event_password_reset','1'),('mail_event_submission','1'),('mail_event_revision','1'),('mail_event_approval','1'),('mail_event_comment','1');
CREATE TABLE IF NOT EXISTS audit_log(id BIGINT AUTO_INCREMENT PRIMARY KEY,user_id INT NULL,action VARCHAR(120),entity VARCHAR(80) NULL,entity_id INT NULL,details TEXT NULL,ip_address VARCHAR(64) NULL,created_at DATETIME NOT NULL,INDEX(created_at),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL);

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

CREATE TABLE IF NOT EXISTS mail_log(id BIGINT AUTO_INCREMENT PRIMARY KEY,recipient VARCHAR(190) NOT NULL,subject VARCHAR(255) NOT NULL,event_key VARCHAR(80) NULL,status ENUM('sent','failed') NOT NULL,error_message TEXT NULL,created_at DATETIME NOT NULL,INDEX(created_at),INDEX(status));


CREATE TABLE IF NOT EXISTS activity_requests(
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(190) NOT NULL,
    category_id INT NOT NULL,
    description TEXT NOT NULL,
    is_recurring TINYINT(1) NOT NULL DEFAULT 0,
    estimated_effort VARCHAR(190) NOT NULL,
    benefit TEXT NOT NULL,
    instructor_contact TEXT NOT NULL,
    status ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
    assigned_participant_id INT NULL,
    planned_activity_id BIGINT NULL,
    reviewed_by INT NULL,
    reviewed_at DATETIME NULL,
    decision_note TEXT NULL,
    requester_ip VARCHAR(64) NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    INDEX idx_activity_requests_status_created(status,created_at),
    INDEX idx_activity_requests_category(category_id),
    FOREIGN KEY(category_id) REFERENCES categories(id),
    FOREIGN KEY(assigned_participant_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL
);
