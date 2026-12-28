<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * One User class for all three roles (Party/Role pattern):
 * customer, admin and team_member.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_CUSTOMER = 'customer';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_TEAM_MEMBER = 'team_member';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'status',
        'skill',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'seen_pages' => 'array',
        ];
    }

    /** When this user last opened a page ('tasks', 'feedback', 'work'), or null if never. */
    public function seenAt(string $page): ?Carbon
    {
        $time = $this->seen_pages[$page] ?? null;

        return $time ? Carbon::parse($time) : null;
    }

    /** Remember that the user opened this page now (the red number in the menu starts again from 0). */
    public function markSeen(string $page): void
    {
        $pages = $this->seen_pages ?? [];
        $pages[$page] = now()->toDateTimeString();

        $this->seen_pages = $pages;
        $this->save();
    }

    /**
     * The "Assign to" list: active team members, sorted by name. Each one has open_tasks_count
     * (tasks not approved yet), so the admin sees who is free.
     * $alsoId: one more member who is listed even when deactivated (the one who has the task now).
     */
    public static function teamForAssigning(?int $alsoId = null): Collection
    {
        return self::where('role', self::ROLE_TEAM_MEMBER)
            ->where(function ($query) use ($alsoId) {
                $query->where('status', 'active')->orWhere('id', $alsoId);
            })
            ->withCount(['assignedTasks as open_tasks_count' => function ($query) {
                $query->where('status', '!=', Task::APPROVED);
            }])
            ->orderBy('name')
            ->get();
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    public function isTeamMember(): bool
    {
        return $this->role === self::ROLE_TEAM_MEMBER;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /** The user's own start page after login: /admin, /team or /customer. */
    public function homePath(): string
    {
        if ($this->isAdmin()) {
            return '/admin';
        }
        if ($this->isTeamMember()) {
            return '/team';
        }

        return '/customer';
    }

    /** Orders placed by this user (customer). */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    /** AI assistant conversations of this user (customer). */
    public function aiConversations(): HasMany
    {
        return $this->hasMany(AiConversation::class, 'customer_id');
    }

    /** Tasks assigned to this user (team member). */
    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    /** Work submitted by this user (team member). */
    public function submissions(): HasMany
    {
        return $this->hasMany(TaskSubmission::class, 'submitted_by');
    }
}
