<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Fills the database with demo data (development only).
 * Run it with:  php artisan db:seed
 *
 * Running it again is safe: every seeder uses updateOrCreate(),
 * so existing rows are updated instead of copied.
 *
 * The order matters: orders need customers and services to exist first.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(UserSeeder::class);    // 1 admin, 5 team members, 6 customers
        $this->call(ServiceSeeder::class); // 5 services
        $this->call(OrderSeeder::class);   // 15 orders + payments + 5 portfolio items (real delivered websites)
        $this->call(ProjectSeeder::class); // a project with 3 tasks for every order whose advance is paid
        $this->call(ReviewSeeder::class);  // sample reviews for some delivered orders
        $this->call(ContactMessageSeeder::class); // 3 messages from the Contact page
    }
}
