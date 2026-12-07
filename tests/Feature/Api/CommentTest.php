<?php

namespace Tests\Feature\Api;

class CommentTest extends ApiTestCase
{
    public function test_member_can_comment_on_a_task(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $task = $this->makeTask($this->makeBoard($this->makeProject($workspace)));

        $this->withToken($this->tokenFor($member))
            ->postJson("/api/tasks/{$task->id}/comments", ['content' => 'Looks good!'])
            ->assertStatus(201)
            ->assertJsonPath('task_id', $task->id)
            ->assertJsonPath('user_id', $member->id)
            ->assertJsonPath('content', 'Looks good!')
            ->assertJsonPath('user.id', $member->id);

        $this->assertDatabaseHas('comments', [
            'task_id' => $task->id,
            'user_id' => $member->id,
            'content' => 'Looks good!',
        ]);
    }

    public function test_non_member_cannot_comment(): void
    {
        $task = $this->makeTask($this->makeBoard($this->makeProject($this->makeWorkspace($this->makeUser()))));

        $this->withToken($this->tokenFor())
            ->postJson("/api/tasks/{$task->id}/comments", ['content' => 'Intruder comment'])
            ->assertStatus(403);

        $this->assertDatabaseMissing('comments', ['content' => 'Intruder comment']);
    }

    public function test_comment_content_is_required(): void
    {
        $member = $this->makeUser();
        $workspace = $this->makeWorkspace($this->makeUser(), [[$member, 'member']]);
        $task = $this->makeTask($this->makeBoard($this->makeProject($workspace)));

        $this->withToken($this->tokenFor($member))
            ->postJson("/api/tasks/{$task->id}/comments", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['content']);
    }
}
