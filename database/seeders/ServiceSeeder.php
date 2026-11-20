<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * The services shown on the public website and in the Place Order form.
 */
class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['name' => 'Business Website', 'description' => 'A professional website for your company with pages for services, about and contact.'],
            ['name' => 'E-commerce Website', 'description' => 'An online shop with product catalogue, cart and payment.'],
            ['name' => 'Portfolio Website', 'description' => 'A personal site to show your work, CV and contact details.'],
            ['name' => 'Landing Page', 'description' => 'A single page for a product, event or campaign.'],
            ['name' => 'Website Redesign', 'description' => 'A new modern look and better speed for your existing website.'],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(
                ['name' => $service['name']],
                [
                    'description' => $service['description'],
                    'is_active' => true,
                ]
            );
        }
    }
}
