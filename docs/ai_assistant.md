# AI Order Assistant (requirement 6.10)

Optional help on the Place Order page. The customer chats, the AI asks questions, suggests a service and writes a summary; the customer presses **Use this in my order form**, checks the form and places the order. The normal form always works without it.

## How it works (simple)
1. `GET /customer/assistant` shows the chat (`customer/assistant.blade.php`) with a notice that this is an AI and the text goes to an external service.
2. `POST /customer/assistant` (`AssistantController@send`): checks the message (1 to 1000 characters), the message limit (30 in 24 hours), then calls `AiAssistantService@reply` and saves both messages in `ai_conversations.messages` (JSON).
3. `AiAssistantService` sends the chat to the Claude API (`https://api.anthropic.com/v1/messages`) from the server with the key from `.env`. The rules in its `instructions()`: ask questions, suggest only a service from our list, **never give a price or a deadline, never place the order**, answer only with JSON `{reply, service, summary}`.
4. The answer is **checked on the server** (`readAnswer`): not JSON means the text is the reply; an unknown service name is dropped; a summary under 20 characters is dropped.
5. `POST /customer/assistant/use` opens the Place Order form with the service and the summary filled in (`withInput`), plus a hidden `ai_conversation_id`. The customer can change everything.
6. `OrderController@store` attaches the chat to the order (`ai_conversations.order_id`) only if the chat belongs to this customer and is not used yet. The admin sees it on the order page ("AI assistant conversation").

## Setup
In `.env`: `ANTHROPIC_API_KEY=your key` (from console.anthropic.com) and optionally `ANTHROPIC_MODEL` (default `claude-haiku-5-5`). Without a key the page says "not available" and the order form works as before. The key is only on the server (`config/services.php`), never in a page.

## Requirement check
| Requirement | Where |
|-------------|-------|
| Start from the Place Order page | link under the page title |
| Follow-up questions, suggest service and features | system instructions |
| Pre-fill the form, customer edits everything | `use()` and `old()` |
| No prices, no submitting the order | instructions, and the customer presses Place Order |
| Conversation saved and shown to the admin | `ai_conversations`, admin order page |
| Order works without the assistant | tests below |
| Key only on the server, answer validated, message limit, privacy notice | `config`, `readAnswer`, `MESSAGE_LIMIT`, page notice |

## Tests: `tests/Feature/AiAssistantTest.php` (10 tests, the Claude API is faked)
Answer saved; the API key is in the header and the instructions forbid prices; bad service and short summary are dropped; non-JSON text works; form prefill, chat attached to the order and admin sees it; another customer's chat cannot be attached; works with no key; works when the AI fails (500); message limit; message check; only customers.
Checked by breaking the limit and the service check on purpose: the tests failed, code restored.

## Notes
| # | Note |
|---|------|
| A1 | The real AI answer was **not** tried (no key in this project). The tests use a fake answer; try one real chat after adding the key. |
| A2 | The 30-message limit counts the customer's chats updated in the last 24 hours (a simple count, not a payment-grade meter). |
| A3 | The chat history sent to the AI is the last 20 messages. |
