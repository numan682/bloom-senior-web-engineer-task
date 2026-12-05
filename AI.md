# AI use

**Tool:** Claude Code (Claude Opus 5.5) in VS Code, used for every part. The Part 2 assistant itself runs on Google Gemini (`gemini-3.5-flash`). Claude Code was used for reviewing the plugin, writing code and docs, setting up the local Docker WordPress, and testing.

**How I used it:** I gave it the brief and the test pack. It proposed the fixes and wrote the code. I then checked the code by running it rather than trusting it (see below), and went through every line so I can explain it.

## Where the AI got things wrong or missed something

1. **It invented a fact.** Its first draft of the Get Started page said a Care Adviser calls back "usually within one business day". That isn't in the knowledge base. On a page built to be quoted by AI search tools, a made-up promise is exactly what we must avoid. Removed.
2. **The privacy check missed the test case.** The first Medicare-number pattern only matched real Medicare numbers (first digit 2–6). Test question 9's made-up number starts with 1, so it would have been sent to the model. It now also catches any 10–11 digit number written after the word "Medicare".
3. **Mobile layout bug.** The hero grid stretched to the image's 800px width on a 390px phone, so the text ran off the screen. Fixed with `minmax(0, 1fr)`.
4. **It picked a retired model.** When I switched the agent to Gemini, it chose `gemini-2.5-flash`. That model was still listed by the API, but every call returned 404 ("no longer available to new users"), and the first test run returned nothing but fallback replies. Reading the raw error body showed the cause; now on `gemini-3.5-flash`.
5. **Local email testing failed silently.** `wp_mail()` returned false because WordPress's default sender `wordpress@localhost` is not a valid address. Fixed in the local-only mu-plugin.
6. **The privacy check blocked a real callback.** The Medicare pattern accepts an 11-digit number starting with 2–6, so a phone number typed as `+61491123456` was treated as a Medicare number: the visitor got the "don't share your Medicare number" reply and the callback never reached HubSpot. I found it by testing the chat myself with my own details. Phone numbers in `+61…` or `0…` format are now set aside before the check, and a real Medicare number in the same message is still removed.

## How I checked its output

- **Plugin:** ran it on a local WordPress 6 / PHP 8.3 / MySQL 8.4 in Docker and checked:
  - a valid enquiry; an invalid one (errors shown, values kept); a bad nonce; an SQL-injection attempt (stored as plain text); a `<script>` name (stripped);
  - the funding type is dropped unless the status is Approved;
  - the form shows below the heading, and CSS/JS load only on that page;
  - the email arrives in Mailpit through SMTP;
  - a HubSpot failure is recorded as `failed` instead of showing an error page;
  - upgrading from the original `int` phone column.
- **Survey script:** read every line of the data quality report against the CSV by hand.
- **Agent:** tested the safety checks offline on all 10 questions, then ran them on Gemini and judged every reply against `knowledge.md` by hand. One was partly wrong (Q10 claimed "daytime support", which isn't in the knowledge base); it's marked in `test_results.md` with the fix.
- `php -l` on every PHP file.

- **HubSpot:** ran the assistant with a real token. Test question 7 created Joan Kelly (`+61491570156`) in my HubSpot developer test account, and I checked the contact through HubSpot's search API.
