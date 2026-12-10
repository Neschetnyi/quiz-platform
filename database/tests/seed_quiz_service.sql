
INSERT INTO questions (
    specialization,
    question_text,
    answers,
    right_answer,
    difficulty,
    question_type
)
WITH RECURSIVE question_numbers AS (
    SELECT 1 AS question_number

    UNION ALL

    SELECT question_number + 1
    FROM question_numbers
    WHERE question_number < 21
)
SELECT
    'Backend_TEST',
    CONCAT('Тестовый вопрос №', question_number),
    JSON_ARRAY(
        'Вариант A',
        'Вариант B',
        'Вариант C',
        'Вариант D'
    ),
    JSON_QUOTE('Вариант A'),
    1,
    'single'
FROM question_numbers;
