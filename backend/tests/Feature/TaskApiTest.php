<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_list_only_own_tasks_with_filters(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Task::factory()->for($user)->create([
            'title' => 'Build Laravel API',
            'status' => 'pending',
            'priority' => 'high',
        ]);
        Task::factory()->for($user)->create([
            'title' => 'Write Vue screen',
            'status' => 'done',
            'priority' => 'low',
        ]);
        Task::factory()->for($otherUser)->create([
            'title' => 'Build Laravel API from another user',
            'status' => 'pending',
            'priority' => 'high',
        ]);

        $response = $this->actingAs($user, 'api')->getJson('/api/tasks?status=pending&priority=high&search=Laravel');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Build Laravel API');
    }

    public function test_authenticated_user_can_create_task(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'api')->postJson('/api/tasks', [
            'title' => 'Create task endpoint',
            'description' => 'Implement task creation',
            'priority' => 'medium',
            'due_date' => '2026-06-25',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.priority', 'medium');

        $this->assertDatabaseHas('tasks', [
            'user_id' => $user->id,
            'title' => 'Create task endpoint',
        ]);
    }

    public function test_user_cannot_read_update_or_delete_another_users_task(): void
    {
        $user = User::factory()->create();
        $otherTask = Task::factory()->for(User::factory())->create();

        $this->actingAs($user, 'api')->getJson("/api/tasks/{$otherTask->id}")->assertNotFound();
        $this->actingAs($user, 'api')->putJson("/api/tasks/{$otherTask->id}", [
            'title' => 'Unauthorized update',
        ])->assertNotFound();
        $this->actingAs($user, 'api')->deleteJson("/api/tasks/{$otherTask->id}")->assertNotFound();

        $this->assertDatabaseHas('tasks', [
            'id' => $otherTask->id,
            'title' => $otherTask->title,
        ]);
    }

    public function test_done_task_cannot_be_edited_or_changed_status(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create([
            'status' => 'done',
        ]);

        $this->actingAs($user, 'api')
            ->putJson("/api/tasks/{$task->id}", [
                'title' => 'Updated title',
            ])
            ->assertConflict();

        $this->actingAs($user, 'api')
            ->patchJson("/api/tasks/{$task->id}/status", [
                'status' => 'pending',
            ])
            ->assertConflict();
    }

    public function test_dashboard_returns_counts_for_authenticated_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Task::factory()->for($user)->create(['status' => 'pending']);
        Task::factory()->for($user)->create(['status' => 'in_progress']);
        Task::factory()->for($user)->create(['status' => 'done']);
        Task::factory()->for($otherUser)->create(['status' => 'done']);

        $this->actingAs($user, 'api')
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.pending', 1)
            ->assertJsonPath('data.in_progress', 1)
            ->assertJsonPath('data.done', 1);
    }
}
