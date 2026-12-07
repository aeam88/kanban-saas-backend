<?php

namespace Tests\Feature\Api;

use App\Models\Workspace;

class WorkspaceTest extends ApiTestCase
{
    public function test_member_sees_only_their_own_workspaces(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $this->makeWorkspace($this->makeUser());

        $this->withToken($this->tokenFor($member))
            ->getJson('/api/workspaces')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $workspace->id)
            ->assertJsonPath('0.projects_count', 0)
            ->assertJsonPath('0.members_count', 2);
    }

    public function test_owner_sees_their_workspace(): void
    {
        $owner = $this->makeUser();
        $workspace = $this->makeWorkspace($owner);

        $this->withToken($this->tokenFor($owner))
            ->getJson('/api/workspaces')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $workspace->id);
    }

    public function test_user_can_create_a_workspace_and_becomes_admin_member(): void
    {
        $user = $this->makeUser();

        $this->withToken($this->tokenFor($user))
            ->postJson('/api/workspaces', ['name' => 'Acme Inc'])
            ->assertStatus(201)
            ->assertJsonPath('name', 'Acme Inc')
            ->assertJsonPath('owner_id', $user->id)
            ->assertJsonPath('members_count', 1);

        $workspace = Workspace::firstWhere('name', 'Acme Inc');
        $this->assertNotNull($workspace);
        $this->assertDatabaseHas('workspace_user', [
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'role' => 'admin',
        ]);
    }

    public function test_workspace_name_is_required(): void
    {
        $this->withToken($this->tokenFor())
            ->postJson('/api/workspaces', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_member_can_view_a_workspace_with_its_members_and_projects(): void
    {
        $owner = $this->makeUser();
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($owner, [[$member, 'member']]);
        $this->makeProject($workspace);

        $response = $this->withToken($this->tokenFor($member))
            ->getJson("/api/workspaces/{$workspace->id}")
            ->assertOk()
            ->assertJsonPath('id', $workspace->id)
            ->assertJsonStructure(['users' => [['id', 'pivot']], 'projects' => [['id']]])
            ->assertJsonCount(2, 'users')
            ->assertJsonCount(1, 'projects');

        $roles = collect($response->json('users'))->pluck('pivot.role', 'id');
        $this->assertSame('admin', $roles[$owner->id]);
        $this->assertSame('member', $roles[$member->id]);
    }

    public function test_non_member_cannot_view_a_workspace(): void
    {
        $workspace = $this->makeWorkspace($this->makeUser());

        $this->withToken($this->tokenFor())
            ->getJson("/api/workspaces/{$workspace->id}")
            ->assertStatus(403);
    }

    public function test_owner_and_admin_member_can_update_a_workspace(): void
    {
        $owner = $this->makeUser();
        $admin = $this->makeUser();
        $workspace = $this->makeWorkspace($owner, [[$admin, 'admin']]);

        $this->withToken($this->tokenFor($owner))
            ->putJson("/api/workspaces/{$workspace->id}", ['name' => 'Renamed by owner'])
            ->assertOk()
            ->assertJsonPath('name', 'Renamed by owner');

        $this->withToken($this->tokenFor($admin))
            ->putJson("/api/workspaces/{$workspace->id}", ['name' => 'Renamed by admin'])
            ->assertOk()
            ->assertJsonPath('name', 'Renamed by admin');
    }

    public function test_plain_member_cannot_update_a_workspace(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);

        $this->withToken($this->tokenFor($member))
            ->putJson("/api/workspaces/{$workspace->id}", ['name' => 'Hacked'])
            ->assertStatus(403);

        $this->assertDatabaseHas('workspaces', ['id' => $workspace->id, 'name' => $workspace->name]);
    }

    public function test_only_owner_can_delete_a_workspace(): void
    {
        $owner = $this->makeUser();
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($owner, [[$member, 'member']]);

        $this->withToken($this->tokenFor($member))
            ->deleteJson("/api/workspaces/{$workspace->id}")
            ->assertStatus(403);

        $this->withToken($this->tokenFor($owner))
            ->deleteJson("/api/workspaces/{$workspace->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Workspace deleted successfully');

        $this->assertDatabaseMissing('workspaces', ['id' => $workspace->id]);
    }

    public function test_owner_can_invite_a_member_by_email(): void
    {
        $owner = $this->makeUser();
        $workspace = $this->makeWorkspace($owner);
        $invitee = $this->makeUser();

        $this->withToken($this->tokenFor($owner))
            ->postJson("/api/workspaces/{$workspace->id}/invite", [
                'email' => $invitee->email,
                'role' => 'member',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'User invited successfully');

        $this->assertDatabaseHas('workspace_user', [
            'workspace_id' => $workspace->id,
            'user_id' => $invitee->id,
            'role' => 'member',
        ]);
    }

    public function test_plain_member_cannot_invite(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $invitee = $this->makeUser();

        $this->withToken($this->tokenFor($member))
            ->postJson("/api/workspaces/{$workspace->id}/invite", [
                'email' => $invitee->email,
                'role' => 'member',
            ])
            ->assertStatus(403);

        $this->assertDatabaseMissing('workspace_user', [
            'workspace_id' => $workspace->id,
            'user_id' => $invitee->id,
        ]);
    }

    public function test_inviting_an_existing_member_fails(): void
    {
        $owner = $this->makeUser();
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($owner, [[$member, 'member']]);

        $this->withToken($this->tokenFor($owner))
            ->postJson("/api/workspaces/{$workspace->id}/invite", [
                'email' => $member->email,
                'role' => 'admin',
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'User already in workspace');
    }

    public function test_invite_validates_email_and_role(): void
    {
        $owner = $this->makeUser();
        $workspace = $this->makeWorkspace($owner);

        $this->withToken($this->tokenFor($owner))
            ->postJson("/api/workspaces/{$workspace->id}/invite", [
                'email' => 'missing@example.com',
                'role' => 'member',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->withToken($this->tokenFor($owner))
            ->postJson("/api/workspaces/{$workspace->id}/invite", [
                'email' => $this->makeUser()->email,
                'role' => 'superuser',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['role']);
    }
}
