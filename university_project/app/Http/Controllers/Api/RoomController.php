<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\RoleMiddleware;
use App\Models\Room;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function index()
    {
        return response()->json(Room::all());
    }

    public function store(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'name' => 'required|string|unique:rooms,name',
            'capacity' => 'required|integer|min:1',
            'location' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        return response()->json(Room::create($data), 201);
    }

    public function show(Request $request, Room $room)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json($room);
    }

    public function update(Request $request, Room $room)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'name' => 'required|string|unique:rooms,name,' . $room->id,
            'capacity' => 'required|integer|min:1',
            'location' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        $room->update($data);

        return response()->json($room);
    }

    public function destroy(Room $room)
    {
        if (request()->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $room->delete();

        return response()->json(['message' => 'Room deleted']);
    }
}
