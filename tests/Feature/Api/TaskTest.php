<?php

namespace Tests\Feature\Api;

use App\Events\TaskMoved;
use Illuminate\Support\Facades\Event;

class TaskTest extends ApiTestCase
{
    public function test_member_lists_tasks_ordered_by_position(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $board = $this->makeBoard($this->makeProject($workspace));

        $second = $this->makeTask($board, ['position' => 2000]);
        $first = $this->makeTask($board, ['position' => 1000]);

        $this->withToken($this->tokenFor($member))
            ->getJson("/api/boards/{$board->id}/tasks")
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $first->id)
            ->assertJsonPath('1.id', $second->id);
    }

    public function test_non_member_cannot_list_tasks(): void
    {
        $board = $this->makeBoard($this->makeProject($this->makeWorkspace($this->makeUser())));

        $this->withToken($this->tokenFor())
            ->getJson("/api/boards/{$board->id}/tasks")
            ->assertStatus(403);
    }

    public function test_member_can_create_a_task_at_the_end_of_the_board(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $board = $this->makeBoard($this->makeProject($workspace));
        $this->makeTask($board, ['position' => 1000]);

        $this->withToken($this->tokenFor($member))
            ->postJson('/api/tasks', [
                'board_id' => $board->id,
                'workspace_id' => $workspace->id,
                'title' => 'Write the docs',
                'priority' => 'high',
            ])
            ->assertStatus(201)
            ->assertJsonPath('board_id', $board->id)
            ->assertJsonPath('workspace_id', $workspace->id)
            ->assertJsonPath('title', 'Write the docs')
            ->assertJsonPath('priority', 'high')
            ->assertJsonPath('position', 2000);
    }

    public function test_task_requires_title_and_board(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $board = $this->makeBoard($this->makeProject($workspace));

        $this->withToken($this->tokenFor($member))
            ->postJson('/api/tasks', ['board_id' => $board->id, 'workspace_id' => $workspace->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    public function test_task_priority_must_be_one_of_the_allowed_values(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $board = $this->makeBoard($this->makeProject($workspace));

        $this->withToken($this->tokenFor($member))
            ->postJson('/api/tasks', [
                'board_id' => $board->id,
                'workspace_id' => $workspace->id,
                'title' => 'Bad priority',
                'priority' => 'urgent',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['priority']);
    }

    public function test_non_member_cannot_create_a_task(): void
    {
        $workspace = $this->makeWorkspace($this->makeUser());
        $board = $this->makeBoard($this->makeProject($workspace));

        $this->withToken($this->tokenFor())
            ->postJson('/api/tasks', [
                'board_id' => $board->id,
                'workspace_id' => $workspace->id,
                'title' => 'Intruder task',
            ])
            ->assertStatus(403);

        $this->assertDatabaseMissing('tasks', ['title' => 'Intruder task']);
    }

    public function test_member_can_update_a_task(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $task = $this->makeTask($this->makeBoard($this->makeProject($workspace)));

        $this->withToken($this->tokenFor($member))
            ->putJson("/api/tasks/{$task->id}", [
                'title' => 'Renamed task',
                'priority' => 'low',
            ])
            ->assertOk()
            ->assertJsonPath('title', 'Renamed task')
            ->assertJsonPath('priority', 'low');

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Renamed task']);
    }

    public function test_non_member_cannot_update_a_task(): void
    {
        $task = $this->makeTask($this->makeBoard($this->makeProject($this->makeWorkspace($this->makeUser()))));

        $this->withToken($this->tokenFor())
            ->putJson("/api/tasks/{$task->id}", ['title' => 'Hacked'])
            ->assertStatus(403);

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => $task->title]);
    }

    public function test_member_can_move_a_task_between_boards(): void
    {
        Event::fake([TaskMoved::class]);

        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $project = $this->makeProject($workspace);

        $from = $this->makeBoard($project, position: 1000);
        $to = $this->makeBoard($project, position: 2000);
        $task = $this->makeTask($from, ['position' => 5000]);

        $this->withToken($this->tokenFor($member))
            ->patchJson("/api/tasks/{$task->id}/move", [
                'board_id' => $to->id,
                'position' => 1000,
            ])
            ->assertOk()
            ->assertJsonPath('board_id', $to->id)
            ->assertJsonPath('position', 1000);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'board_id' => $to->id,
            'position' => 1000,
        ]);

        Event::assertDispatched(TaskMoved::class, fn (TaskMoved $event) => $event->task->id === $task->id);
    }

    public function test_task_cannot_be_moved_to_a_foreign_board(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $task = $this->makeTask($this->makeBoard($this->makeProject($workspace)));

        $foreignBoard = $this->makeBoard($this->makeProject($this->makeWorkspace($this->makeUser())));

        $this->withToken($this->tokenFor($member))
            ->patchJson("/api/tasks/{$task->id}/move", [
                'board_id' => $foreignBoard->id,
                'position' => 1000,
            ])
            ->assertStatus(403);

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'board_id' => $task->board_id]);
    }

    public function test_member_can_delete_a_task(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $task = $this->makeTask($this->makeBoard($this->makeProject($workspace)));

        $this->withToken($this->tokenFor($member))
            ->deleteJson("/api/tasks/{$task->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Task deleted');

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_non_member_cannot_delete_a_task(): void
    {
        $task = $this->makeTask($this->makeBoard($this->makeProject($this->makeWorkspace($this->makeUser()))));

        $this->withToken($this->tokenFor())
            ->deleteJson("/api/tasks/{$task->id}")
            ->assertStatus(403);

        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
    }
}
