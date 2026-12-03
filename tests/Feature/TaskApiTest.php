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

    public function test_authenticated_user_can_create_task(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/tasks', [
            'title' => 'Menyelesaikan Laporan Praktikum',
            'status' => 'in_progress',
            'due_date' => '2026-12-10',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Menyelesaikan Laporan Praktikum');
    }

    public function test_create_task_validation_fails_on_invalid_input(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/tasks', [
            'title' => '',
            'status' => 'tidak_valid',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['title', 'status']);
    }

    public function test_user_can_list_update_and_delete_own_tasks(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $this->getJson('/api/tasks')->assertStatus(200)->assertJsonCount(1, 'data');

        $this->putJson("/api/tasks/{$task->id}", [
            'title' => 'Judul Diperbarui',
            'status' => Task::STATUS_COMPLETED,
        ])->assertStatus(200)
          ->assertJsonPath('data.status', Task::STATUS_COMPLETED);

        $this->deleteJson("/api/tasks/{$task->id}")->assertStatus(200);
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_user_cannot_access_another_users_task(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $owner->id]);

        Sanctum::actingAs($intruder);

        $this->getJson("/api/tasks/{$task->id}")->assertStatus(403);
        $this->putJson("/api/tasks/{$task->id}", ['title' => 'Hack'])->assertStatus(403);
        $this->deleteJson("/api/tasks/{$task->id}")->assertStatus(403);
    }
}