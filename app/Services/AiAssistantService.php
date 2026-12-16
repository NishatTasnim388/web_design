<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Talks to the Google Gemini API for the AI Order Assistant (requirement 6.10).
 * Only the server calls it, so the API key is never sent to the browser.
 *
 * The assistant only HELPS to prepare an order: it asks questions, suggests a service
 * and writes a summary. It never gives a price or a deadline and never places the order.
 */
class AiAssistantService
{
    /** At most this many questions and answers are sent to the AI each time. */
    private const HISTORY = 20;

    /** The shape of the answer we ask Gemini for (JSON Schema). readAnswer() still checks it. */
    private const ANSWER_SCHEMA = [
        'type' => 'object',
        'properties' => [
            'reply' => ['type' => 'string'],
            'service' => ['type' => ['string', 'null']],
            'summary' => ['type' => ['string', 'null']],
        ],
        'required' => ['reply', 'service', 'summary'],
    ];

    /** True when the API key is filled in .env. */
    public function isConfigured(): bool
    {
        return filled(config('services.gemini.key'));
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
        // The key goes in a header, not in the URL, so it never ends up in a log file.
        $response = Http::withHeaders(['x-goog-api-key' => config('services.gemini.key')])
            ->timeout(30)
            // Gemini is sometimes busy (503) for a moment: try once more. Other errors are not repeated.
            ->retry(2, 1000, fn ($e) => $e instanceof RequestException && $e->response->status() == 503, throw: false)
            ->post('https://generativelanguage.googleapis.com/v1beta/models/'.config('services.gemini.model').':generateContent', [
                'systemInstruction' => ['parts' => [['text' => $this->instructions($serviceNames)]]],
                'contents' => $this->toGemini($messages),
                'generationConfig' => [
                    'maxOutputTokens' => 2048, // includes the model's own thinking
                    'responseFormat' => ['text' => ['mimeType' => 'APPLICATION_JSON', 'schema' => self::ANSWER_SCHEMA]],
                ],
            ]);

        if (! $response->successful()) {
            // For the developer, in storage/logs/laravel.log: for example a wrong key (400) or the free limit (429)
            Log::warning('Gemini did not answer: '.$response->status().' '.$response->json('error.message'));
            throw new RuntimeException('The AI service did not answer.');
        }

        // STOP = a complete answer. Anything else (cut off, blocked for safety) is not shown to the customer.
        $finish = $response->json('candidates.0.finishReason');
        $text = $this->answerText($response->json('candidates.0.content.parts') ?? []);
        if ($finish !== 'STOP' || trim($text) === '') {
            Log::warning('Gemini sent no complete answer: '.($finish ?? $response->json('promptFeedback.blockReason') ?? 'empty'));
            throw new RuntimeException('The AI service sent no complete answer.');
        }

        return $this->readAnswer($text, $serviceNames);
    }

    /** Our chat in Gemini's format: the AI's role is called "model", and the chat starts with the customer. */
    private function toGemini(array $messages): array
    {
        $messages = array_slice($messages, -self::HISTORY);
        while ($messages && $messages[0]['role'] != 'user') {
            array_shift($messages);
        }

        $contents = [];
        foreach ($messages as $message) {
            $contents[] = [
                'role' => $message['role'] == 'user' ? 'user' : 'model',
                'parts' => [['text' => $message['content']]],
            ];
        }

        return $contents;
    }

    /** Gemini may send the answer in several parts. Parts marked "thought" are its own notes, not the answer. */
    private function answerText(array $parts): string
    {
        $text = '';
        foreach ($parts as $part) {
            if (empty($part['thought'])) {
                $text .= $part['text'] ?? '';
            }
        }

        return $text;
    }

    /** The rules we give to the AI. */
    private function instructions(array $serviceNames): string
    {
        return "You are the order assistant of a web design company in Bangladesh. "
            ."Help the customer describe the website they need. Ask short follow-up questions, one or two at a time: "
            ."what the website is for, number of pages, number of products, online payment, delivery system, budget idea and timeline. "
            ."Services you may suggest: ".implode(', ', $serviceNames).". "
            ."Never give a price or a deadline. Never say the order is placed or approved: the customer places it, and only the admin sets price and deadline. "
            ."You cannot send anything to the admin, so never say that you sent, submitted or forwarded something. "
            ."When the summary is ready, or when the customer asks you to place the order, tell them to press the button "
            ."\"Use this in my order form\", check the form and press Place Order themselves. "
            ."Always reply in the customer's own language. Many customers write Banglish (Bangla in Latin letters, for example "
            ."\"Ami ekta website banate chai\"): then reply in Banglish too, not in English and not in Bangla or Hindi script.\n\n"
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
