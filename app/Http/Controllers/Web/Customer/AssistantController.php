<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\Service;
use App\Services\AiAssistantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The AI Order Assistant for the CUSTOMER (requirement 6.10, optional).
 * It only helps to prepare the order. The normal Place Order form always works without it.
 *
 *   show()  GET  /customer/assistant        the chat page
 *   send()  POST /customer/assistant        send one message, get the answer
 *   use()   POST /customer/assistant/use    open the Place Order form filled with the assistant's summary
 *
 * The chat is saved in the ai_conversations table. While the customer has not placed the order,
 * order_id is empty; OrderController@store fills it, so the admin can read the chat on the order page.
 */
class AssistantController extends Controller
{
    /** Each customer may send at most this many messages in 24 hours (requirement: message limit). */
    private const MESSAGE_LIMIT = 30;

    public function show(Request $request, AiAssistantService $ai): View
    {
        $conversation = $this->openConversation($request);

        return view('customer.assistant', [
            'available' => $ai->isConfigured(),
            'messages' => $conversation ? $conversation->messages : [],
            'hasSummary' => $conversation && $conversation->summary,
            'left' => self::MESSAGE_LIMIT - $this->sentIn24Hours($request),
        ]);
    }

    public function send(Request $request, AiAssistantService $ai): RedirectResponse
    {
        $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ], [
            'message.required' => 'Please write a message.',
            'message.max' => 'Please keep the message under 1000 characters.',
        ]);

        // 1. The assistant must be switched on (API key in .env)
        if (! $ai->isConfigured()) {
            return back()->with('error', 'The assistant is not available now. You can fill in the order form yourself.');
        }

        // 2. The message limit
        if ($this->sentIn24Hours($request) >= self::MESSAGE_LIMIT) {
            return back()->with('error', 'You have reached the message limit for today. You can fill in the order form yourself.');
        }

        // 3. The open chat of this customer (or a new one)
        $conversation = $this->openConversation($request);
        if (! $conversation) {
            $conversation = new AiConversation();
            $conversation->customer_id = $request->user()->id;
            $conversation->messages = [];
        }

        $messages = $conversation->messages;
        $messages[] = ['role' => 'user', 'content' => $request->input('message')];

        // 4. Ask the AI. Only role and content are sent (not our extra "service" note).
        $forAi = [];
        foreach ($messages as $message) {
            $forAi[] = ['role' => $message['role'], 'content' => $message['content']];
        }
        $serviceNames = Service::where('is_active', true)->pluck('name')->all();

        try {
            $answer = $ai->reply($forAi, $serviceNames);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'The assistant did not answer. Please try again, or fill in the order form yourself.');
        }

        // 5. Save the question and the answer
        $messages[] = ['role' => 'assistant', 'content' => $answer['reply'], 'service' => $answer['service']];
        $conversation->messages = $messages;
        if ($answer['summary']) {
            $conversation->summary = $answer['summary'];
        }
        $conversation->save();

        return redirect()->route('customer.assistant');
    }

    /** Open the Place Order form with the service and the summary already filled in (the customer can edit them). */
    public function use(Request $request): RedirectResponse
    {
        $conversation = $this->openConversation($request);
        if (! $conversation || ! $conversation->summary) {
            return back()->with('error', 'The assistant has no summary yet. Answer its questions first.');
        }

        // The last service the assistant suggested (if any)
        $serviceId = null;
        foreach ($conversation->messages as $message) {
            if (isset($message['service']) && $message['service']) {
                $service = Service::where('is_active', true)->where('name', $message['service'])->first();
                if ($service) {
                    $serviceId = $service->id;
                }
            }
        }

        // withInput() fills old('...') in the form, so the customer sees the text and can change everything.
        return redirect()
            ->route('customer.orders.create')
            ->withInput([
                'service_id' => $serviceId,
                'requirements' => $conversation->summary,
                'ai_conversation_id' => $conversation->id,
            ]);
    }

    // ---------------------------------------------------------------------
    // Helper methods (used only inside this controller)
    // ---------------------------------------------------------------------

    /** The customer's chat that is not attached to an order yet. */
    private function openConversation(Request $request): ?AiConversation
    {
        return AiConversation::where('customer_id', $request->user()->id)
            ->whereNull('order_id')
            ->orderBy('id', 'desc')
            ->first();
    }

    /** How many messages the customer sent in the last 24 hours (all chats). */
    private function sentIn24Hours(Request $request): int
    {
        $count = 0;
        $chats = AiConversation::where('customer_id', $request->user()->id)
            ->where('updated_at', '>=', now()->subDay())
            ->get();

        foreach ($chats as $chat) {
            foreach ($chat->messages as $message) {
                if ($message['role'] == 'user') {
                    $count++;
                }
            }
        }

        return $count;
    }
}
