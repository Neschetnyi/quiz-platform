CREATE TABLE quiz_settings (
    quiz_code VARCHAR(100) NOT NULL PRIMARY KEY,
    retry_period_days TINYINT UNSIGNED NOT NULL DEFAULT 1,
    timezone VARCHAR(64) NOT NULL DEFAULT 'Asia/Yekaterinburg',

    CONSTRAINT chk_quiz_settings_retry_period_days
        CHECK (retry_period_days BETWEEN 1 AND 31)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

INSERT INTO quiz_settings (
    quiz_code,
    retry_period_days,
    timezone
)
VALUES (
    'main',
    1,
    'Asia/Yekaterinburg'
);

UPDATE quiz_attempts
SET completed_at = DATE_SUB(completed_at, INTERVAL 3 HOUR)
WHERE completed_at IS NOT NULL;
