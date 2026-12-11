<?php

namespace App\Http\Controllers;

use App\DTOs\TaskData;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class TaskController extends Controller
{
    public function __construct(private readonly TaskService $tasks) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return TaskResource::collection($this->tasks->all($this->userId($request)));
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = $this->tasks->create(
            TaskData::fromValidated($request->validated(), $this->userId($request)),
        );

        return (new TaskResource($task))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(int $task, Request $request): TaskResource
    {
        return new TaskResource($this->tasks->findForUser($task, $this->userId($request)));
    }

    public function update(UpdateTaskRequest $request, int $task): TaskResource
    {
        $updatedTask = $this->tasks->updateForUser(
            $task,
            $this->userId($request),
            TaskData::fromValidated($request->validated()),
        );

        return new TaskResource($updatedTask);
    }

    public function destroy(int $task, Request $request): Response
    {
        $this->tasks->deleteForUser($task, $this->userId($request));

        return response()->noContent();
    }

    private function userId(Request $request): int
    {
        return (int) $request->user()->getAuthIdentifier();
    }
}
