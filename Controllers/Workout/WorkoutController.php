<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Models/Workout/WorkoutPlan.php';
require_once __DIR__ . '/../../Models/Workout/Exercise.php';
require_once __DIR__ . '/../../Models/Workout/WorkoutRepository.php';

final class WorkoutController
{
    public const LEVELS = ['Beginner', 'Intermediate', 'Advanced'];
    public const GOALS = ['Strength', 'Muscle Gain', 'Weight Loss', 'Endurance', 'General Fitness'];

    private WorkoutRepository $repo;

    public function __construct(
        private PDO $db,
        private AuthController $auth
    ) {
        Database::ensureWorkoutTables($this->db);
        $this->repo = new WorkoutRepository($this->db);
    }

    public function showPlans(): void
    {
        $currentUser = $this->auth->getCurrentUser();
        $csrfToken = $this->auth->getCsrfToken();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $adminUser = $this->auth->requireRole('admin');
            $retPlanId = filter_var($_POST['plan_id'] ?? null, FILTER_VALIDATE_INT);
            $action = (string)($_POST['workout_action'] ?? '');
            $dest = 'index.php?action=workouts';
            if ($retPlanId !== false && $retPlanId > 0 && $action !== 'plan_delete' && $action !== 'plan_create') {
                $dest .= '&plan_id=' . $retPlanId;
            }
            $this->handleManagementPost($adminUser->getId(), $dest);
        }

        $level = $this->queryFilter('level', self::LEVELS);
        $goal = $this->queryFilter('goal', self::GOALS);
        $search = $this->querySearch('q');
        $plans = $this->listPlans($level, $goal, $search);

        $planId = filter_var($_GET['plan_id'] ?? null, FILTER_VALIDATE_INT);
        $selectedPlan = $planId !== false && $planId !== null && $planId > 0
            ? $this->getPlan($planId)
            : null;
        $exercises = $selectedPlan ? $this->listExercises((int)$selectedPlan['id']) : [];
        $planSummary = $selectedPlan
            ? $this->repo->summarizeExercises($exercises, (int)$selectedPlan['id'])
            : ['exercise_count' => 0, 'total_sets' => 0, 'estimated_minutes' => 0, 'muscle_groups' => []];
        $relatedResources = [];
        if ($selectedPlan !== null) {
            require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';
            $relatedResources = (new AdvancedFeaturesRepository($this->db))->getModuleRelatedResources('workout', [
                'goal'  => (string)($selectedPlan['goal'] ?? ''),
                'level' => (string)($selectedPlan['level'] ?? ''),
                'title' => (string)($selectedPlan['title'] ?? ''),
            ]);
        }
        $currentPage = 'workouts';

        ob_start();
        require __DIR__ . '/../../Views/Frontoffice/workout/workouts.php';
        $content = (string)ob_get_clean();
        $title = 'Workout Plans — HB FITNESS';
        require __DIR__ . '/../../Views/layout.php';
    }

    public function managePlans(): void
    {
        $currentUser = $this->auth->requireRole('admin');
        $csrfToken = $this->auth->getCsrfToken();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handleManagementPost($currentUser->getId());
        }

        $plans = $this->listPlans();
        $exercisesByPlan = [];
        foreach ($plans as $plan) {
            $exercisesByPlan[(int)$plan['id']] = $this->listExercises((int)$plan['id']);
        }

        $currentPage = 'admin_workouts';
        $title = 'Manage Workout Plans — HB FITNESS';
        $pageHeading = 'Workout Plans';
        ob_start();
        require __DIR__ . '/../../Views/Backoffice/workout/workouts.php';
        $content = (string)ob_get_clean();
        require __DIR__ . '/../../Views/layout_admin.php';
    }

    public function listPlans(?string $level = null, ?string $goal = null, string $search = ''): array
    {
        return $this->repo->listPlans($level, $goal, self::LEVELS, self::GOALS, $search);
    }

    public function getPlan(int $id): ?array
    {
        return $this->repo->getPlan($id);
    }

    public function listExercises(int $planId): array
    {
        return $this->repo->listExercises($planId);
    }

    public function addPlan(WorkoutPlan $plan): void
    {
        $this->repo->addPlan($plan);
    }

    public function updatePlan(WorkoutPlan $plan): void
    {
        $this->repo->updatePlan($plan);
    }

    public function deletePlan(int $id): void
    {
        $this->repo->deletePlan($id);
    }

    public function addExercise(Exercise $exercise): void
    {
        $this->repo->addExercise($exercise);
    }

    public function updateExercise(Exercise $exercise): void
    {
        $this->repo->updateExercise($exercise);
    }

    public function getExercise(int $id, int $planId): ?array
    {
        return $this->repo->getExercise($id, $planId);
    }

    public function deleteExercise(int $id, int $planId): void
    {
        $this->repo->deleteExercise($id, $planId);
    }

    private function handleManagementPost(int $createdBy, string $redirectUrl = 'index.php?action=admin_workouts'): void
    {
        $csrfToken = $_POST['csrf_token'] ?? null;
        if (!is_string($csrfToken) || !$this->auth->verifyCsrfToken($csrfToken)) {
            AuthController::flash('Your form has expired. Reload the page and try again.', 'error');
            $this->redirectToManager($redirectUrl);
        }

        try {
            $action = $this->postString('workout_action');
            $planId = $this->postInt('plan_id', false);
            if ($action === 'plan_create' || $action === 'plan_update') {
                $plan = $this->readPlan($planId, $createdBy);
                if ($action === 'plan_create') {
                    $this->addPlan($plan);
                    AuthController::flash('Workout plan created.');
                } else {
                    if ($planId < 1 || !$this->getPlan($planId)) {
                        throw new InvalidArgumentException('Workout plan not found.');
                    }
                    $this->updatePlan($plan);
                    AuthController::flash('Workout plan updated.');
                }
            } elseif ($action === 'plan_delete') {
                $this->requirePlan($planId);
                $this->deletePlan($planId);
                AuthController::flash('Workout plan and its exercises deleted.');
            } elseif ($action === 'exercise_create' || $action === 'exercise_update') {
                $this->requirePlan($planId);
                $exerciseId = $this->postInt('exercise_id', false);
                if ($action === 'exercise_update' && !$this->getExercise($exerciseId, $planId)) {
                    throw new InvalidArgumentException('Exercise does not belong to this workout plan.');
                }
                $exercise = $this->readExercise($exerciseId, $planId);
                if ($action === 'exercise_create') {
                    $this->addExercise($exercise);
                    AuthController::flash('Exercise added to the workout plan.');
                } else {
                    $this->updateExercise($exercise);
                    AuthController::flash('Exercise updated.');
                }
            } elseif ($action === 'exercise_delete') {
                $exerciseId = $this->postInt('exercise_id');
                $this->requirePlan($planId);
                if (!$this->getExercise($exerciseId, $planId)) {
                    throw new InvalidArgumentException('Exercise does not belong to this workout plan.');
                }
                $this->deleteExercise($exerciseId, $planId);
                AuthController::flash('Exercise deleted.');
            } else {
                throw new InvalidArgumentException('Unknown workout operation.');
            }
        } catch (InvalidArgumentException $error) {
            AuthController::flash($error->getMessage(), 'error');
        } catch (PDOException $error) {
            error_log(sprintf('[Workout management] %s: %s', get_class($error), $error->getMessage()));
            AuthController::flash('Unable to save workout data. Check the values and try again.', 'error');
        }

        $this->redirectToManager($redirectUrl);
    }

    private function readPlan(int $id, int $createdBy): WorkoutPlan
    {
        $title = $this->postString('title');
        $level = $this->postString('level');
        $goal = $this->postString('goal');
        $duration = $this->postInt('duration_weeks');

        if (mb_strlen($title) < 3 || mb_strlen($title) > 150) {
            throw new InvalidArgumentException('Plan title must be between 3 and 150 characters.');
        }
        if (!in_array($level, self::LEVELS, true) || !in_array($goal, self::GOALS, true)) {
            throw new InvalidArgumentException('Choose a valid training level and fitness goal.');
        }
        if ($duration < 1 || $duration > 52) {
            throw new InvalidArgumentException('Plan duration must be from 1 to 52 weeks.');
        }

        return new WorkoutPlan($id > 0 ? $id : null, $title, $level, $goal, $duration, $createdBy);
    }

    private function readExercise(int $id, int $planId): Exercise
    {
        $name = $this->postString('name');
        $muscleGroup = $this->postString('muscle_group');
        $sets = $this->postInt('sets');
        $reps = $this->postString('reps');
        $restSeconds = $this->postInt('rest_seconds', false);
        $videoUrl = $this->postString('video_url');

        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            throw new InvalidArgumentException('Exercise name must be between 2 and 150 characters.');
        }
        if (mb_strlen($muscleGroup) < 2 || mb_strlen($muscleGroup) > 80) {
            throw new InvalidArgumentException('Muscle group must be between 2 and 80 characters.');
        }
        if ($sets < 1 || $sets > 30) {
            throw new InvalidArgumentException('Sets must be from 1 to 30.');
        }
        if (!preg_match('/^(\d{1,3})(?:-(\d{1,3}))?$/', $reps, $repMatches)) {
            throw new InvalidArgumentException('Reps must be a number or a range such as 8-12.');
        }
        $repMin = (int)$repMatches[1];
        $repMax = isset($repMatches[2]) ? (int)$repMatches[2] : $repMin;
        if ($repMin < 1 || $repMax < $repMin) {
            throw new InvalidArgumentException('Reps must be at least 1 and any range must be in ascending order (e.g. 8-12).');
        }
        if ($restSeconds < 0 || $restSeconds > 900) {
            throw new InvalidArgumentException('Rest time must be from 0 to 900 seconds.');
        }
        if ($videoUrl !== '' && (
            mb_strlen($videoUrl) > 500
            || filter_var($videoUrl, FILTER_VALIDATE_URL) === false
            || strtolower((string)parse_url($videoUrl, PHP_URL_SCHEME)) !== 'https'
        )) {
            throw new InvalidArgumentException('Exercise video links must be valid HTTPS URLs (max 500 characters).');
        }

        return new Exercise(
            $id > 0 ? $id : null,
            $name,
            $muscleGroup,
            $sets,
            $reps,
            $restSeconds,
            $videoUrl !== '' ? $videoUrl : null,
            $planId
        );
    }

    private function requirePlan(int $id): void
    {
        if ($id < 1 || !$this->getPlan($id)) {
            throw new InvalidArgumentException('Workout plan not found.');
        }
    }

    private function queryFilter(string $key, array $allowed): ?string
    {
        $value = $_GET[$key] ?? '';
        return is_string($value) && in_array($value, $allowed, true) ? $value : null;
    }

    private function querySearch(string $key): string
    {
        $value = $_GET[$key] ?? '';
        return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
    }

    private function postString(string $key): string
    {
        $value = $_POST[$key] ?? '';
        if (!is_string($value)) {
            throw new InvalidArgumentException('Invalid form input.');
        }
        return trim($value);
    }

    private function postInt(string $key, bool $required = true): int
    {
        $value = $_POST[$key] ?? null;
        $number = is_string($value) || is_int($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;
        if ($number === false || $number === null) {
            if (!$required && ($value === null || $value === '')) {
                return 0;
            }
            throw new InvalidArgumentException('Invalid numeric form input.');
        }
        return $number;
    }

    private function redirectToManager(string $url = 'index.php?action=admin_workouts'): void
    {
        header('Location: ' . $url, true, 303);
        exit;
    }
}
