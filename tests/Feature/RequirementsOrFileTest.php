<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The customer writes the requirements OR attaches a file (PDF, Word, text, picture): at least one of the two. */
class RequirementsOrFileTest extends TestCase
{
    use RefreshDatabase;

    private function customer(): User
    {
        Storage::fake('local');

        return User::factory()->create(['role' => User::ROLE_CUSTOMER]);
    }

    private function serviceId(): int
    {
        return Service::create(['name' => 'Business Website', 'description' => 'x', 'is_active' => true])->id;
    }

    public function test_text_only_works(): void
    {
        $c = $this->customer();
        $this->actingAs($c)->post('/customer/orders', [
            'service_id' => $this->serviceId(), 'requirements' => 'A website for my shop with five pages.',
        ])->assertSessionHasNoErrors();
        $this->assertEquals(1, Order::count());
    }

    public function test_a_pdf_without_text_works_and_the_pages_show_a_note(): void
    {
        $c = $this->customer();
        $this->actingAs($c)->post('/customer/orders', [
            'service_id' => $this->serviceId(),
            'attachments' => [UploadedFile::fake()->create('brief.pdf', 50, 'application/pdf')],
        ])->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->assertSame('', $order->requirements);
        $this->assertCount(1, $order->attachments);
        $this->actingAs($c)->get('/customer/orders/'.$order->id)->assertOk()->assertSee('No written text');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->get('/admin/orders/'.$order->id)->assertOk()->assertSee('No written text');
    }

    public function test_a_txt_file_is_allowed(): void
    {
        $c = $this->customer();
        $this->actingAs($c)->post('/customer/orders', [
            'service_id' => $this->serviceId(),
            'attachments' => [UploadedFile::fake()->createWithContent('details.txt', "Five pages.\nContact form.")],
        ])->assertSessionHasNoErrors();
        $this->assertEquals('details.txt', Order::firstOrFail()->attachments->first()->original_name);
    }

    public function test_nothing_at_all_is_refused(): void
    {
        $c = $this->customer();
        $this->actingAs($c)->post('/customer/orders', ['service_id' => $this->serviceId()])
            ->assertSessionHasErrors('requirements');
        $this->assertEquals(0, Order::count());
    }

    public function test_text_that_is_too_short_is_still_refused_even_with_a_file(): void
    {
        $c = $this->customer();
        $this->actingAs($c)->post('/customer/orders', [
            'service_id' => $this->serviceId(), 'requirements' => 'short',
            'attachments' => [UploadedFile::fake()->create('brief.pdf', 50, 'application/pdf')],
        ])->assertSessionHasErrors('requirements');
        $this->assertEquals(0, Order::count());
    }
}
