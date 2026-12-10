ALTER TABLE quiz_attempts
    MODIFY COLUMN score DECIMAL(8, 2) NULL,
    MODIFY COLUMN max_score DECIMAL(8, 2) NULL,
    MODIFY COLUMN passed TINYINT(1) NULL,
    MODIFY COLUMN completed_at DATETIME NULL,
    ADD COLUMN participant_project_count INT UNSIGNED NOT NULL
        AFTER participant_specialization;