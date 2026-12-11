<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\RetryNotAllowedException;
use App\Repositories\QuizAttemptRepository;
use App\Services\AnswerService;
use App\Services\QuizService;
use JsonException;
use RuntimeException;

class AttemptController
{
    public function __construct(
        private QuizService $quizService,
        private QuizAttemptRepository $attemptRepository,
        private AnswerService $answerService
    ) {
    }

    public function create(): void
    {
        try {
            $requestData = json_decode(
                file_get_contents('php://input'),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException) {
            $this->respond([
                'status' => 'error',
                'message' => 'Invalid JSON',
            ], 400);

            return;
        }

        if (!is_array($requestData)) {
            $this->respond([
                'status' => 'error',
                'message' => 'Invalid request data',
            ], 400);

            return;
        }

        $login = $requestData['login'] ?? null;
        $specialization = $requestData['specialization'] ?? null;
        $projectCount = $requestData['project_count'] ?? null;

        if (
            !is_string($login)
            || !is_string($specialization)
            || filter_var($projectCount, FILTER_VALIDATE_INT) === false
        ) {
            $this->respond([
                'status' => 'error',
                'message' => 'Missing or invalid participant data',
            ], 400);

            return;
        }

        try {
            $attemptData = $this->quizService->getOrCreateAttempt(
                $login,
                $specialization,
                (int) $projectCount
            );
        } catch (RetryNotAllowedException $exception) {
            $existingAttempt = $this->quizService->findExistingAttempt($login);

            if (
                $existingAttempt !== null
                && $existingAttempt['attempt']['completed_at'] !== null
            ) {
                session_regenerate_id(true);

                $_SESSION['attempt_id'] = (int) $existingAttempt['attempt']['id'];
            }

            $this->respond([
                'status' => 'error',
                'code' => 'RETRY_NOT_ALLOWED',
                'message' => $exception->getMessage(),
            ], 429);

            return;
        } catch (RuntimeException $exception) {
            $this->respond([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 400);

            return;
        }

        $attemptId = (int) $attemptData['attempt']['id'];

        session_regenerate_id(true);

        $_SESSION['attempt_id'] = $attemptId;

        if ($attemptData['attempt']['completed_at'] !== null) {
            $this->respond([
                'status' => 'completed',
                'result' => [
                    'score' => (float) $attemptData['attempt']['score'],
                    'max_score' => (float) $attemptData['attempt']['max_score'],
                    'passed' => (bool) $attemptData['attempt']['passed'],
                    'incorrect_questions' => $this->getIncorrectQuestionTexts(
                        $attemptData['questions']
                    ),
                ],
            ]);

            return;
        }

        $question = $this->attemptRepository
            ->findNextUnansweredQuestion($attemptId);

        if ($question === null) {
            $this->respond([
                'status' => 'error',
                'message' => 'No unanswered question found',
            ], 500);

            return;
        }

        $this->respond([
            'status' => 'in_progress',
            'question' => [
                'id' => (int) $question['question_id'],
                'order' => (int) $question['question_order'],
                'question_text' => $question['question_text'],
                'answers' => json_decode(
                    $question['answers'],
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                ),
                'question_type' => $question['question_type'],
            ],
        ]);
    }

    public function getCurrent(): void
    {
        $attemptId = $_SESSION['attempt_id'] ?? null;

        if (!is_int($attemptId) || $attemptId < 1) {
            $this->respond([
                'status' => 'error',
                'message' => 'Active attempt not found in session',
            ], 401);

            return;
        }

        $attemptData = $this->attemptRepository->findByIdWithQuestions(
            $attemptId
        );

        if ($attemptData === null) {
            unset($_SESSION['attempt_id']);

            $this->respond([
                'status' => 'error',
                'message' => 'Attempt not found',
            ], 404);

            return;
        }

        $attempt = $attemptData['attempt'];

        if ($attempt['completed_at'] !== null) {
            $this->respond([
                'status' => 'completed',
                'result' => [
                    'score' => (float) $attempt['score'],
                    'max_score' => (float) $attempt['max_score'],
                    'passed' => (bool) $attempt['passed'],
                    'incorrect_questions' => $this->getIncorrectQuestionTexts(
                        $attemptData['questions']
                    ),
                ],
            ]);

            return;
        }

        $question = $this->attemptRepository
            ->findNextUnansweredQuestion($attemptId);

        if ($question === null) {
            $this->respond([
                'status' => 'error',
                'message' => 'No unanswered question found',
            ], 500);

            return;
        }

        $this->respond([
            'status' => 'in_progress',
            'question' => [
                'id' => (int) $question['question_id'],
                'order' => (int) $question['question_order'],
                'question_text' => $question['question_text'],
                'answers' => json_decode(
                    $question['answers'],
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                ),
                'question_type' => $question['question_type'],
            ],
        ]);
    }

    public function submitAnswer(): void
    {
        $attemptId = $_SESSION['attempt_id'] ?? null;

        if (!is_int($attemptId) || $attemptId < 1) {
            $this->respond([
                'status' => 'error',
                'message' => 'Active attempt not found in session',
            ], 401);

            return;
        }

        try {
            $requestData = json_decode(
                file_get_contents('php://input'),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException) {
            $this->respond([
                'status' => 'error',
                'message' => 'Invalid JSON',
            ], 400);

            return;
        }

        if (!is_array($requestData)) {
            $this->respond([
                'status' => 'error',
                'message' => 'Invalid request data',
            ], 400);

            return;
        }

        $questionId = filter_var(
            $requestData['question_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $answer = $requestData['answer'] ?? null;

        if (
            $questionId === false
            || $questionId === null
            || $questionId < 1
            || (!is_string($answer) && !is_array($answer))
        ) {
            $this->respond([
                'status' => 'error',
                'message' => 'Missing or invalid answer data',
            ], 400);

            return;
        }

        try {
            $result = $this->answerService->submitAnswer(
                $attemptId,
                $questionId,
                $answer
            );
        } catch (RuntimeException $exception) {
            $this->respond([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 400);

            return;
        }

        if ($result['status'] === 'in_progress') {
            $this->respond([
                'status' => 'in_progress',
                'is_correct' => $result['is_correct'],
                'question' => $result['next_question'],
            ]);

            return;
        }

        $this->respond($result);
    }

    private function getIncorrectQuestionTexts(array $questions): array
    {
        $incorrectQuestions = [];

        foreach ($questions as $question) {
            if ((int) $question['is_correct'] !== 1) {
                $incorrectQuestions[] = $question['question_text'];
            }
        }

        return $incorrectQuestions;
    }

    private function respond(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);

        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );
    }
}
