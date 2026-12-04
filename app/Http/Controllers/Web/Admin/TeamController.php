<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTeamMemberRequest;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Team members, managed by the ADMIN (plan Day 26-27, requirement 6.5).
 * A team member cannot register; only the admin can add one.
 *
 *   index()       GET  /admin/team                   list + "Add team member" form
 *   store()       POST /admin/team                   add a team member
 *   deactivate()  POST /admin/team/{id}/deactivate   block the account (cannot log in)
 *   activate()    POST /admin/team/{id}/activate     allow the account again
 */
class TeamController extends Controller
{
    public function index(): View
    {
        // withCount: also count each member's open tasks (not yet Approved) in the same query.
        $members = User::where('role', User::ROLE_TEAM_MEMBER)
            ->withCount(['assignedTasks as open_tasks_count' => function ($query) {
                $query->where('status', '!=', Task::APPROVED);
            }])
            ->orderBy('status')   // active first
            ->orderBy('name')
            ->get();

        return view('admin.team.index', [
            'members' => $members,
        ]);
    }

    public function store(StoreTeamMemberRequest $request): RedirectResponse
    {
        $member = new User();
        $member->name = $request->name;
        $member->email = $request->email;
        $member->phone = $request->phone;
        $member->skill = $request->skill;
        $member->password = $request->password;   // hashed automatically (see casts() in User)
        $member->role = User::ROLE_TEAM_MEMBER;   // always team member, never from the form
        $member->status = 'active';
        $member->save();

        return redirect()->route('admin.team.index')
            ->with('success', $member->name.' was added. Tell them the email and password to log in.');
    }

    public function deactivate(User $user): RedirectResponse
    {
        $this->checkTeamMember($user);

        $user->status = 'inactive';
        $user->save();
        // EnsureRole logs this person out on the next page they open; the login page refuses them.

        return back()->with('success', $user->name.' was deactivated and can no longer log in.');
    }

    public function activate(User $user): RedirectResponse
    {
        $this->checkTeamMember($user);

        $user->status = 'active';
        $user->save();

        return back()->with('success', $user->name.' can log in again.');
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /** This page manages team members only: never the admin or a customer. */
    private function checkTeamMember(User $user): void
    {
        if (! $user->isTeamMember()) {
            abort(404);
        }
    }
}
