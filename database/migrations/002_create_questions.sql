CREATE TABLE questions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    specialization VARCHAR(100) NOT NULL,
    question_text TEXT NOT NULL,
    answers JSON NOT NULL,
    right_answer JSON NOT NULL,
    difficulty INT UNSIGNED NOT NULL,
    question_type ENUM('single', 'multiple') NOT NULL DEFAULT 'single',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT chk_questions_answers_array
        CHECK (JSON_TYPE(answers) = 'ARRAY'),

    CONSTRAINT chk_questions_right_answer
        CHECK (
            (question_type = 'single' AND JSON_TYPE(right_answer) = 'STRING')
            OR
            (question_type = 'multiple' AND JSON_TYPE(right_answer) = 'ARRAY')
        ),

    CONSTRAINT chk_questions_difficulty
        CHECK (difficulty >= 1),

    INDEX idx_questions_selection (
        specialization,
        difficulty,
        is_active
    )
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;