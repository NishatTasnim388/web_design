<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Project;
use App\Models\RevisionRequest;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkUpdate;
use Illuminate\Support\Collection;

/**
 * "What should I do now?" in one place, so the dashboards and the order page say the same thing.
 *
 *   forAdmin()        the admin's to-do list on the dashboard
 *   forCustomer(user) the customer's to-do list on the dashboard
 *   forOrder(order)   the one next step shown at the top of an order for the admin
 *
 * Every step is an array: text, detail, link, button, icon, waiting (true = we wait for someone else, shown in grey).
 */
class NextSteps
{
    public static function forAdmin(): Collection
    {
        $steps = collect();

        foreach (Order::with(['customer', 'service'])->where('status', Order::PENDING)->orderBy('id')->get() as $order) {
            $steps->push(self::step('Send an offer for order #'.$order->id, $order->service->name.' · '.$order->customer->name,
                route('admin.orders.show', $order).'#review', 'Review', 'inbox'));
        }

        $cash = Payment::with('order.customer')->where('method', Payment::METHOD_CASH)->where('status', Payment::PENDING)
            ->orderBy('id')->get()->filter(fn ($p) => $p->isStillNeeded());
        foreach ($cash as $payment) {
            $steps->push(self::step('Confirm the cash payment of '.number_format($payment->amount).' BDT',
                'Order #'.$payment->order_id.' · '.$payment->order->customer->name.' · confirm it when you have the money',
                route('admin.orders.show', $payment->order_id).'#cash', 'Confirm', 'banknotes'));
        }

        $running = Project::with('order.customer')->withCount('tasks')
            ->whereHas('order', fn ($q) => $q->where('status', Order::ADVANCE_PAID))->orderBy('id')->get();
        foreach ($running as $project) {
            if ($project->tasks_count == 0) {
                $steps->push(self::step('Add tasks to '.$project->title, 'Order #'.$project->order_id.' · the advance is paid, the work can start',
                    route('admin.projects.show', $project).'#add-task', 'Add tasks', 'tasks'));
            } elseif ($project->canSendPreview()) {
                $steps->push(self::step('Send the preview of '.$project->title, 'Every task is approved',
                    route('admin.projects.show', $project).'#send-preview', 'Send preview', 'globe'));
            }
        }

        $toReview = Task::where('status', Task::SUBMITTED)->count();
        if ($toReview) {
            $steps->push(self::step('Review '.self::count($toReview, 'handed-in task'), 'Approve the work or send it back',
                route('admin.tasks.index', ['show' => 'review']), 'Review', 'tasks'));
        }

        $feedback = RevisionRequest::where('status', 'Open')->whereDoesntHave('tasks')->count() + WorkUpdate::needingAttention()->count();
        if ($feedback) {
            $steps->push(self::step('Answer '.self::count($feedback, 'customer message'), 'Change requests and answers to the work you showed',
                route('admin.revisions.index'), 'Open', 'clipboard'));
        }

        foreach (Order::with('customer')->where('status', Order::FULLY_PAID)->orderBy('id')->get() as $order) {
            if ($order->hasUnfinishedTasks()) {
                $steps->push(self::step('Finish the open tasks of order #'.$order->id, 'Everything is paid; deliver after every task is approved',
                    route('admin.projects.show', $order->project), 'Open', 'tasks'));

                continue;
            }
            $steps->push(self::step('Deliver the website of order #'.$order->id, $order->customer->name.' has paid everything',
                route('admin.orders.show', $order).'#deliver', 'Deliver', 'check-circle'));
        }

        return $steps;
    }

    public static function forCustomer(User $customer): Collection
    {
        $steps = collect();
        $orders = Order::with(['service', 'payments'])->where('customer_id', $customer->id)
            ->whereIn('status', Order::CUSTOMER_ACTION_STATUSES)->orderBy('id')->get();

        foreach ($orders as $order) {
            if ($order->status == Order::PREVIEW_SENT && $order->hasUnfinishedTasks()) {
                continue; // the team opened a task again: the customer waits until it is finished
            }

            $link = route('customer.orders.show', $order);
            $name = $order->service->name.' · order #'.$order->id;
            $cashWaiting = $order->payments->where('method', Payment::METHOD_CASH)->where('status', Payment::PENDING)->isNotEmpty();

            $steps->push(match ($order->status) {
                Order::OFFERED => self::step('Answer our offer: '.number_format($order->price).' BDT'.($order->deadline ? ', ready by '.$order->deadline->format('d M Y') : ''),
                    $name, $link, 'See the offer', 'clipboard'),
                Order::ACCEPTED => $cashWaiting
                    ? self::step('Bring '.number_format($order->advanceAmount()).' BDT cash to our office', $name.' · we start when we receive it', $link, 'Open', 'banknotes')
                    : self::step('Pay the 30% advance: '.number_format($order->advanceAmount()).' BDT', $name.' · the work starts after this', $link, 'Pay now', 'banknotes'),
                Order::PREVIEW_SENT => self::step('Check the preview of your website', $name.' · approve it or ask for changes', $link, 'Check it', 'globe'),
                default => $cashWaiting
                    ? self::step('Bring '.number_format($order->finalAmount()).' BDT cash to our office', $name.' · you get your website after this', $link, 'Open', 'banknotes')
                    : self::step('Pay the remaining 70%: '.number_format($order->finalAmount()).' BDT', $name.' · you get your website after this', $link, 'Pay now', 'banknotes'),
            });
        }

        $waiting = WorkUpdate::with('task.project.order.service')->where('status', WorkUpdate::WAITING)
            ->whereHas('task.project.order', fn ($q) => $q->where('customer_id', $customer->id))->get();
        foreach ($waiting as $update) {
            $steps->push(self::step('Tell us what you think about "'.$update->task->title.'"', $update->task->project->order->service->name.' · order #'.$update->task->project->order_id,
                route('customer.work.index'), 'Check it', 'globe'));
        }

        return $steps;
    }

    /** The one thing the admin should do next with this order, or what we are waiting for. Null when the order is closed. */
    public static function forOrder(Order $order): ?array
    {
        $project = $order->project;
        $cash = $order->payments()->where('method', Payment::METHOD_CASH)->where('status', Payment::PENDING)->get()
            ->first(fn ($p) => $p->isStillNeeded());

        if ($cash) {
            return self::step('Confirm the cash payment when you receive it', number_format($cash->amount).' BDT from '.$order->customer->name.'.', '#cash', 'Confirm cash', 'banknotes');
        }

        return match ($order->status) {
            Order::PENDING => self::step('Review this order', 'Send a price and a deadline, or reject it.', '#review', 'Send an offer', 'inbox'),
            Order::OFFERED => self::waiting('Waiting for the customer to accept the offer.'),
            Order::ACCEPTED => self::waiting('Waiting for the customer to pay the 30% advance.'),
            Order::ADVANCE_PAID => match (true) {
                ! $project => self::step('Start the project', 'The advance is paid.', '#project', 'Go to project', 'briefcase'),
                ! $project->tasks()->exists() => self::step('Add tasks to the project', 'Split the work and give each part to a team member.', route('admin.projects.show', $project).'#add-task', 'Add tasks', 'tasks'),
                $project->order->hasUnassignedRequests() => self::step('Give the customer\'s request to a team member', 'The customer asked for a change that nobody works on yet.', route('admin.revisions.index'), 'See the request', 'clipboard'),
                $project->allTasksApproved() => self::step('Send the preview to the customer', 'Every task is approved.', route('admin.projects.show', $project).'#send-preview', 'Send preview', 'globe'),
                default => ['waiting' => true] + self::step('The team is working', $project->tasks()->where('status', Task::APPROVED)->count().' of '.$project->tasks()->count().' tasks done.', route('admin.projects.show', $project), 'Open project', 'briefcase'),
            },
            Order::PREVIEW_SENT => $order->hasUnfinishedTasks()
                ? self::step('Finish the open tasks', 'The customer can approve the preview after every task is approved.', route('admin.projects.show', $project), 'Open project', 'briefcase')
                : self::waiting('Waiting for the customer to check the preview.'),
            Order::PREVIEW_APPROVED => self::waiting('Waiting for the customer to pay the remaining 70%.'),
            Order::FULLY_PAID => $order->hasUnfinishedTasks()
                ? self::step('Finish the open tasks', 'Everything is paid. Approve every task, then deliver the website.', route('admin.projects.show', $project), 'Open project', 'briefcase')
                : self::step('Deliver the website', 'Everything is paid.', '#deliver', 'Deliver', 'check-circle'),
            default => null,
        };
    }

    private static function step(string $text, string $detail, string $link, string $button, string $icon): array
    {
        return compact('text', 'detail', 'link', 'button', 'icon') + ['waiting' => false];
    }

    /** Nothing to do for the admin: a grey line without a button. */
    private static function waiting(string $text): array
    {
        return ['text' => $text, 'detail' => '', 'link' => null, 'button' => null, 'icon' => 'clock', 'waiting' => true];
    }

    private static function count(int $n, string $word): string
    {
        return $n.' '.$word.($n == 1 ? '' : 's');
    }
}
