<?php

declare(strict_types=1);

namespace App\Repositories;

use InvalidArgumentException;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

class QuizAttemptRepository
{
    public function __construct(
        private PDO $pdo
    ) {
    }



    public function createOrReuseAttempt(
        string $quizCode,
        string $participantLogin,
        string $specialization,
        int $projectCount,
        array $questions,
        callable $assertRetryAllowed,
        string $reservationScope = ''
    ): int {
        if (count($questions) !== 21) {
            throw new InvalidArgumentException(
                'An attempt must contain exactly 21 questions'
            );
        }

        $maxAttempts = 3;

        for ($attemptNumber = 1; $attemptNumber <= $maxAttempts; $attemptNumber++) {
            try {
                $this->pdo->beginTransaction();

                $statement = $this->pdo->prepare(
                    'SELECT
                        reservation.id AS reservation_id,
                        reservation.attempt_id,
                        attempt.completed_at
                    FROM quiz_attempt_reservations AS reservation
                    INNER JOIN quiz_attempts AS attempt
                        ON attempt.id = reservation.attempt_id
                    WHERE reservation.quiz_code = :quiz_code
                        AND reservation.participant_login = :participant_login
                        AND reservation.reservation_scope = :reservation_scope
                    FOR UPDATE'
                );

                $statement->execute([
                    'quiz_code' => $quizCode,
                    'participant_login' => $participantLogin,
                    'reservation_scope' => $reservationScope,
                ]);

                $reservation = $statement->fetch();

                if ($reservation !== false) {
                    $currentAttemptId = (int) $reservation['attempt_id'];

                    if ($reservation['completed_at'] === null) {
                        $this->pdo->commit();

                        return $currentAttemptId;
                    }

                    $assertRetryAllowed($reservation);

                    $attemptId = $this->insertAttemptWithQuestions(
                        $quizCode,
                        $participantLogin,
                        $specialization,
                        $projectCount,
                        $questions
                    );

                    $statement = $this->pdo->prepare(
                        'UPDATE quiz_attempt_reservations
                        SET attempt_id = :attempt_id
                        WHERE id = :reservation_id'
                    );

                    $statement->execute([
                        'attempt_id' => $attemptId,
                        'reservation_id' => $reservation['reservation_id'],
                    ]);

                    $this->pdo->commit();

                    return $attemptId;
                }

                $attemptId = $this->insertAttemptWithQuestions(
                    $quizCode,
                    $participantLogin,
                    $specialization,
                    $projectCount,
                    $questions
                );

                $statement = $this->pdo->prepare(
                    'INSERT INTO quiz_attempt_reservations (
                        quiz_code,
                        participant_login,
                        reservation_scope,
                        attempt_id
                    ) VALUES (
                        :quiz_code,
                        :participant_login,
                        :reservation_scope,
                        :attempt_id
                    )'
                );

                $statement->execute([
                    'quiz_code' => $quizCode,
                    'participant_login' => $participantLogin,
                    'reservation_scope' => $reservationScope,
                    'attempt_id' => $attemptId,
                ]);

                $this->pdo->commit();

                return $attemptId;
            } catch (Throwable $exception) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                if (!($exception instanceof PDOException)) {
                    throw $exception;
                }

                $errorCode = $exception->errorInfo[1] ?? null;

                $isRetryableConcurrencyError = (
                    $errorCode === 1213
                    || $errorCode === 1205
                    || (
                        $errorCode === 1062
                        && str_contains(
                            $exception->getMessage(),
                            'uq_reservation_participant'
                        )
                    )
                );

                if (
                    !$isRetryableConcurrencyError
                    || $attemptNumber === $maxAttempts
                ) {
                    throw $exception;
                }

                usleep(50000 * $attemptNumber);
            }
        }

        throw new RuntimeException(
            'Unable to create or retrieve an attempt'
        );
    }


    private function insertAttemptWithQuestions(
        string $quizCode,
        string $participantLogin,
        string $specialization,
        int $projectCount,
        array $questions
    ): int {
        $statement = $this->pdo->prepare(
            'INSERT INTO quiz_attempts (
                quiz_code,
                participant_login,
                participant_specialization,
                participant_project_count,
                started_at
            ) VALUES (
                :quiz_code,
                :participant_login,
                :specialization,
                :project_count,
                NOW()
            )'
        );

        $statement->execute([
            'quiz_code' => $quizCode,
            'participant_login' => $participantLogin,
            'specialization' => $specialization,
            'project_count' => $projectCount,
        ]);

        $attemptId = (int) $this->pdo->lastInsertId();

        $statement = $this->pdo->prepare(
            'INSERT INTO quiz_attempt_questions (
                attempt_id,
                question_id,
                question_order,
                question_text,
                answers,
                right_answer,
                question_type
            ) VALUES (
                :attempt_id,
                :question_id,
                :question_order,
                :question_text,
                :answers,
                :right_answer,
                :question_type
            )'
        );

        foreach ($questions as $index => $question) {
            $statement->execute([
                'attempt_id' => $attemptId,
                'question_id' => $question['id'],
                'question_order' => $index + 1,
                'question_text' => $question['question_text'],
                'answers' => $this->toJson($question['answers']),
                'right_answer' => $this->toJson($question['right_answer']),
                'question_type' => $question['question_type'],
            ]);
        }

        return $attemptId;
    }



    public function findSettingsByQuizCode(string $quizCode): array
    {
        $statement = $this->pdo->prepare(
            'SELECT retry_period_days, timezone
            FROM quiz_settings
            WHERE quiz_code = :quiz_code
            LIMIT 1'
        );

        $statement->execute([
            'quiz_code' => $quizCode,
        ]);

        $settings = $statement->fetch();

        if ($settings === false) {
            throw new RuntimeException(
                "Quiz settings not found for quiz '{$quizCode}'"
            );
        }

        return $settings;
    }

    public function findByQuizCodeAndLogin(
        string $quizCode,
        string $participantLogin,
        string $reservationScope = ''
    ): ?array {
        $statement = $this->pdo->prepare(
            'SELECT attempt.*
            FROM quiz_attempt_reservations AS reservation
            INNER JOIN quiz_attempts AS attempt
                ON attempt.id = reservation.attempt_id
            WHERE reservation.quiz_code = :quiz_code
                AND reservation.participant_login = :participant_login
                AND reservation.reservation_scope = :reservation_scope
            LIMIT 1'
        );

        $statement->execute([
            'quiz_code' => $quizCode,
            'participant_login' => $participantLogin,
            'reservation_scope' => $reservationScope,
        ]);

        $attempt = $statement->fetch();

        return $attempt === false ? null : $attempt;
    }

    public function findByIdWithQuestions(int $attemptId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT *
            FROM quiz_attempts
            WHERE id = :attempt_id
            LIMIT 1'
        );

        $statement->execute([
            'attempt_id' => $attemptId,
        ]);

        $attempt = $statement->fetch();

        if ($attempt === false) {
            return null;
        }

        $statement = $this->pdo->prepare(
            'SELECT
                id,
                attempt_id,
                question_id,
                question_order,
                question_text,
                answers,
                right_answer,
                question_type,
                participant_answer,
                is_correct,
                answered_at
            FROM quiz_attempt_questions
            WHERE attempt_id = :attempt_id
            ORDER BY question_order'
        );

        $statement->execute([
            'attempt_id' => $attemptId,
        ]);

        return [
            'attempt' => $attempt,
            'questions' => $statement->fetchAll(),
        ];
    }

    public function findQuestionForAnswer(
        int $attemptId,
        int $questionId
    ): ?array {
        $statement = $this->pdo->prepare(
            'SELECT
                question_id,
                question_order,
                answers,
                right_answer,
                question_type,
                participant_answer
            FROM quiz_attempt_questions
            WHERE attempt_id = :attempt_id
                AND question_id = :question_id
            LIMIT 1'
        );

        $statement->execute([
            'attempt_id' => $attemptId,
            'question_id' => $questionId,
        ]);

        $question = $statement->fetch();

        return $question === false ? null : $question;
    }

    public function findNextUnansweredQuestion(int $attemptId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT
                question_id,
                question_order,
                question_text,
                answers,
                question_type
            FROM quiz_attempt_questions
            WHERE attempt_id = :attempt_id
                AND participant_answer IS NULL
            ORDER BY question_order
            LIMIT 1'
        );

        $statement->execute([
            'attempt_id' => $attemptId,
        ]);

        $question = $statement->fetch();

        return $question === false ? null : $question;
    }

    public function saveParticipantAnswer(
        int $attemptId,
        int $questionId,
        string|array $participantAnswer,
        bool $isCorrect
    ): bool {
        $this->pdo->beginTransaction();

        try {
            $statement = $this->pdo->prepare(
                'SELECT id, completed_at
                FROM quiz_attempts
                WHERE id = :attempt_id
                FOR UPDATE'
            );

            $statement->execute([
                'attempt_id' => $attemptId,
            ]);

            $attempt = $statement->fetch();

            if ($attempt === false || $attempt['completed_at'] !== null) {
                $this->pdo->rollBack();

                return false;
            }

            $statement = $this->pdo->prepare(
                'SELECT question_id, question_order, participant_answer
                FROM quiz_attempt_questions
                WHERE attempt_id = :attempt_id
                ORDER BY question_order'
            );

            $statement->execute([
                'attempt_id' => $attemptId,
            ]);

            $questions = $statement->fetchAll();
            $currentQuestion = null;

            foreach ($questions as $question) {
                if ($question['participant_answer'] === null) {
                    $currentQuestion = $question;
                    break;
                }
            }

            if (
                $currentQuestion === null
                || (int) $currentQuestion['question_id'] !== $questionId
            ) {
                $this->pdo->rollBack();

                return false;
            }

            $statement = $this->pdo->prepare(
                'UPDATE quiz_attempt_questions
                SET
                    participant_answer = :participant_answer,
                    is_correct = :is_correct,
                    answered_at = NOW()
                WHERE attempt_id = :attempt_id
                    AND question_id = :question_id
                    AND participant_answer IS NULL'
            );

            $statement->execute([
                'participant_answer' => json_encode(
                    $participantAnswer,
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                ),
                'is_correct' => (int) $isCorrect,
                'attempt_id' => $attemptId,
                'question_id' => $questionId,
            ]);

            if ($statement->rowCount() !== 1) {
                $this->pdo->rollBack();

                return false;
            }

            $this->pdo->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function completeAttempt(
        int $attemptId,
        float $score,
        float $maxScore,
        bool $passed
    ): bool {
        $this->pdo->beginTransaction();

        try {
            $statement = $this->pdo->prepare(
                'SELECT id, completed_at
                FROM quiz_attempts
                WHERE id = :attempt_id
                FOR UPDATE'
            );

            $statement->execute([
                'attempt_id' => $attemptId,
            ]);

            $attempt = $statement->fetch();

            if ($attempt === false || $attempt['completed_at'] !== null) {
                $this->pdo->rollBack();

                return false;
            }

            $statement = $this->pdo->prepare(
                'SELECT
                    COUNT(*) AS total_questions,
                    COUNT(participant_answer) AS answered_questions
                FROM quiz_attempt_questions
                WHERE attempt_id = :attempt_id'
            );

            $statement->execute([
                'attempt_id' => $attemptId,
            ]);

            $questionStats = $statement->fetch();

            if (
                (int) $questionStats['total_questions'] !== 21
                || (int) $questionStats['answered_questions'] !== 21
            ) {
                $this->pdo->rollBack();

                return false;
            }

            $statement = $this->pdo->prepare(
                'UPDATE quiz_attempts
                SET
                    score = :score,
                    max_score = :max_score,
                    passed = :passed,
                    completed_at = UTC_TIMESTAMP()
                WHERE id = :attempt_id
                    AND completed_at IS NULL'
            );

            $statement->execute([
                'score' => $score,
                'max_score' => $maxScore,
                'passed' => (int) $passed,
                'attempt_id' => $attemptId,
            ]);

            if ($statement->rowCount() !== 1) {
                $this->pdo->rollBack();

                return false;
            }

            $this->pdo->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    private function toJson(mixed $value): string
    {
        if (is_string($value)) {
            json_decode($value, true, 512, JSON_THROW_ON_ERROR);

            return $value;
        }

        return json_encode(
            $value,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );
    }
}
