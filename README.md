## Triage endpoint

Set `LLM_STUB=1` in `.env` to get a fixed answer without calling a model.

```bash
# valid: 200
curl -i -X POST http://localhost:8000/triage -H "Content-Type: application/json" -d '{"text":"I was charged twice"}'

# broken: 400, names the "text" field
curl -i -X POST http://localhost:8000/triage -H "Content-Type: application/json" -d '{"message":"wrong field"}'
```