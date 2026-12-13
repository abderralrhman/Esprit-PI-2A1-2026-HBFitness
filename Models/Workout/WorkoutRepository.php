<?php
declare(strict_types=1);

require_once __DIR__ . '/WorkoutPlan.php';
require_once __DIR__ . '/Exercise.php';

/**
 * Models/WorkoutRepository.php
 * Encapsulates all PDO persistence for workout_plans and exercises.
 */
final class WorkoutRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function listPlans(?string $level = null, ?string $goal = null, array $allowedLevels = [], array $allowedGoals = []): array
    {
        $conditions = [];
        $parameters = [];
        if ($level !== null && ($allowedLevels === [] || in_array($level, $allowedLevels, true))) {
            $conditions[] = 'p.`level` = :level';
            $parameters['level'] = $level;
        }
        if ($goal !== null && ($allowedGoals === [] || in_array($goal, $allowedGoals, true))) {
            $conditions[] = 'p.goal = :goal';
            $parameters['goal'] = $goal;
        }

        $sql = '
            SELECT p.id, p.title, p.`level`, p.goal, p.duration_weeks, p.created_at,
                   u.full_name AS creator_name,
                   (SELECT COUNT(*) FROM exercises e WHERE e.plan_id = p.id) AS exercise_count
            FROM workout_plans p
            INNER JOIN users u ON u.id = p.created_by
        ';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY p.created_at DESC, p.id DESC';

        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    public function getPlan(int $id): ?array
    {
        $statement = $this->db->prepare('
            SELECT p.id, p.title, p.`level`, p.goal, p.duration_weeks, p.created_at,
                   u.full_name AS creator_name
            FROM workout_plans p
            INNER JOIN users u ON u.id = p.created_by
            WHERE p.id = :id
            LIMIT 1
        ');
        $statement->execute(['id' => $id]);
        $plan = $statement->fetch();
        return $plan === false ? null : $plan;
    }

    public function listExercises(int $planId): array
    {
        $statement = $this->db->prepare('
            SELECT id, name, muscle_group, sets, reps, rest_seconds, video_url
            FROM exercises
            WHERE plan_id = :plan_id
            ORDER BY id ASC
        ');
        $statement->execute(['plan_id' => $planId]);
        return $statement->fetchAll();
    }

    public function addPlan(WorkoutPlan $plan): void
    {
        $statement = $this->db->prepare('
            INSERT INTO workout_plans (title, `level`, goal, duration_weeks, created_by)
            VALUES (:title, :level, :goal, :duration_weeks, :created_by)
        ');
        $statement->execute([
            'title' => $plan->getTitle(),
            'level' => $plan->getLevel(),
            'goal' => $plan->getGoal(),
            'duration_weeks' => $plan->getDurationWeeks(),
            'created_by' => $plan->getCreatedBy(),
        ]);
    }

    public function updatePlan(WorkoutPlan $plan): void
    {
        $statement = $this->db->prepare('
            UPDATE workout_plans
            SET title = :title, `level` = :level, goal = :goal, duration_weeks = :duration_weeks
            WHERE id = :id
        ');
        $statement->execute([
            'title' => $plan->getTitle(),
            'level' => $plan->getLevel(),
            'goal' => $plan->getGoal(),
            'duration_weeks' => $plan->getDurationWeeks(),
            'id' => $plan->getId(),
        ]);
    }

    public function deletePlan(int $id): void
    {
        $statement = $this->db->prepare('DELETE FROM workout_plans WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    public function addExercise(Exercise $exercise): void
    {
        $statement = $this->db->prepare('
            INSERT INTO exercises (name, muscle_group, sets, reps, rest_seconds, video_url, plan_id)
            VALUES (:name, :muscle_group, :sets, :reps, :rest_seconds, :video_url, :plan_id)
        ');
        $statement->execute($this->exerciseParameters($exercise));
    }

    public function updateExercise(Exercise $exercise): void
    {
        $parameters = $this->exerciseParameters($exercise);
        $parameters['id'] = $exercise->getId();
        $statement = $this->db->prepare('
            UPDATE exercises
            SET name = :name, muscle_group = :muscle_group, sets = :sets, reps = :reps,
                rest_seconds = :rest_seconds, video_url = :video_url
            WHERE id = :id AND plan_id = :plan_id
        ');
        $statement->execute($parameters);
    }

    public function getExercise(int $id, int $planId): ?array
    {
        $statement = $this->db->prepare('
            SELECT id FROM exercises WHERE id = :id AND plan_id = :plan_id LIMIT 1
        ');
        $statement->execute(['id' => $id, 'plan_id' => $planId]);
        $exercise = $statement->fetch();
        return $exercise === false ? null : $exercise;
    }

    public function deleteExercise(int $id, int $planId): void
    {
        $statement = $this->db->prepare('
            DELETE FROM exercises WHERE id = :id AND plan_id = :plan_id
        ');
        $statement->execute(['id' => $id, 'plan_id' => $planId]);
    }

    private function exerciseParameters(Exercise $exercise): array
    {
        return [
            'name' => $exercise->getName(),
            'muscle_group' => $exercise->getMuscleGroup(),
            'sets' => $exercise->getSets(),
            'reps' => $exercise->getReps(),
            'rest_seconds' => $exercise->getRestSeconds(),
            'video_url' => $exercise->getVideoUrl(),
            'plan_id' => $exercise->getPlanId(),
        ];
    }
}
