@if ($tasks->isNotEmpty())

    @foreach ($tasks->groupBy(fn($task) => $task->user?->id ?? 'unassigned') as $userTasks)

        <h2>{{ $userTasks->first()->user?->name ?? 'Unassigned' }}</h2>

        <ul>
            @foreach ($userTasks as $task)
                <li>
                    <strong>{{ $task->title }}</strong>
                    — {{ $task->status }}
                    — Priority: {{ $task->priority }}

                    @if ($task->description)
                        <p>{{ $task->description }}</p>
                    @endif

                    <a href="{{ route('tasks.edit', $task) }}">Edit</a>

                    <form action="{{ route('tasks.destroy', $task) }}"
                          method="POST"
                          onsubmit="return confirm('Are you sure you want to delete this task?');">
                        @csrf
                        @method('DELETE')

                        <button type="submit">Delete</button>
                    </form>
                </li>
            @endforeach
        </ul>

    @endforeach

@else
    <p>No tasks available.</p>
@endif
