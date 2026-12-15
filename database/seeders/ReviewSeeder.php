<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Review;
use Illuminate\Database\Seeder;

/** Sample reviews for some delivered orders (development only). The rows are matched by order, so running it again is safe. */
class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $texts = [
            [5, 'Clear price, fast work and the preview was exactly what we wanted. Very happy with the result.', true],
            [5, 'The team answered every question quickly. Our website looks great on a phone too.', true],
            [4, 'Good quality. One small change took an extra day, but everything was fixed in the end.', true],
            [5, 'Easy to follow every step from the dashboard. I will order again.', false],
        ];

        $orders = Order::where('status', Order::COMPLETED)->orderBy('id')->take(count($texts))->get();
        foreach ($orders as $index => $order) {
            [$rating, $comment, $public] = $texts[$index];
            Review::updateOrCreate(
                ['order_id' => $order->id],
                ['user_id' => $order->customer_id, 'rating' => $rating, 'comment' => $comment, 'is_public' => $public]
            );
        }
    }
}
