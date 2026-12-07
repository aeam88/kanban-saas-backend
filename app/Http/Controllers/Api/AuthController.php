<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\AuthService;

class AuthController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * Log in
     *
     * Authenticate a user with email and password and obtain a Sanctum access token.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $result = $this->authService->login($credentials, $request->ip());

        if (!$result) {
            return response()->json([
                'message' => 'Invalid credentials'
            ], 401);
        }

        return response()->json($result);
    }

    /**
     * Register
     *
     * Create a new user account. Returns the user and a Sanctum access token.
     */
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $result = $this->authService->register($data, $request->ip());

        return response()->json($result, 201);
    }

    /**
     * Log out
     *
     * Revoke the access token used for the current request.
     */
    public function logout(Request $request)
    {
        $this->authService->logout($request->user(), $request->ip());

        return response()->json(['message' => 'Logged out']);
    }

    /**
     * Current user
     *
     * Get the profile of the currently authenticated user.
     */
    public function me(Request $request)
    {
        return response()->json($request->user());
    }
}
