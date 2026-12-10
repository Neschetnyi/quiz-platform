<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\QuizAttemptRepository;
use RuntimeException;

class AnswerService
{
    private const MAX_SCORE = 21;
    private const PASSING_PERCENTAGE = 70;

    public function __construct(
        private QuizAttemptRepository $attemptRepository
    ) {
    }

    public function submitAnswer(
        int $attemptId,
        int $questionId,
        string|array $participantAnswer
    ): array {
        $attempt = $this->attemptRepository->findByIdWithQuestions(
            $attemptId
        );

        if ($attempt === null) {
            throw new RuntimeException('Attempt not found');
        }

        if ($attempt['attempt']['completed_at'] !== null) {
            throw new RuntimeException('Attempt is already completed');
        }

        if (count($attempt['questions']) !== self::MAX_SCORE) {
            throw new RuntimeException('Invalid attempt question count');
        }

        $question = $this->attemptRepository->findQuestionForAnswer(
            $attemptId,
            $questionId
        );

        if ($question === null) {
            throw new RuntimeException('Question not found in attempt');
        }

        if ($question['participant_answer'] !== null) {
            throw new RuntimeException('Question has already been answered');
        }

        $answers = json_decode(
            $question['answers'],
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $rightAnswer = json_decode(
            $question['right_answer'],
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $isCorrect = $this->checkAnswer(
            $question['question_type'],
            $participantAnswer,
            $answers,
            $rightAnswer
        );

        $saved = $this->attemptRepository->saveParticipantAnswer(
            $attemptId,
            $questionId,
            $participantAnswer,
            $isCorrect
        );

        if (!$saved) {
            throw new RuntimeException(
                'Answer could not be saved. The attempt may be completed or the question is not current.'
            );
        }

        $nextQuestion = $this->attemptRepository
            ->findNextUnansweredQuestion($attemptId);

        if ($nextQuestion !== null) {
            return [
                'status' => 'in_progress',
                'is_correct' => $isCorrect,
                'next_question' => $this->prepareQuestion($nextQuestion),
            ];
        }

        return $this->completeAttempt($attemptId, $isCorrect);
    }

    private function checkAnswer(
        string $questionType,
        string|array $participantAnswer,
        array $availableAnswers,
        string|array $rightAnswer
    ): bool {
        if ($questionType === 'single') {
            if (!is_string($participantAnswer)) {
                throw new RuntimeException('Invalid answer format');
            }

            if (!in_array($participantAnswer, $availableAnswers, true)) {
                throw new RuntimeException('Answer is not available');
            }

            if (!is_string($rightAnswer)) {
                throw new RuntimeException('Invalid question configuration');
            }

            return $participantAnswer === $rightAnswer;
        }

        if ($questionType === 'multiple') {
            if (!is_array($participantAnswer)) {
                throw new RuntimeException('Invalid answer format');
            }

            foreach ($participantAnswer as $answer) {
                if (!is_string($answer)) {
                    throw new RuntimeException('Invalid answer format');
                }

                if (!in_array($answer, $availableAnswers, true)) {
                    throw new RuntimeException('Answer is not available');
                }
            }

            if (
                count($participantAnswer)
                !== count(array_unique($participantAnswer))
            ) {
                throw new RuntimeException('Duplicate answers are not allowed');
            }

            if (!is_array($rightAnswer)) {
                throw new RuntimeException('Invalid question configuration');
            }

            $participantAnswer = array_values($participantAnswer);
            $rightAnswer = array_values($rightAnswer);

            sort($participantAnswer);
            sort($rightAnswer);

            return $participantAnswer === $rightAnswer;
        }

        throw new RuntimeException('Unsupported question type');
    }

    private function prepareQuestion(array $question): array
    {
        return [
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
        ];
    }

    private function completeAttempt(
        int $attemptId,
        bool $lastAnswerIsCorrect
    ): array {
        $attempt = $this->attemptRepository->findByIdWithQuestions(
            $attemptId
        );

        if ($attempt === null) {
            throw new RuntimeException('Attempt not found');
        }

        if (count($attempt['questions']) !== self::MAX_SCORE) {
            throw new RuntimeException('Invalid attempt question count');
        }

        $correctAnswers = 0;
        $answeredQuestions = 0;

        foreach ($attempt['questions'] as $question) {
            if ($question['participant_answer'] === null) {
                continue;
            }

            $answeredQuestions++;

            if ((int) $question['is_correct'] === 1) {
                $correctAnswers++;
            }
        }

        if ($answeredQuestions !== self::MAX_SCORE) {
            throw new RuntimeException('Not all questions have been answered');
        }

        $score = (float) $correctAnswers;
        $maxScore = (float) self::MAX_SCORE;
        $percentage = ($score / $maxScore) * 100;
        $passed = $percentage >= self::PASSING_PERCENTAGE;

        $completed = $this->attemptRepository->completeAttempt(
            $attemptId,
            $score,
            $maxScore,
            $passed
        );

        if (!$completed) {
            throw new RuntimeException('Attempt could not be completed');
        }

        return [
            'status' => 'completed',
            'is_correct' => $lastAnswerIsCorrect,
            'result' => [
                'score' => $score,
                'max_score' => $maxScore,
                'percentage' => round($percentage, 2),
                'correct_answers' => $correctAnswers,
                'total_questions' => self::MAX_SCORE,
                'passed' => $passed,
            ],
        ];
    }
}
