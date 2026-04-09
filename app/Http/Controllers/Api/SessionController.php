<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Session;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    public function index(Request $request)
    {
        $sessions = Session::where('user_id', $request->user()->id)
            ->withCount('sets')
            ->with('plan:id,name')
            ->orderByDesc('session_date')
            ->limit(50)
            ->get();

        return response()->json($sessions);
    }

    public function show(Request $request, $id)
    {
        $session = Session::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->with(['sets.exercise:id,name,muscle_group', 'plan:id,name'])
            ->firstOrFail();

        return response()->json($session);
    }

    public function destroy(Request $request, $id)
    {
        $session = Session::where('id', $id)->where('user_id', $request->user()->id)->firstOrFail();
        $session->delete();
        return response()->json(['message' => 'Session deleted.']);
    }
}
