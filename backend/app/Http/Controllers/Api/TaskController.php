<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\TaskFilterRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Requests\Task\UpdateTaskStatusRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class TaskController extends Controller
{
    public function index(TaskFilterRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $tasks = $request->user()
            ->tasks()
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['priority'] ?? null, fn ($query, $priority) => $query->where('priority', $priority))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('title', 'like', "%{$search}%"))
            ->latest()
            ->get();

        return TaskResource::collection($tasks);
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = $request->user()->tasks()->create(array_merge([
            'status' => 'pending',
            'priority' => 'medium',
        ], $request->validated()));

        return TaskResource::make($task)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Request $request, int $task): TaskResource
    {
        return TaskResource::make($this->findUserTask($request, $task));
    }

    public function update(UpdateTaskRequest $request, int $task): TaskResource|JsonResponse
    {
        $task = $this->findUserTask($request, $task);

        if ($task->isDone()) {
            return $this->taskAlreadyDoneResponse();
        }

        $task->update($request->validated());

        return TaskResource::make($task->refresh());
    }

    public function destroy(Request $request, int $task): JsonResponse
    {
        $this->findUserTask($request, $task)->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    public function updateStatus(UpdateTaskStatusRequest $request, int $task): TaskResource|JsonResponse
    {
        $task = $this->findUserTask($request, $task);

        if ($task->isDone()) {
            return $this->taskAlreadyDoneResponse();
        }

        $task->update([
            'status' => $request->validated('status'),
        ]);

        return TaskResource::make($task->refresh());
    }

    private function findUserTask(Request $request, int $task): Task
    {
        return $request->user()->tasks()->whereKey($task)->firstOrFail();
    }

    private function taskAlreadyDoneResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'Done tasks cannot be edited.',
        ], Response::HTTP_CONFLICT);
    }
}
