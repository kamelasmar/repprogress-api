<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WeightLog;
use Illuminate\Http\Request;

class WeightLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = WeightLog::where('user_id', $request->user()->id)
            ->orderByDesc('logged_date')
            ->get();

        return response()->json($logs);
    }

    public function store(Request $request)
    {
        $request->validate([
            'logged_date' => 'required|date',
            'weight_kg' => 'required|numeric|min:20|max:300',
            'body_fat_pct' => 'nullable|numeric|min:1|max:60',
            'muscle_mass_pct' => 'nullable|numeric|min:10|max:80',
            'notes' => 'nullable|string',
        ]);

        $log = WeightLog::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'logged_date' => $request->logged_date,
            ],
            [
                'weight_kg' => $request->weight_kg,
                'body_fat_pct' => $request->body_fat_pct,
                'muscle_mass_pct' => $request->muscle_mass_pct,
                'notes' => $request->notes,
            ]
        );

        return response()->json($log, 201);
    }

    public function destroy(Request $request, $id)
    {
        WeightLog::where('id', $id)->where('user_id', $request->user()->id)->firstOrFail()->delete();
        return response()->json(['message' => 'Entry deleted.']);
    }
}
