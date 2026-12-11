<?php

namespace App\Services;

use App\DTOs\TaskData;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;

interface TaskServiceI
{
    /**
     * @param  array{status?: string, priority?: string, search?: string|null, sort_by?: string, sort_direction?: string}  $filters
     * @return Collection<int, Task>
     */
    public function all(int $userId, array $filters): Collection;

    /**
     * @param  array{status?: string, priority?: string, search?: string|null, sort_by?: string, sort_direction?: string}  $filters
     * @return array{todas: int, pendientes: int, completadas: int}
     */
    public function statusCountsForUser(int $userId, array $filters): array;

    /**
     * @return array{total_count: int, pending_count: int, overdue_count: int, completed_count: int}
     */
    public function summaryForUser(int $userId): array;

    public function create(TaskData $data): Task;

    public function findForUser(int $taskId, int $userId): Task;

    public function updateForUser(int $taskId, int $userId, TaskData $data): Task;

    public function deleteForUser(int $taskId, int $userId): void;
}
