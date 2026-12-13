<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Day 54: OrderService, the order work that was moved out of the controllers. */
class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_place_saves_a_pending_order_for_the_customer_with_its_files(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $service = Service::create(['name' => 'Business Website', 'description' => 'x', 'is_active' => true]);

        $order = app(OrderService::class)->place(
            $customer,
            ['service_id' => $service->id, 'requirements' => 'Five pages and a contact form.'],
            [UploadedFile::fake()->image('logo.png')]
        );

        $this->assertEquals(Order::PENDING, $order->status);
        $this->assertEquals($customer->id, $order->customer_id);
        $this->assertNull($order->price);
        $this->assertCount(1, $order->attachments);
        Storage::disk('local')->assertExists($order->attachments->first()->path);
    }

    public function test_delete_removes_the_order_and_its_files(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $service = Service::create(['name' => 'Business Website', 'description' => 'x', 'is_active' => true]);
        $order = app(OrderService::class)->place(
            $customer,
            ['service_id' => $service->id, 'requirements' => 'Five pages and a contact form.'],
            [UploadedFile::fake()->image('logo.png')]
        );
        $path = $order->attachments->first()->path;
        $order->update(['status' => Order::REJECTED]);

        app(OrderService::class)->delete($order);

        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
        $this->assertDatabaseCount('order_attachments', 0);
        Storage::disk('local')->assertMissing($path);
    }
}
