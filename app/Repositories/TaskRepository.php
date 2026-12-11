<?php

namespace App\Repositories;

use App\DTOs\TaskData;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;

class TaskRepository
{
    /**
     * @return Collection<int, Task>
     */
    public function allForUser(int $userId): Collection
    {
        return Task::query()->where('user_id', $userId)->latest()->get();
    }

    public function create(TaskData $data): Task
    {
        return Task::query()->create($data->toArray());
    }

    public function findForUser(int $taskId, int $userId): Task
    {
        return Task::query()
            ->where('user_id', $userId)
            ->findOrFail($taskId);
    }

    public function update(Task $task, TaskData $data): Task
    {
        $task->update($data->toArray());

        return $task->refresh();
    }

    public function delete(Task $task): void
    {
        $task->delete();
    }
}
