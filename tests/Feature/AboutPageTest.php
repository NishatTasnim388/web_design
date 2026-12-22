<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The About page shows the active team (admin first) from the users table, and every public page has the WhatsApp button. */
class AboutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_about_page_shows_the_active_team_and_not_customers(): void
    {
        User::factory()->create(['name' => 'Lead Person', 'role' => User::ROLE_ADMIN, 'status' => 'active']);
        User::factory()->create(['name' => 'Design Person', 'role' => User::ROLE_TEAM_MEMBER, 'status' => 'active', 'skill' => 'UI/UX Designer']);
        User::factory()->create(['name' => 'Gone Person', 'role' => User::ROLE_TEAM_MEMBER, 'status' => 'inactive']);
        User::factory()->create(['name' => 'Buyer Person', 'role' => User::ROLE_CUSTOMER, 'status' => 'active']);

        $this->get('/about')
            ->assertOk()
            ->assertSeeInOrder(['Lead Person', 'Founder &amp; Project Lead', 'Design Person', 'UI/UX Designer'], false)
            ->assertDontSee('Gone Person')
            ->assertDontSee('Buyer Person');
    }

    public function test_public_pages_have_the_whatsapp_button_and_the_about_link(): void
    {
        foreach (['/', '/services', '/portfolio', '/about', '/contact'] as $page) {
            $this->get($page)
                ->assertOk()
                ->assertSee('https://wa.me/'.config('company.whatsapp'))
                ->assertSee(route('about'));
        }
    }
}
