<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PlanDay;
use App\Models\PlanExercise;
use App\Models\Session;
use App\Models\SetLog;
use Illuminate\Http\Request;

class WorkoutController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $plan = Plan::where('user_id', $user->id)->where('is_active', true)->first();

        if (!$plan) {
            return response()->json(['error' => 'No active plan.'], 404);
        }

        $day = $request->query('day');
        $today = now()->toDateString();
        $todayDow = now()->format('D');

        // Auto-detect day from weekday
        if (!$day) {
            $match = PlanDay::where('plan_id', $plan->id)->where('week_day', $todayDow)->first();
            $day = $match ? $match->day_label : null;
        }

        $isRestDay = !$day;
        $planDays = PlanDay::where('plan_id', $plan->id)->orderBy('day_order')->get();

        if (!$day && $planDays->isNotEmpty()) {
            $day = $planDays->first()->day_label;
        }

        $dayConfig = $planDays->firstWhere('day_label', $day);

        // Get exercises for this day with alternatives
        $exercises = PlanExercise::where('plan_id', $plan->id)
            ->where('day_label', $day)
            ->with(['exercise', 'alternatives.exercise'])
            ->orderBy('section_order')
            ->orderBy('sort_order')
            ->get();

        // Get today's session
        $session = Session::where('session_date', $today)
            ->where('day_label', $day)
            ->where('user_id', $user->id)
            ->first();

        // Get logged sets
        $loggedSets = [];
        if ($session) {
            $loggedSets = SetLog::where('session_id', $session->id)
                ->orderBy('exercise_id')
                ->orderBy('set_number')
                ->get()
                ->groupBy('exercise_id');
        }

        // Get last session data per exercise
        $lastSessionData = [];
        foreach ($exercises as $pe) {
            $lastSets = SetLog::where('exercise_id', $pe->exercise_id)
                ->where('user_id', $user->id)
                ->join('sessions', 'sets_log.session_id', '=', 'sessions.id')
                ->where('sessions.session_date', '<', $today)
                ->select('sets_log.*')
                ->orderByDesc('sessions.session_date')
                ->orderBy('sets_log.set_number')
                ->limit(10)
                ->get();

            if ($lastSets->isNotEmpty()) {
                $lastSessionData[$pe->exercise_id] = $lastSets;
            }
        }

        return response()->json([
            'plan' => $plan,
            'plan_days' => $planDays,
            'day_config' => $dayConfig,
            'active_day' => $day,
            'is_rest_day' => $isRestDay,
            'exercises' => $exercises,
            'session' => $session,
            'session_id' => $session?->id ?? 0,
            'logged_sets' => $loggedSets,
            'last_session_data' => $lastSessionData,
        ]);
    }

    public function logSet(Request $request)
    {
        $request->validate([
            'exercise_id' => 'required|integer|exists:exercises,id',
            'set_number' => 'required|integer|min:1',
            'day' => 'required|string',
            'reps' => 'nullable|integer|min:1',
            'weight_kg' => 'nullable|numeric|min:0',
            'duration_sec' => 'nullable|integer|min:0',
            'side' => 'in:left,right,both',
            'difficulty' => 'nullable|in:easy,medium,hard',
        ]);

        $user = $request->user();
        $plan = Plan::where('user_id', $user->id)->where('is_active', true)->first();
        $today = now()->toDateString();

        // Get or create session
        $sessionId = $request->session_id;
        if (!$sessionId) {
            $dayConfig = PlanDay::where('plan_id', $plan?->id)->where('day_label', $request->day)->first();
            $session = Session::create([
                'session_date' => $today,
                'day_label' => $request->day,
                'title' => $dayConfig?->day_title ?? $request->day,
                'plan_id' => $plan?->id,
                'user_id' => $user->id,
            ]);
            $sessionId = $session->id;
        }

        $set = SetLog::create([
            'session_id' => $sessionId,
            'exercise_id' => $request->exercise_id,
            'set_number' => $request->set_number,
            'reps' => $request->reps,
            'weight_kg' => $request->weight_kg,
            'duration_sec' => $request->duration_sec,
            'side' => $request->side ?? 'both',
            'difficulty' => $request->difficulty,
            'user_id' => $user->id,
        ]);

        return response()->json([
            'set' => $set,
            'session_id' => $sessionId,
        ], 201);
    }

    public function updateSet(Request $request, $id)
    {
        $set = SetLog::where('id', $id)->where('user_id', $request->user()->id)->firstOrFail();

        $set->update($request->only([
            'reps', 'weight_kg', 'duration_sec', 'side', 'difficulty',
        ]));

        return response()->json($set);
    }

    public function deleteSet(Request $request, $id)
    {
        SetLog::where('id', $id)->where('user_id', $request->user()->id)->firstOrFail()->delete();
        return response()->json(['message' => 'Set deleted.']);
    }
}
