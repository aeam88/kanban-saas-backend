<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Project;
use App\Models\Workspace;

class ProjectController extends Controller
{
    /**
     * List projects
     *
     * List the projects of a workspace the user is a member of.
     */
    public function index(Workspace $workspace)
    {
        $this->authorize('view', $workspace);
        return response()->json($workspace->projects);
    }

    /**
     * Get the project board
     *
     * Full board view of a project: the project plus its columns (`boards`),
     * each with its tasks ordered by `position` and their assignees.
     */
    public function board(Project $project)
    {
        $this->authorize('view', $project);

        $project->load(['workspace']);
        
        $columns = $project->boards()
            ->with(['tasks' => function($query) {
                $query->orderBy('position');
                $query->with(['assignee']);
            }])
            ->orderBy('position')
            ->get();

        return response()->json([
            'project' => $project,
            'columns' => $columns
        ]);
    }

    /**
     * Create a project
     *
     * Create a project inside a workspace. Requires the `update` ability on the workspace.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'workspace_id' => 'required|exists:workspaces,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $workspace = Workspace::findOrFail($data['workspace_id']);
        $this->authorize('update', $workspace);

        $project = Project::create($data);

        return response()->json($project, 201);
    }

    /**
     * Update a project
     *
     * Update the name and/or description of a project.
     */
    public function update(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
        ]);

        $project->update($data);

        return response()->json($project);
    }

    /**
     * Delete a project
     *
     * Permanently delete a project and its boards and tasks.
     */
    public function destroy(Project $project)
    {
        $this->authorize('delete', $project);
        $project->delete();
        return response()->json(['message' => 'Project deleted']);
    }
}
