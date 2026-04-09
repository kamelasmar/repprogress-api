<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|min:7',
            'password' => 'required|string|min:8',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => strtolower($request->email),
            'phone' => $request->phone,
            'password_hash' => Hash::make($request->password),
            'email_verified' => 1,
        ]);

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', strtolower($request->email))->first();

        if (!$user || !Hash::check($request->password, $user->password_hash)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        $user->update(['last_login' => now()]);
        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out.']);
    }

    public function user(Request $request)
    {
        return response()->json($request->user());
    }

    public function googleAuth(Request $request)
    {
        $request->validate(['id_token' => 'required|string']);

        // Decode Google ID token (JWT)
        $parts = explode('.', $request->id_token);
        if (count($parts) !== 3) {
            return response()->json(['error' => 'Invalid token.'], 400);
        }

        $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
        if (!$payload || !isset($payload['email'])) {
            return response()->json(['error' => 'Invalid token payload.'], 400);
        }

        $email = strtolower($payload['email']);
        $name = $payload['name'] ?? '';

        $user = User::where('email', $email)->first();

        if ($user) {
            $user->update(['last_login' => now()]);
            if (!$user->name && $name) {
                $user->update(['name' => $name]);
            }
        } else {
            $user = User::create([
                'email' => $email,
                'name' => $name,
                'phone' => '',
                'password_hash' => Hash::make(bin2hex(random_bytes(16))),
                'email_verified' => 1,
            ]);
        }

        $token = $user->createToken('google')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
            'is_new' => $user->wasRecentlyCreated,
        ]);
    }
}
