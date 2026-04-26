<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\RoleMiddleware;
use App\Models\Course;
use App\Models\DoctorPreference;
use App\Models\Group;
use App\Models\Room;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'doctor') {
            $schedules = Schedule::with(['group', 'course', 'room', 'doctor'])
                ->where('doctor_id', $user->id);
        } elseif ($user->role === 'admin') {
            $schedules = Schedule::with(['group', 'course', 'room', 'doctor']);
        } else {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json($schedules
            ->orderBy('type')
            ->orderBy('day')
            ->orderBy('start_time')
            ->get());
    }

    public function generate(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'semester' => 'required|string',
        ]);

        $semester = $data['semester'];
        $preferences = DoctorPreference::with(['doctor', 'course'])
            ->where('semester', $semester)
            ->get();
        $groups = Group::all();
        $rooms = Room::all();

        if ($groups->isEmpty() || $rooms->isEmpty()) {
            return response()->json(['message' => 'No groups or rooms available to generate schedules.', 'generated_count' => 0, 'skipped_count' => 0, 'skipped' => []], 422);
        }

        $generatedCount = 0;
        $skipped = [];

        foreach ($preferences as $preference) {
            if (! $preference->doctor) {
                $skipped[] = [
                    'preference_id' => $preference->id,
                    'reason' => 'Doctor not found for this preference.',
                ];
                continue;
            }

            if (! $preference->course) {
                $skipped[] = [
                    'preference_id' => $preference->id,
                    'doctor_id' => $preference->doctor_id,
                    'course_id' => $preference->course_id,
                    'reason' => 'Course not found for this preference.',
                ];
                continue;
            }

            if ($preference->start_time >= $preference->end_time) {
                $skipped[] = [
                    'preference_id' => $preference->id,
                    'doctor_id' => $preference->doctor_id,
                    'course_id' => $preference->course_id,
                    'reason' => 'Invalid time range: start_time must be before end_time.',
                ];
                continue;
            }

            $compatibleGroups = $groups->filter(function ($group) use ($preference) {
                if ($preference->course->department_id && $group->department_id && $preference->course->department_id !== $group->department_id) {
                    return false;
                }

                if ($preference->course->level_id && $group->level_id && $preference->course->level_id !== $group->level_id) {
                    return false;
                }

                return true;
            });

            if ($compatibleGroups->isEmpty()) {
                $compatibleGroups = $groups;
            }

            $created = false;
            $skipReason = 'No available schedule slot could be found for this preference.';

            foreach ($compatibleGroups as $group) {
                if ($this->hasScheduleConflict($semester, $preference->day, $preference->start_time, $preference->end_time, $group->id, $preference->doctor_id)) {
                    $skipReason = 'Conflict detected for doctor or group at this day/time.';
                    continue;
                }

                $availableRoom = $this->findAvailableRoom($rooms, $semester, $preference->day, $preference->start_time, $preference->end_time);
                if (! $availableRoom) {
                    $skipReason = 'No room available at this day/time.';
                    continue;
                }

                $schedule = Schedule::updateOrCreate([
                    'course_id' => $preference->course_id,
                    'room_id' => $availableRoom->id,
                    'group_id' => $group->id,
                    'doctor_id' => $preference->doctor_id,
                    'semester' => $semester,
                    'day' => $preference->day,
                    'start_time' => $preference->start_time,
                    'end_time' => $preference->end_time,
                ], [
                    'user_id' => $preference->doctor_id,
                    'type' => 'lecture',
                    'note' => 'Auto-generated schedule',
                ]);

                $generatedCount++;
                $created = true;
                break;
            }

            if (! $created) {
                $skipped[] = [
                    'preference_id' => $preference->id,
                    'doctor_id' => $preference->doctor_id,
                    'course_id' => $preference->course_id,
                    'semester' => $preference->semester,
                    'day' => $preference->day,
                    'start_time' => $preference->start_time,
                    'end_time' => $preference->end_time,
                    'reason' => $skipReason,
                ];
            }
        }

        return response()->json([
            'message' => $generatedCount . ' schedules generated.',
            'generated_count' => $generatedCount,
            'skipped_count' => count($skipped),
            'skipped' => $skipped,
        ]);
    }

    private function hasScheduleConflict(string $semester, string $day, string $startTime, string $endTime, int $groupId, int $doctorId, ?int $ignoreScheduleId = null): bool
    {
        return Schedule::where('semester', $semester)
            ->where('day', $day)
            ->where(function ($query) use ($groupId, $doctorId) {
                $query->where('group_id', $groupId)
                    ->orWhere('doctor_id', $doctorId);
            })
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->when($ignoreScheduleId, fn($query, $ignoreScheduleId) => $query->where('id', '<>', $ignoreScheduleId))
            ->exists();
    }

    private function findAvailableRoom($rooms, string $semester, string $day, string $startTime, string $endTime)
    {
        foreach ($rooms as $room) {
            $conflict = Schedule::where('semester', $semester)
                ->where('day', $day)
                ->where('room_id', $room->id)
                ->where('start_time', '<', $endTime)
                ->where('end_time', '>', $startTime)
                ->exists();

            if (! $conflict) {
                return $room;
            }
        }

        return null;
    }

    public function doctorSchedules(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'doctor') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $requestedDoctorId = $request->query('doctor_id');
        if ($requestedDoctorId && $requestedDoctorId != $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $schedules = Schedule::with(['group', 'course', 'room', 'doctor'])
            ->where('doctor_id', $user->id)
            ->orderBy('semester')
            ->orderBy('day')
            ->orderBy('start_time')
            ->get();

        return response()->json($schedules);
    }

    public function timetable(Request $request)
    {
        $user = $request->user();
        $departmentId = $request->query('department_id');
        $levelId = $request->query('level_id');
        $groupId = $request->query('group_id');
        $semester = $request->query('semester');

        $schedules = Schedule::with(['group', 'course', 'room', 'doctor']);

        if ($user->role === 'student') {
            if ($groupId) {
                $schedules->where('group_id', $groupId);
            } elseif (! $user->group_id) {
                return response()->json([], 200);
            } else {
                $schedules->where('group_id', $user->group_id);
            }
        } elseif ($user->role === 'doctor') {
            $schedules->where('doctor_id', $user->id);

            if ($groupId) {
                $schedules->where('group_id', $groupId);
            }
        } else {
            $schedules->when($groupId, fn($query) => $query->where('group_id', $groupId));

            $hasGroupDepartment = Schema::hasColumn('groups', 'department_id');
            $hasGroupLevel = Schema::hasColumn('groups', 'level_id');

            if ($hasGroupDepartment || $hasGroupLevel) {
                $schedules->whereHas('group', function ($query) use ($departmentId, $levelId, $hasGroupDepartment, $hasGroupLevel) {
                    if ($hasGroupDepartment && $departmentId) {
                        $query->where('department_id', $departmentId);
                    }
                    if ($hasGroupLevel && $levelId) {
                        $query->where('level_id', $levelId);
                    }
                });
            }
        }

        if ($semester) {
            $schedules->where('semester', $semester);
        }

        return response()->json($schedules
            ->orderBy('type')
            ->orderBy('day')
            ->orderBy('start_time')
            ->get());
    }

    public function store(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'room_id' => 'required|exists:rooms,id',
            'group_id' => 'required|exists:groups,id',
            'doctor_id' => 'required|exists:users,id',
            'semester' => 'required|string',
            'day' => 'required|string',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'type' => 'required|in:lecture,exam',
            'note' => 'nullable|string',
        ]);

        $data['user_id'] = $data['doctor_id'];

        $conflictMessage = $this->checkScheduleConflicts($data);
        if ($conflictMessage) {
            return response()->json(['message' => $conflictMessage], 422);
        }

        return response()->json(Schedule::create($data), 201);
    }

    public function show(Request $request, Schedule $schedule)
    {
        $user = $request->user();

        if ($user->role === 'student') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($user->role === 'doctor' && $schedule->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json($schedule->load(['group', 'course', 'room', 'doctor']));
    }

    public function update(Request $request, Schedule $schedule)
    {
        $data = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'room_id' => 'required|exists:rooms,id',
            'group_id' => 'required|exists:groups,id',
            'doctor_id' => 'required|exists:users,id',
            'semester' => 'required|string',
            'day' => 'required|string',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'type' => 'required|in:lecture,exam',
            'note' => 'nullable|string',
        ]);

        $data['user_id'] = $data['doctor_id'];

        $conflictMessage = $this->checkScheduleConflicts($data, $schedule->id);
        if ($conflictMessage) {
            return response()->json(['message' => $conflictMessage], 422);
        }

        $schedule->update($data);

        return response()->json($schedule);
    }

    private function checkScheduleConflicts(array $data, int $ignoreId = null)
    {
        $roomConflict = Schedule::where('semester', $data['semester'])
            ->where('day', $data['day'])
            ->where('room_id', $data['room_id'])
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->when($ignoreId, function ($query, $ignoreId) {
                return $query->where('id', '<>', $ignoreId);
            })
            ->first();

        if ($roomConflict) {
            return 'The selected room is already in use at that time.';
        }

        $groupConflict = Schedule::where('semester', $data['semester'])
            ->where('day', $data['day'])
            ->where('group_id', $data['group_id'])
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->when($ignoreId, function ($query, $ignoreId) {
                return $query->where('id', '<>', $ignoreId);
            })
            ->first();

        if ($groupConflict) {
            return 'The selected group already has a schedule during that time.';
        }

        $doctorConflict = Schedule::where('semester', $data['semester'])
            ->where('day', $data['day'])
            ->where('doctor_id', $data['doctor_id'])
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->when($ignoreId, function ($query, $ignoreId) {
                return $query->where('id', '<>', $ignoreId);
            })
            ->first();

        if ($doctorConflict) {
            return 'The selected doctor already has a schedule during that time.';
        }

        return null;
    }

    public function destroy(Schedule $schedule)
    {
        $schedule->delete();

        return response()->json(['message' => 'Schedule deleted']);
    }
}
