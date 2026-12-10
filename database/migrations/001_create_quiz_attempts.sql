CREATE TABLE quiz_attempts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    quiz_code VARCHAR(100) NOT NULL,
    participant_login VARCHAR(100) NOT NULL,
    score DECIMAL(8, 2) NOT NULL,
    max_score DECIMAL(8, 2) NOT NULL,
    passed TINYINT(1) NOT NULL,
    started_at DATETIME NOT NULL,
    completed_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_quiz_login (quiz_code, participant_login),
    INDEX idx_quiz_completed (quiz_code, completed_at),
    INDEX idx_participant_login (participant_login)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;