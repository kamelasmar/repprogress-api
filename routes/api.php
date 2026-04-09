<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ExerciseController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\PlanDayController;
use App\Http\Controllers\Api\PlanExerciseController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\SessionController;
use App\Http\Controllers\Api\WeightLogController;
use App\Http\Controllers\Api\WorkoutController;
use Illuminate\Support\Facades\Route;

// ── Public routes ────────────────────────────────────────────────────────────
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/google-auth', [AuthController::class, 'googleAuth']);
Route::get('/plans/shared/{token}', [PlanController::class, 'shared']);
Route::get('/exercises/muscle-groups', [ExerciseController::class, 'muscleGroups']);

// ── Authenticated routes ─────────────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Plans
    Route::get('/plans', [PlanController::class, 'index']);
    Route::post('/plans', [PlanController::class, 'store']);
    Route::get('/plans/{id}', [PlanController::class, 'show']);
    Route::put('/plans/{id}', [PlanController::class, 'update']);
    Route::delete('/plans/{id}', [PlanController::class, 'destroy']);
    Route::post('/plans/{id}/activate', [PlanController::class, 'activate']);
    Route::post('/plans/{id}/clone', [PlanController::class, 'clone']);
    Route::post('/plans/{id}/share', [PlanController::class, 'share']);
    Route::post('/plans/shared/{token}/import', [PlanController::class, 'import']);

    // Plan Days
    Route::put('/plan-days/{id}', [PlanDayController::class, 'update']);

    // Plan Exercises
    Route::post('/plan-exercises', [PlanExerciseController::class, 'store']);
    Route::put('/plan-exercises/{id}', [PlanExerciseController::class, 'update']);
    Route::delete('/plan-exercises/{id}', [PlanExerciseController::class, 'destroy']);
    Route::post('/plan-exercises/{id}/move', [PlanExerciseController::class, 'move']);
    Route::post('/plan-exercises/{id}/alternatives', [PlanExerciseController::class, 'addAlternative']);
    Route::delete('/plan-exercises/{id}/alternatives/{altId}', [PlanExerciseController::class, 'removeAlternative']);

    // Exercises
    Route::get('/exercises', [ExerciseController::class, 'index']);
    Route::post('/exercises', [ExerciseController::class, 'store']);
    Route::get('/exercises/{id}', [ExerciseController::class, 'show']);
    Route::put('/exercises/{id}', [ExerciseController::class, 'update']);
    Route::delete('/exercises/{id}', [ExerciseController::class, 'destroy']);
    Route::post('/exercises/{id}/approve', [ExerciseController::class, 'approve']);

    // Workout
    Route::get('/workout', [WorkoutController::class, 'index']);
    Route::post('/workout/log-set', [WorkoutController::class, 'logSet']);
    Route::put('/workout/sets/{id}', [WorkoutController::class, 'updateSet']);
    Route::delete('/workout/sets/{id}', [WorkoutController::class, 'deleteSet']);

    // Sessions (History)
    Route::get('/sessions', [SessionController::class, 'index']);
    Route::get('/sessions/{id}', [SessionController::class, 'show']);
    Route::delete('/sessions/{id}', [SessionController::class, 'destroy']);

    // Weight Log
    Route::get('/weight', [WeightLogController::class, 'index']);
    Route::post('/weight', [WeightLogController::class, 'store']);
    Route::delete('/weight/{id}', [WeightLogController::class, 'destroy']);

    // Schedule
    Route::get('/schedule', [ScheduleController::class, 'index']);

    // Admin
    Route::get('/admin/users', [AdminController::class, 'users']);
    Route::get('/admin/exercises/pending', [AdminController::class, 'pendingExercises']);
    Route::post('/admin/users/{id}/toggle-admin', [AdminController::class, 'toggleAdmin']);
    Route::delete('/admin/users/{id}', [AdminController::class, 'deleteUser']);
});
