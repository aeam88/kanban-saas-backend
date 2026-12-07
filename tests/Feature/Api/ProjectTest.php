<?php

namespace Tests\Feature\Api;

class ProjectTest extends ApiTestCase
{
    public function test_member_lists_the_projects_of_a_workspace(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $project = $this->makeProject($workspace);
        $this->makeProject($this->makeWorkspace($this->makeUser()));

        $this->withToken($this->tokenFor($member))
            ->getJson("/api/workspaces/{$workspace->id}/projects")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $project->id);
    }

    public function test_non_member_cannot_list_projects(): void
    {
        $workspace = $this->makeWorkspace($this->makeUser());

        $this->withToken($this->tokenFor())
            ->getJson("/api/workspaces/{$workspace->id}/projects")
            ->assertStatus(403);
    }

    public function test_workspace_admin_can_create_a_project(): void
    {
        $owner = $this->makeUser();
        $workspace = $this->makeWorkspace($owner);

        $this->withToken($this->tokenFor($owner))
            ->postJson('/api/projects', [
                'workspace_id' => $workspace->id,
                'name' => 'Website redesign',
                'description' => 'Landing page',
            ])
            ->assertStatus(201)
            ->assertJsonPath('workspace_id', $workspace->id)
            ->assertJsonPath('name', 'Website redesign');

        $this->assertDatabaseHas('projects', [
            'workspace_id' => $workspace->id,
            'name' => 'Website redesign',
        ]);
    }

    public function test_plain_member_cannot_create_a_project(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);

        $this->withToken($this->tokenFor($member))
            ->postJson('/api/projects', [
                'workspace_id' => $workspace->id,
                'name' => 'Sneaky project',
            ])
            ->assertStatus(403);

        $this->assertDatabaseMissing('projects', ['name' => 'Sneaky project']);
    }

    public function test_non_member_cannot_create_a_project(): void
    {
        $workspace = $this->makeWorkspace($this->makeUser());

        $this->withToken($this->tokenFor())
            ->postJson('/api/projects', [
                'workspace_id' => $workspace->id,
                'name' => 'Intruder project',
            ])
            ->assertStatus(403);
    }

    public function test_project_fields_are_validated(): void
    {
        $owner = $this->makeUser();
        $workspace = $this->makeWorkspace($owner);

        $this->withToken($this->tokenFor($owner))
            ->postJson('/api/projects', ['name' => 'No workspace'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['workspace_id']);
    }

    public function test_board_endpoint_returns_columns_with_ordered_tasks(): void
    {
        $member = $this->makeUser();
        $assignee = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $project = $this->makeProject($workspace);

        $second = $this->makeBoard($project, position: 2000);
        $first = $this->makeBoard($project, position: 1000);

        $lateTask = $this->makeTask($second, ['position' => 3000]);
        $earlyTask = $this->makeTask($first, ['position' => 1000, 'assigned_to' => $assignee->id]);

        $this->withToken($this->tokenFor($member))
            ->getJson("/api/projects/{$project->id}/board")
            ->assertOk()
            ->assertJsonPath('project.id', $project->id)
            ->assertJsonPath('columns.0.id', $first->id)
            ->assertJsonPath('columns.1.id', $second->id)
            ->assertJsonPath('columns.0.tasks.0.id', $earlyTask->id)
            ->assertJsonPath('columns.1.tasks.0.id', $lateTask->id)
            ->assertJsonPath('columns.0.tasks.0.assignee.id', $assignee->id);
    }

    public function test_non_member_cannot_view_the_board(): void
    {
        $project = $this->makeProject($this->makeWorkspace($this->makeUser()));

        $this->withToken($this->tokenFor())
            ->getJson("/api/projects/{$project->id}/board")
            ->assertStatus(403);
    }

    public function test_member_can_update_a_project(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $project = $this->makeProject($workspace);

        $this->withToken($this->tokenFor($member))
            ->putJson("/api/projects/{$project->id}", ['name' => 'Updated name'])
            ->assertOk()
            ->assertJsonPath('name', 'Updated name');

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => 'Updated name']);
    }

    public function test_only_owner_can_delete_a_project(): void
    {
        $owner = $this->makeUser();
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($owner, [[$member, 'member']]);
        $project = $this->makeProject($workspace);

        $this->withToken($this->tokenFor($member))
            ->deleteJson("/api/projects/{$project->id}")
            ->assertStatus(403);

        $this->withToken($this->tokenFor($owner))
            ->deleteJson("/api/projects/{$project->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Project deleted');

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_missing_project_returns_404(): void
    {
        $owner = $this->makeUser();
        $this->makeWorkspace($owner);

        $this->withToken($this->tokenFor($owner))
            ->getJson('/api/projects/999999/board')
            ->assertStatus(404);
    }
}
