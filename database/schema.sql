CREATE TABLE IF NOT EXISTS jobs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company VARCHAR(120) NOT NULL,
    title VARCHAR(160) NOT NULL,
    location VARCHAR(120) NOT NULL DEFAULT '',
    status ENUM('saved', 'applied', 'interview', 'offer', 'rejected') NOT NULL DEFAULT 'saved',
    applied_on DATE NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_jobs_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
