<?php

declare(strict_types=1);

require __DIR__ . '/config/bootstrap.php';

$expectedCounts = [
    'quiz_attempts' => 20,
    'quiz_attempt_questions' => 420,
    'quiz_attempt_reservations' => 16,
    'questions' => 23,
    'quiz_settings' => 1,
];

function getTableCounts(PDO $pdo): array
{
    $tables = [
        'quiz_attempts',
        'quiz_attempt_questions',
        'quiz_attempt_reservations',
        'questions',
        'quiz_settings',
    ];

    $counts = [];

    foreach ($tables as $table) {
        $counts[$table] = (int) $pdo
            ->query("SELECT COUNT(*) FROM `{$table}`")
            ->fetchColumn();
    }

    return $counts;
}

function checkSettings(PDO $pdo): bool
{
    $settings = $pdo->query(
        'SELECT quiz_code, retry_period_days, timezone
         FROM quiz_settings'
    )->fetchAll();

    return count($settings) === 1
        && $settings[0]['quiz_code'] === 'main'
        && (int) $settings[0]['retry_period_days'] === 1
        && $settings[0]['timezone'] === 'Asia/Yekaterinburg';
}

function printCounts(array $counts): void
{
    foreach ($counts as $table => $count) {
        echo "{$table}: {$count}\n";
    }
}

$execute = in_array('--execute', $argv, true);

echo "=== DATABASE CONNECTION ===\n";
echo "Connected successfully.\n\n";

$actualCounts = getTableCounts($pdo);

echo "=== CURRENT COUNTS ===\n";
printCounts($actualCounts);

if ($actualCounts !== $expectedCounts || !checkSettings($pdo)) {
    echo "\nCHECK FAILED. No data was modified.\n";
    exit(1);
}

if (!$execute) {
    echo "\nDRY RUN PASSED.\n";
    echo "Database contents match the expected state.\n";
    echo "No data was modified.\n";
    echo "To execute cleanup, run: php backend/cleanup_test_data.php --execute\n";
    exit(0);
}

echo "\n=== CLEANUP ===\n";

try {
    $pdo->beginTransaction();

    $pdo->exec('DELETE FROM quiz_attempts');
    $pdo->exec('DELETE FROM questions');

    $remainingCounts = getTableCounts($pdo);

    $expectedAfterCleanup = [
        'quiz_attempts' => 0,
        'quiz_attempt_questions' => 0,
        'quiz_attempt_reservations' => 0,
        'questions' => 0,
        'quiz_settings' => 1,
    ];

    if ($remainingCounts !== $expectedAfterCleanup || !checkSettings($pdo)) {
        throw new RuntimeException(
            'Post-cleanup verification failed.'
        );
    }

    $pdo->commit();

    echo "Cleanup completed successfully.\n\n";
    echo "=== FINAL COUNTS ===\n";
    printCounts($remainingCounts);
    echo "\nQuiz settings preserved.\n";
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo "CLEANUP FAILED. Transaction rolled back.\n";
    echo $exception->getMessage() . "\n";
    exit(1);
}
