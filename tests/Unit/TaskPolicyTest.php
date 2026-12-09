<?php

namespace Tests\Unit;

use App\Models\Task;
use App\Models\User;
use App\Policies\TaskPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Pure unit tests: models are built in memory, no database or HTTP.
 */
class TaskPolicyTest extends TestCase
{
    private TaskPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new TaskPolicy;
    }

    private function user(int $id, string $role = 'user'): User
    {
        return (new User)->forceFill(['id' => $id, 'role' => $role]);
    }

    private function taskOwnedBy(int $userId): Task
    {
        return (new Task)->forceFill(['user_id' => $userId]);
    }

    public static function abilities(): array
    {
        return [['view'], ['update'], ['delete']];
    }

    #[DataProvider('abilities')]
    public function test_owner_is_allowed(string $ability): void
    {
        $this->assertTrue($this->policy->$ability($this->user(1), $this->taskOwnedBy(1)));
    }

    #[DataProvider('abilities')]
    public function test_admin_is_allowed_on_any_task(string $ability): void
    {
        $this->assertTrue($this->policy->$ability($this->user(2, 'admin'), $this->taskOwnedBy(1)));
    }

    #[DataProvider('abilities')]
    public function test_other_user_is_denied(string $ability): void
    {
        $this->assertFalse($this->policy->$ability($this->user(2), $this->taskOwnedBy(1)));
    }

    #[DataProvider('abilities')]
    public function test_task_without_owner_is_denied_for_normal_user(string $ability): void
    {
        $task = (new Task)->forceFill(['user_id' => null]);

        $this->assertFalse($this->policy->$ability($this->user(1), $task));
    }

    public function test_unused_abilities_are_always_denied(): void
    {
        $admin = $this->user(1, 'admin');
        $task = $this->taskOwnedBy(1);

        $this->assertFalse($this->policy->viewAny($admin));
        $this->assertFalse($this->policy->create($admin));
        $this->assertFalse($this->policy->restore($admin, $task));
        $this->assertFalse($this->policy->forceDelete($admin, $task));
    }
}
