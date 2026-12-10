CREATE TABLE quiz_attempt_reservations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    quiz_code VARCHAR(100) NOT NULL,
    participant_login VARCHAR(100) NOT NULL,
    reservation_scope VARCHAR(100) NOT NULL DEFAULT '',
    attempt_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_reservations_attempt
        FOREIGN KEY (attempt_id)
        REFERENCES quiz_attempts(id)
        ON DELETE CASCADE,

    UNIQUE KEY uq_reservation_participant (
        quiz_code,
        participant_login,
        reservation_scope
    ),

    UNIQUE KEY uq_reservation_attempt (attempt_id)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;