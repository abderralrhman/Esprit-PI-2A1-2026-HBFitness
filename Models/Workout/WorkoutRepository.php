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

    public function listPlans(?string $level = null, ?string $goal = null, array $allowedLevels = [], array $allowedGoals = [], string $search = ''): array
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
        if ($search !== '') {
            $conditions[] = '(
                p.title LIKE :search_title
                OR p.goal LIKE :search_goal
                OR p.`level` LIKE :search_level
                OR EXISTS (
                    SELECT 1
                    FROM exercises search_e
                    WHERE search_e.plan_id = p.id
                      AND (search_e.name LIKE :search_exercise OR search_e.muscle_group LIKE :search_muscle)
                )
            )';
            $term = '%' . $search . '%';
            $parameters['search_title'] = $term;
            $parameters['search_goal'] = $term;
            $parameters['search_level'] = $term;
            $parameters['search_exercise'] = $term;
            $parameters['search_muscle'] = $term;
        }

        $sql = '
            SELECT p.id, p.title, p.`level`, p.goal, p.duration_weeks, p.created_at,
                   u.full_name AS creator_name,
                   COUNT(e.id) AS exercise_count,
                   COALESCE(SUM(e.sets), 0) AS total_sets,
                   CEIL(COALESCE(SUM(e.sets * 45 + GREATEST(e.sets - 1, 0) * e.rest_seconds), 0) / 60) AS estimated_minutes
            FROM workout_plans p
            INNER JOIN users u ON u.id = p.created_by
            LEFT JOIN exercises e ON e.plan_id = p.id
        ';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' GROUP BY p.id, p.title, p.`level`, p.goal, p.duration_weeks, p.created_at, u.full_name';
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
            SELECT e.id, e.name, e.muscle_group, e.sets, e.reps, e.rest_seconds, e.video_url,
                   p.title AS plan_title
            FROM exercises e
            INNER JOIN workout_plans p ON p.id = e.plan_id
            WHERE e.plan_id = :plan_id
            ORDER BY e.id ASC
        ');
        $statement->execute(['plan_id' => $planId]);
        return $statement->fetchAll();
    }

    /**
     * Computes aggregate workout training metrics using Exercise domain entities.
     * Estimate assumes ~45s work per set plus configured rest intervals between sets.
     *
     * @return array{exercise_count: int, total_sets: int, estimated_minutes: int, muscle_groups: list<string>}
     */
    public function summarizeExercises(array $exercises, int $planId = 0): array
    {
        if ($exercises === []) {
            return [
                'exercise_count' => 0,
                'total_sets' => 0,
                'estimated_minutes' => 0,
                'muscle_groups' => [],
            ];
        }

        $totalSets = 0;
        $estSec = 0;
        $muscles = [];
        foreach ($exercises as $row) {
            $entity = new Exercise(
                isset($row['id']) ? (int)$row['id'] : null,
                (string)($row['name'] ?? ''),
                trim((string)($row['muscle_group'] ?? '')),
                max(1, (int)($row['sets'] ?? 1)),
                (string)($row['reps'] ?? '10'),
                max(0, (int)($row['rest_seconds'] ?? 0)),
                isset($row['video_url']) ? (string)$row['video_url'] : null,
                $planId
            );
            $totalSets += $entity->getSets();
            $estSec += $entity->getEstimatedDurationSeconds();
            if ($entity->getMuscleGroup() !== '') {
                $muscles[$entity->getMuscleGroup()] = true;
            }
        }

        return [
            'exercise_count' => count($exercises),
            'total_sets' => $totalSets,
            'estimated_minutes' => max(1, (int)ceil($estSec / 60)),
            'muscle_groups' => array_keys($muscles),
        ];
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
