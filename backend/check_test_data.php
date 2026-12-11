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

echo "=== DATABASE CONNECTION ===\n";
echo "Connected successfully.\n\n";

$actualCounts = [];

foreach ($expectedCounts as $table => $expectedCount) {
    $actualCount = (int) $pdo
        ->query("SELECT COUNT(*) FROM `{$table}`")
        ->fetchColumn();

    $actualCounts[$table] = $actualCount;

    $status = $actualCount === $expectedCount ? 'OK' : 'MISMATCH';

    echo "{$table}: {$actualCount} (expected {$expectedCount}) — {$status}\n";
}

echo "\n=== QUIZ SETTINGS ===\n";

$settings = $pdo->query(
    'SELECT quiz_code, retry_period_days, timezone
     FROM quiz_settings'
)->fetchAll();

foreach ($settings as $setting) {
    echo sprintf(
        "quiz_code=%s; retry_period_days=%s; timezone=%s\n",
        $setting['quiz_code'],
        $setting['retry_period_days'],
        $setting['timezone']
    );
}

$countsMatch = $actualCounts === $expectedCounts;

$settingsMatch = count($settings) === 1
    && $settings[0]['quiz_code'] === 'main'
    && (int) $settings[0]['retry_period_days'] === 1
    && $settings[0]['timezone'] === 'Asia/Yekaterinburg';

echo "\n=== RESULT ===\n";

if (!$countsMatch || !$settingsMatch) {
    echo "CHECK FAILED. No data was modified.\n";
    exit(1);
}

echo "CHECK PASSED. Database contents match the expected state.\n";
echo "No data was modified.\n";
