<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Talks to the Claude API for the AI Order Assistant (requirement 6.10).
 * Only the server calls it, so the API key is never sent to the browser.
 *
 * The assistant only HELPS to prepare an order: it asks questions, suggests a service
 * and writes a summary. It never gives a price or a deadline and never places the order.
 */
class AiAssistantService
{
    /** At most this many questions and answers are sent to the AI each time. */
    private const HISTORY = 20;

    /** True when the API key is filled in .env. */
    public function isConfigured(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    /**
     * Send the chat so far and get the next answer.
     *
     * $messages     the chat: [['role' => 'user', 'content' => '...'], ['role' => 'assistant', ...], ...]
     * $serviceNames the names of the services the customer can order (the AI may only suggest one of these)
     *
     * Returns ['reply' => text for the customer, 'service' => a service name or null, 'summary' => text or null].
     *
     * @throws RuntimeException when the AI service does not answer (the normal order form still works)
     */
    public function reply(array $messages, array $serviceNames): array
    {
        $response = Http::withHeaders([
            'x-api-key' => config('services.anthropic.key'),
            'anthropic-version' => '2023-06-01',
        ])->timeout(30)->post('https://api.anthropic.com/v1/messages', [
            'model' => config('services.anthropic.model'),
            'max_tokens' => 700,
            'system' => $this->instructions($serviceNames),
            'messages' => array_slice($messages, -self::HISTORY),
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('The AI service did not answer.');
        }

        $text = $response->json('content.0.text');
        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('The AI service sent an empty answer.');
        }

        return $this->readAnswer($text, $serviceNames);
    }

    /** The rules we give to the AI. */
    private function instructions(array $serviceNames): string
    {
        return "You are the order assistant of a web design company in Bangladesh. "
            ."Help the customer describe the website they need. Ask short follow-up questions, one or two at a time: "
            ."what the website is for, number of pages, number of products, online payment, delivery system, budget idea and timeline. "
            ."Services you may suggest: ".implode(', ', $serviceNames).". "
            ."Never give a price or a deadline. Never say the order is placed or approved: the customer places it, and only the admin sets price and deadline. "
            ."Answer in the language the customer uses.\n\n"
            ."Always answer with ONLY a JSON object, nothing else, with these keys:\n"
            ."\"reply\": your message to the customer (short, plain text);\n"
            ."\"service\": the best service name from the list, or null if you do not know yet;\n"
            ."\"summary\": once you know enough, a clear summary of the requirements and likely features (plain text, at least 20 characters), otherwise null.";
    }

    /**
     * Check the AI's answer on the server (never trust it blindly):
     * it must be JSON, "reply" must be text, "service" must be one of our services, "summary" must be text.
     * If it is not JSON, the whole text is used as the reply.
     */
    private function readAnswer(string $text, array $serviceNames): array
    {
        $data = json_decode(trim($text), true);

        // Sometimes the AI wraps the JSON in ```json ... ```: take what is between the first { and the last }
        if (! is_array($data)) {
            $start = strpos($text, '{');
            $end = strrpos($text, '}');
            if ($start !== false && $end !== false && $end > $start) {
                $data = json_decode(substr($text, $start, $end - $start + 1), true);
            }
        }

        if (! is_array($data) || ! isset($data['reply']) || ! is_string($data['reply'])) {
            return ['reply' => trim($text), 'service' => null, 'summary' => null];
        }

        $service = null;
        if (isset($data['service']) && in_array($data['service'], $serviceNames, true)) {
            $service = $data['service'];
        }

        $summary = null;
        if (isset($data['summary']) && is_string($data['summary']) && mb_strlen(trim($data['summary'])) >= 20) {
            $summary = mb_substr(trim($data['summary']), 0, 5000);
        }

        return ['reply' => trim($data['reply']), 'service' => $service, 'summary' => $summary];
    }
}
