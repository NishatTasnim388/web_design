<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * One notification for one user. It is shown under the bell and also sent by email.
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

        // afterCommit: the email goes only when the database change is really saved
        DB::afterCommit(fn () => self::email(User::find($userId), $message, $link));
    }

    /** A mail problem is only written to the log: the order or payment must not fail because of it. */
    private static function email(User $user, string $message, string $link): void
    {
        try {
            Mail::raw($message."\n\nOpen: ".url($link), function ($mail) use ($user) {
                $mail->to($user->email)->subject(config('company.name').': new notification');
            });
        } catch (\Throwable $e) {
            Log::warning('Notification email not sent: '.$e->getMessage());
        }
    }

    public static function sendToAdmins(string $message, string $link): void
    {
        foreach (User::where('role', User::ROLE_ADMIN)->get() as $admin) {
            self::send($admin->id, $message, $link);
        }
    }
}
