<?php

namespace App\Support;

use App\Models\ContactMessage;
use App\Models\RevisionRequest;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkUpdate;

/**
 * The red numbers in the menu: only what is NEW since the user last opened that page.
 * Opening the page (User::markSeen) sets the number back to 0. What still has to be done
 * stays on the page itself and in "What to do now" on the dashboard.
 *
 *   MenuBadges::for($user)  ->  ['admin.tasks.index' => 2, ...]  (route name => number)
 */
class MenuBadges
{
    public static function for(User $user): array
    {
        if ($user->isCustomer()) {
            return ['customer.work.index' => self::newWork($user)];
        }

        if ($user->isAdmin()) {
            return [
                'admin.tasks.index' => self::newHandedInTasks($user),
                'admin.revisions.index' => self::newRequests($user) + self::newAnswers($user),
                'admin.messages.index' => ContactMessage::where('is_read', false)->count(),
            ];
        }

        return [];
    }

    // In every method below: $seen = when the user last opened the page. Null = never, then everything is new.

    /** Customer: finished work we showed, not answered yet. */
    private static function newWork(User $user): int
    {
        $query = WorkUpdate::waitingFor($user);

        $seen = $user->seenAt('work');
        if ($seen) {
            $query->where('created_at', '>', $seen);
        }

        return $query->count();
    }

    /** Admin: tasks the team handed in. */
    private static function newHandedInTasks(User $user): int
    {
        $query = Task::where('status', Task::SUBMITTED);

        $seen = $user->seenAt('tasks');
        if ($seen) {
            $query->whereHas('submissions', function ($submission) use ($seen) {
                $submission->where('submitted_at', '>', $seen);
            });
        }

        return $query->count();
    }

    /** Admin: change requests nobody works on yet. */
    private static function newRequests(User $user): int
    {
        $query = RevisionRequest::where('status', 'Open')->whereDoesntHave('tasks');

        $seen = $user->seenAt('feedback');
        if ($seen) {
            $query->where('created_at', '>', $seen);
        }

        return $query->count();
    }

    /** Admin: customer answers and replies to the work we showed. */
    private static function newAnswers(User $user): int
    {
        $seen = $user->seenAt('feedback');
        $number = 0;

        foreach (WorkUpdate::needingAttention() as $update) {
            if (! $seen || $update->lastCustomerActivity() > $seen) {
                $number++;
            }
        }

        return $number;
    }
}
