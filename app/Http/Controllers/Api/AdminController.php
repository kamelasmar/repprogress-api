<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exercise;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function users(Request $request)
    {
        if (!$request->user()->is_admin) {
            return response()->json(['error' => 'Admin only.'], 403);
        }

        $users = User::withCount(['plans', 'sessions'])->orderByDesc('created_at')->get();
        return response()->json($users);
    }

    public function pendingExercises(Request $request)
    {
        if (!$request->user()->is_admin) {
            return response()->json(['error' => 'Admin only.'], 403);
        }

        $pending = Exercise::where('status', 'pending')
            ->with('creator:id,name,email')
            ->orderByDesc('created_at')
            ->get();

        return response()->json($pending);
    }

    public function toggleAdmin(Request $request, $userId)
    {
        if (!$request->user()->is_admin) {
            return response()->json(['error' => 'Admin only.'], 403);
        }
        if ($userId == $request->user()->id) {
            return response()->json(['error' => 'Cannot change your own admin status.'], 422);
        }

        $user = User::findOrFail($userId);
        $user->update(['is_admin' => !$user->is_admin]);

        return response()->json(['is_admin' => $user->is_admin]);
    }

    public function deleteUser(Request $request, $userId)
    {
        if (!$request->user()->is_admin) {
            return response()->json(['error' => 'Admin only.'], 403);
        }
        if ($userId == $request->user()->id) {
            return response()->json(['error' => 'Cannot delete yourself.'], 422);
        }

        $user = User::findOrFail($userId);
        // Cascade handled by foreign keys, but be explicit
        \App\Models\SetLog::where('user_id', $userId)->delete();
        \App\Models\Session::where('user_id', $userId)->delete();
        \App\Models\WeightLog::where('user_id', $userId)->delete();
        \App\Models\Plan::where('user_id', $userId)->delete();
        \App\Models\SharedAccess::where('owner_id', $userId)->orWhere('granted_to', $userId)->delete();
        $user->delete();

        return response()->json(['message' => 'User deleted.']);
    }
}
