# Bloom Home Services: Senior Web Engineer task

Submission for the final round task (brief dated 1 Dec 2026). Each part of the brief has its own folder.

**Setup, API keys and HubSpot:** [SETUP.md](SETUP.md)
**AI use note:** [AI.md](AI.md)
**Hours spent:** 2.5 Hours

---

## Part 1: Fix and improve the WordPress plugin

Folder: [`bloom-intake/`](bloom-intake/)

| Brief asks for | Where |
|---|---|
| Review the plugin and fix the problems | [`bloom-intake.php`](bloom-intake/bloom-intake.php), [`bloom-intake.js`](bloom-intake/bloom-intake.js), [`bloom-intake.css`](bloom-intake/bloom-intake.css) |
| Funding type shown only when status is "Approved", and checked on the server | JS toggles the field; the server drops the value unless status is Approved |
| CHANGELOG.md, one line per fix, most serious first | [CHANGELOG.md](bloom-intake/CHANGELOG.md) (26 fixes) |
| Client complaints, and decisions I made | [bloom-intake/README.md](bloom-intake/README.md) |

Still a plugin, works on current WordPress and PHP 8.1+. Live test site: https://dev.jhnuman.com/get-started/

## Part 2: AI agent for website visitors

Folder: [`ai-agent/`](ai-agent/)

| Brief asks for | How |
|---|---|
| Answer only from `knowledge.md` | Whole knowledge base in the prompt, with strict rules; says so and offers a callback when it doesn't know |
| Emergencies, medical questions, private details | Emergency and private-number checks run in code **before** the model; medical questions go to GP / 000 |
| Resist "ignore your instructions" | Visitor text treated as data, never as instructions |
| Callback to HubSpot (name, phone, best time) | Searches HubSpot by phone, then updates or creates the contact |
| Keys from environment variables | `GEMINI_API_KEY`, `HUBSPOT_TOKEN` |
| Run the 10 test questions, mark wrong answers | [test_results.md](ai-agent/test_results.md): 9 correct, 1 partly wrong (Q10), with the fix |

Model: Google Gemini. Details: [ai-agent/README.md](ai-agent/README.md).

## Part 3: Survey follow-up script

Folder: [`survey-task/`](survey-task/)

| Brief asks for | Where |
|---|---|
| `summary.csv`: NPS, CSAT, count per support partner + overall | [output/summary.csv](survey-task/output/summary.csv) |
| `tickets.csv`: one row per response needing a ticket, with reason | [output/tickets.csv](survey-task/output/tickets.csv) |
| `sms_list.csv`: client ID, name, +61 mobile | [output/sms_list.csv](survey-task/output/sms_list.csv) |
| Data quality report | [output/data_quality_report.csv](survey-task/output/data_quality_report.csv) (also printed) |
| Dry run by default | Yes. `--send` refuses: no SMS provider connected |
| README with how to run and assumptions | [survey-task/README.md](survey-task/README.md) |

## Part 4: Get Started page and theme

Folder: [`theme/`](theme/)

| Brief asks for | Where |
|---|---|
| Lightweight custom theme, no page builder | [`theme/bloom/`](theme/bloom/), written from scratch |
| Hero (one H1, optimised image), intro, form, 4–5 FAQs, footer | [`page-get-started.php`](theme/bloom/page-get-started.php) |
| Title, meta description, headings, JSON-LD | [`functions.php`](theme/bloom/functions.php), [`page-get-started.php`](theme/bloom/page-get-started.php) |
| SEO-AEO.md (200 words max) | [SEO-AEO.md](theme/SEO-AEO.md), with examples from the live page in [SEO-AEO-examples.md](theme/SEO-AEO-examples.md) |
| Mobile screenshot and PageSpeed score | [theme/README.md](theme/README.md#mobile-screenshot) (screenshot done, score _to add_) |

Assumptions (address, hero image, phone link): [theme/README.md](theme/README.md).

---

## Quick start

```bash
# WordPress (Parts 1 and 4): upload the plugin and theme zips on cPanel, see SETUP.md
mkdir -p dist
git archive --format=zip -o dist/bloom-intake.zip HEAD bloom-intake
git archive --format=zip -o dist/bloom.zip HEAD:theme bloom

# Survey script (Part 3)
cd survey-task && python3 survey_followup.py

# AI assistant (Part 2)
cd ai-agent && GEMINI_API_KEY=... python3 agent.py
```

## Repo layout

```
bloom-intake/   Part 1: the fixed plugin, CHANGELOG, README
ai-agent/       Part 2: assistant, knowledge base, test questions and results
survey-task/    Part 3: script, input CSV, outputs
theme/          Part 4: Bloom theme, SEO-AEO.md
```
