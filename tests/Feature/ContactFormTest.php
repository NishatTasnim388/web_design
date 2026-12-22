<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The Contact page form: a visitor sends a message, the admin reads it. */
class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    private function valid(array $extra = []): array
    {
        return array_merge(['name' => 'Rahim Uddin', 'email' => 'rahim@example.com', 'phone' => '01712345678', 'message' => 'I need a website for my shop.'], $extra);
    }

    public function test_the_contact_page_shows_the_form(): void
    {
        $this->get('/contact')->assertOk()->assertSee('Send us a message');
    }

    public function test_a_visitor_can_send_a_message_without_login(): void
    {
        $this->post('/contact', $this->valid())->assertRedirect(route('contact'))->assertSessionHas('success');

        $message = ContactMessage::first();
        $this->assertEquals('Rahim Uddin', $message->name);
        $this->assertFalse($message->is_read);
    }

    public function test_wrong_input_is_rejected(): void
    {
        $this->post('/contact', ['name' => '', 'email' => 'not-an-email', 'message' => 'short'])
            ->assertSessionHasErrors(['name', 'email', 'message']);

        $this->assertEquals(0, ContactMessage::count());
    }

    public function test_a_spam_robot_message_is_not_saved(): void
    {
        $this->post('/contact', $this->valid(['website' => 'http://spam.example']))->assertSessionHas('success');

        $this->assertEquals(0, ContactMessage::count());
    }

    public function test_only_the_admin_can_read_the_messages(): void
    {
        ContactMessage::create($this->valid());

        $this->get('/admin/messages')->assertRedirect('/admin/login');

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->actingAs($customer)->get('/admin/messages')->assertRedirect();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->get('/admin')->assertSee('Messages</span>', false)
            ->assertSeeInOrder(['Messages</span>', '>1<'], false); // red number in the menu
        $this->actingAs($admin)->get('/admin/messages')->assertOk()->assertSee('Rahim Uddin')->assertSee('I need a website for my shop.')->assertSee('New');

        // Seen once: no longer new, no number in the menu
        $this->assertEquals(0, ContactMessage::where('is_read', false)->count());
        $this->actingAs($admin)->get('/admin/messages')->assertDontSee('>New<', false);
    }

    public function test_the_admin_can_mark_read_and_delete(): void
    {
        $message = ContactMessage::create($this->valid());
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->post('/admin/messages/'.$message->id.'/read')->assertRedirect();
        $this->assertTrue($message->fresh()->is_read);

        $this->actingAs($admin)->delete('/admin/messages/'.$message->id)->assertSessionHas('success');
        $this->assertEquals(0, ContactMessage::count());
    }
}
