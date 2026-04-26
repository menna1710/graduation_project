<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class DoctorController extends Controller
{
    public function index()
    {
        return User::where('role', 'doctor')->orderBy('name')->get();
    }

    public function store(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        $data['role'] = 'doctor';
        $data['password'] = Hash::make($data['password']);

        return User::create($data);
    }

    public function show(User $doctor)
    {
        if ($doctor->role !== 'doctor') {
            return response()->json(['message' => 'Doctor not found.'], 404);
        }

        return $doctor;
    }

    public function update(Request $request, User $doctor)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($doctor->role !== 'doctor') {
            return response()->json(['message' => 'Doctor not found.'], 404);
        }

        $data = $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users,email,' . $doctor->id,
            'password' => 'nullable|string|min:8',
        ]);

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $doctor->update($data);

        return $doctor;
    }

    public function destroy(Request $request, User $doctor)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($doctor->role !== 'doctor') {
            return response()->json(['message' => 'Doctor not found.'], 404);
        }

        $doctor->delete();

        return response()->json(['message' => 'Doctor deleted']);
    }
}
