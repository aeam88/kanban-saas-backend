<?php

namespace Tests\Support;

use App\Models\Board;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;

/**
 * Builds the workspace → project → board → task hierarchy used by the API tests.
 */
trait BuildsKanbanData
{
    protected function makeUser(): User
    {
        return User::factory()->create();
    }

    /**
     * Create a workspace owned by `$owner` (attached as `admin`), plus any extra
     * members given as `[$user, $role]` pairs.
     */
    protected function makeWorkspace(User $owner, array $members = []): Workspace
    {
        $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
        $workspace->users()->attach($owner->id, ['role' => 'admin']);

        foreach ($members as [$user, $role]) {
            $workspace->users()->attach($user->id, ['role' => $role]);
        }

        return $workspace;
    }

    protected function makeProject(Workspace $workspace): Project
    {
        return Project::factory()->create(['workspace_id' => $workspace->id]);
    }

    protected function makeBoard(Project $project, int $position = 1000): Board
    {
        return Board::factory()->create([
            'project_id' => $project->id,
            'position' => $position,
        ]);
    }

    protected function makeTask(Board $board, array $attributes = []): Task
    {
        return Task::factory()->create(array_merge([
            'board_id' => $board->id,
            'workspace_id' => $board->project->workspace_id,
        ], $attributes));
    }
}
