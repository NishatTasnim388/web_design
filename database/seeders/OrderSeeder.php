<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PortfolioItem;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo orders: at least one order in every status, so every page has something to show.
 * Paid orders also get their payment rows, and 5 completed orders get a portfolio item.
 *
 * Run UserSeeder and ServiceSeeder first (DatabaseSeeder does this).
 */
class OrderSeeder extends Seeder
{
    public function run(): void
    {
        // Each order:
        //   customer      = the customer's email (from UserSeeder)
        //   service       = the service name (from ServiceSeeder)
        //   price         = null until the admin sends an offer
        //   deadline_days = days from today (a minus number means a date in the past)
        //   portfolio     = null, or the portfolio item shown on the public website
        $orders = [
            // 1. Completed orders: real websites delivered to customers (shown on the Portfolio page).
            //    "was" = the requirements text this order had before (so running the seeder again updates it, not adds a copy).
            [
                'customer' => 'customer@webdesign.test',
                'service' => 'Online Grocery Shop',
                'requirements' => 'An online grocery shop with fresh food categories, daily deals, stock status and same-day delivery.',
                'was' => 'Sample order: Green Leaf Restaurant',
                'budget_idea' => '20,000 BDT',
                'price' => 20000,
                'deadline_days' => -10,
                'status' => Order::COMPLETED,
                'portfolio' => [
                    'title' => 'Green Basket',
                    'description' => 'Online grocery shop with fresh food categories, daily deals and same-day delivery.',
                    'image' => 'images/work/green-basket.jpg',
                    'live_link' => 'https://ecom2.zamanit.com.bd/',
                ],
            ],
            [
                'customer' => 'customer@webdesign.test',
                'service' => 'Event & Awards Website',
                'requirements' => 'A website for the Dhallywood Film & Music Award with voting categories, past winners and event details.',
                'was' => 'Sample order: Daily Fashion Shop',
                'budget_idea' => '25,000 BDT',
                'price' => 25000,
                'deadline_days' => -11,
                'status' => Order::COMPLETED,
                'portfolio' => [
                    'title' => 'Dhallywood Awards',
                    'description' => 'Awards event website for Bangladeshi film and music, with public voting and past winners.',
                    'image' => 'images/work/dhallywood-awards.png',
                    'live_link' => 'https://dhallywoodawards.com/',
                ],
            ],
            [
                'customer' => 'customer@webdesign.test',
                'service' => 'Home Care Services Website',
                'requirements' => 'A website for our home care company that explains our services and lets families contact us.',
                'was' => 'Sample order: Photographer Portfolio',
                'budget_idea' => '30,000 BDT',
                'price' => 30000,
                'deadline_days' => -12,
                'status' => Order::COMPLETED,
                'portfolio' => [
                    'title' => 'SARACARE',
                    'description' => 'Professional home care services website.',
                    'image' => 'images/work/saracare.png',
                    'live_link' => 'https://saracare.zamanit.com.bd/',
                ],
            ],
            [
                'customer' => 'rahim@demo.test',
                'service' => 'Venue & Wedding Hall Website',
                'requirements' => 'A website for our convention hall with photos, capacity, wedding packages and an enquiry form.',
                'was' => 'A website for our school with notice board, class routine, teacher list and admission form.',
                'budget_idea' => '35,000 BDT',
                'price' => 35000,
                'deadline_days' => -20,
                'status' => Order::COMPLETED,
                'portfolio' => [
                    'title' => 'Royal Convention Hall',
                    'description' => 'Wedding and event venue website for a convention hall in Dhaka.',
                    'image' => 'images/work/royal-convention-hall.png',
                    'live_link' => 'https://royalconventionhall.com/',
                ],
            ],
            [
                'customer' => 'nusrat@demo.test',
                'service' => 'Non-profit & Education Website',
                'requirements' => 'A website for our foundation with programs, news, events and an online donation appeal.',
                'was' => 'Redesign our old clinic website. Add doctor list, visiting hours and an appointment request form.',
                'budget_idea' => '30,000 BDT',
                'price' => 28000,
                'deadline_days' => -5,
                'status' => Order::COMPLETED,
                'portfolio' => [
                    'title' => 'Al-Qur\'an Foundation USA',
                    'description' => 'Non-profit website for Qur\'an teaching, community programs and a fundraising campaign.',
                    'image' => 'images/work/alquran-foundation.png',
                    'live_link' => 'https://alquranfoundationusa.com/',
                ],
            ],

            // 2. Waiting for the admin (Pending)
            [
                'customer' => 'rahim@demo.test',
                'service' => 'Landing Page',
                'requirements' => 'A one-page site for our Eid sale campaign with a countdown timer and a contact button.',
                'budget_idea' => '8,000 BDT',
                'price' => null,
                'deadline_days' => null,
                'status' => Order::PENDING,
            ],
            [
                'customer' => 'karim@demo.test',
                'service' => 'E-commerce Website',
                'requirements' => 'An online grocery shop with categories, cart, home delivery area list and cash on delivery.',
                'budget_idea' => '50,000 BDT',
                'price' => null,
                'deadline_days' => null,
                'status' => Order::PENDING,
            ],

            // 3. The admin sent an offer, the customer has to answer (Offered)
            [
                'customer' => 'nusrat@demo.test',
                'service' => 'Portfolio Website',
                'requirements' => 'A personal portfolio for a graphic designer with a project gallery and a contact form.',
                'budget_idea' => '15,000 BDT',
                'price' => 15000,
                'deadline_days' => 14,
                'status' => Order::OFFERED,
            ],
            [
                'customer' => 'farhana@demo.test',
                'service' => 'Business Website',
                'requirements' => 'A website for my travel agency with tour packages, a photo gallery and a booking enquiry form.',
                'budget_idea' => '20,000 - 25,000 BDT',
                'price' => 22000,
                'deadline_days' => 21,
                'status' => Order::OFFERED,
            ],

            // 4. The customer accepted, the advance is not paid yet (Accepted)
            [
                'customer' => 'karim@demo.test',
                'service' => 'Landing Page',
                'requirements' => 'A landing page for our new mobile app with screenshots, features and download buttons.',
                'budget_idea' => '12,000 BDT',
                'price' => 12000,
                'deadline_days' => 10,
                'status' => Order::ACCEPTED,
            ],

            // 5. Work has started or is almost done
            [
                'customer' => 'farhana@demo.test',
                'service' => 'E-commerce Website',
                'requirements' => 'An online shop for handmade jewellery with product variations, bKash payment and order tracking.',
                'budget_idea' => '45,000 BDT',
                'price' => 45000,
                'deadline_days' => 30,
                'status' => Order::ADVANCE_PAID,
            ],
            [
                'customer' => 'tanvir@demo.test',
                'service' => 'Business Website',
                'requirements' => 'A company website for our IT firm with services, team, case studies and a career page.',
                'budget_idea' => '25,000 BDT',
                'price' => 26000,
                'deadline_days' => 7,
                'status' => Order::PREVIEW_SENT,
                'preview_link' => 'https://example.com/preview/it-firm',
            ],
            [
                'customer' => 'tanvir@demo.test',
                'service' => 'Portfolio Website',
                'requirements' => 'A personal blog and portfolio for a software engineer with a dark theme and a CV download.',
                'budget_idea' => '18,000 BDT',
                'price' => 18000,
                'deadline_days' => 3,
                'status' => Order::FULLY_PAID,
                'preview_link' => 'https://example.com/preview/engineer-blog',
            ],

            // 6. Closed without work
            [
                'customer' => 'rahim@demo.test',
                'service' => 'Website Redesign',
                'requirements' => 'Make a copy of a famous news website for us with all of their articles.',
                'budget_idea' => '5,000 BDT',
                'price' => null,
                'deadline_days' => null,
                'status' => Order::REJECTED,
                'rejection_reason' => 'We cannot copy another website or its articles. Please send your own content and we will be happy to help.',
            ],
            [
                'customer' => 'karim@demo.test',
                'service' => 'Business Website',
                'requirements' => 'A website for our garments buying house with company profile, buyers list and factory photos.',
                'budget_idea' => '20,000 BDT',
                'price' => 30000,
                'deadline_days' => 20,
                'status' => Order::CANCELLED, // the customer declined the offer
            ],
        ];

        foreach ($orders as $data) {
            $order = $this->saveOrder($data);
            $this->savePayments($order);

            if (isset($data['portfolio'])) {
                $this->savePortfolioItem($order, $data['portfolio']);
            }
        }
    }

    // Helper methods

    /** Creates the order, or updates it if the same customer already has an order with the same requirements. */
    private function saveOrder(array $data): Order
    {
        $customer = User::where('email', $data['customer'])->firstOrFail();
        $service = Service::where('name', $data['service'])->firstOrFail();

        $deadline = null;
        if ($data['deadline_days'] !== null) {
            $deadline = now()->addDays($data['deadline_days'])->toDateString();
        }

        $isCompleted = $data['status'] === Order::COMPLETED;

        // An order that still has its OLD requirements text gets the new text (no second order is added)
        if (isset($data['was'])) {
            Order::where('customer_id', $customer->id)
                ->where('requirements', $data['was'])
                ->update(['requirements' => $data['requirements']]);
        }

        return Order::updateOrCreate(
            [
                'customer_id' => $customer->id,
                'requirements' => $data['requirements'],
            ],
            [
                'service_id' => $service->id,
                'budget_idea' => $data['budget_idea'],
                'price' => $data['price'],
                'deadline' => $deadline,
                'status' => $data['status'],
                'rejection_reason' => $data['rejection_reason'] ?? null,
                'preview_link' => $data['preview_link'] ?? null,
                'delivery_link' => $isCompleted ? 'https://example.com/delivery/'.$service->id : null,
                'portfolio_permission' => $isCompleted,
            ]
        );
    }

    /** Adds the paid advance (30%) and final (70%) payments that fit the order's status. */
    private function savePayments(Order $order): void
    {
        $advancePaidStatuses = [
            Order::ADVANCE_PAID, Order::PREVIEW_SENT, Order::PREVIEW_APPROVED, Order::FULLY_PAID, Order::COMPLETED,
        ];
        $fullyPaidStatuses = [Order::FULLY_PAID, Order::COMPLETED];

        if (in_array($order->status, $advancePaidStatuses)) {
            $this->savePayment($order, Payment::TYPE_ADVANCE, $order->advanceAmount());
        }

        if (in_array($order->status, $fullyPaidStatuses)) {
            $this->savePayment($order, Payment::TYPE_FINAL, $order->finalAmount());
        }
    }

    private function savePayment(Order $order, string $type, float $amount): void
    {
        // A fixed transaction id (e.g. DEMO-4-advance) so running the seeder again does not add a copy.
        Payment::updateOrCreate(
            ['transaction_id' => 'DEMO-'.$order->id.'-'.$type],
            [
                'order_id' => $order->id,
                'type' => $type,
                'amount' => $amount,
                'status' => Payment::PAID,
                'paid_at' => now(),
            ]
        );
    }

    private function savePortfolioItem(Order $order, array $portfolio): void
    {
        PortfolioItem::updateOrCreate(
            ['order_id' => $order->id],
            [
                'title' => $portfolio['title'],
                'description' => $portfolio['description'],
                'image' => $portfolio['image'], // the file is in public/
                'live_link' => $portfolio['live_link'],
                'published_at' => now(),
            ]
        );
    }
}
