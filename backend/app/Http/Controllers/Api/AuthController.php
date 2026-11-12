<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Register, Login, Logout and Current User.
 *
 *   register()    POST /api/register      a visitor creates a customer account
 *   login()       POST /api/login         everyone logs in here (normal Login page)
 *   adminLogin()  POST /api/admin/login   Admin Login page: only role "admin" is let in
 *   logout()      POST /api/logout
 *   me()          GET  /api/me
 *
 * After login the API gives the browser a token (Laravel Sanctum).
 * The browser sends it back in every request as:  Authorization: Bearer <token>
 */
class AuthController extends Controller
{
    /** POST /api/register — a visitor creates a customer account. */
    public function register(RegisterRequest $request): JsonResponse
    {
        // Only validated fields are used. The role is always "customer":
        // nobody can make themselves an admin by sending role=admin.
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => $request->password, // hashed automatically (see casts() in User)
            'role' => User::ROLE_CUSTOMER,
            'status' => 'active',
        ]);

        $token = $user->createToken('web')->plainTextToken;

        return response()->json([
            'message' => 'Registration successful.',
            'user' => $this->userData($user),
            'token' => $token,
        ], 201);
    }

    /** POST /api/login — any account holder logs in (customer, admin or team member). */
    public function login(LoginRequest $request): JsonResponse
    {
        return $this->attemptLogin($request, false);
    }

    /** POST /api/admin/login — the Admin Login page: only the admin may log in here. */
    public function adminLogin(LoginRequest $request): JsonResponse
    {
        return $this->attemptLogin($request, true);
    }

    /** POST /api/logout — deletes the token used for this request. */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    /** GET /api/me — returns the logged-in user (used when the page reloads). */
    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userData($request->user())]);
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /**
     * Checks the email and password and gives a token.
     * $adminOnly = true: a correct customer or team member account is still refused.
     */
    private function attemptLogin(LoginRequest $request, bool $adminOnly): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        // Same message for "no such email" and "wrong password",
        // so an attacker cannot find out which emails are registered.
        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'The email or password is incorrect.',
            ]);
        }

        // A team member deactivated by the admin cannot log in.
        if (! $user->isActive()) {
            throw ValidationException::withMessages([
                'email' => 'This account has been deactivated. Please contact the admin.',
            ]);
        }

        // Admin Login page: the password is right, but this is not the admin. No token is given.
        if ($adminOnly && ! $user->isAdmin()) {
            throw ValidationException::withMessages([
                'email' => 'This login is for the admin only. Customers and team members, please use the normal Login page.',
            ]);
        }

        $token = $user->createToken('web')->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'user' => $this->userData($user),
            'token' => $token,
        ]);
    }

    /** Only the fields the frontend needs; the password is never sent. */
    private function userData(User $user): array
    {
        return $user->only(['id', 'name', 'email', 'phone', 'role', 'status']);
    }
}
