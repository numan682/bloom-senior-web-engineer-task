# Setup: connecting everything

How to run each part and connect the outside services (Gemini, HubSpot, email).

- **Parts 1 and 4 (plugin and theme)** run on WordPress on shared cPanel hosting, at **https://dev.jhnuman.com**.
- **Parts 2 and 3 (AI assistant and survey script)** are Python scripts you run on your own computer. They don't need the server.

| What | Needed for | Required? |
|---|---|---|
| cPanel hosting with PHP 8.1+ | Parts 1 and 4 | Yes |
| Python 3.9+ on your computer | Parts 2 and 3 | Yes (no `pip install` needed) |
| Gemini API key | Part 2 | Yes for Part 2 |
| HubSpot private app token | Part 1 (form sync), Part 2 (callbacks) | No: without it, enquiries are still saved and emailed, and callbacks go to a local file |

**Keys never go in the code or in git.** WordPress reads them from the plugin's settings page (or `wp-config.php`); the Python scripts read them from environment variables or a git-ignored `ai-agent/.env` file.

---

## 1. WordPress on cPanel (Parts 1 and 4)

### Create the subdomain and install WordPress

1. **cPanel → Domains → Create a New Domain**: `dev.jhnuman.com`. Note its document root (for example `/home/USER/dev.jhnuman.com`).
2. **cPanel → SSL/TLS Status**: run **AutoSSL** so the subdomain has HTTPS.
3. **cPanel → MultiPHP Manager**: set `dev.jhnuman.com` to **PHP 8.1 or newer**.
4. Install WordPress on the subdomain with **WordPress Toolkit** or **Softaculous** (whichever your host has). Use a strong admin password: this site is public.
5. **Settings → Permalinks**: choose **Post name**.
6. **Settings → Reading**: tick **Discourage search engines from indexing this site**, so the dev copy doesn't compete with the real site in Google. (Untick it only while you run the Lighthouse test; see section 6.)

### Install the plugin and theme

Build the zips from the repo (only committed files, no `.DS_Store`):

```bash
mkdir -p dist
git archive --format=zip -o dist/bloom-intake.zip HEAD bloom-intake
git archive --format=zip -o dist/bloom.zip HEAD:theme bloom
```

Then in WordPress admin:

1. **Plugins → Add New → Upload Plugin** → `dist/bloom-intake.zip` → Install → **Activate**.
2. **Appearance → Themes → Add New → Upload Theme** → `dist/bloom.zip` → Install → **Activate**.

To update later: deactivate and delete the old version, then upload the new zip (or upload it and choose **Replace current with uploaded**).

### Create the Get Started page

1. **Pages → Add New**, title "Get started with Bloom Home Services", slug `get-started`.
2. **Template:** Get Started (in the page settings sidebar).
3. **Excerpt:** the meta description (one or two sentences).
4. **Custom field** `seo_title`: the `<title>` for the page. If you can't see custom fields, turn them on under the editor's **Preferences → Panels**.
5. Publish, then open https://dev.jhnuman.com/get-started/.

The `[bloom_intake]` form is already in the template. You don't need to add it to the page content.

### Plugin settings

**WordPress admin → Enquiries → Settings**:

- **HubSpot private app token**: paste the `pat-...` token (see section 2), **Save Changes**, then **Test connection**.
- **Send new enquiries to**: the email that receives new enquiries. Blank = the site admin email.

### Edit wp-config.php

**cPanel → File Manager** → open the subdomain's folder → right-click `wp-config.php` → **Edit**. Add this line **above** `/* That's all, stop editing! */`:

```php
define( 'DISABLE_WP_CRON', true );   // a real cron job runs it instead (next step)
```

Optional: you can put the token and email here instead of the settings page. These override the page, and keep the token out of the database (and its backups):

```php
define( 'BLOOM_HUBSPOT_TOKEN', 'pat-...' );
define( 'BLOOM_NOTIFY_EMAIL', 'you@jhnuman.com' );
```

### Set up a real cron job

The plugin sends enquiries to HubSpot in the background with WP-Cron. On a quiet dev site, WP-Cron only runs when someone visits, so syncs can be delayed. A real cron job fixes this.

**cPanel → Cron Jobs → Add New Cron Job**, every 5 minutes (`*/5 * * * *`), command:

```bash
wget -q -O - "https://dev.jhnuman.com/wp-cron.php?doing_wp_cron" >/dev/null 2>&1
```

(If your host doesn't allow `wget`, use `curl -s "https://dev.jhnuman.com/wp-cron.php?doing_wp_cron" >/dev/null 2>&1`.)

### Email (SMTP)

The plugin sends with `wp_mail()`, so it uses whatever mail setup WordPress has. Shared hosting `mail()` often lands in spam, so use SMTP:

1. **cPanel → Email Accounts → Create**: for example `wordpress@jhnuman.com`.
2. In WordPress, install an SMTP plugin (**WP Mail SMTP** or **FluentSMTP**), choose "Other SMTP", and enter:
   - Host: `mail.jhnuman.com` (cPanel shows the exact name under **Email Accounts → Connect Devices**)
   - Port `465`, encryption **SSL**
   - Username: the full email address. Password: its password.
   - From email: the same address.
3. Send the SMTP plugin's test email, then submit the form and check the inbox set under **Enquiries → Settings**.

### Page caching

Many cPanel hosts run **LiteSpeed Cache**. Exclude `/get-started/` from page caching (**LiteSpeed Cache → Cache → Excludes → Do Not Cache URIs**). Otherwise visitors can get a cached form whose security nonce has expired, and the form will ask them to press Send again.

---

## 2. HubSpot (Parts 1 and 2)

### Get a token

1. Create a free **HubSpot developer account** at https://developers.hubspot.com, then create a **developer test account** from it (Test accounts → Create).
2. Log in to the test account. Go to **Settings (gear icon) → Integrations → Private Apps** (newer portals call these **Legacy Apps**, under Development).
3. **Create a private app** named "Bloom website".
4. On the **Scopes** tab, tick:
   - `crm.objects.contacts.read`
   - `crm.objects.contacts.write`
5. Create the app and copy the **access token**. It starts with `pat-`.

Treat the token like a password. If it is ever pasted into code, chat or a commit, **rotate it** on the same screen.

### Connect the WordPress plugin (Part 1)

**Enquiries → Settings** → paste the token → **Save Changes** → **Test connection**. A green "Connected to HubSpot" means it works. (Or put it in `wp-config.php` as `BLOOM_HUBSPOT_TOKEN`; see section 1.)

**How it syncs:** the enquiry is saved first and the team is emailed. Then the cron job sends it to HubSpot (create or update, matched on **email**). If HubSpot fails, it retries hourly, up to 5 times. The **Enquiries** admin list shows each enquiry's HubSpot status (`pending`, `synced`, `failed`). Hover over `failed` to see the error.

**Check it worked:** submit the form, wait up to 5 minutes for the cron job, then look in HubSpot → **Contacts**.

### Connect the AI assistant (Part 2)

```bash
export HUBSPOT_TOKEN=pat-...
```

or put `HUBSPOT_TOKEN=pat-...` in `ai-agent/.env`.

The assistant **searches HubSpot by phone number**, updates that contact if found, or creates a new one. The best time to call goes in the contact's `message` property. It matches on phone, not email, because the assistant only asks for name, phone and best time.

Without `HUBSPOT_TOKEN`, callbacks are written to `ai-agent/callbacks_mock.jsonl` instead (mock mode). If HubSpot is set but fails, the request is saved to `ai-agent/callbacks_failed.jsonl` and the visitor is asked to phone.

---

## 3. Gemini API key (Part 2)

1. Go to https://aistudio.google.com/apikey and sign in with a Google account.
2. **Create API key** and copy it.
3. On your computer:

Put the keys in a `.env` file (easiest):

```bash
cd ai-agent
cp .env.example .env      # then open .env and fill in GEMINI_API_KEY and HUBSPOT_TOKEN
python3 agent.py          # chat in the terminal
```

`.env` is in `.gitignore`, so the keys are never committed. You can also `export` them in the terminal (this wins over `.env`), or just run `python3 agent.py`: if a key is missing, it asks for it, with the typing hidden. Press Enter at the HubSpot question to skip HubSpot.

**Careful:** `python3 agent.py --test` runs all 10 questions and **rewrites `test_results.md`**, replacing the written verdicts with `_TODO_`. Use the normal chat to try single questions.

Optional: `export GEMINI_MODEL=...` to use a different Gemini model (default `gemini-3.5-flash`).

The key is sent in a request header (`x-goog-api-key`), not in the URL, so it doesn't show up in logs.

On Windows, use the `.env` file, or `$env:GEMINI_API_KEY="..."` in PowerShell instead of `export`.

---

## 4. Survey script (Part 3)

Runs on your computer. No keys needed, and it never sends a real SMS.

```bash
cd survey-task
python3 survey_followup.py                    # dry run (default): writes the CSVs, prints the SMS it would send
python3 survey_followup.py --today 2026-12-08 # pretend today is another date
python3 survey_followup.py --send             # stops with an error on purpose: no SMS provider is connected
```

Outputs go to `survey-task/output/`. Details and assumptions: [survey-task/README.md](survey-task/README.md).

---

## 5. Test the form (Part 1)

On https://dev.jhnuman.com/get-started/:

1. Submit a valid enquiry: thank-you message shows, email arrives, enquiry appears under **Enquiries**, then in HubSpot after the cron job.
2. Submit with a bad phone or missing consent: errors show, the values you typed are kept.
3. Change **Funding status**: **Funding type** appears only for "Approved". If it is sent with another status, the server drops it.
4. **Enquiries → Export CSV** works for an admin. Logged out, `https://dev.jhnuman.com/wp-admin/admin-post.php?action=bloom_intake_export` does not export.

---

## 6. PageSpeed / Lighthouse score (Part 4)

The site is public, so PageSpeed Insights works:

1. **Settings → Reading**: untick "Discourage search engines" (otherwise the SEO score drops for `noindex`).
2. Run https://pagespeed.web.dev/ on `https://dev.jhnuman.com/get-started/`, **Mobile** tab. Screenshot the result.
3. Tick "Discourage search engines" again.

For a mobile screenshot of the page: Chrome DevTools → device toolbar → iPhone, or take it on your phone.

---

## Troubleshooting

| Problem | Fix |
|---|---|
| Plugin upload: "The link you followed has expired" | The host's upload limit is too low. Raise `upload_max_filesize` and `post_max_size` in **cPanel → MultiPHP INI Editor**, or upload the folder to `wp-content/plugins/` with File Manager and extract it |
| White screen or 500 error after activating | Check the PHP version is 8.1+ (MultiPHP Manager), then read `error_log` in the site folder |
| Form says "something went wrong", or asks to press Send again | The page is cached. Exclude `/get-started/` from LiteSpeed (or other) page cache |
| No enquiry email | Check the SMTP plugin's test email, and the spam folder. Check the address under **Enquiries → Settings** |
| HubSpot status stays `pending` | The cron job isn't running. Check **cPanel → Cron Jobs**, and that `DISABLE_WP_CRON` is only set if the cron job exists |
| HubSpot status `failed` | Hover the status for the error, and press **Test connection** under **Enquiries → Settings**. `401` = wrong token, `403` = missing scope |
| Settings page says the token is "Set in wp-config.php" | A `BLOOM_HUBSPOT_TOKEN` line in `wp-config.php` overrides the page. Remove it there to manage the token from the page |
| Assistant only gives "please call us" replies | The Gemini call failed. Check `GEMINI_API_KEY` in `ai-agent/.env` (or the terminal) and the model name |
