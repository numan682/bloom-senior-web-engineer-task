# Bloom Home Services: Senior Web Engineer task

| Part | Folder | Status |
|---|---|---|
| 1. Fix the WordPress plugin | [`bloom-intake/`](bloom-intake/) | Done. [CHANGELOG](bloom-intake/CHANGELOG.md), [decisions](bloom-intake/README.md) |
| 2. AI website assistant | [`ai-agent/`](ai-agent/) | Done (Gemini). 9/10 correct, see [test_results.md](ai-agent/test_results.md). HubSpot mocked |
| 3. Survey follow-up script | [`survey-task/`](survey-task/) | Done. Outputs in `survey-task/output/` |
| 4. Get Started page and theme | [`theme/`](theme/) | Done. [SEO-AEO.md](theme/SEO-AEO.md) |

AI use: [AI.md](AI.md). Hours spent: _fill in_.

## Run it locally

Needs Docker.

```bash
cd local-dev
docker compose up -d
docker compose run --rm cli core install --url=http://localhost:8080 --title="Bloom Home Services" \
  --admin_user=admin --admin_password=admin --admin_email=admin@example.com --skip-email
docker compose run --rm cli rewrite structure '/%postname%/'
docker compose run --rm cli plugin activate bloom-intake
docker compose run --rm cli theme activate bloom
```

- Site: http://localhost:8080 (create the Get Started page as described in `theme/README.md`)
- Emails sent by WordPress: http://localhost:8026 (Mailpit, set up as SMTP the way an SMTP plugin would)
- HubSpot: `BLOOM_HUBSPOT_TOKEN=pat-... docker compose up -d`

```bash
cd survey-task && python3 survey_followup.py                # Part 3, dry run
cd ai-agent && python3 agent.py --test                      # Part 2, needs GEMINI_API_KEY
```
