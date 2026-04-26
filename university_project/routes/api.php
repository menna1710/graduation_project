<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BaseDataImportController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\DoctorPreferenceController;
use App\Http\Controllers\Api\GroupController;
use App\Http\Controllers\Api\ImportController;
use App\Http\Controllers\Api\LevelController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\ScheduleController;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);

    Route::apiResource('departments', DepartmentController::class);
    Route::apiResource('levels', LevelController::class);
    Route::apiResource('courses', CourseController::class);
    Route::apiResource('rooms', RoomController::class);
    Route::apiResource('groups', GroupController::class);
    Route::apiResource('doctors', DoctorController::class);
    Route::apiResource('doctor-preferences', DoctorPreferenceController::class)->except(['edit', 'create']);
    Route::get('doctor-schedules', [ScheduleController::class, 'doctorSchedules']);
    Route::get('timetable', [ScheduleController::class, 'timetable']);
    Route::post('generate-schedule', [ScheduleController::class, 'generate']);
    Route::post('import-base-data', [BaseDataImportController::class, 'store']);
    Route::post('import/departments', [ImportController::class, 'importDepartments']);
    Route::post('import/levels', [ImportController::class, 'importLevels']);
    Route::post('import/rooms', [ImportController::class, 'importRooms']);
    Route::post('import/groups', [ImportController::class, 'importGroups']);
    Route::post('import/courses', [ImportController::class, 'importCourses']);
    Route::post('import/users', [ImportController::class, 'importUsers']);
    Route::apiResource('schedules', ScheduleController::class);
});
