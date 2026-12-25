<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/**
 * "Forgot password": the user gets a link by email and chooses a new password.
 * We use Laravel's own password broker: it makes a random token, saves only a HASH of it,
 * and the link works once and only for 60 minutes (config/auth.php).
 *
 *   showForgot()  GET  /forgot-password        the form with the email box
 *   sendLink()    POST /forgot-password        email the link
 *   showReset()   GET  /reset-password/{token} the form with the new password
 *   reset()       POST /reset-password         save the new password
 *
 * On this computer MAIL_MAILER=log, so the "email" is written to storage/logs/laravel.log.
 */
class PasswordResetController extends Controller
{
    public function showForgot(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:150']]);

        // We do not look at the result: the answer is the same whether the email exists or not,
        // so nobody can find out which emails are registered.
        Password::sendResetLink($request->only('email'));

        return back()->with('success', 'If this email has an account, we have sent a link to choose a new password. It works for 60 minutes.');
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => is_string($request->query('email')) ? $request->query('email') : '']);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ], [
            'password.confirmed' => 'The two passwords do not match.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->password = $password; // hashed automatically (see casts() in User)
                $user->setRememberToken(Str::random(60));
                $user->save();
                event(new PasswordReset($user));
            }
        );

        if ($status != Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'This link is wrong or has expired. Please ask for a new one.'])->onlyInput('email');
        }

        return redirect()->route('login')->with('success', 'Your password was changed. Please log in.');
    }
}
