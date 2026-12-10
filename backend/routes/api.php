<?php

declare(strict_types=1);

use App\Controllers\AttemptController;
use App\Repositories\QuestionRepository;
use App\Repositories\QuizAttemptRepository;
use App\Services\AnswerService;
use App\Services\QuizService;

return [
    'GET /api/health' => static function (): void {
        http_response_code(200);

        echo json_encode([
            'status' => 'ok',
            'message' => 'Quiz API is running',
            'version' => '1.0.0',
        ], JSON_UNESCAPED_UNICODE);
    },

    'POST /api/attempts' => static function () use ($pdo): void {
        $attemptRepository = new QuizAttemptRepository($pdo);
        $questionRepository = new QuestionRepository($pdo);

        $quizService = new QuizService(
            $questionRepository,
            $attemptRepository
        );

        $answerService = new AnswerService($attemptRepository);

        $controller = new AttemptController(
            $quizService,
            $attemptRepository,
            $answerService
        );

        $controller->create();
    },

    'GET /api/attempts/current' => static function () use ($pdo): void {
        $attemptRepository = new QuizAttemptRepository($pdo);
        $questionRepository = new QuestionRepository($pdo);

        $quizService = new QuizService(
            $questionRepository,
            $attemptRepository
        );

        $answerService = new AnswerService($attemptRepository);

        $controller = new AttemptController(
            $quizService,
            $attemptRepository,
            $answerService
        );

        $controller->getCurrent();
    },

    'POST /api/attempts/answer' => static function () use ($pdo): void {
        $attemptRepository = new QuizAttemptRepository($pdo);
        $questionRepository = new QuestionRepository($pdo);

        $quizService = new QuizService(
            $questionRepository,
            $attemptRepository
        );

        $answerService = new AnswerService($attemptRepository);

        $controller = new AttemptController(
            $quizService,
            $attemptRepository,
            $answerService
        );

        $controller->submitAnswer();
    },
];
