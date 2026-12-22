<?php

namespace Database\Seeders;

use App\Models\ContactMessage;
use Illuminate\Database\Seeder;

/** A few messages sent from the Contact page, so the admin "Messages" page has something to show. Matched by email, so running it again is safe. */
class ContactMessageSeeder extends Seeder
{
    public function run(): void
    {
        $messages = [
            // [name, email, phone, message, days ago, read by the admin?]  (oldest first, so the newest gets the highest id)
            ['Mahbub Alam', 'mahbub.alam@yahoo.com', null, 'Do you also give hosting and a domain, or only the design? I need a website for my coaching centre.', 8, true],
            ['Laila Akter', 'laila.boutique@gmail.com', '01923418765', 'Can you make an online shop for my boutique with bKash payment? I already have product photos and a Facebook page.', 3, false],
            ['Shamim Hossain', 'shamim.hossain@gmail.com', '01716524830', 'Assalamu alaikum. I run a small pharmacy in Mirpur. How much does a simple website with a medicine list and home delivery cost, and how long does it take?', 1, false],
        ];

        foreach ($messages as [$name, $email, $phone, $text, $daysAgo, $read]) {
            $message = ContactMessage::updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'phone' => $phone, 'message' => $text, 'is_read' => $read]
            );

            $message->timestamps = false;
            $message->created_at = now()->subDays($daysAgo)->setTime(10, 30);
            $message->updated_at = $message->created_at;
            $message->saveQuietly();
        }
    }
}
