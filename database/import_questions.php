<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__);
$jsonPath = __DIR__ . '/question_bank_updated.json';

$expectedSpecializations = [
    'BIO',
    'BSA',
    'Backend',
    'CyberSecurity',
    'DO',
    'DS',
    'Frontend',
    'Gamedev',
    'Mobile Android',
    'Mobile IOS',
    'Product',
    'Project',
    'QA',
    'UX/UI',
    'ИИ-инженер',
    'С++',
    'Техпредприниматель',
];

function fail(string $message): never
{
    fwrite(STDERR, "Ошибка: {$message}" . PHP_EOL);
    exit(1);
}

$mode = $argv[1] ?? null;

if (!in_array($mode, ['--check', '--execute'], true)) {
    fail('Укажи режим --check или --execute');
}

if (!is_file($jsonPath)) {
    fail('Файл банка вопросов не найден');
}

try {
    $json = file_get_contents($jsonPath);

    if ($json === false) {
        fail('Не удалось прочитать JSON-файл');
    }

    $questions = json_decode(
        $json,
        true,
        512,
        JSON_THROW_ON_ERROR
    );
} catch (JsonException $exception) {
    fail('Некорректный JSON: ' . $exception->getMessage());
}

if (!is_array($questions) || !array_is_list($questions)) {
    fail('Корневой элемент JSON должен быть массивом вопросов');
}

if (count($questions) !== 1700) {
    fail('Ожидалось ровно 1700 вопросов');
}

$counts = [];
$uniqueQuestions = [];

foreach ($questions as $questionIndex => $question) {
    $position = $questionIndex + 1;

    if (!is_array($question)) {
        fail("Запись №{$position} должна быть объектом");
    }

    $requiredFields = [
        'specialization',
        'question_text',
        'answers',
        'right_answer',
        'difficulty',
        'question_type',
        'is_active',
    ];

    foreach ($requiredFields as $field) {
        if (!array_key_exists($field, $question)) {
            fail("В записи №{$position} отсутствует поле {$field}");
        }
    }

    if (
        !is_string($question['specialization'])
        || !in_array(
            $question['specialization'],
            $expectedSpecializations,
            true
        )
    ) {
        fail("Некорректная специализация в записи №{$position}");
    }

    if (
        !is_string($question['question_text'])
        || trim($question['question_text']) === ''
    ) {
        fail("Некорректный текст вопроса в записи №{$position}");
    }

    if (
        !is_array($question['answers'])
        || !array_is_list($question['answers'])
        || count($question['answers']) < 2
    ) {
        fail("Некорректные варианты ответов в записи №{$position}");
    }

    foreach ($question['answers'] as $answer) {
        if (!is_string($answer) || trim($answer) === '') {
            fail("Пустой или некорректный вариант ответа в записи №{$position}");
        }
    }

    if (count($question['answers']) !== count(array_unique($question['answers']))) {
        fail("Повторяющиеся варианты ответов в записи №{$position}");
    }

    if (
        !is_int($question['difficulty'])
        || $question['difficulty'] !== 1
    ) {
        fail("Некорректная сложность в записи №{$position}");
    }

    if ($question['question_type'] === 'single') {
        if (
            !is_string($question['right_answer'])
            || !in_array(
                $question['right_answer'],
                $question['answers'],
                true
            )
        ) {
            fail("Некорректный правильный ответ в записи №{$position}");
        }
    } elseif ($question['question_type'] === 'multiple') {
        if (
            !is_array($question['right_answer'])
            || !array_is_list($question['right_answer'])
            || $question['right_answer'] === []
        ) {
            fail("Некорректный правильный ответ в записи №{$position}");
        }

        foreach ($question['right_answer'] as $rightAnswer) {
            if (
                !is_string($rightAnswer)
                || !in_array($rightAnswer, $question['answers'], true)
            ) {
                fail("Правильный ответ отсутствует среди вариантов в записи №{$position}");
            }
        }

        if (
            count($question['right_answer'])
            !== count(array_unique($question['right_answer']))
        ) {
            fail("Повторяющиеся правильные ответы в записи №{$position}");
        }
    } else {
        fail("Неизвестный тип вопроса в записи №{$position}");
    }

    if (!is_int($question['is_active']) || $question['is_active'] !== 1) {
        fail("Некорректный статус активности в записи №{$position}");
    }

    if ($question['question_type'] !== 'single') {
        fail("В текущем банке ожидаются только вопросы single");
    }

    $specialization = $question['specialization'];

    $counts[$specialization] = ($counts[$specialization] ?? 0) + 1;

    $uniqueKey = $specialization . "\0" . $question['question_text'];

    if (isset($uniqueQuestions[$uniqueKey])) {
        fail("Повторяющийся вопрос в специализации {$specialization}");
    }

    $uniqueQuestions[$uniqueKey] = true;
}

if (count($counts) !== count($expectedSpecializations)) {
    fail('Количество специализаций не совпадает с ожидаемым');
}

foreach ($expectedSpecializations as $specialization) {
    if (($counts[$specialization] ?? 0) !== 100) {
        fail("Для {$specialization} ожидалось ровно 100 вопросов");
    }
}

try {
    require $projectRoot . '/backend/config/bootstrap.php';

    $existingCount = (int) $pdo
        ->query('SELECT COUNT(*) FROM questions')
        ->fetchColumn();

    if ($existingCount !== 0) {
        fail(
            "Таблица questions не пуста: {$existingCount} записей. Импорт отменён"
        );
    }

    echo "Проверка пройдена." . PHP_EOL;
    echo "Вопросов: " . count($questions) . PHP_EOL;
    echo "Специализаций: " . count($counts) . PHP_EOL;
    echo "Вопросов на специализацию: 100" . PHP_EOL;
    echo "Существующих вопросов в БД: 0" . PHP_EOL;

    if ($mode === '--check') {
        echo "Режим проверки: запись в БД не выполнялась." . PHP_EOL;
        exit(0);
    }

    $pdo->beginTransaction();

    $statement = $pdo->prepare(
        'INSERT INTO questions (
            specialization,
            question_text,
            answers,
            right_answer,
            difficulty,
            question_type,
            is_active
        ) VALUES (
            :specialization,
            :question_text,
            :answers,
            :right_answer,
            :difficulty,
            :question_type,
            :is_active
        )'
    );

    foreach ($questions as $question) {
        $statement->execute([
            'specialization' => $question['specialization'],
            'question_text' => $question['question_text'],
            'answers' => json_encode(
                $question['answers'],
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ),
            'right_answer' => json_encode(
                $question['right_answer'],
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ),
            'difficulty' => $question['difficulty'],
            'question_type' => $question['question_type'],
            'is_active' => $question['is_active'],
        ]);
    }

    $pdo->commit();

    echo "Импорт завершён успешно." . PHP_EOL;
    echo "Добавлено вопросов: " . count($questions) . PHP_EOL;
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fail($exception->getMessage());
}
