INSERT INTO questions (
    specialization,
    question_text,
    answers,
    right_answer,
    difficulty,
    question_type
)
VALUES
(
    'Backend',
    'Какой протокол используется для передачи веб-страниц?',
    JSON_ARRAY('FTP', 'HTTP', 'SMTP', 'SSH'),
    JSON_QUOTE('HTTP'),
    1,
    'single'
),
(
    'Backend',
    'Какие из перечисленных технологий являются системами управления базами данных?',
    JSON_ARRAY('MySQL', 'PostgreSQL', 'React', 'MongoDB'),
    JSON_ARRAY('MySQL', 'PostgreSQL', 'MongoDB'),
    1,
    'multiple'
);