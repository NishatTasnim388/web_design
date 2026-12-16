<?php

namespace Tests\Feature;

use App\Models\AiConversation;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/** AI Order Assistant (requirement 6.10). The Gemini API is faked: no real call, no real key. */
class AiAssistantTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private Service $shop;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => 'test-key']);
        $this->customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->shop = Service::create(['name' => 'E-commerce Website', 'description' => 'x', 'is_active' => true]);
        Service::create(['name' => 'Landing Page', 'description' => 'x', 'is_active' => true]);
    }

    /** Make the fake AI answer with this text. */
    private function aiSays(string $text, string $finishReason = 'STOP'): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['role' => 'model', 'parts' => [['text' => $text]]], 'finishReason' => $finishReason]],
        ], 200)]);
    }


    public function test_a_message_gets_an_answer_and_is_saved(): void
    {
        $this->aiSays(json_encode(['reply' => 'How many products do you have?', 'service' => null, 'summary' => null]));

        $this->actingAs($this->customer)->post('/customer/assistant', ['message' => 'I want an online shop'])
            ->assertRedirect('/customer/assistant');

        $chat = AiConversation::firstOrFail();
        $this->assertEquals($this->customer->id, $chat->customer_id);
        $this->assertNull($chat->order_id);
        $this->assertEquals('user', $chat->messages[0]['role']);
        $this->assertEquals('How many products do you have?', $chat->messages[1]['content']);
        $this->actingAs($this->customer)->get('/customer/assistant')->assertSee('How many products do you have?');

        // The key goes to the AI only in a header, and the instructions forbid prices
        Http::assertSent(function ($request) {
            return $request->hasHeader('x-goog-api-key', 'test-key')
                && ! str_contains($request->url(), 'test-key')
                && str_contains($request['systemInstruction']['parts'][0]['text'], 'Never give a price');
        });
    }

    public function test_the_answer_is_checked_a_service_that_does_not_exist_is_dropped(): void
    {
        $this->aiSays(json_encode(['reply' => 'Try this.', 'service' => 'Space Rocket', 'summary' => 'short']));

        $this->actingAs($this->customer)->post('/customer/assistant', ['message' => 'hello']);

        $chat = AiConversation::firstOrFail();
        $this->assertNull($chat->messages[1]['service']);
        $this->assertNull($chat->summary); // under 20 characters: not accepted
    }

    public function test_text_that_is_not_json_is_shown_as_the_reply(): void
    {
        $this->aiSays('Sorry, tell me more please.');

        $this->actingAs($this->customer)->post('/customer/assistant', ['message' => 'hello']);

        $this->assertEquals('Sorry, tell me more please.', AiConversation::firstOrFail()->messages[1]['content']);
    }

    public function test_the_form_is_prefilled_and_the_chat_is_saved_with_the_order(): void
    {
        $this->aiSays(json_encode([
            'reply' => 'Here is the summary.', 'service' => 'E-commerce Website',
            'summary' => 'An online clothes shop with about 50 products and bKash payment.',
        ]));
        $this->actingAs($this->customer)->post('/customer/assistant', ['message' => 'clothes shop, 50 products, bKash']);
        $chat = AiConversation::firstOrFail();

        // "Use this in my order form": the form opens with the summary and the service
        $page = $this->actingAs($this->customer)->post('/customer/assistant/use')->assertRedirect('/customer/orders/new');
        $this->followRedirects($page)
            ->assertSee('An online clothes shop with about 50 products')
            ->assertSee('value="'.$chat->id.'"', false) // the chat id travels in the hidden field
            ->assertSeeInOrder(['value="'.$this->shop->id.'"', 'selected'], false);

        // The customer checks the form and places the order: the chat is attached to it
        $this->actingAs($this->customer)->post('/customer/orders', [
            'service_id' => $this->shop->id,
            'requirements' => 'An online clothes shop with about 50 products and bKash payment.',
            'ai_conversation_id' => $chat->id,
        ])->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->assertEquals($order->id, $chat->fresh()->order_id);
        $this->assertNull($order->price); // the AI never sets a price

        // The admin sees the conversation on the order page
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->get('/admin/orders/'.$order->id)->assertOk()
            ->assertSee('AI assistant conversation')->assertSee('clothes shop, 50 products, bKash');
    }

    public function test_another_customers_chat_cannot_be_attached_to_my_order(): void
    {
        $other = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $chat = AiConversation::create(['customer_id' => $other->id, 'messages' => []]);

        $this->actingAs($this->customer)->post('/customer/orders', [
            'service_id' => $this->shop->id,
            'requirements' => 'A shop website with fifty products.',
            'ai_conversation_id' => $chat->id,
        ]);

        $this->assertNull($chat->fresh()->order_id);
    }

    public function test_the_order_works_without_the_assistant(): void
    {
        config(['services.gemini.key' => null]);

        $this->actingAs($this->customer)->get('/customer/assistant')->assertOk()->assertSee('not available');
        $this->actingAs($this->customer)->post('/customer/assistant', ['message' => 'hello'])->assertSessionHas('error');
        $this->assertEquals(0, AiConversation::count());

        $this->actingAs($this->customer)->post('/customer/orders', [
            'service_id' => $this->shop->id, 'requirements' => 'A shop website with fifty products.',
        ])->assertSessionHasNoErrors();
        $this->assertEquals(1, Order::count());
    }

    public function test_when_the_ai_service_fails_the_customer_gets_a_message(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response('error', 500)]);

        $this->actingAs($this->customer)->post('/customer/assistant', ['message' => 'hello'])
            ->assertSessionHas('error');
        $this->assertEquals(0, AiConversation::count()); // the failed message is not saved
    }

    public function test_a_busy_ai_service_is_tried_once_more(): void
    {
        Sleep::fake();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['error' => ['message' => 'The model is overloaded.']], 503)
            ->push(['candidates' => [[
                'content' => ['parts' => [['text' => '{"reply": "How many pages?", "service": null, "summary": null}']]],
                'finishReason' => 'STOP',
            ]]]),
        ]);

        $this->actingAs($this->customer)->post('/customer/assistant', ['message' => 'hello'])->assertSessionMissing('error');
        $this->assertEquals('How many pages?', AiConversation::firstOrFail()->messages[1]['content']);
        Http::assertSentCount(2);
    }

    public function test_a_cut_off_or_blocked_answer_is_not_shown(): void
    {
        $this->aiSays('{"reply": "How many prod', 'MAX_TOKENS');

        $this->actingAs($this->customer)->post('/customer/assistant', ['message' => 'hello'])
            ->assertSessionHas('error');
        $this->assertEquals(0, AiConversation::count());
    }

    public function test_the_chat_is_sent_in_geminis_format(): void
    {
        $messages = [];
        for ($i = 0; $i < 12; $i++) {
            $messages[] = ['role' => 'user', 'content' => 'question '.$i];
            $messages[] = ['role' => 'assistant', 'content' => 'answer '.$i, 'service' => null];
        }
        AiConversation::create(['customer_id' => $this->customer->id, 'messages' => $messages]);
        $this->aiSays(json_encode(['reply' => 'OK', 'service' => null, 'summary' => null]));

        $this->actingAs($this->customer)->post('/customer/assistant', ['message' => 'the newest one']);

        // Only "user" and "model" in turns, starting and ending with the customer
        Http::assertSent(function ($request) {
            $roles = array_column($request['contents'], 'role');

            return count($roles) == 19
                && $roles[0] == 'user' && $roles[1] == 'model' && $roles[18] == 'user'
                && $request['contents'][18]['parts'][0]['text'] == 'the newest one';
        });
    }

    public function test_the_message_limit_stops_the_customer(): void
    {
        $messages = [];
        for ($i = 0; $i < 30; $i++) {
            $messages[] = ['role' => 'user', 'content' => 'm'.$i];
        }
        AiConversation::create(['customer_id' => $this->customer->id, 'messages' => $messages]);
        Http::fake();

        $this->actingAs($this->customer)->post('/customer/assistant', ['message' => 'one more'])
            ->assertSessionHas('error');
        Http::assertNothingSent();
    }

    public function test_the_message_is_checked(): void
    {
        Http::fake();

        $this->actingAs($this->customer)->post('/customer/assistant', ['message' => ''])->assertSessionHasErrors('message');
        $this->actingAs($this->customer)->post('/customer/assistant', ['message' => str_repeat('a', 1001)])->assertSessionHasErrors('message');
        Http::assertNothingSent();
    }

    public function test_only_customers_can_use_the_assistant(): void
    {
        $this->post('/customer/assistant', ['message' => 'hi'])->assertRedirect('/login');

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))->get('/customer/assistant')->assertRedirect('/admin');
    }
}
