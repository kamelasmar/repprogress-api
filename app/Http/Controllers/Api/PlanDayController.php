<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PlanDay;
use Illuminate\Http\Request;

class PlanDayController extends Controller
{
    public function update(Request $request, $id)
    {
        $day = PlanDay::findOrFail($id);
        \App\Models\Plan::where('id', $day->plan_id)->where('user_id', $request->user()->id)->firstOrFail();

        $day->update($request->only([
            'day_title', 'week_day', 'cardio_type', 'cardio_description',
        ]));

        return response()->json($day);
    }
}
