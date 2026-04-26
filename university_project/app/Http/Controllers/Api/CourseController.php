<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\RoleMiddleware;
use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        if (! in_array($request->user()->role, ['admin', 'doctor'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json(Course::with(['department', 'level'])->orderBy('code')->get());
    }

    public function store(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'name' => 'required|string',
            'code' => 'required|string|unique:courses,code',
            'credit_hours' => 'required|integer|min:0',
            'department_id' => 'nullable|exists:departments,id',
            'level_id' => 'nullable|exists:levels,id',
        ]);

        return response()->json(Course::create($data), 201);
    }

    public function show(Request $request, Course $course)
    {
        if (! in_array($request->user()->role, ['admin', 'doctor'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json($course->load(['department', 'level']));
    }

    public function update(Request $request, Course $course)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'name' => 'required|string',
            'code' => 'required|string|unique:courses,code,' . $course->id,
            'credit_hours' => 'required|integer|min:0',
            'department_id' => 'nullable|exists:departments,id',
            'level_id' => 'nullable|exists:levels,id',
        ]);

        $course->update($data);

        return response()->json($course);
    }

    public function destroy(Course $course)
    {
        if (request()->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $course->delete();

        return response()->json(['message' => 'Course deleted']);
    }
}
