<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PlanDay;
use App\Models\PlanExercise;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlanController extends Controller
{
    public function index(Request $request)
    {
        $plans = Plan::where('user_id', $request->user()->id)
            ->withCount('sessions')
            ->orderByDesc('created_at')
            ->get();

        return response()->json($plans);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'phase_number' => 'integer|min:1',
            'weeks_duration' => 'integer|min:1|max:52',
            'start_date' => 'date',
            'num_days' => 'integer|min:1|max:7',
        ]);

        $start = $request->start_date ?: now()->toDateString();
        $weeks = $request->weeks_duration ?? 8;

        $plan = Plan::create([
            'name' => $request->name,
            'description' => $request->description ?? '',
            'phase_number' => $request->phase_number ?? 1,
            'weeks_duration' => $weeks,
            'start_date' => $start,
            'end_date' => now()->parse($start)->addWeeks($weeks)->toDateString(),
            'is_active' => false,
            'user_id' => $request->user()->id,
        ]);

        $numDays = min(7, max(1, $request->num_days ?? 3));
        for ($i = 1; $i <= $numDays; $i++) {
            PlanDay::create([
                'plan_id' => $plan->id,
                'day_label' => "Day $i",
                'day_title' => "Training Day $i",
                'day_order' => $i,
            ]);
        }

        return response()->json($plan->load('days'), 201);
    }

    public function show(Request $request, $id)
    {
        $plan = Plan::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->with(['days', 'exercises.exercise', 'exercises.alternatives.exercise'])
            ->firstOrFail();

        return response()->json($plan);
    }

    public function update(Request $request, $id)
    {
        $plan = Plan::where('id', $id)->where('user_id', $request->user()->id)->firstOrFail();

        $plan->update($request->only([
            'name', 'description', 'phase_number', 'weeks_duration', 'start_date', 'end_date',
        ]));

        return response()->json($plan);
    }

    public function destroy(Request $request, $id)
    {
        $plan = Plan::where('id', $id)->where('user_id', $request->user()->id)->firstOrFail();

        if ($plan->is_active) {
            return response()->json(['error' => 'Cannot delete the active plan.'], 422);
        }
        if ($plan->sessions()->count() > 0) {
            return response()->json(['error' => 'Cannot delete a plan with logged sessions.'], 422);
        }

        $plan->delete();
        return response()->json(['message' => 'Plan deleted.']);
    }

    public function activate(Request $request, $id)
    {
        $user = $request->user();
        Plan::where('user_id', $user->id)->update(['is_active' => false]);
        Plan::where('id', $id)->where('user_id', $user->id)->update(['is_active' => true]);

        return response()->json(['message' => 'Plan activated.']);
    }

    public function clone(Request $request, $id)
    {
        $source = Plan::where('id', $id)->where('user_id', $request->user()->id)->firstOrFail();

        $request->validate([
            'name' => 'required|string|max:100',
        ]);

        return DB::transaction(function () use ($request, $source) {
            $start = $request->start_date ?: now()->toDateString();
            $weeks = $request->weeks_duration ?? $source->weeks_duration;

            $newPlan = Plan::create([
                'name' => $request->name,
                'description' => $request->description ?? $source->description,
                'phase_number' => $request->phase_number ?? $source->phase_number + 1,
                'weeks_duration' => $weeks,
                'start_date' => $start,
                'end_date' => now()->parse($start)->addWeeks($weeks)->toDateString(),
                'is_active' => false,
                'user_id' => $request->user()->id,
            ]);

            foreach ($source->days as $day) {
                PlanDay::create([
                    'plan_id' => $newPlan->id,
                    'day_label' => $day->day_label,
                    'day_title' => $day->day_title,
                    'day_order' => $day->day_order,
                    'week_day' => $day->week_day,
                    'cardio_type' => $day->cardio_type,
                    'cardio_description' => $day->cardio_description,
                ]);
            }

            foreach ($source->exercises as $ex) {
                PlanExercise::create([
                    'plan_id' => $newPlan->id,
                    'day_label' => $ex->day_label,
                    'exercise_id' => $ex->exercise_id,
                    'section' => $ex->section,
                    'section_order' => $ex->section_order,
                    'sort_order' => $ex->sort_order,
                    'sets_target' => $ex->sets_target,
                    'reps_target' => $ex->reps_target,
                    'sets_left' => $ex->sets_left,
                    'reps_left_bonus' => $ex->reps_left_bonus,
                    'is_left_priority' => $ex->is_left_priority,
                    'both_sides' => $ex->both_sides,
                    'notes' => $ex->notes,
                ]);
            }

            return response()->json($newPlan->load('days'), 201);
        });
    }

    public function shared($token)
    {
        $plan = Plan::where('share_token', $token)
            ->with(['days', 'exercises.exercise'])
            ->firstOrFail();

        return response()->json([
            'plan' => $plan,
            'owner_name' => $plan->user->name ?? 'A user',
        ]);
    }

    public function import(Request $request, $token)
    {
        $source = Plan::where('share_token', $token)
            ->with(['days', 'exercises'])
            ->firstOrFail();

        return DB::transaction(function () use ($request, $source) {
            $weeks = $source->weeks_duration ?: 8;
            $start = now()->toDateString();

            $newPlan = Plan::create([
                'name' => $source->name,
                'description' => 'Imported from shared link',
                'phase_number' => 1,
                'weeks_duration' => $weeks,
                'start_date' => $start,
                'end_date' => now()->addWeeks($weeks)->toDateString(),
                'is_active' => false,
                'user_id' => $request->user()->id,
            ]);

            foreach ($source->days as $day) {
                PlanDay::create([
                    'plan_id' => $newPlan->id,
                    'day_label' => $day->day_label,
                    'day_title' => $day->day_title,
                    'day_order' => $day->day_order,
                    'week_day' => $day->week_day,
                    'cardio_type' => $day->cardio_type,
                    'cardio_description' => $day->cardio_description,
                ]);
            }

            foreach ($source->exercises as $ex) {
                PlanExercise::create([
                    'plan_id' => $newPlan->id,
                    'day_label' => $ex->day_label,
                    'exercise_id' => $ex->exercise_id,
                    'section' => $ex->section,
                    'section_order' => $ex->section_order,
                    'sort_order' => $ex->sort_order,
                    'sets_target' => $ex->sets_target,
                    'reps_target' => $ex->reps_target,
                    'notes' => $ex->notes,
                ]);
            }

            return response()->json($newPlan->load('days'), 201);
        });
    }

    public function share(Request $request, $id)
    {
        $plan = Plan::where('id', $id)->where('user_id', $request->user()->id)->firstOrFail();
        $token = $plan->generateShareToken();

        return response()->json(['share_token' => $token]);
    }
}
