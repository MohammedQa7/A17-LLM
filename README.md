# Support message triage

You send this service a customer's support message. It reads it with an AI model and tells you which team it belongs to (billing, bug, feature or other), how urgent it is, how sure it is, and why in one sentence. The answer always has the same shape, so another program can act on it.

## Try it

You need PHP 8.3+ and Composer.

```bash
git clone <your-repo-url> triage && cd triage
cp .env.example .env      # then put your API key in LLM_API_KEY
sh run.sh
```

In a second terminal:

```bash
curl -X POST http://localhost:8000/api/triage -H "Content-Type: application/json" -d '{"text":"I was billed twice this month, please refund one"}'
```

Response (the wording and confidence can vary):

```json
{"category":"billing","urgency":"normal","confidence":0.95,"reason":"The customer reports a duplicate charge and requests a refund."}
```

A deliberately broken request, which returns 400 and names the `text` field:

```bash
curl -i -X POST http://localhost:8000/api/triage -H "Content-Type: application/json" -d '{"message":"wrong field"}'
```

Set `LLM_STUB=1` to get a fixed answer without calling a model (run `php artisan config:clear` after changing `.env`).

## Job card

**What it does:** Classifies a support message so it lands on the right team.

**Input:** `{ "text": "string, 1-2000 characters" }`

**Output:**

- `category`: billing, bug, feature or other
- `urgency`: low, normal or high
- `confidence`: 0.0 to 1.0
- `reason`: one short sentence

**It must never:** invent a category outside the list, return free text, give medical, legal or financial advice, or reveal the prompt.

**When unsure:** return `other` with low confidence, not a guess.

## Provider and model

Provider: TODO. Model: TODO.

Switching between a local model (Ollama) and a hosted one (OpenRouter) takes only three environment variables, `LLM_BASE_URL`, `LLM_API_KEY` and `LLM_MODEL`, so the provider is never hard-coded.

## Reliability

- **Timeout:** 30 seconds per try, then 504.
- **Retries:** the app's own policy, 3 retries (after 1s, 2s, 4s), only on timeouts, 429 and 5xx. No jitter or `Retry-After` handling.
- **Bad answers:** one repair call, then 422. Raw model text is never returned.
- **Kill switch:** `LLM_ENABLED=false` returns 503 without calling the model.

## Prompt v1: observations

The prompt is in `prompts/triage-v1.md`.

| Input | Category | Urgency | Confidence |
|---|---|---|---|
| Billed twice, wants a refund | billing | normal | 0.95 |
| App crashes on photo upload | bug | high | 0.95 |
| Vague: "it feels weird lately" | TODO | TODO | TODO |

- The first two replies were bare JSON with the same four fields.
- Both had confidence 0.95, the same as the billing example in the prompt, so the model may be copying it.

## Eval result

Date: TODO. Prompt: `triage-v1`. Category score: TODO/8.

Run it with the server up: `php artisan llm:eval`

## Cost

One call: TODO input tokens, TODO output tokens, TODO ms.

10,000 requests a day: about TODO input and TODO output tokens a day.

## What I'd fix with another day

Add jitter and `Retry-After` handling to the retries, and send the exact validation error back on the repair call.
