<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DoctorPreference;
use App\Models\User;
use Illuminate\Http\Request;

class DoctorPreferenceController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'admin') {
            return DoctorPreference::with(['doctor', 'course'])->get();
        }

        if ($user->role !== 'doctor') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return DoctorPreference::with(['doctor', 'course'])
            ->where('doctor_id', $user->id)
            ->get();
    }

    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'doctor') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'day' => 'required|string',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'semester' => 'required|string',
        ]);

        $doctorId = $user->id;

        $preference = DoctorPreference::create([
            'doctor_id' => $doctorId,
            'course_id' => $data['course_id'],
            'day' => $data['day'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'semester' => $data['semester'],
        ]);

        return response()->json($preference, 201);
    }

    public function show(Request $request, DoctorPreference $doctorPreference)
    {
        $user = $request->user();

        if ($user->role === 'doctor' && $doctorPreference->doctor_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($user->role !== 'admin' && $user->role !== 'doctor') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json($doctorPreference->load(['doctor', 'course']));
    }

    public function update(Request $request, DoctorPreference $doctorPreference)
    {
        $user = $request->user();

        if ($user->role === 'doctor' && $doctorPreference->doctor_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($user->role !== 'admin' && $user->role !== 'doctor') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'day' => 'required|string',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'semester' => 'required|string',
        ]);

        $doctorPreference->update($data);

        return response()->json($doctorPreference->load(['doctor', 'course']));
    }

    public function destroy(Request $request, DoctorPreference $doctorPreference)
    {
        $user = $request->user();

        if ($user->role === 'doctor' && $doctorPreference->doctor_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($user->role !== 'admin' && $user->role !== 'doctor') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $doctorPreference->delete();

        return response()->json(['message' => 'Doctor preference deleted.']);
    }
}
