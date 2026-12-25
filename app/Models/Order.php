<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

/**
 * An order moves through these statuses (State Machine pattern):
 * Pending -> Offered -> Accepted -> Advance Paid -> Preview Sent
 * -> Preview Approved -> Fully Paid -> Completed,
 * or ends as Rejected (by the admin) or Cancelled (by the customer).
 */
class Order extends Model
{
    public const PENDING = 'Pending';
    public const OFFERED = 'Offered';
    public const ACCEPTED = 'Accepted';
    public const ADVANCE_PAID = 'Advance Paid';
    public const PREVIEW_SENT = 'Preview Sent';
    public const PREVIEW_APPROVED = 'Preview Approved';
    public const FULLY_PAID = 'Fully Paid';
    public const COMPLETED = 'Completed';
    public const REJECTED = 'Rejected';
    public const CANCELLED = 'Cancelled';

    /** Every status, in workflow order (used for validation, e.g. the admin's status filter). */
    public const STATUSES = [
        self::PENDING, self::OFFERED, self::ACCEPTED, self::ADVANCE_PAID, self::PREVIEW_SENT,
        self::PREVIEW_APPROVED, self::FULLY_PAID, self::COMPLETED, self::REJECTED, self::CANCELLED,
    ];

    /**
     * Only closed orders where no work and no money happened can be deleted.
     * From "Offered" on, the order is a deal with the customer (and later holds payments), so it is kept.
     */
    public const DELETABLE_STATUSES = [self::REJECTED, self::CANCELLED];

    /** Orders where the work is going on: a project and tasks are allowed (after the advance). */
    public const PROJECT_STATUSES = [
        self::ADVANCE_PAID, self::PREVIEW_SENT, self::PREVIEW_APPROVED, self::FULLY_PAID,
    ];

    /** A customer may report a bug or ask for a change in these statuses (the project exists). */
    public const CHANGE_REQUEST_STATUSES = [
        self::ADVANCE_PAID, self::PREVIEW_SENT, self::PREVIEW_APPROVED, self::FULLY_PAID, self::COMPLETED,
    ];

    public const ADVANCE_PERCENT = 30;

    /** Orders waiting for the CUSTOMER to do something: answer the offer, pay the 30%, review the preview, pay the 70%. */
    public const CUSTOMER_ACTION_STATUSES = [self::OFFERED, self::ACCEPTED, self::PREVIEW_SENT, self::PREVIEW_APPROVED];

    /** Tailwind colours for the small status label on the pages. */
    public const STATUS_COLORS = [
        self::PENDING => 'bg-yellow-100 text-yellow-800',
        self::OFFERED => 'bg-blue-100 text-blue-800',
        self::ACCEPTED => 'bg-indigo-100 text-indigo-800',
        self::ADVANCE_PAID => 'bg-purple-100 text-purple-800',
        self::PREVIEW_SENT => 'bg-cyan-100 text-cyan-800',
        self::PREVIEW_APPROVED => 'bg-teal-100 text-teal-800',
        self::FULLY_PAID => 'bg-emerald-100 text-emerald-800',
        self::COMPLETED => 'bg-green-100 text-green-800',
        self::REJECTED => 'bg-red-100 text-red-800',
        self::CANCELLED => 'bg-gray-200 text-gray-700',
    ];

    /** The thick coloured left edge of an order card, in the same colour as its status label. */
    public const STATUS_ACCENTS = [
        self::PENDING => 'border-l-yellow-400',
        self::OFFERED => 'border-l-blue-500',
        self::ACCEPTED => 'border-l-indigo-500',
        self::ADVANCE_PAID => 'border-l-purple-500',
        self::PREVIEW_SENT => 'border-l-cyan-500',
        self::PREVIEW_APPROVED => 'border-l-teal-500',
        self::FULLY_PAID => 'border-l-emerald-500',
        self::COMPLETED => 'border-l-green-500',
        self::REJECTED => 'border-l-red-500',
        self::CANCELLED => 'border-l-gray-400',
    ];

    /** What happens next, in the customer's words. */
    public const NEXT_STEPS = [
        self::PENDING => 'We are reviewing your order. You will get a price and deadline soon.',
        self::OFFERED => 'We sent a price and deadline. Please check and accept the offer.',
        self::ACCEPTED => 'Offer accepted. Please pay the 30% advance to start the work.',
        self::ADVANCE_PAID => 'Advance received. Our team is working on your website.',
        self::PREVIEW_SENT => 'A preview is ready. Please review it and approve or ask for changes.',
        self::PREVIEW_APPROVED => 'Preview approved. Please pay the remaining 70%.',
        self::FULLY_PAID => 'Payment complete. We are preparing the final delivery.',
        self::COMPLETED => 'Your website has been delivered.',
        self::REJECTED => 'We could not take this order.',
        self::CANCELLED => 'This order was cancelled.',
    ];

    protected $fillable = [
        'customer_id', 'service_id', 'requirements', 'reference_links', 'budget_idea',
        'price', 'deadline', 'status', 'rejection_reason', 'preview_link',
        'delivery_link', 'portfolio_permission',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'deadline' => 'date',
            'portfolio_permission' => 'boolean',
        ];
    }

    /** The 11 workflow stages of every order (plan section 5), in order. */
    public const WORKFLOW_STAGES = [
        1 => 'Browse', 2 => 'Order', 3 => 'Proposal', 4 => 'Advance payment', 5 => 'Planning',
        6 => 'Development', 7 => 'Internal review', 8 => 'Customer review', 9 => 'Final payment',
        10 => 'Delivery', 11 => 'Portfolio',
    ];

    /**
     * The stage this order is at now (1 to 11). The stages before it are done.
     * 12 means every stage is done. 0 means the order left the path (Rejected or Cancelled).
     *
     * Advance Paid covers three stages, so we look at the project's tasks:
     *   no tasks yet                    -> 5 Planning
     *   some task waiting for review,
     *   or every task approved          -> 7 Internal review
     *   otherwise                       -> 6 Development
     */
    public function workflowStage(): int
    {
        switch ($this->status) {
            case self::PENDING:
                return 2;
            case self::OFFERED:
                return 3;
            case self::ACCEPTED:
                return 4;
            case self::ADVANCE_PAID:
                return $this->developmentStage();
            case self::PREVIEW_SENT:
                return 8;
            case self::PREVIEW_APPROVED:
                return 9;
            case self::FULLY_PAID:
                return 10;
            case self::COMPLETED:
                return 12;
        }

        return 0; // Rejected or Cancelled
    }

    /** How far the order has come, 0-100: the share of finished stages. */
    public function workflowPercent(): int
    {
        $stage = $this->workflowStage();
        if ($stage == 0) {
            return 0;
        }

        return (int) round(($stage - 1) / count(self::WORKFLOW_STAGES) * 100);
    }

    /** Stage 5, 6 or 7 for an order whose advance is paid (see workflowStage). */
    private function developmentStage(): int
    {
        $tasks = $this->project ? $this->project->tasks : collect();
        if ($tasks->isEmpty()) {
            return 5;
        }

        $waiting = $tasks->where('status', Task::SUBMITTED)->isNotEmpty();
        $allApproved = $tasks->where('status', '!=', Task::APPROVED)->isEmpty();
        if ($waiting || $allApproved) {
            return 7;
        }

        return 6;
    }

    /**
     * A short activity history for the admin (plan Day 37), newest first.
     * It is built from rows that already have a date, so no extra table is needed:
     * the order, the paid payments, the project, the submissions with their reviews, and the revision requests.
     * Each item is ['time' => a date and time, 'text' => 'what happened'].
     */
    public function activityHistory(): Collection
    {
        $events = collect();
        $events->push(['time' => $this->created_at, 'text' => 'Order placed by '.$this->customer->name]);

        foreach ($this->payments()->where('status', Payment::PAID)->get() as $payment) {
            $events->push([
                'time' => $payment->paid_at ?: $payment->created_at,
                'text' => ucfirst($payment->type).' payment of '.number_format($payment->amount).' BDT received',
            ]);
        }

        foreach ($this->revisionRequests as $revision) {
            $events->push(['time' => $revision->created_at, 'text' => 'Customer sent a change request ('.$revision->type.')']);
        }

        if ($this->project) {
            $events->push(['time' => $this->project->created_at, 'text' => 'Project started']);

            $submissions = TaskSubmission::with(['task', 'submitter', 'reviewer'])
                ->whereIn('task_id', $this->project->tasks()->pluck('id'))
                ->get();
            foreach ($submissions as $submission) {
                $events->push([
                    'time' => $submission->submitted_at,
                    'text' => $submission->submitter->name.' submitted "'.$submission->task->title.'"',
                ]);
                if ($submission->review_result) {
                    $events->push([
                        'time' => $submission->reviewed_at,
                        'text' => $submission->reviewer->name.': "'.$submission->task->title.'" '.strtolower($submission->review_result),
                    ]);
                }
            }
        }

        return $events->sortByDesc('time')->values();
    }

    /** 30% of the price, paid after the customer accepts the offer. */
    public function advanceAmount(): float
    {
        return round($this->price * self::ADVANCE_PERCENT / 100, 2);
    }

    /** The remaining 70%, paid after the customer approves the preview. */
    public function finalAmount(): float
    {
        return round($this->price - $this->advanceAmount(), 2);
    }

    /** Colour classes for this order's status label, e.g. "bg-yellow-100 text-yellow-800". */
    public function statusColor(): string
    {
        return self::STATUS_COLORS[$this->status];
    }

    /** e.g. "border-l-4 border-l-yellow-400" for a Pending order card */
    public function statusAccent(): string
    {
        return 'border-l-4 '.self::STATUS_ACCENTS[$this->status];
    }

    /** The "what happens next" sentence for this order's status. */
    public function nextStep(): string
    {
        return self::NEXT_STEPS[$this->status];
    }

    /** True when the admin may delete this order (Rejected or Cancelled). */
    public function canBeDeleted(): bool
    {
        return in_array($this->status, self::DELETABLE_STATUSES);
    }

    /** The customer who placed the order. */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /** The service (website type) that was ordered. */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** The AI assistant chat linked to this order (empty when the customer did not use the assistant). */
    public function aiConversation(): HasOne
    {
        return $this->hasOne(AiConversation::class);
    }

    /** All payment attempts: the 30% advance and the 70% final, Pending / Paid / Failed. */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** The written requirements, or a short line when the customer sent only a file. */
    public function requirementsText(): string
    {
        if (trim($this->requirements) === '') {
            return 'No written text. Please open the attached file(s).';
        }

        return $this->requirements;
    }

    /** Files the customer added to the requirements (PDF, Word, text, pictures). */
    public function attachments(): HasMany
    {
        // not the screenshots of change requests, and not the files the admin attached to a task (the customer must not see those)
        return $this->hasMany(OrderAttachment::class)->whereNull('revision_request_id')->whereNull('task_id');
    }

    /**
     * May the admin start a project for this order? (plan Day 28, business rule 8.2)
     * Only after the 30% advance is paid, and only once per order.
     */
    public function canStartProject(): bool
    {
        if (! in_array($this->status, self::PROJECT_STATUSES)) {
            return false;
        }
        if ($this->project()->exists()) {
            return false;
        }

        return $this->payments()
            ->where('type', Payment::TYPE_ADVANCE)
            ->where('status', Payment::PAID)
            ->exists();
    }

    /**
     * Start the project for this order (one per order, only after the 30% advance).
     * Called by itself when the advance is paid (Payment::markAsPaid), and by the
     * "Start project" button for an older order that has none yet.
     * Gives back the new project, or null when the order may not get one.
     */
    public function startProject(): ?Project
    {
        if (! $this->canStartProject()) {
            return null;
        }

        $project = new Project();
        $project->order_id = $this->id;
        $project->title = $this->service->name.' for '.$this->customer->name;
        $project->start_date = now()->toDateString();
        $project->save();

        return $project;
    }

    /**
     * Who may see this order's details and files?
     *   admin        every order
     *   customer     only his or her own orders
     *   team member  only orders with a task given to him or her
     */
    public function canBeSeenBy(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        if ($user->isCustomer()) {
            return $this->customer_id == $user->id;
        }

        return Task::where('assigned_to', $user->id)
            ->whereHas('project', function ($query) {
                $query->where('order_id', $this->id);
            })
            ->exists();
    }

    /**
     * May the admin deliver the website? (plan Day 35, business rule: only after full payment)
     * The order must be Fully Paid AND the 70% payment must really be Paid (verified by the payment gateway),
     * and no task may still be open.
     */
    public function canBeDelivered(): bool
    {
        if ($this->status != self::FULLY_PAID || $this->hasUnfinishedTasks()) {
            return false;
        }

        return $this->payments()
            ->where('type', Payment::TYPE_FINAL)
            ->where('status', Payment::PAID)
            ->exists();
    }

    /**
     * May the admin add this project to the public portfolio? (plan Day 38, business rule 8.3)
     * Only when it is delivered (Completed), the customer gave permission, and it is not there already.
     */
    public function canBeAddedToPortfolio(): bool
    {
        return $this->status == self::COMPLETED
            && $this->portfolio_permission
            && ! $this->portfolioItem()->exists();
    }

    /** True while a task of this order is not approved yet (e.g. the admin opened it again after the preview). */
    public function hasUnfinishedTasks(): bool
    {
        return $this->project && $this->project->tasks()->where('status', '!=', Task::APPROVED)->exists();
    }

    /** True when the customer asked for a change that nobody works on yet: still Open and no task made for it. */
    public function hasUnassignedRequests(): bool
    {
        return $this->revisionRequests()->where('status', 'Open')->whereDoesntHave('tasks')->exists();
    }

    /** The project (one per order), made after the advance is paid. */
    public function project(): HasOne
    {
        return $this->hasOne(Project::class);
    }

    /** The customer's rating after delivery (empty until written). */
    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /** The messages of this order (customer, admin, team). */
    public function messages(): HasMany
    {
        return $this->hasMany(OrderMessage::class);
    }

    /** The customer's requests for changes after a preview. */
    public function revisionRequests(): HasMany
    {
        return $this->hasMany(RevisionRequest::class);
    }

    /** The public portfolio entry made from this order (if any). */
    public function portfolioItem(): HasOne
    {
        return $this->hasOne(PortfolioItem::class);
    }
}
