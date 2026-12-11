<?php

namespace App\Services;

use App\DTOs\TaskData;
use App\Models\Task;
use App\Repositories\TaskRepository;
use Illuminate\Database\Eloquent\Collection;

class TaskService
{
    public function __construct(private readonly TaskRepository $tasks) {}

    /**
     * @return Collection<int, Task>
     */
    public function all(int $userId): Collection
    {
        return $this->tasks->allForUser($userId);
    }

    public function create(TaskData $data): Task
    {
        return $this->tasks->create($data);
    }

    public function findForUser(int $taskId, int $userId): Task
    {
        return $this->tasks->findForUser($taskId, $userId);
    }

    public function updateForUser(int $taskId, int $userId, TaskData $data): Task
    {
        return $this->tasks->update($this->tasks->findForUser($taskId, $userId), $data);
    }

    public function deleteForUser(int $taskId, int $userId): void
    {
        $this->tasks->delete($this->tasks->findForUser($taskId, $userId));
    }
}
