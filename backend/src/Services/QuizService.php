<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\QuestionRepository;
use App\Repositories\QuizAttemptRepository;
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

        $existingAttempt = $this->findExistingAttempt($participantLogin);

        if ($existingAttempt !== null) {
            return $existingAttempt;
        }

        $questions = $this->selectQuestions(
            $specialization,
            $projectCount
        );

        try {
            $attemptId = $this->attemptRepository->createAttempt(
                self::QUIZ_CODE,
                $participantLogin,
                $specialization,
                $projectCount,
                $questions,
                self::RESERVATION_SCOPE
            );
        } catch (RuntimeException $exception) {
            if ($exception->getMessage() !== 'Participant already has an attempt') {
                throw $exception;
            }

            $existingAttempt = $this->findExistingAttempt($participantLogin);

            if ($existingAttempt !== null) {
                return $existingAttempt;
            }

            throw $exception;
        }

        return $this->attemptRepository->findByIdWithQuestions($attemptId);
    }

    private function findExistingAttempt(string $participantLogin): ?array
    {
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
