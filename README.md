## Triage endpoint

Set `LLM_STUB=1` in `.env` to get a fixed answer without calling a model.

```bash
# valid: 200
curl -i -X POST http://localhost:8000/triage -H "Content-Type: application/json" -d '{"text":"I was charged twice"}'

# broken: 400, names the "text" field
curl -i -X POST http://localhost:8000/triage -H "Content-Type: application/json" -d '{"message":"wrong field"}'
```


## Prompt v1: observations

Tested with real model calls:

| Input | Category | Urgency | Confidence |
|---|---|---|---|
| Billed twice, wants a refund | billing | normal | 0.95 |
| App crashes on photo upload | bug | high | 0.95 |

- Both replies were bare JSON with the same four fields, with no code fences or extra text.
- The `reason` picked up details from the message, such as the refund request and the blocked work.
- Both got the same confidence, 0.95, which matches the billing example in the prompt, so the model may be copying it.
- Not yet checked: whether repeated runs of the same input give the same answer.