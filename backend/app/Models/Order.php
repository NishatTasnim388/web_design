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

    public const ADVANCE_PERCENT = 30;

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
