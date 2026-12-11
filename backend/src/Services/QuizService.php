<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\RetryNotAllowedException;
use App\Repositories\QuestionRepository;
use App\Repositories\QuizAttemptRepository;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

class QuizService
{
    private const QUIZ_CODE = 'main';
    private const QUESTION_COUNT = 21;
    private const RESERVATION_SCOPE = '';

    public function __construct(
        private QuestionRepository $questionRepository,
        private QuizAttemptRepository $attemptRepository
    ) {
    }

    public function getOrCreateAttempt(
        string $participantLogin,
        string $specialization,
        int $projectCount
    ): array {
        $participantLogin = mb_strtolower(trim($participantLogin));

        if ($participantLogin === '') {
            throw new RuntimeException('Participant login cannot be empty');
        }

        if (trim($specialization) === '') {
            throw new RuntimeException('Specialization cannot be empty');
        }

        if ($projectCount < 1) {
            throw new RuntimeException('Project count must be at least 1');
        }

        $settings = $this->attemptRepository->findSettingsByQuizCode(
            self::QUIZ_CODE
        );

        $existingAttempt = $this->findExistingAttempt($participantLogin);

        if ($existingAttempt !== null) {
            if ($existingAttempt['attempt']['completed_at'] === null) {
                return $existingAttempt;
            }

            $this->assertRetryAllowed(
                $existingAttempt['attempt']['completed_at'],
                $settings
            );
        }

        $questions = $this->selectQuestions(
            $specialization,
            $projectCount
        );

        $attemptId = $this->attemptRepository->createOrReuseAttempt(
            self::QUIZ_CODE,
            $participantLogin,
            $specialization,
            $projectCount,
            $questions,
            function (array $attempt) use ($settings): void {
                if ($attempt['completed_at'] !== null) {
                    $this->assertRetryAllowed(
                        $attempt['completed_at'],
                        $settings
                    );
                }
            },
            self::RESERVATION_SCOPE
        );

        return $this->attemptRepository->findByIdWithQuestions($attemptId);
    }

    private function assertRetryAllowed(
        string $completedAt,
        array $settings
    ): void {
        $timezoneName = $settings['timezone'];
        $timezone = new DateTimeZone($timezoneName);

        $retryPeriodDays = (int) $settings['retry_period_days'];

        $completedAtUtc = new DateTimeImmutable(
            $completedAt,
            new DateTimeZone('UTC')
        );

        $nextAllowedAt = $completedAtUtc
            ->setTimezone($timezone)
            ->setTime(0, 0)
            ->modify("+{$retryPeriodDays} days");

        $now = new DateTimeImmutable('now', $timezone);

        if ($now < $nextAllowedAt) {
            throw new RetryNotAllowedException(
                'Повторное прохождение будет доступно с '
                . $nextAllowedAt->format('d.m.Y H:i')
                . ' (' . $timezoneName . ').'
            );
        }
    }

    public function findExistingAttempt(string $participantLogin): ?array
    {
        $participantLogin = mb_strtolower(trim($participantLogin));

        $attempt = $this->attemptRepository->findByQuizCodeAndLogin(
            self::QUIZ_CODE,
            $participantLogin,
            self::RESERVATION_SCOPE
        );

        if ($attempt === null) {
            return null;
        }

        return $this->attemptRepository->findByIdWithQuestions(
            (int) $attempt['id']
        );
    }

    private function selectQuestions(
        string $specialization,
        int $projectCount
    ): array {
        $questionsPerLevel = intdiv(
            self::QUESTION_COUNT,
            $projectCount
        );

        $remainder = self::QUESTION_COUNT % $projectCount;

        $selectedQuestions = [];

        for ($difficulty = 1; $difficulty <= $projectCount; $difficulty++) {
            $requiredCount = $questionsPerLevel;

            if ($difficulty <= $remainder) {
                $requiredCount++;
            }

            $availableQuestions = $this->questionRepository
                ->findActiveBySpecializationAndDifficulty(
                    trim($specialization),
                    $difficulty
                );

            if (count($availableQuestions) < $requiredCount) {
                throw new RuntimeException(
                    "Not enough questions for specialization "
                    . "'{$specialization}' at difficulty {$difficulty}"
                );
            }

            $selectedQuestions = array_merge(
                $selectedQuestions,
                array_slice($availableQuestions, 0, $requiredCount)
            );
        }

        shuffle($selectedQuestions);

        return $selectedQuestions;
    }
}
