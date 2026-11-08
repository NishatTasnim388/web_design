<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\PortfolioItem;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Development data only.
 *
 * Test logins (change them before any real use):
 *   admin@webdesign.test        role admin        password from SEED_ADMIN_PASSWORD (default Admin@12345)
 *   team@webdesign.test         role team_member  password Team@12345
 *   customer@webdesign.test     role customer     password Customer@12345
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Accounts for the three roles
        User::updateOrCreate(['email' => 'admin@webdesign.test'], [
            'name' => 'Company Admin',
            'phone' => '01700000001',
            'password' => env('SEED_ADMIN_PASSWORD', 'Admin@12345'),
            'role' => User::ROLE_ADMIN,
            'status' => 'active',
        ]);

        User::updateOrCreate(['email' => 'team@webdesign.test'], [
            'name' => 'Sample Team Member',
            'phone' => '01700000002',
            'password' => 'Team@12345',
            'role' => User::ROLE_TEAM_MEMBER,
            'status' => 'active',
            'skill' => 'Frontend Developer',
        ]);

        $customer = User::updateOrCreate(['email' => 'customer@webdesign.test'], [
            'name' => 'Sample Customer',
            'phone' => '01700000003',
            'password' => 'Customer@12345',
            'role' => User::ROLE_CUSTOMER,
            'status' => 'active',
        ]);

        // 2. Services shown on the public website
        $services = collect([
            ['Business Website', 'A professional website for your company with pages for services, about and contact.'],
            ['E-commerce Website', 'An online shop with product catalogue, cart and payment.'],
            ['Portfolio Website', 'A personal site to show your work, CV and contact details.'],
            ['Landing Page', 'A single page for a product, event or campaign.'],
            ['Website Redesign', 'A new modern look and better speed for your existing website.'],
        ])->map(fn ($s) => Service::updateOrCreate(['name' => $s[0]], [
            'description' => $s[1],
            'is_active' => true,
        ]));

        // 3. Completed sample orders with portfolio items (seeded for the public Portfolio page)
        $samples = [
            ['Green Leaf Restaurant', 'Restaurant website with menu and table booking.', 0],
            ['Daily Fashion Shop', 'Online clothing shop with bKash and card payment.', 1],
            ['Photographer Portfolio', 'Gallery website for a wedding photographer.', 2],
        ];

        foreach ($samples as $i => [$title, $description, $serviceIndex]) {
            $order = Order::updateOrCreate(
                ['customer_id' => $customer->id, 'requirements' => "Sample order: {$title}"],
                [
                    'service_id' => $services[$serviceIndex]->id,
                    'price' => 20000 + $i * 5000,
                    'deadline' => now()->subDays(10 + $i)->toDateString(),
                    'status' => Order::COMPLETED,
                    'delivery_link' => 'https://example.com/delivery/'.($i + 1),
                    'portfolio_permission' => true,
                ]
            );

            PortfolioItem::updateOrCreate(['order_id' => $order->id], [
                'title' => $title,
                'description' => $description,
                'image' => 'portfolio-samples/sample-'.($i + 1).'.svg', // files in backend/public
                'live_link' => 'https://example.com/work/'.($i + 1),
                'published_at' => now()->subDays(5 - $i),
            ]);
        }
    }
}
