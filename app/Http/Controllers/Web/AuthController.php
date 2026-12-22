<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Login, Admin Login, Register and Logout for the Blade website.
 * Laravel remembers the logged-in user in the SESSION (a cookie), so no token is needed.
 *
 *   showLogin()       GET  /login          the Login page
 *   login()           POST /login          check email + password (everyone)
 *   showAdminLogin()  GET  /admin/login    the Admin Login page
 *   adminLogin()      POST /admin/login    check email + password (admin only)
 *   showRegister()    GET  /register       the Register page
 *   register()        POST /register       create a customer account and log in
 *   logout()          POST /logout         log out
 */
class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login', ['adminOnly' => false]);
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        return $this->attemptLogin($request, false);
    }

    public function showAdminLogin(): View
    {
        return view('auth.login', ['adminOnly' => true]);
    }

    public function adminLogin(LoginRequest $request): RedirectResponse
    {
        return $this->attemptLogin($request, true);
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    /** RegisterRequest has already checked the form (name, email, phone, password). */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = new User();
        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone = $request->phone;
        $user->password = $request->password; // hashed automatically (see casts() in User)
        $user->role = User::ROLE_CUSTOMER;      // always customer: nobody can register as admin
        $user->status = 'active';
        $user->save();

        // Log the new customer in straight away.
        Auth::login($user);
        $request->session()->regenerate();

        // intended(): a visitor who clicked a service card first goes straight to that order form.
        return redirect()->intended($user->homePath())->with('success', 'Welcome! Your account has been created.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        // Forget everything in the old session, so it cannot be used again.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /**
     * Checks the email and password, then logs the user in.
     * $adminOnly = true (Admin Login page): a correct customer or team member account is still refused.
     * On a mistake we go back to the form with an error under the Email box.
     */
    private function attemptLogin(LoginRequest $request, bool $adminOnly): RedirectResponse
    {
        $user = User::where('email', $request->email)->first();

        // Same message for "no such email" and "wrong password",
        // so nobody can find out which emails are registered.
        if (! $user || ! Hash::check($request->password, $user->password)) {
            return $this->backWithError('The email or password is incorrect.');
        }

        if (! $user->isActive()) {
            return $this->backWithError('This account has been deactivated. Please contact the admin.');
        }

        if ($adminOnly && ! $user->isAdmin()) {
            return $this->backWithError('This login is for the admin only. Customers and team members, please use the normal Login page.');
        }

        Auth::login($user);
        $request->session()->regenerate(); // a new session id after login (stops session fixation attacks)

        // intended(): if the user first tried to open a protected page, go back there;
        // otherwise go to the user's own start page.
        return redirect()->intended($user->homePath());
    }

    /** Back to the form, with the error message and the typed email (never the password). */
    private function backWithError(string $message): RedirectResponse
    {
        return back()
            ->withErrors(['email' => $message])
            ->onlyInput('email');
    }
}
