-- AURUM GYM — схема MySQL 8 / MariaDB 10.4+
-- Перед установкой создайте БД и пользователя с минимальными правами (см. README.md):
--   CREATE DATABASE aurum_gym CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--   CREATE USER 'aurum'@'localhost' IDENTIFIED BY '...';
--   GRANT SELECT, INSERT, UPDATE, DELETE ON aurum_gym.* TO 'aurum'@'localhost';
-- (для запуска install.php временно нужны ещё CREATE, ALTER, INDEX, REFERENCES)

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(32) NULL,
    birth_date DATE NULL,
    role ENUM('admin','trainer','client') NOT NULL DEFAULT 'client',
    emergency_contact VARCHAR(150) NULL,
    goal VARCHAR(255) NULL,
    specialization VARCHAR(120) NULL,
    bio VARCHAR(600) NULL,
    photo_file_id INT UNSIGNED NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    last_login_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role),
    KEY idx_users_name (full_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS files (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    owner_id INT UNSIGNED NOT NULL,
    kind ENUM('photo','document') NOT NULL,
    title VARCHAR(120) NULL,
    original_name VARCHAR(100) NOT NULL,
    mime VARCHAR(80) NOT NULL,
    size INT UNSIGNED NOT NULL,
    stored_name CHAR(40) NOT NULL,
    sha256 CHAR(64) NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_files_stored (stored_name),
    KEY idx_files_owner (owner_id, kind),
    CONSTRAINT fk_files_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE users ADD CONSTRAINT fk_users_photo FOREIGN KEY (photo_file_id) REFERENCES files(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS plans (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(500) NULL,
    duration_days SMALLINT UNSIGNED NOT NULL,
    visits_limit SMALLINT UNSIGNED NULL COMMENT 'NULL = безлимит',
    price DECIMAL(10,2) NOT NULL,
    sort_order SMALLINT NOT NULL DEFAULT 100,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_plans_active (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS membership_statuses (
    id TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL,
    title VARCHAR(40) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_status_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO membership_statuses (id, code, title) VALUES
    (1, 'pending', 'Ожидает начала'),
    (2, 'active', 'Активен'),
    (3, 'frozen', 'Заморожен'),
    (4, 'expired', 'Истёк'),
    (5, 'cancelled', 'Аннулирован');

CREATE TABLE IF NOT EXISTS memberships (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    doc_number VARCHAR(32) NULL,
    client_id INT UNSIGNED NOT NULL,
    plan_id INT UNSIGNED NOT NULL,
    status_id TINYINT UNSIGNED NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    visits_total SMALLINT UNSIGNED NULL,
    visits_used SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    price DECIMAL(10,2) NOT NULL,
    discount_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
    price_paid DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash','card','transfer') NOT NULL,
    note VARCHAR(255) NULL,
    sold_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_memberships_doc (doc_number),
    KEY idx_memberships_client (client_id),
    KEY idx_memberships_status (status_id, end_date),
    KEY idx_memberships_created (created_at),
    CONSTRAINT fk_mem_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_mem_plan FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE RESTRICT,
    CONSTRAINT fk_mem_status FOREIGN KEY (status_id) REFERENCES membership_statuses(id),
    CONSTRAINT fk_mem_seller FOREIGN KEY (sold_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS visits (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    membership_id INT UNSIGNED NOT NULL,
    client_id INT UNSIGNED NOT NULL,
    trainer_id INT UNSIGNED NULL,
    visited_at DATETIME NOT NULL,
    comment VARCHAR(500) NULL,
    PRIMARY KEY (id),
    KEY idx_visits_client (client_id, visited_at),
    KEY idx_visits_membership (membership_id, visited_at),
    KEY idx_visits_date (visited_at),
    CONSTRAINT fk_visit_mem FOREIGN KEY (membership_id) REFERENCES memberships(id) ON DELETE CASCADE,
    CONSTRAINT fk_visit_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_visit_trainer FOREIGN KEY (trainer_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    body TEXT NOT NULL,
    ip VARCHAR(45) NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_messages_read (is_read, created_at),
    CONSTRAINT fk_msg_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    bucket VARCHAR(40) NOT NULL,
    rkey CHAR(64) NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_rate (bucket, rkey, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_log (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    action VARCHAR(60) NOT NULL,
    details VARCHAR(500) NULL,
    ip VARCHAR(45) NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_audit_user (user_id, created_at),
    KEY idx_audit_action (action, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
