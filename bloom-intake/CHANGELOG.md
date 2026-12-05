# Changelog — Bloom Intake Form

## 1.2.0

### Added

- **Settings page (Enquiries → Settings) for the HubSpot token and notify email.** Before, both could only be changed by editing `wp-config.php`, which a site owner on shared hosting may not be able to do safely. The token field never shows the saved token (only its last 4 characters) and is for administrators only. Values in `wp-config.php` or the environment still win over the page.
- **Test connection button.** Makes one read-only request to HubSpot and says in plain words what is wrong: wrong token (401), missing scope (403), rate limit (429), or the server can't reach HubSpot.
- **Notify email now defaults to the site admin email** instead of a placeholder address, so enquiry emails can't silently go nowhere on a new install.
- Uninstall removes the two new settings.

## 1.1.0

Ordered by severity, most serious first. Each line: what was wrong, why it mattered, what changed.

### Critical (security / data loss)

1. **Unauthenticated CSV export.** `?bloom_export=1` on any URL downloaded every enquiry with no login check, so anyone could take all client names, emails and phone numbers. Export now runs through `admin-post.php`, needs the `manage_options` capability and a nonce.
2. **HubSpot private app token hard-coded in the plugin.** Anyone with the code (or a backup, or the repo) could read and change the CRM. The token is now read from `BLOOM_HUBSPOT_TOKEN` in `wp-config.php` or the environment. **The old token must be revoked in HubSpot** because it has already been exposed.
3. **SQL injection in the form insert.** `$_POST` values were joined straight into the `INSERT`, so a visitor could read or damage the database. Now uses `$wpdb->insert()` with formats.
4. **SQL injection in the admin search.** `$_GET['s']` went straight into a `LIKE`. Now uses `$wpdb->prepare()` and `$wpdb->esc_like()`.
5. **Enquiry list visible to every logged-in user.** The menu used the `read` capability, so a subscriber could see client data. Now `manage_options` (changeable with the `bloom_intake_capability` filter), checked again inside the page.
6. **Stored XSS in the admin list.** Names, emails and phones were printed without escaping, so a script typed into the form would run in an admin's browser. All output is escaped (`esc_html`, `esc_attr`, `esc_url`).
7. **Reflected XSS on the thank-you message.** `$_GET['name']` was printed raw, so a crafted link could run script on the site. The message no longer uses anything from the URL.
8. **Enquiries lost when HubSpot failed** (client complaint). A failed HubSpot call ran `wp_die()`, which showed an error page with HubSpot's raw response and skipped the team email. Now the enquiry is saved, the team is emailed, the visitor sees the thank-you message, and HubSpot is synced in the background by WP-Cron, retried hourly up to 5 times. Status is shown in the admin list.
9. **Team stopped getting emails after the SMTP plugin was installed** (client complaint). The plugin used PHP `mail()`, which skips WordPress's mailer and any SMTP plugin. Now uses `wp_mail()`, and the email includes the enquiry details.
10. **Phone numbers stored as an integer** (client complaint). `int(11)` dropped the leading 0, overflowed `+61` numbers to `2147483647`, and cut numbers at the first space. The column is now `varchar(20)`, and numbers are validated and saved as `+61…`. The upgrade adds the 0 back where it was only dropped. Overflowed or cut-off rows can't be fixed locally, so they are flagged in the admin list; the original value is in HubSpot.
11. **No CSRF protection on the form.** Added a nonce. If it fails, the visitor's values are kept and they are asked to press Send again.
12. **No server-side validation.** Any value, including empty or made-up select options, was saved. Name, email, phone (Australian), postcode (4 digits), the select options and consent are now checked on the server.

### High (client-facing bugs, performance)

13. **Form appeared above the page heading** (client complaint). The shortcode used `echo`, so the form was printed before the content. It now returns its HTML through output buffering.
14. **Site slow on every page** (client complaint). `create_table()` ran `dbDelta()` (several schema queries) on every request. The table is now created on activation and only upgraded when the stored DB version changes.
15. **Old jQuery 1.12.4 loaded from a CDN on every page.** It was an extra request on every page, it duplicated WordPress's own jQuery and it has known XSS vulnerabilities. Removed; the small script left is plain JavaScript.
16. **CSS and JS loaded on every page, and `bloom-intake.js` did not exist (404 on every page).** Assets are registered once and only loaded on pages with the form. The script is deferred, and the CSS goes in the `<head>` so the form doesn't jump.
17. **Field named `name` clashed with WordPress.** `name` is a reserved query variable, so posting it (or `?name=` in the redirect) could make WordPress look for a post with that slug and show a 404. Fields are now `bloom[...]`.
18. **Unsafe redirect.** The redirect was built from `HTTP_REFERER` (which can be missing or spoofed) with `?sent=1` added even when there was already a query string. It also put the client's name in the URL, where it ends up in server and analytics logs. Now uses `wp_safe_redirect()` with `add_query_arg()`, a 303 status and no personal data.
19. **Consent box was not required.** Unticked enquiries were saved and sent to the CRM. Consent is now required, saved in a `consent` column and linked to its label.
20. **HubSpot "contact already exists" (409) for repeat enquirers.** The create endpoint fails if the email is already in HubSpot. Now uses the batch upsert endpoint matched on email. The full name was also sent as `firstname`; it is now split into first and last name, and the postcode is sent as `zip`.
21. **30-second blocking HubSpot call during the page request.** Moved to WP-Cron with a 10-second timeout.

### Medium (best practice, robustness)

22. **CSV injection in the export.** Cells starting with `=`, `+`, `-` or `@` could run as formulas in Excel. These cells now get a `'` prefix. A header row was added, rows are read in batches of 500, and `fputcsv` gets an explicit escape argument (needed on PHP 8.4).
23. **Admin list loaded every row at once.** Added pagination (50 a page). Search also covers email and phone.
24. **Function names not prefixed** (`create_table`, `handle_form`), so they could clash with other plugins or themes and cause a fatal error. Everything is now prefixed `bloom_intake_`.
25. **No direct-access guard.** Added `defined( 'ABSPATH' ) || exit;`.
26. **The table had no charset/collation.** Added `$wpdb->get_charset_collate()`, so names with accents or emoji are stored correctly.
27. **Submission handled on `init` for every request.** Moved to `template_redirect` (front end only). The form uses Post/Redirect/Get, so refreshing the page doesn't send it twice.
28. **Spam.** Added a hidden honeypot field.
29. **Accessibility for older visitors.** Labels are linked to their inputs, the inputs use the right types (`email`, `tel`), autocomplete is on, errors are shown next to each field with `aria-invalid` and `aria-describedby`, and touch targets are 48px with a visible focus outline.
30. **No cleanup.** The deactivation hook clears the cron jobs. `uninstall.php` removes the option and cron jobs, and only drops the enquiries table if `BLOOM_INTAKE_DELETE_DATA` is set (they are client records).
31. **Strings not translatable.** Text is wrapped in `__()`/`esc_html__()` with the `bloom-intake` text domain. Added plugin headers for `Requires PHP: 8.1` and `Requires at least: 6.4`.

### Feature

32. **Funding type only when Funding status = Approved.** The field is hidden unless the status is Approved (server-rendered, so there is no flash on load; JavaScript toggles it and disables it so it isn't submitted). The server ignores any funding type sent with another status, saves `NULL`, and requires a valid type when the status is Approved. Without JavaScript the field stays visible and the server rule still applies.
