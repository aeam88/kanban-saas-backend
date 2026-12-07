<?php

namespace Tests\Feature\Api;

class BoardTest extends ApiTestCase
{
    public function test_member_lists_boards_ordered_by_position(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $project = $this->makeProject($workspace);

        $second = $this->makeBoard($project, position: 2000);
        $first = $this->makeBoard($project, position: 1000);

        $this->withToken($this->tokenFor($member))
            ->getJson("/api/projects/{$project->id}/boards")
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $first->id)
            ->assertJsonPath('1.id', $second->id);
    }

    public function test_non_member_cannot_list_boards(): void
    {
        $project = $this->makeProject($this->makeWorkspace($this->makeUser()));

        $this->withToken($this->tokenFor())
            ->getJson("/api/projects/{$project->id}/boards")
            ->assertStatus(403);
    }

    public function test_member_can_create_a_board_at_the_end(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $project = $this->makeProject($workspace);
        $this->makeBoard($project, position: 1000);
        $this->makeBoard($project, position: 2000);

        $this->withToken($this->tokenFor($member))
            ->postJson('/api/boards', ['project_id' => $project->id, 'name' => 'Review'])
            ->assertStatus(201)
            ->assertJsonPath('project_id', $project->id)
            ->assertJsonPath('position', 3000);
    }

    public function test_board_name_is_required(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $project = $this->makeProject($workspace);

        $this->withToken($this->tokenFor($member))
            ->postJson('/api/boards', ['project_id' => $project->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_non_member_cannot_create_a_board(): void
    {
        $project = $this->makeProject($this->makeWorkspace($this->makeUser()));

        $this->withToken($this->tokenFor())
            ->postJson('/api/boards', ['project_id' => $project->id, 'name' => 'Intruder'])
            ->assertStatus(403);

        $this->assertDatabaseMissing('boards', ['name' => 'Intruder']);
    }

    public function test_member_can_reorder_boards(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $project = $this->makeProject($workspace);

        $first = $this->makeBoard($project, position: 1000);
        $second = $this->makeBoard($project, position: 2000);

        $this->withToken($this->tokenFor($member))
            ->putJson('/api/boards/reorder', [
                'project_id' => $project->id,
                'ids' => [$second->id, $first->id],
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Boards reordered');

        $this->assertDatabaseHas('boards', ['id' => $second->id, 'position' => 1000]);
        $this->assertDatabaseHas('boards', ['id' => $first->id, 'position' => 2000]);
    }

    public function test_reorder_requires_the_ids_array(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $project = $this->makeProject($workspace);

        $this->withToken($this->tokenFor($member))
            ->putJson('/api/boards/reorder', ['project_id' => $project->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['ids']);
    }

    public function test_non_member_cannot_reorder_boards(): void
    {
        $project = $this->makeProject($this->makeWorkspace($this->makeUser()));
        $board = $this->makeBoard($project);

        $this->withToken($this->tokenFor())
            ->putJson('/api/boards/reorder', [
                'project_id' => $project->id,
                'ids' => [$board->id],
            ])
            ->assertStatus(403);
    }

    public function test_member_can_delete_a_board(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $project = $this->makeProject($workspace);
        $board = $this->makeBoard($project);

        $this->withToken($this->tokenFor($member))
            ->deleteJson("/api/boards/{$board->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Board deleted successfully');

        $this->assertDatabaseMissing('boards', ['id' => $board->id]);
    }

    public function test_non_member_cannot_delete_a_board(): void
    {
        $board = $this->makeBoard($this->makeProject($this->makeWorkspace($this->makeUser())));

        $this->withToken($this->tokenFor())
            ->deleteJson("/api/boards/{$board->id}")
            ->assertStatus(403);

        $this->assertDatabaseHas('boards', ['id' => $board->id]);
    }
}
