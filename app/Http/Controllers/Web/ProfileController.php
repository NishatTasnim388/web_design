<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * "My profile" for every logged-in user (customer, team member, admin).
 * A user can only change his or her OWN data: the user comes from the session, never from the address.
 *
 *   show()            GET  /profile            the page
 *   update()          POST /profile            change name and phone
 *   updatePassword()  POST /profile/password   change the password (the old one is needed)
 */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('profile.show', ['user' => $request->user()]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->name = $request->name;
        $user->phone = $request->phone ?? ''; // the column cannot be NULL; the admin may leave the phone empty
        $user->save();

        return back()->with('success', 'Your profile was saved.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'password.confirmed' => 'The two passwords do not match.',
        ]);

        $user = $request->user();

        // The old password must be right, so a stranger at an open computer cannot lock the owner out.
        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'The current password is wrong.']);
        }

        $user->password = $request->password; // hashed automatically
        $user->save();

        // A new session id after a password change
        $request->session()->regenerate();

        return back()->with('success', 'Your password was changed.');
    }
}
