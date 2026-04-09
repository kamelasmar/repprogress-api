<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExerciseAlternative;
use App\Models\PlanExercise;
use Illuminate\Http\Request;

class PlanExerciseController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'plan_id' => 'required|integer',
            'day_label' => 'required|string',
            'exercise_id' => 'required|integer|exists:exercises,id',
            'section' => 'required|string',
            'sets_target' => 'integer|min:1',
            'reps_target' => 'string',
        ]);

        // Verify plan ownership
        $user = $request->user();
        $plan = \App\Models\Plan::where('id', $request->plan_id)->where('user_id', $user->id)->firstOrFail();

        $maxSort = PlanExercise::where('plan_id', $plan->id)
            ->where('day_label', $request->day_label)
            ->where('section', $request->section)
            ->max('sort_order') ?? 0;

        $pe = PlanExercise::create([
            'plan_id' => $plan->id,
            'day_label' => $request->day_label,
            'exercise_id' => $request->exercise_id,
            'section' => $request->section,
            'section_order' => $request->section_order ?? 0,
            'sort_order' => $maxSort + 1,
            'sets_target' => $request->sets_target ?? 3,
            'reps_target' => $request->reps_target ?? '10-12',
            'notes' => $request->notes,
        ]);

        return response()->json($pe->load('exercise'), 201);
    }

    public function update(Request $request, $id)
    {
        $pe = PlanExercise::findOrFail($id);
        \App\Models\Plan::where('id', $pe->plan_id)->where('user_id', $request->user()->id)->firstOrFail();

        $pe->update($request->only([
            'sets_target', 'reps_target', 'section', 'notes',
            'sets_left', 'reps_left_bonus', 'is_left_priority', 'both_sides',
        ]));

        return response()->json($pe);
    }

    public function destroy(Request $request, $id)
    {
        $pe = PlanExercise::findOrFail($id);
        \App\Models\Plan::where('id', $pe->plan_id)->where('user_id', $request->user()->id)->firstOrFail();

        $pe->delete();
        return response()->json(['message' => 'Exercise removed.']);
    }

    public function move(Request $request, $id)
    {
        $request->validate(['direction' => 'required|in:up,down']);

        $pe = PlanExercise::findOrFail($id);
        \App\Models\Plan::where('id', $pe->plan_id)->where('user_id', $request->user()->id)->firstOrFail();

        $dir = $request->direction;
        $comp = PlanExercise::where('plan_id', $pe->plan_id)
            ->where('day_label', $pe->day_label)
            ->where('section', $pe->section)
            ->where('sort_order', $dir === 'up' ? '<' : '>', $pe->sort_order)
            ->orderBy('sort_order', $dir === 'up' ? 'desc' : 'asc')
            ->first();

        if ($comp) {
            $tmpSort = $pe->sort_order;
            $pe->update(['sort_order' => $comp->sort_order]);
            $comp->update(['sort_order' => $tmpSort]);
        }

        return response()->json(['message' => 'Moved.']);
    }

    public function addAlternative(Request $request, $id)
    {
        $request->validate([
            'exercise_id' => 'required|integer|exists:exercises,id',
        ]);

        $pe = PlanExercise::findOrFail($id);
        \App\Models\Plan::where('id', $pe->plan_id)->where('user_id', $request->user()->id)->firstOrFail();

        $count = ExerciseAlternative::where('plan_exercise_id', $id)->count();
        if ($count >= 2) {
            return response()->json(['error' => 'Maximum 2 alternatives.'], 422);
        }

        $alt = ExerciseAlternative::create([
            'plan_exercise_id' => $id,
            'alternative_exercise_id' => $request->exercise_id,
            'sort_order' => $count + 1,
        ]);

        return response()->json($alt->load('exercise'), 201);
    }

    public function removeAlternative(Request $request, $id, $altId)
    {
        $pe = PlanExercise::findOrFail($id);
        \App\Models\Plan::where('id', $pe->plan_id)->where('user_id', $request->user()->id)->firstOrFail();

        ExerciseAlternative::where('id', $altId)->where('plan_exercise_id', $id)->firstOrFail()->delete();
        return response()->json(['message' => 'Alternative removed.']);
    }
}
