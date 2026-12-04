<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * The services the company offers. The four online shops each have a live demo website.
 * updateOrCreate(): running the seeder again updates the services instead of adding them twice.
 */
class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['name' => 'Business Website', 'description' => 'A professional website for your company with pages for services, about and contact.', 'demo_url' => null],
            ['name' => 'E-commerce Website', 'description' => 'An online shop with product catalogue, cart and payment.', 'demo_url' => null],

            // Four kinds of online shop, each with a live demo
            ['name' => 'Fashion & Clothing Store', 'description' => 'An online clothing shop with collections for women, men and kids, size options, wishlist and sale pages.', 'demo_url' => 'https://ecom1.zamanit.com.bd/', 'demo_name' => 'Noor Atelier', 'demo_image' => 'images/work/noor-atelier.jpg'],
            ['name' => 'Online Grocery Shop', 'description' => 'A grocery shop with fresh food categories, daily deals, stock status and same-day delivery.', 'demo_url' => 'https://ecom2.zamanit.com.bd/', 'demo_name' => 'Green Basket', 'demo_image' => 'images/work/green-basket.jpg'],
            ['name' => 'Electronics Shop', 'description' => 'A gadget and electronics store with brands, product details, warranty information and best sellers.', 'demo_url' => 'https://ecom4.zamanit.com.bd/', 'demo_name' => 'Volt Bazar', 'demo_image' => 'images/work/volt-bazar.jpg'],
            ['name' => 'Beauty & Skincare Shop', 'description' => 'A skincare and cosmetics shop with products by skin concern, authentic-product badges and routines.', 'demo_url' => 'https://ecom5.zamanit.com.bd/', 'demo_name' => 'Sagewell', 'demo_image' => 'images/work/sagewell.jpg'],

            ['name' => 'Portfolio Website', 'description' => 'A personal site to show your work, CV and contact details.', 'demo_url' => null],
            ['name' => 'Landing Page', 'description' => 'A single page for a product, event or campaign.', 'demo_url' => null],
            ['name' => 'Website Redesign', 'description' => 'A new modern look and better speed for your existing website.', 'demo_url' => null],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(
                ['name' => $service['name']],
                [
                    'description' => $service['description'],
                    'demo_url' => $service['demo_url'],
                    'demo_name' => $service['demo_name'] ?? null,
                    'demo_image' => $service['demo_image'] ?? null,
                    'is_active' => true,
                ]
            );
        }
    }
}
