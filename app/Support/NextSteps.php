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
        $steps = [];

        // 1. New orders need an offer
        $newOrders = Order::with(['customer', 'service'])->where('status', Order::PENDING)->orderBy('id')->get();
        foreach ($newOrders as $order) {
            $detail = $order->service->name.' · '.$order->customer->name;
            $steps[] = self::step('Send an offer for order #'.$order->id, $detail, route('admin.orders.show', $order).'#review', 'Review', 'inbox');
        }

        // 2. Cash the customer wants to bring
        $payments = Payment::with('order.customer')->where('method', Payment::METHOD_CASH)->where('status', Payment::PENDING)->orderBy('id')->get();
        foreach ($payments as $payment) {
            if ($payment->isStillNeeded()) {
                $text = 'Confirm the cash payment of '.number_format($payment->amount).' BDT';
                $detail = 'Order #'.$payment->order_id.' · '.$payment->order->customer->name.' · confirm it when you have the money';
                $steps[] = self::step($text, $detail, route('admin.orders.show', $payment->order_id).'#cash', 'Confirm', 'banknotes');
            }
        }

        // 3. Running projects: add the first tasks, or send the preview when all tasks are approved
        $projects = Project::with('order.customer')
            ->withCount('tasks')
            ->whereHas('order', function ($query) {
                $query->where('status', Order::ADVANCE_PAID);
            })
            ->orderBy('id')
            ->get();
        foreach ($projects as $project) {
            $link = route('admin.projects.show', $project);
            if ($project->tasks_count == 0) {
                $detail = 'Order #'.$project->order_id.' · the advance is paid, the work can start';
                $steps[] = self::step('Add tasks to '.$project->title, $detail, $link.'#add-task', 'Add tasks', 'tasks');
            } elseif ($project->canSendPreview()) {
                $steps[] = self::step('Send the preview of '.$project->title, 'Every task is approved', $link.'#send-preview', 'Send preview', 'globe');
            }
        }

        // 4. Work the team handed in
        $toReview = Task::where('status', Task::SUBMITTED)->count();
        if ($toReview > 0) {
            $text = 'Review '.$toReview.' handed-in '.($toReview == 1 ? 'task' : 'tasks');
            $steps[] = self::step($text, 'Approve the work or send it back', route('admin.tasks.index', ['show' => 'review']), 'Review', 'tasks');
        }

        // 5. Change requests nobody works on yet, and answers to the work we showed
        $requests = RevisionRequest::where('status', 'Open')->whereDoesntHave('tasks')->count();
        $feedback = $requests + WorkUpdate::needingAttention()->count();
        if ($feedback > 0) {
            $text = 'Answer '.$feedback.' customer '.($feedback == 1 ? 'message' : 'messages');
            $steps[] = self::step($text, 'Change requests and answers to the work you showed', route('admin.revisions.index'), 'Open', 'clipboard');
        }

        // 6. Everything is paid: finish the last tasks, then deliver
        $paidOrders = Order::with('customer')->where('status', Order::FULLY_PAID)->orderBy('id')->get();
        foreach ($paidOrders as $order) {
            if ($order->hasUnfinishedTasks()) {
                $steps[] = self::step('Finish the open tasks of order #'.$order->id, 'Everything is paid; deliver after every task is approved', route('admin.projects.show', $order->project), 'Open', 'tasks');
            } else {
                $steps[] = self::step('Deliver the website of order #'.$order->id, $order->customer->name.' has paid everything', route('admin.orders.show', $order).'#deliver', 'Deliver', 'check-circle');
            }
        }

        return collect($steps);
    }

    public static function forCustomer(User $customer): Collection
    {
        $steps = [];

        // 1. Orders that wait for the customer
        $orders = Order::with(['service', 'payments'])
            ->where('customer_id', $customer->id)
            ->whereIn('status', Order::CUSTOMER_ACTION_STATUSES)
            ->orderBy('id')
            ->get();
        foreach ($orders as $order) {
            $link = route('customer.orders.show', $order);
            $name = $order->service->name.' · order #'.$order->id;

            if ($order->status == Order::OFFERED) {
                $text = 'Answer our offer: '.number_format($order->price).' BDT';
                if ($order->deadline) {
                    $text .= ', ready by '.$order->deadline->format('d M Y');
                }
                $steps[] = self::step($text, $name, $link, 'See the offer', 'clipboard');
            }

            if ($order->status == Order::ACCEPTED) {
                $amount = number_format($order->advanceAmount()).' BDT';
                if (self::willPayCash($order)) {
                    $steps[] = self::step('Bring '.$amount.' cash to our office', $name.' · we start when we receive it', $link, 'Open', 'banknotes');
                } else {
                    $steps[] = self::step('Pay the 30% advance: '.$amount, $name.' · the work starts after this', $link, 'Pay now', 'banknotes');
                }
            }

            // When the team opened a task again, the customer waits until it is finished
            if ($order->status == Order::PREVIEW_SENT && ! $order->hasUnfinishedTasks()) {
                $steps[] = self::step('Check the preview of your website', $name.' · approve it or ask for changes', $link, 'Check it', 'globe');
            }

            if ($order->status == Order::PREVIEW_APPROVED) {
                $amount = number_format($order->finalAmount()).' BDT';
                if (self::willPayCash($order)) {
                    $steps[] = self::step('Bring '.$amount.' cash to our office', $name.' · you get your website after this', $link, 'Open', 'banknotes');
                } else {
                    $steps[] = self::step('Pay the remaining 70%: '.$amount, $name.' · you get your website after this', $link, 'Pay now', 'banknotes');
                }
            }
        }

        // 2. Finished work we showed, waiting for an answer
        $updates = WorkUpdate::waitingFor($customer)->with('task.project.order.service')->get();
        foreach ($updates as $update) {
            $order = $update->order();
            $detail = $order->service->name.' · order #'.$order->id;
            $steps[] = self::step('Tell us what you think about "'.$update->task->title.'"', $detail, route('customer.work.index'), 'Check it', 'globe');
        }

        return collect($steps);
    }

    /** The one thing the admin should do next with this order, or what we are waiting for. Null when the order is closed. */
    public static function forOrder(Order $order): ?array
    {
        // Cash that waits for a confirmation comes first
        $payments = $order->payments()->where('method', Payment::METHOD_CASH)->where('status', Payment::PENDING)->get();
        foreach ($payments as $payment) {
            if ($payment->isStillNeeded()) {
                $detail = number_format($payment->amount).' BDT from '.$order->customer->name.'.';

                return self::step('Confirm the cash payment when you receive it', $detail, '#cash', 'Confirm cash', 'banknotes');
            }
        }

        if ($order->status == Order::PENDING) {
            return self::step('Review this order', 'Send a price and a deadline, or reject it.', '#review', 'Send an offer', 'inbox');
        }
        if ($order->status == Order::OFFERED) {
            return self::waiting('Waiting for the customer to accept the offer.');
        }
        if ($order->status == Order::ACCEPTED) {
            return self::waiting('Waiting for the customer to pay the 30% advance.');
        }
        if ($order->status == Order::ADVANCE_PAID) {
            return self::forRunningProject($order);
        }
        if ($order->status == Order::PREVIEW_SENT) {
            if ($order->hasUnfinishedTasks()) {
                return self::step('Finish the open tasks', 'The customer can approve the preview after every task is approved.', route('admin.projects.show', $order->project), 'Open project', 'briefcase');
            }

            return self::waiting('Waiting for the customer to check the preview.');
        }
        if ($order->status == Order::PREVIEW_APPROVED) {
            return self::waiting('Waiting for the customer to pay the remaining 70%.');
        }
        if ($order->status == Order::FULLY_PAID) {
            if ($order->hasUnfinishedTasks()) {
                return self::step('Finish the open tasks', 'Everything is paid. Approve every task, then deliver the website.', route('admin.projects.show', $order->project), 'Open project', 'briefcase');
            }

            return self::step('Deliver the website', 'Everything is paid.', '#deliver', 'Deliver', 'check-circle');
        }

        return null; // delivered, rejected or cancelled
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this class)
    // ---------------------------------------------------------------------

    /** The next step while the team works (the 30% advance is paid, the preview is not sent yet). */
    private static function forRunningProject(Order $order): array
    {
        $project = $order->project;
        if (! $project) {
            return self::step('Start the project', 'The advance is paid.', '#project', 'Go to project', 'briefcase');
        }

        $link = route('admin.projects.show', $project);
        $allTasks = $project->tasks()->count();

        if ($allTasks == 0) {
            return self::step('Add tasks to the project', 'Split the work and give each part to a team member.', $link.'#add-task', 'Add tasks', 'tasks');
        }
        if ($order->hasUnassignedRequests()) {
            return self::step('Give the customer\'s request to a team member', 'The customer asked for a change that nobody works on yet.', route('admin.revisions.index'), 'See the request', 'clipboard');
        }
        if ($project->allTasksApproved()) {
            return self::step('Send the preview to the customer', 'Every task is approved.', $link.'#send-preview', 'Send preview', 'globe');
        }

        $done = $project->tasks()->where('status', Task::APPROVED)->count();
        $step = self::step('The team is working', $done.' of '.$allTasks.' tasks done.', $link, 'Open project', 'briefcase');
        $step['waiting'] = true; // grey: nothing to do for the admin

        return $step;
    }

    /** Did the customer choose cash, and we have not received it yet? */
    private static function willPayCash(Order $order): bool
    {
        return $order->payments->where('method', Payment::METHOD_CASH)->where('status', Payment::PENDING)->isNotEmpty();
    }

    /** One step with a button. */
    private static function step(string $text, string $detail, string $link, string $button, string $icon): array
    {
        return [
            'text' => $text,
            'detail' => $detail,
            'link' => $link,
            'button' => $button,
            'icon' => $icon,
            'waiting' => false,
        ];
    }

    /** Nothing to do for the admin: a grey line without a button. */
    private static function waiting(string $text): array
    {
        return [
            'text' => $text,
            'detail' => '',
            'link' => null,
            'button' => null,
            'icon' => 'clock',
            'waiting' => true,
        ];
    }
}
