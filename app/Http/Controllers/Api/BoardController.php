<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Board;
use App\Models\Project;

class BoardController extends Controller
{
    /**
     * List boards
     *
     * List the columns (boards) of a project, ordered by `position`.
     */
    public function index(Project $project)
    {
        $this->authorize('view', $project);
        return response()->json($project->boards()->orderBy('position')->get());
    }

    /**
     * Create a board
     *
     * Create a column in a project. It is appended at the end of the board.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'name' => 'required|string|max:255',
        ]);

        $project = Project::findOrFail($data['project_id']);
        $this->authorize('update', $project);

        $lastPosition = $project->boards()->max('position') ?? 0;
        $data['position'] = $lastPosition + 1000;

        $board = Board::create($data);

        return response()->json($board, 201);
    }

    /**
     * Reorder boards
     *
     * Persist the column order of a project. `ids` is the full list of board IDs
     * in their new order; positions are recalculated as `(index + 1) * 1000`.
     */
    public function reorder(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'ids' => 'required|array',
            'ids.*' => 'exists:boards,id',
        ]);

        $project = Project::findOrFail($data['project_id']);
        $this->authorize('update', $project);

        foreach ($data['ids'] as $index => $id) {
            Board::where('id', $id)->update(['position' => ($index + 1) * 1000]);
        }

        return response()->json(['message' => 'Boards reordered']);
    }

    /**
     * Delete a board
     *
     * Permanently delete a column and the tasks it contains.
     */
    public function destroy(Board $board)
    {
        $this->authorize('delete', $board);
        
        $board->delete();

        return response()->json(['message' => 'Board deleted successfully']);
    }
}
