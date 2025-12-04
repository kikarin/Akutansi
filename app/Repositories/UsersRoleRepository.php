<?php

namespace App\Repositories;

use App\Models\Role;
use App\Models\User;
use App\Models\UsersRole;
use App\Traits\RepositoryTrait;
use InvalidArgumentException;

class UsersRoleRepository
{
    use RepositoryTrait;
    
    protected $model;

    public function __construct(UsersRole $model)
    {
        $this->model = $model;
    }

    /**
     * Set roles untuk user (replace existing roles)
     *
     * @param int $userId
     * @param array $roleIds
     * @return void
     * @throws InvalidArgumentException
     */
    public function setRole(int $userId, array $roleIds): void
    {
        $this->validateRoleIds($roleIds);
        $this->validateRolesExist($roleIds);
        
        $user = User::findOrFail($userId);
        $currentRoleId = $user->current_role_id;
        
        $this->model->where('users_id', $userId)->delete();
        $this->insertUserRoles($userId, $roleIds);
        
        $this->updateCurrentRoleIfNeeded($user, $currentRoleId, $roleIds);
    }

    /**
     * Get roles untuk user tertentu
     */
    public function getUserRoles(int $userId)
    {
        return $this->model->with('role')
            ->where('users_id', $userId)
            ->get();
    }

    /**
     * Check apakah user memiliki role tertentu
     */
    public function hasRole(int $userId, $roleId): bool
    {
        $query = $this->model->where('users_id', $userId);

        return is_array($roleId)
            ? $query->whereIn('role_id', $roleId)->exists()
            : $query->where('role_id', $roleId)->exists();
    }

    /**
     * Add role ke user (tanpa menghapus role lama)
     *
     * @param int $userId
     * @param int|array $roleId
     * @return void
     * @throws InvalidArgumentException
     */
    public function addRole(int $userId, $roleId): void
    {
        $roleIds = $this->normalizeRoleIds($roleId);
        $this->validateRoleIds($roleIds);
        $this->validateRolesExist($roleIds);

        foreach ($roleIds as $roleId) {
            if (!$this->hasRole($userId, $roleId)) {
                $this->model->create([
                    'users_id' => $userId,
                    'role_id'  => $roleId,
                ]);
            }
        }
    }

    /**
     * Remove role dari user
     *
     * @param int $userId
     * @param int|array $roleId
     * @return void
     */
    public function removeRole(int $userId, $roleId): void
    {
        $user = User::findOrFail($userId);
        $currentRoleId = $user->current_role_id;
        $roleIdsToRemove = $this->normalizeRoleIds($roleId);
        
        $this->model->where('users_id', $userId)
            ->whereIn('role_id', $roleIdsToRemove)
            ->delete();
        
        $this->updateCurrentRoleIfRemoved($user, $currentRoleId, $roleIdsToRemove);
    }

    /**
     * Validate role IDs format
     */
    private function validateRoleIds(array $roleIds): void
    {
        if (empty($roleIds)) {
            throw new InvalidArgumentException('Role IDs must be a non-empty array');
        }
    }

    /**
     * Validate roles exist in database
     */
    private function validateRolesExist(array $roleIds): void
    {
        $validRoles = Role::whereIn('id', $roleIds)->pluck('id')->toArray();
        $invalidRoles = array_diff($roleIds, $validRoles);
        
        if (!empty($invalidRoles)) {
            throw new InvalidArgumentException('Invalid role IDs: ' . implode(', ', $invalidRoles));
        }
    }

    /**
     * Insert user roles in batch
     */
    private function insertUserRoles(int $userId, array $roleIds): void
    {
        $data = array_map(function ($roleId) use ($userId) {
            return [
                'users_id'   => $userId,
                'role_id'    => $roleId,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }, $roleIds);

        $this->model->insert($data);
    }

    /**
     * Update current role if it was removed
     */
    private function updateCurrentRoleIfNeeded(User $user, ?int $currentRoleId, array $newRoleIds): void
    {
        if ($currentRoleId && !in_array($currentRoleId, $newRoleIds)) {
            $user->current_role_id = $newRoleIds[0];
            $user->save();
        }
    }

    /**
     * Update current role if removed
     */
    private function updateCurrentRoleIfRemoved(User $user, ?int $currentRoleId, array $removedRoleIds): void
    {
        if (!$currentRoleId || !in_array($currentRoleId, $removedRoleIds)) {
            return;
        }

        $remainingRoles = $this->getUserRoles($user->id);
        
        $user->current_role_id = $remainingRoles->isNotEmpty()
            ? $remainingRoles->first()->role_id
            : null;
        $user->save();
    }

    /**
     * Normalize role ID to array
     */
    private function normalizeRoleIds($roleId): array
    {
        return is_array($roleId) ? $roleId : [$roleId];
    }
}
