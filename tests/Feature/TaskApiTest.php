<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_title_cannot_contain_only_whitespace(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/tasks', [
            'title' => " \t ",
            'priority' => 'normal',
            'status' => 'pending',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('title');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_creating_task_returns_field_specific_messages_for_missing_required_data(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/tasks', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'priority', 'status'])
            ->assertJsonPath('errors.title.0', 'El título es obligatorio.')
            ->assertJsonPath('errors.priority.0', 'La prioridad es obligatoria.')
            ->assertJsonPath('errors.status.0', 'El estado es obligatorio.');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_tasks_can_be_created_listed_read_updated_and_soft_deleted(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $created = $this->postJson('/api/tasks', [
            'title' => '  Plan release  ',
            'description' => 'Prepare the release',
            'priority' => 'high',
            'due_date' => '2026-12-20',
            'status' => 'pending',
        ]);

        $created->assertCreated()
            ->assertJsonPath('data.title', 'Plan release')
            ->assertJsonPath('data.user_id', $user->id);

        $taskId = $created->json('data.id');

        $this->getJson('/api/tasks')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/tasks/{$taskId}")
            ->assertOk()
            ->assertJsonPath('data.due_date', '2026-12-20');

        $this->patchJson("/api/tasks/{$taskId}", [
            'title' => 'Release deployed',
            'description' => null,
        ])->assertOk()
            ->assertJsonPath('data.title', 'Release deployed')
            ->assertJsonPath('data.description', null)
            ->assertJsonPath('data.user_id', $user->id);

        $this->deleteJson("/api/tasks/{$taskId}")->assertNoContent();

        $this->assertSoftDeleted(Task::class, ['id' => $taskId]);
    }

    public function test_updating_task_rejects_a_whitespace_only_title(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $task = Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Original title',
            'priority' => 'normal',
            'status' => 'pending',
        ]);

        $this->patchJson("/api/tasks/{$task->id}", ['title' => '   '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
    }

    public function test_updating_task_returns_field_specific_messages_for_null_required_data(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $task = Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Original title',
            'priority' => 'normal',
            'status' => 'pending',
        ]);

        $response = $this->patchJson("/api/tasks/{$task->id}", [
            'title' => null,
            'priority' => null,
            'status' => null,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'priority', 'status'])
            ->assertJsonPath('errors.title.0', 'El título no puede estar vacío.')
            ->assertJsonPath('errors.priority.0', 'La prioridad es obligatoria.')
            ->assertJsonPath('errors.status.0', 'El estado es obligatorio.');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Original title',
            'priority' => 'normal',
            'status' => 'pending',
        ]);
    }

    public function test_task_routes_require_authentication_and_hide_other_users_tasks(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherTask = Task::query()->create([
            'user_id' => $otherUser->id,
            'title' => 'Private task',
            'priority' => 'normal',
            'status' => 'pending',
        ]);

        $this->getJson('/api/tasks')->assertUnauthorized();

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/tasks/{$otherTask->id}")->assertNotFound();
        $this->patchJson("/api/tasks/{$otherTask->id}", ['title' => 'Changed'])
            ->assertNotFound();
        $this->deleteJson("/api/tasks/{$otherTask->id}")->assertNotFound();

        $this->assertDatabaseHas('tasks', [
            'id' => $otherTask->id,
            'title' => 'Private task',
        ]);
    }
}
