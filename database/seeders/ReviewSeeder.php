<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Review;
use Illuminate\Database\Seeder;

/**
 * Sample reviews for delivered orders (development only).
 * Each text is written for one kind of website, so it is given to the delivered order of that service.
 * The rows are matched by order, so running it again is safe.
 */
class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        // service name => [rating, comment, shown on the website?]
        $texts = [
            'Online Grocery Shop' => [5, 'Clear price, fast work and the preview was exactly what we wanted. Very happy with the result.', true],
            'Event & Awards Website' => [5, 'The team answered every question quickly. Our website looks great on a phone too.', true],
            'Home Care Services Website' => [4, 'Good quality. One small change took an extra day, but everything was fixed in the end.', true],
            'Venue & Wedding Hall Website' => [5, 'Easy to follow every step from the dashboard. I will order again.', false],
            'Non-profit & Education Website' => [5, 'Our donation page was ready before the campaign started. Thank you for the quick work.', true],
            'Corporate Company Website' => [5, 'Our buyers now send quote requests from the website. Professional work and on time.', true],
            'Fashion & Clothing Store' => [5, 'Customers order sarees and pay cash on delivery. The shop is simple to manage.', true],
            'Restaurant Food Ordering' => [4, 'Online orders started in the first week. I wanted a few colour changes and they did them quickly.', true],
            'Portfolio Website' => [5, 'Clean gallery and the booking form works well. Good value for the price.', true],
        ];

        $orders = Order::with('service')->where('status', Order::COMPLETED)->orderBy('id')->get();
        foreach ($orders as $order) {
            if (! isset($texts[$order->service->name])) {
                continue;
            }
            [$rating, $comment, $public] = $texts[$order->service->name];
            Review::updateOrCreate(
                ['order_id' => $order->id],
                ['user_id' => $order->customer_id, 'rating' => $rating, 'comment' => $comment, 'is_public' => $public]
            );
        }
    }
}
