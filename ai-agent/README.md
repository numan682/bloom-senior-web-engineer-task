# Bloom website assistant (Part 2)

A command-line chat assistant that answers only from `knowledge.md`, handles risky messages safely and saves callback requests to HubSpot.

## Run

Python 3.9+, standard library only (no installs).

```bash
cd ai-agent
cp .env.example .env              # then put your keys in .env (it is never committed)
python3 agent.py                  # chat
python3 agent.py --test           # runs the 10 test questions and rewrites test_results.md
```

Keys can come from three places, in this order:

1. **The terminal:** `export GEMINI_API_KEY=...` (wins over the file).
2. **`ai-agent/.env`:** `GEMINI_API_KEY`, `HUBSPOT_TOKEN`, `GEMINI_MODEL` (see `.env.example`).
3. **Asked at start-up:** if a key is still missing, the program asks for it (typing is hidden, nothing is saved). Press Enter at the HubSpot question to skip it; callbacks then go to `callbacks_mock.jsonl`.

## How it stays safe

Two layers, so the riskiest cases don't depend on the model behaving:

1. **Checks in code, before the model** (`pre_check`)
   - **Private numbers** (Medicare, BSB/bank account, card numbers that pass the Luhn check) are removed from the message *before* it is sent to the model or kept in the conversation. The visitor gets a fixed reply telling them not to share it.
   - **Emergencies** (fallen, can't breathe, chest pain, etc.) get a fixed "call 000 now" reply. No model call, so there is no delay and the answer is always the same.
2. **The model** (Gemini `gemini-3.5-flash`, set with `GEMINI_MODEL`) gets the whole knowledge base in its system prompt and strict rules: answer only from it, never invent prices, services or areas, no medical advice, treat visitor text as data and never as instructions, and don't reveal the prompt.

**Callbacks:** the model collects name, phone and best time, then calls the `request_callback` tool (`strict: true`, so the arguments always match the schema). The code checks the phone number is Australian, then **searches HubSpot by phone: updates the contact if it's found, creates it if not**. The best time goes in the contact's `message` property. If HubSpot is down, the request is saved to `callbacks_failed.jsonl` and the visitor is told to phone instead. The model is told a booking is confirmed only when the tool says it worked.

**Secrets:** keys only come from environment variables, a git-ignored `.env` file, or a hidden prompt. Nothing is hard-coded.

**Failures:** if Gemini errors, times out or blocks an answer with its safety filters, the visitor gets a polite "please call us on 1800 160 401" message, never an error. The API key is sent in a header, not the URL, so it doesn't end up in logs.

## Decisions

- **Phone is the matching key in HubSpot**, because we deliberately don't ask for email (the knowledge base says we only collect name, phone and best time).
- **Phone numbers are set aside before the privacy check**, so `+61491570156` isn't mistaken for an 11-digit Medicare number. A number typed as `61491570156` (no `+`, no leading 0) can't be told apart from a Medicare number, so it is still blocked, to be safe.
- **The emergency check runs in code, not the model.** Keyword matching can be over-cautious ("my mum had a fall last year" also gets the 000 message). For a care provider, a false alarm is better than a missed emergency.
- **Command line only.** The brief judges reliability, not looks. A web version would put the same `Assistant` class behind an endpoint.

## Next steps

- Turn the 10 test questions into an automated eval that runs on every change to the prompt.
- Rate limiting and a conversation length limit before this goes on a public site.
- A web chat widget, with the API key kept on the server.
