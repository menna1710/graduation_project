<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\RoleMiddleware;
use App\Models\Group;
use Illuminate\Http\Request;

class GroupController extends Controller
{
    public function index()
    {
        return response()->json(Group::with(['department', 'level'])->orderBy('name')->get());
    }

    public function store(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'name' => 'required|string',
            'department_id' => 'nullable|exists:departments,id',
            'level_id' => 'nullable|exists:levels,id',
            'students_count' => 'required|integer|min:0',
        ]);

        return response()->json(Group::create($data), 201);
    }

    public function show(Group $group)
    {
        return response()->json($group->load(['department', 'level']));
    }

    public function update(Request $request, Group $group)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'name' => 'required|string',
            'department_id' => 'nullable|exists:departments,id',
            'level_id' => 'nullable|exists:levels,id',
            'students_count' => 'required|integer|min:0',
        ]);

        $group->update($data);

        return response()->json($group);
    }

    public function destroy(Group $group)
    {
        if (request()->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $group->delete();

        return response()->json(['message' => 'Group deleted']);
    }
}
