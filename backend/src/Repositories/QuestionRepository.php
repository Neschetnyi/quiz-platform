<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class QuestionRepository
{
    public function __construct(
        private PDO $pdo
    ) {
    }

    public function findActiveBySpecializationAndDifficulty(
        string $specialization,
        int $difficulty
    ): array {
        $statement = $this->pdo->prepare(
            'SELECT
                id,
                specialization,
                question_text,
                answers,
                right_answer,
                difficulty,
                question_type
            FROM questions
            WHERE specialization = :specialization
                AND difficulty = :difficulty
                AND is_active = 1
            ORDER BY RAND()'
        );

        $statement->execute([
            'specialization' => $specialization,
            'difficulty' => $difficulty,
        ]);

        return $statement->fetchAll();
    }
}
