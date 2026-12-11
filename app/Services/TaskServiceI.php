<?php

namespace App\Services;

use App\DTOs\TaskData;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;

interface TaskServiceI{
    public function all(int $userId): Collection;

    public function create(TaskData $data): Task;

    public function findForUser(int $taskId, int $userId): Task;

    public function updateForUser(int $taskId, int $userId, TaskData $data): Task;

    public function deleteForUser(int $taskId, int $userId): void;
}
