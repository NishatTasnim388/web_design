<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * The services the company offers. Services with a live demo website are grouped by demo_category.
 * updateOrCreate(): running the seeder again updates the services instead of adding them twice.
 */
class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['name' => 'Business Website', 'description' => 'A professional website for your company with pages for services, about and contact.', 'demo_url' => null],
            ['name' => 'E-commerce Website', 'description' => 'An online shop with product catalogue, cart and payment.', 'demo_url' => null],

            // Online shops, each with a live demo
            ['name' => 'Fashion & Clothing Store', 'description' => 'An online clothing shop with collections for women, men and kids, size options, wishlist and sale pages.', 'demo_url' => 'https://ecom1.zamanit.com.bd/', 'demo_name' => 'Noor Atelier', 'demo_image' => 'images/work/noor-atelier.jpg', 'demo_category' => 'Online shops'],
            ['name' => 'Online Grocery Shop', 'description' => 'A grocery shop with fresh food categories, daily deals, stock status and same-day delivery.', 'demo_url' => null],
            ['name' => 'Electronics Shop', 'description' => 'A gadget and electronics store with brands, product details, warranty information and best sellers.', 'demo_url' => 'https://ecom4.zamanit.com.bd/', 'demo_name' => 'Volt Bazar', 'demo_image' => 'images/work/volt-bazar.jpg', 'demo_category' => 'Online shops'],
            ['name' => 'Beauty & Skincare Shop', 'description' => 'A skincare and cosmetics shop with products by skin concern, authentic-product badges and routines.', 'demo_url' => 'https://ecom5.zamanit.com.bd/', 'demo_name' => 'Sagewell', 'demo_image' => 'images/work/sagewell.jpg', 'demo_category' => 'Online shops'],
            ['name' => 'Furniture & Home Decor Shop', 'description' => 'A furniture and home decor shop with rooms and categories, free delivery, assembly and warranty information.', 'demo_url' => 'https://ecom8.zamanit.com.bd/', 'demo_name' => 'Nirmaan Living', 'demo_image' => 'images/work/nirmaan-living.png', 'demo_category' => 'Online shops'],
            ['name' => 'CCTV & Security Shop', 'description' => 'An online shop for CCTV cameras and security products with packages, offers, cart, order tracking and installation requests.', 'demo_url' => 'https://zamanit.com.bd/', 'demo_name' => 'Zaman IT', 'demo_image' => 'images/work/zaman-it.jpg', 'demo_category' => 'Online shops'],

            // Food ordering
            ['name' => 'Restaurant Food Ordering', 'description' => 'A restaurant website where customers order burgers, pizza and more online, pay by bKash or cash on delivery and get it delivered.', 'demo_url' => 'https://ecom6.zamanit.com.bd/', 'demo_name' => 'Street Bites', 'demo_image' => 'images/work/street-bites.png', 'demo_category' => 'Food ordering'],
            ['name' => 'Food Delivery Marketplace', 'description' => 'A marketplace with many partner restaurants and dishes, deals and vouchers, and a sign-up for restaurant owners.', 'demo_url' => 'https://ecom7.zamanit.com.bd/', 'demo_name' => 'FoodHub', 'demo_image' => 'images/work/foodhub.png', 'demo_category' => 'Food ordering'],

            // Events and services
            ['name' => 'Event & Awards Website', 'description' => 'A website for an event or an awards show with categories, public voting, past winners and event details.', 'demo_url' => null],
            ['name' => 'Home Care Services Website', 'description' => 'A website for a home care company that explains its services and lets families get in touch.', 'demo_url' => null],
            ['name' => 'Venue & Wedding Hall Website', 'description' => 'A website for a convention hall or event venue with photos, capacity, packages for weddings and events, and an enquiry form.', 'demo_url' => null],

            // Corporate and real estate
            ['name' => 'Corporate Company Website', 'description' => 'A professional company website with services, products, process, quote request and contact pages, made for a garment buying house or any business.', 'demo_url' => 'https://corp1.zamanit.com.bd/', 'demo_name' => 'Loomline Sourcing', 'demo_image' => 'images/work/loomline-sourcing.jpg', 'demo_category' => 'Corporate & real estate'],
            ['name' => 'Real Estate Website', 'description' => 'A property website with listings to buy or rent, search by area, type and budget, agents and a consultation form.', 'demo_url' => 'https://corp2.zamanit.com.bd/', 'demo_name' => 'Nivaas Realty', 'demo_image' => 'images/work/nivaas-realty.jpg', 'demo_category' => 'Corporate & real estate'],
            ['name' => 'Land & Real Estate Website', 'description' => 'A property website for buying and selling land, flats, villas and offices, with plot prices per katha, search by area, type and budget, a location map and a home loan calculator.', 'demo_url' => null],

            // Travel
            ['name' => 'Travel & Tour Agency Website', 'description' => 'A travel agency website with domestic and international tour packages, destinations, custom trip requests and saved tours.', 'demo_url' => 'https://corp3.zamanit.com.bd/', 'demo_name' => 'Travel World', 'demo_image' => 'images/work/travel-world.jpg', 'demo_category' => 'Travel & tourism'],
            ['name' => 'Hajj & Umrah Travel Website', 'description' => 'A travel agency website for Hajj and Umrah with packages and prices, a cost calculator, visa and hotel information, guides and an enquiry form.', 'demo_url' => 'https://corp4.zamanit.com.bd/', 'demo_name' => 'Hajj & Umrah Travel Agency', 'demo_image' => 'images/work/hajj-umrah.jpg', 'demo_category' => 'Travel & tourism'],

            // Non-profit and education
            ['name' => 'Non-profit & Education Website', 'description' => 'A website for a foundation, school or non-profit with programs, news, events and an online donation appeal.', 'demo_url' => null],

            ['name' => 'Portfolio Website', 'description' => 'A personal site to show your work, CV and contact details.', 'demo_url' => null],
            ['name' => 'Landing Page', 'description' => 'A single page for a product, event or campaign.', 'demo_url' => null],
            ['name' => 'Website Redesign', 'description' => 'A new modern look and better speed for your existing website.', 'demo_url' => null],

            // Web design company and multi-vendor marketplaces
            ['name' => 'Web Design Company Website', 'description' => 'A website for a web design company with services, prices, a portfolio, a cost calculator, a blog and a free quote form.', 'demo_url' => 'https://corp6.zamanit.com.bd/', 'demo_name' => 'Opal Web Studio', 'demo_image' => 'images/work/opal-web-studio.jpg', 'demo_category' => 'Corporate & real estate'],
            ['name' => 'Multi-vendor E-commerce Website', 'description' => 'An online marketplace where many sellers sell their products, with flash sales, top brands, wishlist, cart and order tracking.', 'demo_url' => 'https://ecom9.zamanit.com.bd/', 'demo_name' => 'ShopShelf', 'demo_image' => 'images/work/shopshelf.jpg', 'demo_category' => 'Online shops'],
            ['name' => 'Multi-vendor Lifestyle Store', 'description' => 'A marketplace for fashion, home, kitchen, beauty and tech products from independent sellers, with cash on delivery and order tracking.', 'demo_url' => 'https://ecom10.zamanit.com.bd/', 'demo_name' => 'Velvet Row', 'demo_image' => 'images/work/velvet-row.jpg', 'demo_category' => 'Online shops'],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(
                ['name' => $service['name']],
                [
                    'description' => $service['description'],
                    'demo_url' => $service['demo_url'],
                    'demo_name' => $service['demo_name'] ?? null,
                    'demo_image' => $this->imageIfExists($service['demo_image'] ?? null),
                    'demo_category' => $service['demo_category'] ?? null,
                    'is_active' => true,
                ]
            );
        }
    }

    /** The screenshot path if the picture file is really in public/, otherwise null (the card shows a globe, no broken image). */
    private function imageIfExists(?string $path): ?string
    {
        if ($path && file_exists(public_path($path))) {
            return $path;
        }

        return null;
    }
}
