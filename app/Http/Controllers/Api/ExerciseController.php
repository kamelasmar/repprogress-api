<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exercise;
use Illuminate\Http\Request;

class ExerciseController extends Controller
{
    public function index(Request $request)
    {
        $query = Exercise::available($request->user()->id);

        if ($mg = $request->query('muscle_group')) {
            $query->where('muscle_group', $mg);
        }
        if ($type = $request->query('type')) {
            match ($type) {
                'core' => $query->where('is_core', true),
                'mobility' => $query->where('is_mobility', true),
                'functional' => $query->where('is_functional', true),
                'cardio' => $query->where('cardio_type', '!=', 'none'),
                'class' => $query->where('is_class', true),
                default => null,
            };
        }

        return response()->json(
            $query->orderBy('muscle_group')->orderBy('name')->get()
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'muscle_group' => 'required|string|max:50',
            'youtube_url' => 'nullable|url',
            'coach_tip' => 'nullable|string',
            'is_class' => 'boolean',
        ]);

        $isAdmin = $request->user()->is_admin;

        $exercise = Exercise::create([
            'name' => $request->name,
            'muscle_group' => $request->muscle_group,
            'youtube_url' => $request->youtube_url ?: 'https://www.youtube.com/results?search_query=' . urlencode($request->name . ' tutorial form'),
            'coach_tip' => $request->coach_tip,
            'is_class' => $request->is_class ?? false,
            'is_core' => $request->is_core ?? false,
            'is_functional' => $request->is_functional ?? false,
            'is_mobility' => $request->is_mobility ?? false,
            'cardio_type' => $request->cardio_type ?? 'none',
            'created_by' => $request->user()->id,
            'status' => $isAdmin ? 'approved' : 'pending',
            'is_suggested' => $isAdmin ? false : true,
        ]);

        return response()->json($exercise, 201);
    }

    public function show(Request $request, $id)
    {
        $exercise = Exercise::findOrFail($id);

        $sets = \App\Models\SetLog::where('exercise_id', $id)
            ->where('user_id', $request->user()->id)
            ->join('sessions', 'sets_log.session_id', '=', 'sessions.id')
            ->select('sets_log.*', 'sessions.session_date', 'sessions.title as session_title')
            ->orderBy('sessions.session_date')
            ->orderBy('sets_log.set_number')
            ->get();

        return response()->json([
            'exercise' => $exercise,
            'sets' => $sets,
        ]);
    }

    public function update(Request $request, $id)
    {
        if (!$request->user()->is_admin) {
            return response()->json(['error' => 'Admin only.'], 403);
        }

        $exercise = Exercise::findOrFail($id);
        $exercise->update($request->only([
            'name', 'muscle_group', 'youtube_url', 'coach_tip',
            'is_core', 'is_functional', 'is_mobility', 'is_class',
            'cardio_type', 'both_sides',
        ]));

        return response()->json($exercise);
    }

    public function destroy(Request $request, $id)
    {
        if (!$request->user()->is_admin) {
            return response()->json(['error' => 'Admin only.'], 403);
        }

        Exercise::findOrFail($id)->delete();
        return response()->json(['message' => 'Exercise deleted.']);
    }

    public function approve(Request $request, $id)
    {
        if (!$request->user()->is_admin) {
            return response()->json(['error' => 'Admin only.'], 403);
        }

        Exercise::where('id', $id)->update(['status' => 'approved', 'is_suggested' => false]);
        return response()->json(['message' => 'Exercise approved.']);
    }

    public function muscleGroups()
    {
        return response()->json([
            'Chest', 'Back', 'Shoulders', 'Biceps', 'Triceps', 'Core',
            'Quads', 'Hamstrings', 'Glutes', 'Calves', 'Hips',
            'Full Body', 'Cardio', 'Mobility',
        ]);
    }
}
