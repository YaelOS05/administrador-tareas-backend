<?php

namespace App\Services\Impl;

use App\DTOs\TaskData;
use App\Models\Task;
use App\Services\TaskServiceI;
use App\Repositories\TaskRepository;
use Illuminate\Database\Eloquent\Collection;

class TaskServiceImpl implements TaskServiceI
{
    public function __construct(private readonly TaskRepository $tasksRepository) {}

    /**
     * @return Collection<int, Task>
     */
    public function all(int $userId): Collection
    {
        return $this->tasksRepository->allForUser($userId);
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
