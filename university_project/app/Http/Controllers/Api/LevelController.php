<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\RoleMiddleware;
use App\Models\Level;
use Illuminate\Http\Request;

class LevelController extends Controller
{
    public function index()
    {
        return response()->json(Level::with('department')->orderBy('number')->orderBy('name')->get());
    }

    public function store(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'department_id' => 'nullable|exists:departments,id',
            'name' => 'required|string',
            'number' => 'nullable|integer|min:1',
        ]);

        return response()->json(Level::create($data), 201);
    }

    public function show(Level $level)
    {
        return response()->json($level->load('department'));
    }

    public function update(Request $request, Level $level)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'department_id' => 'nullable|exists:departments,id',
            'name' => 'required|string',
            'number' => 'nullable|integer|min:1',
        ]);

        $level->update($data);

        return response()->json($level);
    }

    public function destroy(Level $level)
    {
        if (request()->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $level->delete();

        return response()->json(['message' => 'Level deleted']);
    }
}
