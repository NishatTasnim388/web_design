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
            $seen = $user->seenAt('work');

            return [
                'customer.work.index' => WorkUpdate::where('status', WorkUpdate::WAITING)
                    ->whereHas('task.project.order', fn ($q) => $q->where('customer_id', $user->id))
                    ->when($seen, fn ($q) => $q->where('created_at', '>', $seen))
                    ->count(),
            ];
        }

        if ($user->isAdmin()) {
            $tasksSeen = $user->seenAt('tasks');
            $feedbackSeen = $user->seenAt('feedback');

            $handedIn = Task::where('status', Task::SUBMITTED)
                ->when($tasksSeen, fn ($q) => $q->whereHas('submissions', fn ($s) => $s->where('submitted_at', '>', $tasksSeen)))
                ->count();

            $requests = RevisionRequest::where('status', 'Open')->whereDoesntHave('tasks')
                ->when($feedbackSeen, fn ($q) => $q->where('created_at', '>', $feedbackSeen))
                ->count();
            $answers = WorkUpdate::needingAttention()
                ->filter(fn ($update) => ! $feedbackSeen || $update->lastCustomerActivity()?->gt($feedbackSeen))
                ->count();

            return [
                'admin.tasks.index' => $handedIn,
                'admin.revisions.index' => $requests + $answers,
                'admin.messages.index' => ContactMessage::where('is_read', false)->count(),
            ];
        }

        return [];
    }
}
