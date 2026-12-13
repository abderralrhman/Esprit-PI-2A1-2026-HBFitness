<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Models/User/Role.php';
require_once __DIR__ . '/../../Models/User/UserStatus.php';
require_once __DIR__ . '/../../Models/User/RoleRepository.php';
require_once __DIR__ . '/../../Models/User/UserRepository.php';
require_once __DIR__ . '/AuthController.php';

/**
 * Controllers/RoleController.php
 * Role & Account Status management (CSRF + Admin Protection; delegates SQL to RoleRepository/UserRepository)
 */
class RoleController
{
    private RoleRepository $roleRepo;
    private UserRepository $userRepo;
    private AuthController $auth;

    public function __construct(?AuthController $auth = null, ?RoleRepository $roleRepo = null, ?UserRepository $userRepo = null)
    {
        $this->roleRepo = $roleRepo ?? new RoleRepository();
        $this->userRepo = $userRepo ?? new UserRepository();
        $this->auth     = $auth ?? new AuthController();
    }

    /**
     * @return Role[]
     */
    public function getAllRoles(): array
    {
        return $this->roleRepo->getAllRoles();
    }

    /**
     * @return UserStatus[]
     */
    public function getAllStatuses(): array
    {
        return $this->roleRepo->getAllStatuses();
    }

    /**
     * Updates a user's role and/or status from Backoffice -> Manage Roles.
     */
    public function updateUserRoleAndStatus(int $userId, int $roleId, int $statusId, int $currentAdminId, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token. Please try again.'];
        }
        if ($userId <= 0) {
            return ['Invalid user ID.'];
        }

        if (!$this->userRepo->existsById($userId)) {
            return ['User account not found.'];
        }

        $roleName = $this->roleRepo->getRoleNameById($roleId);
        if ($roleName === '') {
            return ['Selected role is invalid.'];
        }

        $statusName = $this->roleRepo->getStatusNameById($statusId);
        if ($statusName === '') {
            return ['Selected account status is invalid.'];
        }

        // Protect currently logged-in admin from self-demotion or self-suspension
        if ($userId === $currentAdminId) {
            if ($roleName !== 'admin') {
                return ['You cannot remove your own administrator role.'];
            }
            if ($statusName !== 'active') {
                return ['You cannot suspend your own administrator account.'];
            }
        }

        $ok = $this->roleRepo->updateUserRoleAndStatus($userId, $roleId, $statusId, $roleName, $currentAdminId);
        return $ok ? [] : ['Failed to update user role and status.'];
    }
}
