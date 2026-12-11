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
            'status' => 'Pendiente',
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
            'status' => 'Pendiente',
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
            'status' => 'Pendiente',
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
            'status' => 'Pendiente',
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
            'status' => 'Pendiente',
        ]);
    }

    public function test_task_status_is_restricted_to_pending_and_completed(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', [
            'title' => 'Task',
            'priority' => 'normal',
            'status' => 'cancelada',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('status')
            ->assertJsonPath('errors.status.0', 'El estado debe ser Pendiente o Completada.');

        $task = Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Original title',
            'priority' => 'normal',
            'status' => 'Pendiente',
        ]);

        $this->patchJson("/api/tasks/{$task->id}", [
            'status' => 'cancelada',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('status')
            ->assertJsonPath('errors.status.0', 'El estado debe ser Pendiente o Completada.');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'Pendiente',
        ]);
    }

    public function test_task_list_combines_filters_searches_title_and_description_and_returns_counts(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        $pendingTitleMatch = Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Prepare release',
            'priority' => 'Alta',
            'status' => 'Pendiente',
        ]);
        Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Review documentation',
            'description' => 'Prepare the release checklist',
            'priority' => 'Alta',
            'status' => 'Completada',
        ]);
        Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Prepare release later',
            'priority' => 'Media',
            'status' => 'Pendiente',
        ]);
        Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Write documentation',
            'priority' => 'Alta',
            'status' => 'Pendiente',
        ]);
        Task::query()->create([
            'user_id' => $otherUser->id,
            'title' => 'Prepare release',
            'priority' => 'Alta',
            'status' => 'Pendiente',
        ]);

        $this->getJson('/api/tasks?status=pendientes&priority=Alta&search=release')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pendingTitleMatch->id)
            ->assertJsonPath('meta.status_counts.todas', 2)
            ->assertJsonPath('meta.status_counts.pendientes', 1)
            ->assertJsonPath('meta.status_counts.completadas', 1)
            ->assertJsonPath('meta.summary.total_count', 4);

        $this->getJson('/api/tasks?status=completadas&priority=Alta&search=release')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Review documentation');
    }

    public function test_task_list_rejects_invalid_filter_parameters(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/tasks?status=archived&priority=Urgente&search='.str_repeat('x', 256))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status', 'priority', 'search']);
    }

    public function test_task_list_search_ignores_case_and_spanish_diacritics(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $task = Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Revisión urgente',
            'priority' => 'Alta',
            'status' => 'Pendiente',
        ]);

        $this->getJson('/api/tasks?search=revision')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $task->id);

        $this->getJson('/api/tasks?search=REVISIÓN')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $task->id);
    }

    public function test_task_can_be_completed_and_restored_without_losing_its_data(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $created = $this->postJson('/api/tasks', [
            'title' => 'Original title',
            'description' => 'Keep this description',
            'priority' => 'Alta',
            'due_date' => '2026-12-20',
            'status' => 'Pendiente',
        ]);

        $created->assertCreated()
            ->assertJsonPath('data.due_date', '2026-12-20');
        $taskId = $created->json('data.id');

        $this->patchJson("/api/tasks/{$taskId}", ['status' => 'Completada'])
            ->assertOk()
            ->assertJsonPath('data.status', 'Completada')
            ->assertJsonPath('data.title', 'Original title')
            ->assertJsonPath('data.description', 'Keep this description')
            ->assertJsonPath('data.priority', 'Alta')
            ->assertJsonPath('data.due_date', '2026-12-20');

        $this->patchJson("/api/tasks/{$taskId}", ['status' => 'Pendiente'])
            ->assertOk()
            ->assertJsonPath('data.status', 'Pendiente')
            ->assertJsonPath('data.title', 'Original title')
            ->assertJsonPath('data.description', 'Keep this description');

        $this->assertDatabaseHas('tasks', [
            'id' => $taskId,
            'title' => 'Original title',
            'description' => 'Keep this description',
            'priority' => 'Alta',
            'status' => 'Pendiente',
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
            'status' => 'Pendiente',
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
