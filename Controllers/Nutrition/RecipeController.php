<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Models/Nutrition/Recipe.php';

/**
 * Controllers/RecipeController.php
 * Validation, file uploads and permissions for the Nutrition module.
 * Mirrors SessionController: the router (index.php) handles requests and views.
 */
final class RecipeController
{
    /** The category is an attribute of the recipe: it must be one of these values. */
    public const CATEGORIES = ['Breakfast', 'Lunch', 'Dinner', 'Snacks', 'Smoothies', 'High Protein'];
    public const BROWSE_SORTS = [
        'recent' => 'Newest first',
        'calories_asc' => 'Lowest calories',
        'calories_desc' => 'Highest calories',
        'protein' => 'Highest protein',
        'prep' => 'Shortest preparation',
    ];
    public const BROWSE_PAGE_SIZE = 9;

    /** Allowed step files: extension => kind of file. */
    private const ALLOWED_EXTENSIONS = [
        'mp4' => 'video', 'webm' => 'video',
        'jpg' => 'image', 'jpeg' => 'image', 'png' => 'image', 'webp' => 'image', 'gif' => 'image',
        'pdf' => 'document',
    ];

    /** Real file types (checked on the file content, not only on its name). */
    private const ALLOWED_MIME_TYPES = [
        'mp4' => ['video/mp4', 'video/x-m4v', 'video/quicktime'],
        'webm' => ['video/webm'],
        'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'],
        'png' => ['image/png'], 'webp' => ['image/webp'], 'gif' => ['image/gif'],
        'pdf' => ['application/pdf'],
    ];

    private const MAX_FILE_BYTES = 20 * 1024 * 1024; // 20 MB per file
    private const MAX_FILES = 10;                      // per save
    private const UPLOAD_FOLDER = 'Views/assets/uploads/recipes';

    /** Empty form values (create form). */
    public function defaults(): array
    {
        return [
            'title' => '', 'description' => '', 'category' => '',
            'prep_minutes' => 15, 'servings' => 1, 'calories' => '',
            'protein_g' => '', 'carbs_g' => '', 'fat_g' => '',
        ];
    }

    /** Raw POST values kept as typed so the form can be redisplayed on error. */
    public function fromPost(array $post): array
    {
        $scalar = static fn (mixed $v): string => is_scalar($v) ? trim((string)$v) : '';
        return [
            'title' => $scalar($post['title'] ?? ''),
            'description' => $scalar($post['description'] ?? ''),
            'category' => $scalar($post['category'] ?? ''),
            'prep_minutes' => $scalar($post['prep_minutes'] ?? ''),
            'servings' => $scalar($post['servings'] ?? ''),
            'calories' => $scalar($post['calories'] ?? ''),
            'protein_g' => $scalar($post['protein_g'] ?? ''),
            'carbs_g' => $scalar($post['carbs_g'] ?? ''),
            'fat_g' => $scalar($post['fat_g'] ?? ''),
        ];
    }

    /** Form values for editing an existing recipe (from RecipeRepository::find). */
    public function fromRecipe(array $recipe): array
    {
        return [
            'title' => $recipe['title'],
            'description' => $recipe['description'],
            'category' => $recipe['category'],
            'prep_minutes' => $recipe['prep_minutes'],
            'servings' => $recipe['servings'],
            'calories' => $recipe['calories'],
            'protein_g' => $recipe['protein_g'],
            'carbs_g' => $recipe['carbs_g'],
            'fat_g' => $recipe['fat_g'],
        ];
    }

    /** @return array<string,string> field => error message */
    public function validate(array $data): array
    {
        $errors = [];

        $title = (string)($data['title'] ?? '');
        if ($title === '' || mb_strlen($title) > 150) {
            $errors['title'] = 'Enter a recipe title (1-150 characters).';
        }

        $description = (string)($data['description'] ?? '');
        if ($description === '' || mb_strlen($description) > 2000) {
            $errors['description'] = 'Enter a description (1-2000 characters).';
        }

        if (!in_array((string)($data['category'] ?? ''), self::CATEGORIES, true)) {
            $errors['category'] = 'Choose a category from the list.';
        }

        if (!$this->isIntBetween($data['prep_minutes'] ?? null, 1, 600)) {
            $errors['prep_minutes'] = 'Preparation time must be between 1 and 600 minutes.';
        }
        if (!$this->isIntBetween($data['servings'] ?? null, 1, 50)) {
            $errors['servings'] = 'Servings must be between 1 and 50.';
        }
        if (!$this->isIntBetween($data['calories'] ?? null, 0, 5000)) {
            $errors['calories'] = 'Calories per serving must be between 0 and 5000.';
        }
        foreach (['protein_g' => 'Protein', 'carbs_g' => 'Carbohydrates', 'fat_g' => 'Fat'] as $field => $label) {
            $value = $this->toFloat($data[$field] ?? null);
            if ($value === null || $value < 0 || $value > 500) {
                $errors[$field] = $label . ' must be between 0 and 500 g.';
            }
        }

        // Check macro-calorie consistency only after individual numeric fields pass validation.
        if (
            !isset($errors['calories'])
            && !isset($errors['protein_g'])
            && !isset($errors['carbs_g'])
            && !isset($errors['fat_g'])
        ) {
            $protein = (float)$this->toFloat($data['protein_g'] ?? null);
            $carbs = (float)$this->toFloat($data['carbs_g'] ?? null);
            $fat = (float)$this->toFloat($data['fat_g'] ?? null);
            $enteredCalories = (int)$data['calories'];

            if (!Recipe::isCalorieConsistentWithMacros((float)$enteredCalories, $protein, $carbs, $fat)) {
                $estimatedCalories = Recipe::estimateMacroCalories($protein, $carbs, $fat);
                $template = function_exists('tr')
                    ? tr('Calories should be close to the macro estimate of about %d kcal (protein × 4 + carbs × 4 + fat × 9).')
                    : 'Calories should be close to the macro estimate of about %d kcal (protein × 4 + carbs × 4 + fat × 9).';
                $errors['calories'] = sprintf($template, (int)round($estimatedCalories));
            }
        }

        return $errors;
    }

    /** Typed values ready for RecipeRepository::create/update. */
    public function normalized(array $data): array
    {
        return [
            'title' => (string)$data['title'],
            'description' => (string)$data['description'],
            'category' => (string)$data['category'],
            'prep_minutes' => (int)$data['prep_minutes'],
            'servings' => (int)$data['servings'],
            'calories' => (int)$data['calories'],
            'protein_g' => round((float)$this->toFloat($data['protein_g']), 1),
            'carbs_g' => round((float)$this->toFloat($data['carbs_g']), 1),
            'fat_g' => round((float)$this->toFloat($data['fat_g']), 1),
        ];
    }

    /** Admin manages everything; a coach manages only the recipes they authored. */
    public function canManage(User $user, array $recipe): bool
    {
        return $user->getRoleName() === 'admin'
            || ($user->getRoleName() === 'coach' && (int)$recipe['author_id'] === $user->getId());
    }

    // =========================================================================
    // STEP FILES
    // =========================================================================

    /** True when the browser sent more data than PHP accepts (PHP then empties $_POST and $_FILES). */
    public function uploadTooLarge(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
            && empty($_POST)
            && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
    }

    /** 'video', 'image' or 'document' (used by the views to choose how to display a step). */
    public static function fileKind(string $path): string
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return self::ALLOWED_EXTENSIONS[$extension] ?? 'document';
    }

    /**
     * Validates and stores the uploaded step files ($_FILES['step_files']).
     * Files get a random name; the original name is never used.
     *
     * @return array{0: string[], 1: ?string} [stored paths, error message or null]
     */
    public function storeUploads(?array $files): array
    {
        if ($files === null || !isset($files['name'])) {
            return [[], null];
        }

        $items = [];
        foreach ((array)$files['name'] as $index => $name) {
            $error = (int)($files['error'][$index] ?? UPLOAD_ERR_NO_FILE);
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $items[] = [
                'name' => (string)$name,
                'tmp' => (string)($files['tmp_name'][$index] ?? ''),
                'size' => (int)($files['size'][$index] ?? 0),
                'error' => $error,
            ];
        }

        if ($items === []) {
            return [[], null];
        }
        if (count($items) > self::MAX_FILES) {
            return [[], 'You can upload at most ' . self::MAX_FILES . ' files at a time.'];
        }

        $allowedList = implode(', ', array_keys(self::ALLOWED_EXTENSIONS));
        if (!class_exists('finfo')) {
            error_log('[RecipeController::storeUploads] PHP fileinfo extension unavailable; rejecting upload.');
            return [[], 'File verification service is unavailable. Please contact an administrator.'];
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $extensions = [];

        // 1) Check every file before storing any of them.
        foreach ($items as $item) {
            if ($item['error'] === UPLOAD_ERR_INI_SIZE || $item['error'] === UPLOAD_ERR_FORM_SIZE) {
                return [[], '"' . $item['name'] . '" is too large (maximum 20 MB per file).'];
            }
            if ($item['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($item['tmp'])) {
                return [[], '"' . $item['name'] . '" could not be uploaded. Please try again.'];
            }
            if ($item['size'] > self::MAX_FILE_BYTES) {
                return [[], '"' . $item['name'] . '" is too large (maximum 20 MB per file).'];
            }

            $extension = strtolower(pathinfo($item['name'], PATHINFO_EXTENSION));
            if (!isset(self::ALLOWED_EXTENSIONS[$extension])) {
                return [[], '"' . $item['name'] . '" is not an allowed file type. Allowed: ' . $allowedList . '.'];
            }
            if ($finfo !== null) {
                $mime = (string)$finfo->file($item['tmp']);
                if (!in_array($mime, self::ALLOWED_MIME_TYPES[$extension], true)) {
                    return [[], '"' . $item['name'] . '" does not look like a real .' . $extension . ' file.'];
                }
            }
            $extensions[] = $extension;
        }

        // 2) Store them with random names.
        $directory = __DIR__ . '/../../' . self::UPLOAD_FOLDER;
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            return [[], 'The upload folder could not be created.'];
        }

        $stored = [];
        foreach ($items as $index => $item) {
            $fileName = bin2hex(random_bytes(16)) . '.' . $extensions[$index];
            if (!move_uploaded_file($item['tmp'], $directory . '/' . $fileName)) {
                $this->deleteFiles($stored);
                return [[], 'The files could not be saved. Please try again.'];
            }
            $stored[] = self::UPLOAD_FOLDER . '/' . $fileName;
        }

        return [$stored, null];
    }

    /**
     * Validates and stores a single replacement step file ($_FILES['step_file']),
     * reusing the exact storeUploads() security pipeline.
     *
     * @return array{0: ?string, 1: ?string} [stored path or null, error message or null]
     */
    public function storeSingleUpload(?array $file): array
    {
        if ($file === null || !isset($file['name']) || is_array($file['name'])) {
            return [null, 'Please select a replacement file.'];
        }
        $errCode = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errCode === UPLOAD_ERR_NO_FILE) {
            return [null, 'Please select a replacement file.'];
        }
        $wrapped = [
            'name'     => [(string)$file['name']],
            'tmp_name' => [(string)($file['tmp_name'] ?? '')],
            'size'     => [(int)($file['size'] ?? 0)],
            'error'    => [$errCode],
        ];
        [$stored, $uploadError] = $this->storeUploads($wrapped);
        if ($uploadError !== null) {
            return [null, $uploadError];
        }
        if ($stored === []) {
            return [null, 'Please select a replacement file.'];
        }
        return [$stored[0], null];
    }

    /**
     * Safely deletes stored step files from disk.
     * - Restricts strictly to `Views/assets/uploads/recipes/<filename>` or legacy `uploads/recipes/<filename>` (rejects external URLs, path traversal, symlinks, `.htaccess`).
     * - When $pdo is provided, preserves any file still referenced by another `recipe_steps` row.
     * - Logs filesystem unlink errors without exposing internal server paths to users.
     */
    public function deleteFiles(array $paths, ?PDO $pdo = null): void
    {
        $baseDir = realpath(__DIR__ . '/../../' . self::UPLOAD_FOLDER);
        if ($baseDir === false || !is_dir($baseDir)) {
            return;
        }
        $normalizedBase = rtrim($baseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        $recipeRepo = $pdo !== null ? new RecipeRepository($pdo) : null;

        foreach (array_unique(array_map('strval', $paths)) as $rawPath) {
            $trimmed = trim($rawPath);
            if ($trimmed === '') {
                continue;
            }
            // Reject external URLs, protocol schemes, backslashes, traversal, or unexpected directories
            if (
                preg_match('#^[a-z][a-z0-9+\-.]*://#i', $trimmed)
                || str_contains($trimmed, '..')
                || str_contains($trimmed, '\\')
                || !preg_match('~\A(?:Views/assets/)?uploads/recipes/([A-Za-z0-9._-]+)\z~', $trimmed, $m)
            ) {
                error_log('[RecipeController::deleteFiles] Skipped non-managed or unsafe media path.');
                continue;
            }

            $fileName = $m[1];
            if ($fileName === '.htaccess' || str_starts_with($fileName, '.')) {
                continue;
            }

            // Preserve shared files still referenced by another recipe_steps record
            if ($recipeRepo !== null) {
                try {
                    if ($recipeRepo->countStepFileReferences($trimmed) > 0) {
                        continue;
                    }
                } catch (Throwable $e) {
                    error_log('[RecipeController::deleteFiles] Shared-reference check failed; preserving file.');
                    continue;
                }
            }

            $candidate = $normalizedBase . $fileName;
            if (is_link($candidate)) {
                error_log('[RecipeController::deleteFiles] Refused to delete symbolic link.');
                continue;
            }
            if (!file_exists($candidate)) {
                continue;
            }

            $realTarget = realpath($candidate);
            if ($realTarget === false || !str_starts_with($realTarget, $normalizedBase) || !is_file($realTarget)) {
                error_log('[RecipeController::deleteFiles] Resolved target outside upload directory.');
                continue;
            }

            if (!@unlink($realTarget)) {
                error_log('[RecipeController::deleteFiles] Unable to remove step file: ' . $fileName);
            }
        }
    }

    // =========================================================================

    private function isIntBetween(mixed $value, int $min, int $max): bool
    {
        if (!is_scalar($value)) {
            return false;
        }
        $int = filter_var($value, FILTER_VALIDATE_INT);

        return $int !== false && $int >= $min && $int <= $max;
    }

    private function toFloat(mixed $value): ?float
    {
        if (!is_scalar($value)) {
            return null;
        }
        $normalized = str_replace(',', '.', trim((string)$value));
        $float = filter_var($normalized, FILTER_VALIDATE_FLOAT);
        if ($float === false || !is_finite((float)$float)) {
            return null;
        }

        return (float)$float;
    }

    public function handleRoute(string $action, AuthController $authController, PDO $pdo, ?string $flashMessage = null, string $flashType = 'success'): void
    {
        switch ($action) {
    case 'recipes':
        $currentUser      = $authController->getCurrentUser();
        $recipeRepository = new RecipeRepository($pdo);
        $rawCategory      = $_GET['category'] ?? '';
        $activeCategory   = is_string($rawCategory) ? trim($rawCategory) : '';
        if (!in_array($activeCategory, RecipeController::CATEGORIES, true)) {
            $activeCategory = '';
        }
        $rawSearch   = $_GET['q'] ?? '';
        $search      = is_string($rawSearch) ? trim($rawSearch) : '';
        $sort = is_string($_GET['sort'] ?? null) && isset(self::BROWSE_SORTS[$_GET['sort']]) ? $_GET['sort'] : 'recent';
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $category = $activeCategory !== '' ? $activeCategory : null;
        $totalRecipes = $recipeRepository->countRecipes($category, $search);
        $pageCount = max(1, (int)ceil($totalRecipes / self::BROWSE_PAGE_SIZE));
        $page = min($pageCount, max(1, $requestedPage === false ? 1 : $requestedPage));
        $recipes = $recipeRepository->recipes($category, $search, null, $sort, self::BROWSE_PAGE_SIZE, ($page - 1) * self::BROWSE_PAGE_SIZE);
        require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';
        $verifiedCoachIds = (new AdvancedFeaturesRepository($pdo))->getVerifiedActiveCoachIdSet();
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'recipes';
        require __DIR__ . '/../../Views/Frontoffice/nutrition/recipes.php';
        break;

    case 'recipe_details':
        $currentUser      = $authController->getCurrentUser();
        $recipeRepository = new RecipeRepository($pdo);
        $recipeController = $this;
        $recipe           = $recipeRepository->find((int)($_GET['id'] ?? 0));
        if (!$recipe) {
            AuthController::flash('Recipe not found.', 'error');
            header('Location: index.php?action=recipes');
            exit;
        }
        require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';
        $relatedResources = (new AdvancedFeaturesRepository($pdo))->getModuleRelatedResources('nutrition', [
            'recipe_id' => (int)$recipe['id'],
            'category'  => (string)($recipe['category'] ?? ''),
            'calories'  => (int)($recipe['calories'] ?? 0),
            'protein_g' => (float)($recipe['protein_g'] ?? 0),
        ]);
        $canManage   = $currentUser && $recipeController->canManage($currentUser, $recipe);
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'recipes';
        require __DIR__ . '/../../Views/Frontoffice/nutrition/recipeDetails.php';
        break;


    case 'admin_recipes':
    case 'coach_recipes':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        $recipeRepository = new RecipeRepository($pdo);
        $recipeController = $this;
        $isAdmin     = $currentUser->getRoleName() === 'admin';
        $recipes     = $recipeRepository->recipes(null, null, $isAdmin ? null : $currentUser->getId());
        $stats       = $recipeRepository->stats($isAdmin ? null : $currentUser->getId());
        $editing     = null;
        $errors      = [];
        $old         = $recipeController->defaults();
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_recipes';
        require __DIR__ . '/../../Views/Backoffice/nutrition/recipes.php';
        break;

    case 'admin_create_recipe':
    case 'coach_create_recipe':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        $recipeRepository = new RecipeRepository($pdo);
        $recipeController = $this;
        $isAdmin = $currentUser->getRoleName() === 'admin';
        $errors  = [];
        $old     = $recipeController->defaults();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $recipeController->fromPost($_POST);
            if ($recipeController->uploadTooLarge()) {
                $errors['files'] = 'The upload is too large. Use smaller files (maximum 20 MB each).';
            } elseif (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors['csrf'] = 'Your form has expired. Please try again.';
            } else {
                $errors   = $recipeController->validate($old);
                $newFiles = [];
                if (empty($errors)) {
                    [$newFiles, $uploadError] = $recipeController->storeUploads($_FILES['step_files'] ?? null);
                    if ($uploadError !== null) {
                        $errors['files'] = $uploadError;
                    }
                }
                if (empty($errors)) {
                    try {
                        $recipeRepository->create(
                            $recipeController->normalized($old),
                            $currentUser->getId(),
                            $newFiles
                        );
                    } catch (Throwable $error) {
                        $recipeController->deleteFiles($newFiles);
                        throw $error;
                    }
                    AuthController::flash('Recipe created successfully.');
                    header('Location: index.php?action=' . ($isAdmin ? 'admin_recipes' : 'coach_recipes'));
                    exit;
                }
            }
        }
        $recipes     = $recipeRepository->recipes(null, null, $isAdmin ? null : $currentUser->getId());
        $stats       = $recipeRepository->stats($isAdmin ? null : $currentUser->getId());
        $editing     = null;
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_recipes';
        require __DIR__ . '/../../Views/Backoffice/nutrition/recipes.php';
        break;

    case 'admin_edit_recipe':
    case 'coach_edit_recipe':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        $recipeRepository = new RecipeRepository($pdo);
        $recipeController = $this;
        $isAdmin = $currentUser->getRoleName() === 'admin';
        $editing = $recipeRepository->find((int)($_GET['id'] ?? $_POST['id'] ?? 0));
        if (!$editing || !$recipeController->canManage($currentUser, $editing)) {
            AuthController::flash('Recipe not found or access denied.', 'error');
            header('Location: index.php?action=' . ($isAdmin ? 'admin_recipes' : 'coach_recipes'));
            exit;
        }
        $errors = [];
        $old    = $recipeController->fromRecipe($editing);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $recipeController->fromPost($_POST);
            if ($recipeController->uploadTooLarge()) {
                $errors['files'] = 'The upload is too large. Use smaller files (maximum 20 MB each).';
            } elseif (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors['csrf'] = 'Your form has expired. Please try again.';
            } else {
                $errors   = $recipeController->validate($old);
                $newFiles = [];
                if (empty($errors)) {
                    [$newFiles, $uploadError] = $recipeController->storeUploads($_FILES['step_files'] ?? null);
                    if ($uploadError !== null) {
                        $errors['files'] = $uploadError;
                    }
                }
                if (empty($errors)) {
                    $removeIds = array_map('intval', (array)($_POST['remove_steps'] ?? []));
                    try {
                        $removedFiles = $recipeRepository->update(
                            $editing['id'],
                            $recipeController->normalized($old),
                            $newFiles,
                            $removeIds
                        );
                    } catch (Throwable $error) {
                        $recipeController->deleteFiles($newFiles);
                        throw $error;
                    }
                    if ($removedFiles === false) {
                        $recipeController->deleteFiles($newFiles);
                        AuthController::flash('Recipe not found.', 'error');
                    } else {
                        $recipeController->deleteFiles($removedFiles, $pdo);
                        AuthController::flash('Recipe updated successfully.');
                    }
                    header('Location: index.php?action=' . ($isAdmin ? 'admin_recipes' : 'coach_recipes'));
                    exit;
                }
            }
        }
        $recipes     = $recipeRepository->recipes(null, null, $isAdmin ? null : $currentUser->getId());
        $stats       = $recipeRepository->stats($isAdmin ? null : $currentUser->getId());
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_recipes';
        require __DIR__ . '/../../Views/Backoffice/nutrition/recipes.php';
        break;

    case 'admin_edit_recipe_step':
    case 'coach_edit_recipe_step':
        $currentUser = $authController->requireAuth();
        $role        = $currentUser->getRoleName();
        $isAdmin     = $role === 'admin';
        if ($action === 'admin_edit_recipe_step' && !$isAdmin) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        if (!in_array($role, ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        $prefix           = $isAdmin ? 'admin' : 'coach';
        $backList         = 'index.php?action=' . $prefix . '_recipes';
        $recipeRepository = new RecipeRepository($pdo);
        $recipeController = $this;
        $recipeId         = (int)($_POST['recipe_id'] ?? $_GET['recipe_id'] ?? 0);
        $stepId           = (int)($_POST['step_id'] ?? $_GET['step_id'] ?? 0);
        $recipe           = $recipeRepository->find($recipeId);
        $step             = $recipe ? $recipeRepository->findStep($stepId, $recipeId) : null;
        if (!$recipe || !$recipeController->canManage($currentUser, $recipe) || !$step) {
            AuthController::flash('Recipe step not found or access denied.', 'error');
            header('Location: ' . $backList);
            exit;
        }
        $backDetails = 'index.php?action=' . $prefix . '_recipe_details&id=' . (int)$recipe['id'];
        $errors      = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if ($recipeController->uploadTooLarge()) {
                $errors['step_file'] = 'The upload is too large. Use smaller files (maximum 20 MB each).';
            } elseif (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors['csrf'] = 'Your form has expired. Please try again.';
            } else {
                [$newFile, $uploadError] = $recipeController->storeSingleUpload($_FILES['step_file'] ?? null);
                if ($uploadError !== null || $newFile === null) {
                    $errors['step_file'] = $uploadError ?? 'Please select a replacement file.';
                } else {
                    try {
                        $oldFile = $recipeRepository->replaceStepFile($step['id'], $recipe['id'], $newFile);
                    } catch (Throwable $error) {
                        $recipeController->deleteFiles([$newFile]);
                        throw $error;
                    }
                    if ($oldFile === null) {
                        $recipeController->deleteFiles([$newFile]);
                        AuthController::flash('Recipe step not found or access denied.', 'error');
                        header('Location: ' . $backDetails);
                        exit;
                    }
                    if ($oldFile !== $newFile) {
                        try {
                            $recipeController->deleteFiles([$oldFile], $pdo);
                        } catch (Throwable $cleanupErr) {
                            error_log('[RecipeController::editStep] Post-commit cleanup failed: ' . $cleanupErr->getMessage());
                        }
                    }
                    AuthController::flash('Recipe step updated successfully.');
                    header('Location: ' . $backDetails);
                    exit;
                }
            }
        }
        $csrfToken   = $authController->getCsrfToken();
        $currentPage = 'admin_recipes';
        require __DIR__ . '/../../Views/Backoffice/nutrition/editStep.php';
        break;

    case 'admin_recipe_details':
    case 'coach_recipe_details':
        $currentUser = $authController->requireAuth();
        $isAdmin = $currentUser->getRoleName() === 'admin';
        $back = $isAdmin ? 'index.php?action=admin_recipes' : 'index.php?action=coach_recipes';
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        $recipeRepository = new RecipeRepository($pdo);
        $recipeController = $this;
        $recipe = $recipeRepository->find((int)($_GET['id'] ?? 0));
        if (!$recipe || !$recipeController->canManage($currentUser, $recipe)) {
            AuthController::flash('Recipe not found or access denied.', 'error');
            header('Location: ' . $back);
            exit;
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../../Views/Backoffice/nutrition/recipeDetails.php';
        break;

    case 'admin_delete_recipe':
    case 'coach_delete_recipe':
        $currentUser = $authController->requireAuth();
        $isAdmin     = $currentUser->getRoleName() === 'admin';
        $back        = 'index.php?action=' . ($isAdmin ? 'admin_recipes' : 'coach_recipes');
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        HttpHelper::requirePost();
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
            header('Location: ' . $back);
            exit;
        }
        $recipeRepository = new RecipeRepository($pdo);
        $recipeController = $this;
        $target = $recipeRepository->find((int)($_POST['id'] ?? 0));
        if (!$target || !$recipeController->canManage($currentUser, $target)) {
            AuthController::flash('Recipe not found or access denied.', 'error');
        } else {
            $removedFiles = $recipeRepository->delete($target['id']);
            if ($removedFiles !== null) {
                $recipeController->deleteFiles($removedFiles, $pdo);
            }
            AuthController::flash('Recipe deleted.');
        }
        header('Location: ' . $back);
        exit;

    case 'fo_create_recipe':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        HttpHelper::requirePost();
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
            header('Location: index.php?action=recipes');
            exit;
        }
        $old = $this->fromPost($_POST);
        $errors = $this->validate($old);
        $savedFiles = [];
        if ($errors === []) {
            [$savedFiles, $uploadErr] = $this->storeUploads($_FILES['step_files'] ?? null);
            if ($uploadErr !== null) {
                $errors['step_files'] = $uploadErr;
            }
        }
        if ($errors !== []) {
            $this->deleteFiles($savedFiles);
            AuthController::flash((string)reset($errors), 'error');
            header('Location: index.php?action=recipes');
            exit;
        }
        $newId = (new RecipeRepository($pdo))->create($this->normalized($old), $currentUser->getId(), $savedFiles);
        AuthController::flash('Recipe created.');
        header('Location: index.php?action=recipe_details&id=' . $newId);
        exit;

    case 'fo_edit_recipe':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        HttpHelper::requirePost();
        $rid = (int)($_POST['id'] ?? 0);
        $recipeRepository = new RecipeRepository($pdo);
        $target = $recipeRepository->find($rid);
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
        } elseif (!$target || !$this->canManage($currentUser, $target)) {
            AuthController::flash('Recipe not found or access denied.', 'error');
        } else {
            $old = $this->fromPost($_POST);
            $errors = $this->validate($old);
            $savedFiles = [];
            if ($errors === []) {
                [$savedFiles, $uploadErr] = $this->storeUploads($_FILES['step_files'] ?? null);
                if ($uploadErr !== null) {
                    $errors['step_files'] = $uploadErr;
                }
            }
            if ($errors !== []) {
                $this->deleteFiles($savedFiles);
                AuthController::flash((string)reset($errors), 'error');
            } else {
                $removed = $recipeRepository->update($rid, $this->normalized($old), $savedFiles, []);
                if (is_array($removed)) {
                    $this->deleteFiles($removed, $pdo);
                }
                AuthController::flash('Recipe updated.');
            }
        }
        header('Location: index.php?action=recipe_details&id=' . $rid);
        exit;

    case 'fo_edit_recipe_step':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        HttpHelper::requirePost();
        $rid = (int)($_POST['recipe_id'] ?? 0);
        $stepId = (int)($_POST['step_id'] ?? 0);
        $recipeRepository = new RecipeRepository($pdo);
        $target = $recipeRepository->find($rid);
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
        } elseif (!$target || !$this->canManage($currentUser, $target)) {
            AuthController::flash('Recipe step not found or access denied.', 'error');
        } else {
            [$newFile, $uploadErr] = $this->storeSingleUpload($_FILES['step_file'] ?? null);
            if ($uploadErr !== null || $newFile === null) {
                AuthController::flash((string)($uploadErr ?? 'Please select a replacement file.'), 'error');
            } else {
                $oldFile = $recipeRepository->replaceStepFile($stepId, $rid, $newFile);
                if ($oldFile === null) {
                    $this->deleteFiles([$newFile]);
                    AuthController::flash('Recipe step not found or access denied.', 'error');
                } else {
                    if ($oldFile !== $newFile) {
                        $this->deleteFiles([$oldFile], $pdo);
                    }
                    AuthController::flash('Recipe step updated successfully.');
                }
            }
        }
        header('Location: index.php?action=recipe_details&id=' . $rid);
        exit;

    case 'fo_add_recipe_step':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        HttpHelper::requirePost();
        $rid = (int)($_POST['recipe_id'] ?? 0);
        $recipeRepository = new RecipeRepository($pdo);
        $target = $recipeRepository->find($rid);
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
        } elseif (!$target || !$this->canManage($currentUser, $target)) {
            AuthController::flash('Recipe not found or access denied.', 'error');
        } else {
            [$newFile, $uploadErr] = $this->storeSingleUpload($_FILES['step_file'] ?? null);
            if ($uploadErr !== null || $newFile === null) {
                AuthController::flash((string)($uploadErr ?? 'Please select a file.'), 'error');
            } else {
                $recipeRepository->addSingleStep($rid, $newFile);
                AuthController::flash('Recipe step added.');
            }
        }
        header('Location: index.php?action=recipe_details&id=' . $rid);
        exit;

    case 'fo_delete_recipe_step':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        HttpHelper::requirePost();
        $rid = (int)($_POST['recipe_id'] ?? 0);
        $stepId = (int)($_POST['step_id'] ?? 0);
        $recipeRepository = new RecipeRepository($pdo);
        $target = $recipeRepository->find($rid);
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
        } elseif (!$target || !$this->canManage($currentUser, $target)) {
            AuthController::flash('Recipe step not found or access denied.', 'error');
        } else {
            $removedFile = $recipeRepository->deleteSingleStep($stepId, $rid);
            if ($removedFile === null) {
                AuthController::flash('Recipe step not found or access denied.', 'error');
            } else {
                $this->deleteFiles([$removedFile], $pdo);
                AuthController::flash('Recipe step deleted.');
            }
        }
        header('Location: index.php?action=recipe_details&id=' . $rid);
        exit;

    case 'fo_delete_recipe':
        $currentUser = $authController->requireAuth();
        if (!in_array($currentUser->getRoleName(), ['admin', 'coach'], true)) {
            http_response_code(403);
            echo '403 Access Denied';
            break;
        }
        HttpHelper::requirePost();
        if (!$authController->verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('Your form has expired. Please try again.', 'error');
        } else {
            $recipeRepository = new RecipeRepository($pdo);
            $target = $recipeRepository->find((int)($_POST['id'] ?? 0));
            if (!$target || !$this->canManage($currentUser, $target)) {
                AuthController::flash('Recipe not found or access denied.', 'error');
            } else {
                $removed = $recipeRepository->delete($target['id']);
                if ($removed !== null) {
                    $this->deleteFiles($removed, $pdo);
                }
                AuthController::flash('Recipe deleted.');
            }
        }
        header('Location: index.php?action=recipes');
        exit;
        }
    }
}
