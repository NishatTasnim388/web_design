<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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

    public const ADVANCE_PERCENT = 30;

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

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function aiConversation(): HasOne
    {
        return $this->hasOne(AiConversation::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Files the customer added to the requirements (PDF, Word, pictures). */
    public function attachments(): HasMany
    {
        return $this->hasMany(OrderAttachment::class);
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
     * The order must be Fully Paid AND the 70% payment must really be Paid (verified by the payment gateway).
     */
    public function canBeDelivered(): bool
    {
        if ($this->status != self::FULLY_PAID) {
            return false;
        }

        return $this->payments()
            ->where('type', Payment::TYPE_FINAL)
            ->where('status', Payment::PAID)
            ->exists();
    }

    public function project(): HasOne
    {
        return $this->hasOne(Project::class);
    }

    public function revisionRequests(): HasMany
    {
        return $this->hasMany(RevisionRequest::class);
    }

    public function portfolioItem(): HasOne
    {
        return $this->hasOne(PortfolioItem::class);
    }
}
