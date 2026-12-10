CREATE TABLE quiz_attempt_questions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    attempt_id BIGINT UNSIGNED NOT NULL,
    question_id BIGINT UNSIGNED NOT NULL,
    question_order TINYINT UNSIGNED NOT NULL,
    question_text TEXT NOT NULL,
    answers JSON NOT NULL,
    right_answer JSON NOT NULL,
    question_type ENUM('single', 'multiple') NOT NULL,
    participant_answer JSON DEFAULT NULL,
    is_correct TINYINT(1) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    answered_at DATETIME DEFAULT NULL,

    CONSTRAINT fk_attempt_questions_attempt
        FOREIGN KEY (attempt_id)
        REFERENCES quiz_attempts(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_attempt_questions_question
        FOREIGN KEY (question_id)
        REFERENCES questions(id)
        ON DELETE RESTRICT,

    CONSTRAINT chk_attempt_questions_order
        CHECK (question_order BETWEEN 1 AND 21),

    CONSTRAINT chk_attempt_questions_answers_array
        CHECK (JSON_TYPE(answers) = 'ARRAY'),

    CONSTRAINT chk_attempt_questions_answer_type
        CHECK (
            (question_type = 'single' AND JSON_TYPE(right_answer) = 'STRING')
            OR
            (question_type = 'multiple' AND JSON_TYPE(right_answer) = 'ARRAY')
        ),

    UNIQUE KEY uq_attempt_question_order (attempt_id, question_order),
    UNIQUE KEY uq_attempt_question_id (attempt_id, question_id)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;