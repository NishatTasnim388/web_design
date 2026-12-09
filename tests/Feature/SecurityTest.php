<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderAttachment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Day 45: security checks - XSS, SQL injection, mass assignment, other people's data,
 * file uploads and password guessing.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private const SCRIPT = '<script>alert("xss")</script>';

    // ---------------------------------------------------------------------
    // 1. XSS: text typed by a user is shown as text, never run as HTML
    // ---------------------------------------------------------------------

    public function test_script_in_an_order_is_shown_as_text_to_admin_and_customer(): void
    {
        $customer = $this->user(User::ROLE_CUSTOMER);
        $order = $this->order($customer, [
            'requirements' => self::SCRIPT.' a shop for my bakery with many products',
            'reference_links' => self::SCRIPT,
        ]);

        foreach ([
            [$this->user(User::ROLE_ADMIN), '/admin/orders/'.$order->id],
            [$customer, '/customer/orders/'.$order->id],
        ] as [$viewer, $url]) {
            $html = $this->actingAs($viewer)->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString(self::SCRIPT, $html);
            $this->assertStringContainsString('&lt;script&gt;', $html);
        }
    }

    public function test_script_in_a_name_is_escaped_on_the_admin_dashboard(): void
    {
        $customer = $this->user(User::ROLE_CUSTOMER, ['name' => self::SCRIPT]);
        $this->order($customer);

        $html = $this->actingAs($this->user(User::ROLE_ADMIN))->get('/admin')->assertOk()->getContent();

        $this->assertStringNotContainsString(self::SCRIPT, $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_a_link_that_is_not_http_is_refused_so_javascript_links_cannot_be_saved(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $order = $this->order($this->user(User::ROLE_CUSTOMER), ['status' => Order::FULLY_PAID]);

        foreach (['javascript:alert(1)', 'data:text/html,hello'] as $bad) {
            $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/deliver', ['delivery_link' => $bad])
                ->assertSessionHasErrors('delivery_link');
        }
        $this->assertNull($order->fresh()->delivery_link);
    }

    // ---------------------------------------------------------------------
    // 2. SQL injection: user input never changes the query
    // ---------------------------------------------------------------------

    public function test_sql_in_the_login_form_does_not_log_anybody_in(): void
    {
        $this->user(User::ROLE_CUSTOMER, ['email' => 'real@customer.test']);

        $this->post('/login', ['email' => "' OR 1=1 --", 'password' => "' OR '1'='1"])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_sql_in_the_filters_is_refused_and_never_runs(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $this->order($this->user(User::ROLE_CUSTOMER));
        $evil = "Pending' OR '1'='1";

        $this->actingAs($admin)->get('/admin/orders?status='.urlencode($evil))
            ->assertRedirect('/admin/orders');
        $this->actingAs($admin)->get('/admin/projects?status='.urlencode($evil).'&member='.urlencode("1 OR 1=1"))
            ->assertStatus(302);
        // The orders table is still there
        $this->assertEquals(1, Order::count());
    }

    // ---------------------------------------------------------------------
    // 3. Mass assignment: extra form fields cannot change protected data
    // ---------------------------------------------------------------------

    public function test_a_customer_cannot_set_price_status_or_owner_when_placing_an_order(): void
    {
        $customer = $this->user(User::ROLE_CUSTOMER);
        $other = $this->user(User::ROLE_CUSTOMER);
        $service = $this->service();

        $this->actingAs($customer)->post('/customer/orders', [
            'service_id' => $service->id,
            'requirements' => 'A simple website for my small shop with five pages.',
            'price' => 1,
            'status' => Order::COMPLETED,
            'customer_id' => $other->id,
            'delivery_link' => 'https://evil.example.com',
        ]);

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertEquals($customer->id, $order->customer_id);
        $this->assertEquals(Order::PENDING, $order->status);
        $this->assertNull($order->price);
        $this->assertNull($order->delivery_link);
    }

    // ---------------------------------------------------------------------
    // 4. Other people's data (IDOR): the same URL, the wrong person
    // ---------------------------------------------------------------------

    public function test_a_customer_cannot_act_on_another_customers_order(): void
    {
        $owner = $this->user(User::ROLE_CUSTOMER);
        $thief = $this->user(User::ROLE_CUSTOMER);
        $order = $this->order($owner, ['status' => Order::OFFERED, 'price' => 10000, 'deadline' => now()->addDays(20)->toDateString()]);

        $this->actingAs($thief)->get('/customer/orders/'.$order->id)->assertNotFound();
        $this->actingAs($thief)->post('/customer/orders/'.$order->id.'/accept')->assertNotFound();
        $this->actingAs($thief)->post('/customer/orders/'.$order->id.'/decline')->assertNotFound();
        $this->actingAs($thief)->post('/customer/orders/'.$order->id.'/pay-advance')->assertNotFound();

        $this->assertEquals(Order::OFFERED, $order->fresh()->status);
    }

    public function test_a_customer_cannot_approve_the_preview_of_another_customers_order(): void
    {
        $owner = $this->user(User::ROLE_CUSTOMER);
        $thief = $this->user(User::ROLE_CUSTOMER);
        $order = $this->order($owner, ['status' => Order::PREVIEW_SENT, 'preview_link' => 'https://example.com/p']);

        $this->actingAs($thief)->get('/customer/orders/'.$order->id.'/preview')->assertNotFound();
        $this->actingAs($thief)->post('/customer/orders/'.$order->id.'/approve-preview')->assertNotFound();
        $this->actingAs($thief)->post('/customer/orders/'.$order->id.'/request-revision', ['comments' => 'Change everything please'])
            ->assertNotFound();

        $this->assertEquals(Order::PREVIEW_SENT, $order->fresh()->status);
    }

    public function test_an_attached_file_is_private_to_the_order_people(): void
    {
        Storage::fake('local');
        $owner = $this->user(User::ROLE_CUSTOMER);
        $order = $this->order($owner);
        Storage::disk('local')->put('order-attachments/'.$order->id.'/brief.pdf', 'pdf-bytes');
        $file = OrderAttachment::create([
            'order_id' => $order->id, 'uploaded_by' => $owner->id, 'original_name' => 'brief.pdf',
            'path' => 'order-attachments/'.$order->id.'/brief.pdf', 'mime_type' => 'application/pdf', 'size' => 9,
        ]);

        $this->get('/attachments/'.$file->id)->assertRedirect('/login');                                   // a visitor
        $this->actingAs($this->user(User::ROLE_CUSTOMER))->get('/attachments/'.$file->id)->assertNotFound(); // another customer
        $this->actingAs($this->user(User::ROLE_TEAM_MEMBER))->get('/attachments/'.$file->id)->assertNotFound(); // member without a task here
        $this->actingAs($owner)->get('/attachments/'.$file->id)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->user(User::ROLE_ADMIN))->get('/attachments/'.$file->id)->assertOk();
    }

    /** Day 47 review, note A1: a deactivated user must be stopped on every logged-in URL, not only role pages. */
    public function test_a_deactivated_user_cannot_open_an_attachment(): void
    {
        Storage::fake('local');
        $owner = $this->user(User::ROLE_CUSTOMER, ['status' => 'inactive']);
        $order = $this->order($owner);
        Storage::disk('local')->put('order-attachments/'.$order->id.'/brief.pdf', 'pdf-bytes');
        $file = OrderAttachment::create([
            'order_id' => $order->id, 'uploaded_by' => $owner->id, 'original_name' => 'brief.pdf',
            'path' => 'order-attachments/'.$order->id.'/brief.pdf', 'mime_type' => 'application/pdf', 'size' => 9,
        ]);

        $this->actingAs($owner)->get('/attachments/'.$file->id)->assertRedirect('/login');
        $this->assertGuest();
    }

    // ---------------------------------------------------------------------
    // 5. File uploads
    // ---------------------------------------------------------------------

    public function test_a_program_file_cannot_be_attached_to_an_order(): void
    {
        Storage::fake('local');
        $customer = $this->user(User::ROLE_CUSTOMER);

        foreach (['shell.php', 'page.html', 'logo.svg', 'run.exe'] as $name) {
            $this->actingAs($customer)->post('/customer/orders', [
                'service_id' => $this->service()->id,
                'requirements' => 'A simple website for my small shop with five pages.',
                'attachments' => [UploadedFile::fake()->createWithContent($name, '<?php echo 1; ?>')],
            ])->assertSessionHasErrors('attachments.0');
        }

        $this->assertEquals(0, Order::count());
    }

    public function test_the_portfolio_picture_must_be_a_real_picture(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $order = $this->order($this->user(User::ROLE_CUSTOMER), ['status' => Order::COMPLETED, 'portfolio_permission' => true]);

        foreach (['shell.php', 'drawing.svg'] as $name) {
            $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/portfolio', [
                'title' => 'A site', 'description' => 'A nice site.',
                'image' => UploadedFile::fake()->createWithContent($name, '<?php echo 1; ?>'),
            ])->assertSessionHasErrors('image');
        }
    }

    // ---------------------------------------------------------------------
    // 6. Password guessing and password storage
    // ---------------------------------------------------------------------

    public function test_too_many_wrong_logins_are_stopped(): void
    {
        $user = $this->user(User::ROLE_CUSTOMER);

        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-'.$i]);
        }

        // The 11th try is refused even with the right password
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_the_session_changes_after_login_so_an_old_session_id_is_useless(): void
    {
        $user = $this->user(User::ROLE_CUSTOMER);

        $this->get('/login');
        $before = session()->getId();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertNotEquals($before, session()->getId());
    }

    public function test_a_password_is_never_shown_in_a_page(): void
    {
        $user = $this->user(User::ROLE_CUSTOMER);
        $this->order($user);

        $html = $this->actingAs($user)->get('/customer')->assertOk()->getContent();

        $this->assertStringNotContainsString($user->password, $html);
    }

    public function test_every_page_has_the_security_headers(): void
    {
        foreach (['/', '/login', '/this-page-does-not-exist'] as $url) {
            $this->get($url)
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    private function user(string $role, array $extra = []): User
    {
        return User::factory()->create(array_merge(['role' => $role], $extra));
    }

    private function service(): Service
    {
        return Service::firstOrCreate(
            ['name' => 'Business Website'],
            ['description' => 'A company website.', 'is_active' => true]
        );
    }

    private function order(User $customer, array $extra = []): Order
    {
        return Order::create(array_merge([
            'customer_id' => $customer->id,
            'service_id' => $this->service()->id,
            'requirements' => 'A simple company website with five pages and a contact form.',
            'status' => Order::PENDING,
        ], $extra));
    }
}
