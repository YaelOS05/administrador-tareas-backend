<?php

namespace App\Services\Impl;

use App\DTOs\TaskData;
use App\Models\Task;
use App\Repositories\TaskRepository;
use App\Services\TaskServiceI;
use Illuminate\Database\Eloquent\Collection;

class TaskServiceImpl implements TaskServiceI
{
    public function __construct(private readonly TaskRepository $tasksRepository) {}

    /**
     * @param  array{status?: string, priority?: string, search?: string|null, sort_by?: string, sort_direction?: string}  $filters
     * @return Collection<int, Task>
     */
    public function all(int $userId, array $filters): Collection
    {
        return $this->tasksRepository->allForUser($userId, $filters);
    }

    /**
     * @param  array{status?: string, priority?: string, search?: string|null, sort_by?: string, sort_direction?: string}  $filters
     * @return array{todas: int, pendientes: int, completadas: int}
     */
    public function statusCountsForUser(int $userId, array $filters): array
    {
        return $this->tasksRepository->statusCountsForUser($userId, $filters);
    }

    /**
     * @return array{total_count: int, pending_count: int, overdue_count: int, completed_count: int}
     */
    public function summaryForUser(int $userId): array
    {
        return $this->tasksRepository->summaryForUser($userId);
    }

    public function create(TaskData $data): Task
    {
        return $this->tasksRepository->create($data);
    }

    public function findForUser(int $taskId, int $userId): Task
    {
        return $this->tasksRepository->findForUser($taskId, $userId);
    }

    public function updateForUser(int $taskId, int $userId, TaskData $data): Task
    {
        return $this->tasksRepository->update($this->tasksRepository->findForUser($taskId, $userId), $data);
    }

    public function deleteForUser(int $taskId, int $userId): void
    {
        $this->tasksRepository->delete($this->tasksRepository->findForUser($taskId, $userId));
    }
}
