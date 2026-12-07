<?php

namespace App\Http\Controllers\Api;

use App\Events\TaskMoved;
use App\Http\Controllers\Controller;
use App\Models\Board;
use App\Models\Task;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    /**
     * List tasks
     *
     * List the tasks of a column (board), ordered by `position`.
     */
    public function index(Board $board)
    {
        $this->authorize('view', $board);

        return response()->json($board->tasks()->orderBy('position')->get());
    }

    /**
     * Create a task
     *
     * Create a task in a board. It is appended at the end of the column
     * (`position` = last position + 1000). Requires the `update` ability on the board.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'board_id' => 'required|exists:boards,id',
            'workspace_id' => 'required|exists:workspaces,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assigned_to' => 'nullable|exists:users,id',
            'due_date' => 'nullable|date',
            'priority' => 'nullable|string|in:low,medium,high',
        ]);

        $board = Board::findOrFail($data['board_id']);
        $this->authorize('update', $board);

        $lastPosition = $board->tasks()->max('position') ?? 0;
        $data['position'] = $lastPosition + 1000;

        $task = Task::create($data);

        return response()->json($task, 201);
    }

    /**
     * Update a task
     *
     * Update a task's title, description, assignee, due date, priority or status.
     */
    public function update(Request $request, Task $task)
    {
        $this->authorize('update', $task);

        $data = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'assigned_to' => 'nullable|exists:users,id',
            'due_date' => 'nullable|date',
            'priority' => 'nullable|string|in:low,medium,high',
            'status' => 'nullable|string',
        ]);

        $task->update($data);

        return response()->json($task);
    }

    /**
     * Move a task
     *
     * Move a task to another board and/or to another position (drag & drop).
     * Broadcasts a `TaskMoved` event so connected clients update in real time.
     */
    public function move(Request $request, Task $task)
    {
        $this->authorize('update', $task);

        $data = $request->validate([
            'board_id' => 'required|exists:boards,id',
            'position' => 'required|numeric',
        ]);

        $newBoard = Board::findOrFail($data['board_id']);
        $this->authorize('view', $newBoard);

        $task->update([
            'board_id' => $data['board_id'],
            'position' => $data['position'],
        ]);

        event(new TaskMoved($task->load('board.project')));

        return response()->json($task);
    }

    /**
     * Delete a task
     *
     * Permanently delete a task.
     */
    public function destroy(Task $task)
    {
        $this->authorize('delete', $task);
        $task->delete();

        return response()->json(['message' => 'Task deleted']);
    }
}
