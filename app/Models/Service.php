<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Service extends Model
{
    protected $fillable = ['name', 'description', 'demo_url', 'demo_name', 'demo_image', 'demo_category', 'is_active', 'task_template'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** The groups on the Services page, in this order. */
    public const GROUPS = ['Online shops', 'Food & restaurants', 'Business & organisations', 'Events & venues', 'Other websites'];

    /** Words in a service's name that tell its group. The first group with a fitting word is taken. */
    private const GROUP_WORDS = [
        'Food & restaurants' => ['food', 'restaurant'],
        'Online shops' => ['shop', 'store', 'commerce'],
        'Events & venues' => ['event', 'venue', 'wedding'],
        'Business & organisations' => ['business', 'company', 'estate', 'travel', 'care', 'education'],
    ];

    /** Which group of the Services page this service belongs to (found from words in its name). */
    public function group(): string
    {
        $name = strtolower($this->name);

        foreach (self::GROUP_WORDS as $group => $words) {
            if (Str::contains($name, $words)) { // true when the name has at least one of the words
                return $group;
            }
        }

        return 'Other websites';
    }

    /** "What you get" on the Services page: 4 short points for each kind of website. */
    public const FEATURES = [
        'Business Website' => ['Home, about, services and contact pages', 'Contact form and Google Map', 'Your logo, colours and photos', 'Easy to find on Google'],
        'E-commerce Website' => ['Product catalogue with categories', 'Cart and checkout', 'bKash or cash on delivery', 'Admin panel for orders and stock'],
        'Fashion & Clothing Store' => ['Collections for women, men and kids', 'Size options and wishlist', 'Sale and new arrival pages', 'Admin panel for orders and stock'],
        'Online Grocery Shop' => ['Fresh food categories', 'Daily deals and stock status', 'Delivery time slots', 'bKash or cash on delivery'],
        'Electronics Shop' => ['Products by brand and category', 'Specifications and warranty details', 'Best sellers and offers', 'Cart, checkout and order tracking'],
        'Beauty & Skincare Shop' => ['Products by skin concern', 'Authentic product badges', 'Routines and product guides', 'Cart and checkout'],
        'Furniture & Home Decor Shop' => ['Shop by room and category', 'Large product photos', 'Delivery, assembly and warranty info', 'Cart and checkout'],
        'CCTV & Security Shop' => ['Cameras, packages and offers', 'Installation requests', 'Cart and order tracking', 'Admin panel for orders'],
        'Restaurant Food Ordering' => ['Menu with photos and prices', 'Online ordering', 'bKash or cash on delivery', 'Order status for the customer'],
        'Food Delivery Marketplace' => ['Many restaurants in one place', 'Deals and vouchers', 'Sign-up for restaurant owners', 'Order tracking'],
        'Event & Awards Website' => ['Award categories and nominees', 'Public voting', 'Past winners gallery', 'Event date, venue and tickets info'],
        'Home Care Services Website' => ['Service pages with details', 'Caregiver and team profiles', 'Enquiry form for families', 'Phone and WhatsApp buttons'],
        'Venue & Wedding Hall Website' => ['Photo gallery of the halls', 'Capacity and packages', 'Booking enquiry form', 'Location map'],
        'Corporate Company Website' => ['Services, products and process', 'Quote request form', 'Company profile and team', 'Contact and location pages'],
        'Real Estate Website' => ['Listings to buy or rent', 'Search by area, type and budget', 'Agent profiles', 'Consultation form'],
        'Land & Real Estate Website' => ['Land, flats, villas and offices for sale', 'Plot size and price per katha', 'Location map and property search', 'Home loan (EMI) calculator'],
        'Travel & Tour Agency Website' => ['Domestic and international packages', 'Destination pages', 'Custom trip requests', 'Saved tours for visitors'],
        'Hajj & Umrah Travel Website' => ['Hajj, Umrah and Ramadan packages', 'Cost calculator for the journey', 'Hajj and Umrah guide pages', 'Enquiry form and WhatsApp button'],
        'Non-profit & Education Website' => ['Programs and courses', 'News and events', 'Online donation appeal', 'Contact and volunteer forms'],
        'Portfolio Website' => ['Your work with photos', 'CV and skills', 'Contact form', 'Links to your social media'],
        'Landing Page' => ['One page made to convert', 'Call-to-action buttons', 'Sign-up or enquiry form', 'Fast on mobile data'],
        'Website Redesign' => ['A fresh, modern design', 'Faster pages', 'Works on every phone', 'Your old content moved over'],
        'Web Design Company Website' => ['Services and prices', 'Portfolio of your work', 'Website cost calculator', 'Free quote form and WhatsApp button'],
        'Multi-vendor E-commerce Website' => ['Many sellers in one shop', 'Sign-up for sellers', 'Flash sales, offers and top brands', 'Wishlist, cart and order tracking'],
        'Multi-vendor Lifestyle Store' => ['Fashion, home, kitchen, beauty and tech', 'Sign-up for sellers', 'Cash on delivery', 'Wishlist, cart and order tracking'],
    ];

    /** The points of this service; a new service the admin added gets general points. */
    public function features(): array
    {
        return self::FEATURES[$this->name] ?? ['Pages made for your business', 'Works on every phone', 'Contact or order form', 'Easy to update'];
    }
}
