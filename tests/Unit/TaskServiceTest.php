<?php

namespace Tests\Unit;

use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;

/**
 * The user and its tasks() relation are mocked, so no database is used.
 */
class TaskServiceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_create_task_creates_it_through_the_users_tasks_relation(): void
    {
        $data = ['title' => 'Write unit tests', 'priority' => 'high'];
        $task = new Task($data);

        $relation = Mockery::mock(HasMany::class);
        $relation->shouldReceive('create')->once()->with($data)->andReturn($task);

        $user = Mockery::mock(User::class);
        $user->shouldReceive('tasks')->once()->andReturn($relation);

        $result = (new TaskService)->createTask($user, $data);

        $this->assertSame($task, $result);
    }
}
