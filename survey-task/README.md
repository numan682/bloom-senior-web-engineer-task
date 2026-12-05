# Survey follow-up script

Python 3.9+, standard library only (no installs).

```bash
cd survey-task
python3 survey_followup.py                 # dry run (default): writes the CSVs, prints the SMS it would send
python3 survey_followup.py --today 2026-12-08
python3 survey_followup.py --send          # stops with an error: no SMS provider is connected, on purpose
```

Outputs go to `output/`:

| File | Contents |
|---|---|
| `summary.csv` | per support partner + `Overall`: responses, NPS, CSAT % scoring 4–5 (with the number of valid scores behind each) |
| `tickets.csv` | one row per response with NPS 0–6 or CSAT 1–2, with the reason and the client's comment |
| `sms_list.csv` | client ID, name, mobile in +61 format |
| `data_quality_report.csv` | every row dropped, changed, excluded or flagged, and why (also printed) |

## Assumptions

- **Today** is 1 December 2026 (`--today` to change).
- **Latest response** = latest `survey_sent_date` (the file has no response date); a tie goes to the higher `response_id`. Applies to C0020 and C0052. Tickets, the summary and SMS all use each client's latest row only, so an older complaint that has been replaced by a newer response doesn't create a ticket.
- **Exact duplicate rows** (same `response_id`, same data) are dropped. If a `response_id` repeated with *different* data, the first is kept and it is reported.
- **Summary counts completed responses only.** A response with a blank or invalid NPS still counts for CSAT and the other way round; `nps_responses` and `csat_responses` show the base for each.
- **Invalid scores** (NPS 11, NPS "N/A") are left out of that score, not guessed. CSAT "4.0" is read as 4.
- **`survey_completed = N` but with scores** (R1130): treated as completed, because the client clearly answered. They won't get a reminder.
- **Support partner and region** are trimmed and put in title case ("PRIYA NAIR", "ben archer", " Grace Liu").
- **Dates** in `31/10/2026` (day first, Australian) and `2026/11/06` are converted. Unknown formats exclude the row from SMS.
- **SMS opt-out:** Y/y/Yes/TRUE/1 = opted out. **Blank = not opted out** (no opt-out recorded). An unrecognised value is treated as opted out, to be safe.
- **Valid Australian mobile** = `04XXXXXXXX` after removing spaces and `+61`/`61`; a 9-digit number starting with 4 gets its missing 0 back. Landlines, blanks and short numbers are excluded.
- **"No SMS in the last 7 days":** excluded if the last SMS was 7 days ago or less (on or after 24 Nov). **"Sent at least 3 days ago":** sent on or before 28 Nov.
- **Shared mobiles:** several different clients have the same mobile number. They are different people, so they stay on the list, but they are flagged for a human to check before sending.
- **Names** are kept as written; NPS is rounded to 1 decimal place.

## Not done / next steps

- Unit tests for each rule (pytest), especially the date and phone edge cases.
- A real SMS provider behind `send_sms()`, with the API key from an environment variable, plus logging so `last_sms_sent_date` is updated after sending.
- Flag comments that don't match the score (R1048: NPS 10, "worst month we've had") for a human to review.
