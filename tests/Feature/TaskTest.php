<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Integration tests for task CRUD: each test goes through the real
 * route -> middleware -> validation -> policy -> database stack.
 */
class TaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/tasks')->assertRedirect('/login');
    }

    public function test_user_can_create_a_task(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/tasks', ['title' => 'Write CI pipeline', 'priority' => 'high'])
            ->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('tasks', [
            'title' => 'Write CI pipeline',
            'priority' => 'high',
            'user_id' => $user->id,
        ]);
    }

    public function test_task_requires_title_and_valid_priority(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/tasks', ['title' => '', 'priority' => 'urgent'])
            ->assertSessionHasErrors(['title', 'priority']);

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_user_only_sees_their_own_tasks(): void
    {
        $user = User::factory()->create();
        Task::factory()->for($user)->create(['title' => 'My task']);
        Task::factory()->for(User::factory())->create(['title' => 'Someone else task']);

        $this->actingAs($user)
            ->get('/tasks')
            ->assertOk()
            ->assertSee('My task')
            ->assertDontSee('Someone else task');
    }

    public function test_admin_sees_all_tasks(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Task::factory()->for(User::factory())->create(['title' => 'Someone else task']);

        $this->actingAs($admin)
            ->get('/tasks')
            ->assertOk()
            ->assertSee('Someone else task');
    }

    public function test_owner_can_update_their_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create();

        $this->actingAs($user)->get("/tasks/{$task->id}/edit")->assertOk();

        $this->actingAs($user)
            ->put("/tasks/{$task->id}", [
                'title' => 'Updated title',
                'status' => 'completed',
                'priority' => 'low',
            ])
            ->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Updated title', 'status' => 'completed']);
    }

    public function test_user_cannot_update_or_delete_another_users_task(): void
    {
        $task = Task::factory()->for(User::factory())->create();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get("/tasks/{$task->id}/edit")->assertForbidden();
        $this->actingAs($intruder)
            ->put("/tasks/{$task->id}", ['title' => 'Hacked', 'status' => 'pending', 'priority' => 'low'])
            ->assertForbidden();
        $this->actingAs($intruder)->delete("/tasks/{$task->id}")->assertForbidden();

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => $task->title]);
    }

    public function test_owner_can_delete_their_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create();

        $this->actingAs($user)
            ->delete("/tasks/{$task->id}")
            ->assertRedirect(route('tasks.index'));

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_api_lists_and_creates_tasks_for_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        Task::factory()->for(User::factory())->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', ['title' => 'API task', 'priority' => 'medium'])
            ->assertCreated()
            ->assertJsonPath('title', 'API task');

        $this->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.title', 'API task');
    }
}
