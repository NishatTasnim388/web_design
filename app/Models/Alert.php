<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One notification for one user.
 *   Alert::send($userId, 'Your preview is ready.', $link);
 *   Alert::sendToAdmins('New order.', $link);
 */
class Alert extends Model
{
    protected $fillable = ['user_id', 'message', 'link', 'is_read'];

    protected function casts(): array
    {
        return ['is_read' => 'boolean'];
    }

    public static function send(int $userId, string $message, string $link): void
    {
        self::create(['user_id' => $userId, 'message' => $message, 'link' => $link]);
    }

    public static function sendToAdmins(string $message, string $link): void
    {
        foreach (User::where('role', User::ROLE_ADMIN)->get() as $admin) {
            self::send($admin->id, $message, $link);
        }
    }
}
