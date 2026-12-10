ALTER TABLE quiz_attempts
ADD COLUMN participant_specialization VARCHAR(100) NOT NULL
AFTER participant_login;