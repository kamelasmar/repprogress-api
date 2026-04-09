<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PlanDay;
use App\Models\PlanExercise;
use App\Models\Session;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $plan = Plan::where('user_id', $user->id)->where('is_active', true)->first();

        if (!$plan) {
            return response()->json(['error' => 'No active plan.'], 404);
        }

        $planDays = PlanDay::where('plan_id', $plan->id)->orderBy('day_order')->get();

        // Exercises per day
        $exercisesByDay = [];
        $allExercises = PlanExercise::where('plan_id', $plan->id)
            ->with('exercise:id,name,muscle_group')
            ->orderBy('section_order')
            ->orderBy('sort_order')
            ->get();

        foreach ($allExercises as $pe) {
            $exercisesByDay[$pe->day_label][] = $pe;
        }

        // Last 4 weeks of sessions
        $recentSessions = Session::where('user_id', $user->id)
            ->where('session_date', '>=', now()->subDays(28)->toDateString())
            ->select('session_date', 'day_label')
            ->orderBy('session_date')
            ->get()
            ->keyBy('session_date');

        // Build 4-week calendar
        $weeks = [];
        $anchor = now()->startOfWeek()->subWeeks(3);
        for ($w = 0; $w < 4; $w++) {
            $row = [];
            for ($d = 0; $d < 7; $d++) {
                $date = $anchor->copy()->addDays($w * 7 + $d)->toDateString();
                $row[] = [
                    'date' => $date,
                    'logged' => $recentSessions[$date]->day_label ?? null,
                ];
            }
            $weeks[] = $row;
        }

        return response()->json([
            'plan' => $plan,
            'plan_days' => $planDays,
            'exercises_by_day' => $exercisesByDay,
            'calendar' => $weeks,
        ]);
    }
}
