<?php

namespace App\Http\Controllers\Api;




use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Workspace;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class WorkspaceController extends Controller
{
    use AuthorizesRequests;

    /**
     * List workspaces
     *
     * List every workspace the authenticated user owns or is a member of.
     * Each item includes `projects_count` and `members_count`.
     */
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        
        $workspaces = Workspace::where('owner_id', $userId)
            ->orWhereHas('users', function($query) use ($userId) {
                $query->where('users.id', $userId);
            })
            ->withCount(['projects', 'users as members_count'])
            ->get();

        return response()->json($workspaces);
    }

    /**
     * Create a workspace
     *
     * Create a workspace owned by the authenticated user, who is attached as an `admin` member.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $workspace = Workspace::create([
            'name' => $data['name'],
            'owner_id' => $request->user()->id,
        ]);

        $workspace->users()->attach($request->user()->id, ['role' => 'admin']);
        $workspace->loadCount(['projects', 'users as members_count']);

        return response()->json($workspace, 201);
    }

    /**
     * Get a workspace
     *
     * Fetch a single workspace with its members (`users`) and `projects`.
     */
    public function show(Workspace $workspace)
    {
        $this->authorize('view', $workspace);
        
        $workspace->load(['users', 'projects']);
        $workspace->loadCount(['projects', 'users as members_count']);
        
        return response()->json($workspace);
    }

    /**
     * Invite a member
     *
     * Add an existing user to the workspace by email with the given role.
     */
    public function invite(Request $request, Workspace $workspace)
    {
        $this->authorize('invite', $workspace);

        $data = $request->validate([
            'email' => 'required|email|exists:users,email',
            'role' => 'required|in:admin,member,viewer',
        ]);

        $userToInvite = \App\Models\User::where('email', $data['email'])->first();

        if ($workspace->users->contains($userToInvite)) {
            return response()->json(['message' => 'User already in workspace'], 422);
        }

        $workspace->users()->attach($userToInvite->id, ['role' => $data['role']]);

        return response()->json(['message' => 'User invited successfully']);
    }

    /**
     * Update a workspace
     *
     * Update the name and/or description of a workspace. Requires the `update` ability.
     */
    public function update(Request $request, Workspace $workspace)
    {
        $this->authorize('update', $workspace);

        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
        ]);

        $workspace->update($data);

        return response()->json($workspace);
    }

    /**
     * Delete a workspace
     *
     * Permanently delete a workspace and its data. Requires the `delete` ability.
     */
    public function destroy(Workspace $workspace)
    {
        $this->authorize('delete', $workspace);
        
        $workspace->delete();

        return response()->json(['message' => 'Workspace deleted successfully']);
    }
}
