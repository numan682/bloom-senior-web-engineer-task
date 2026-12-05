# Bloom Intake Form (plugin)

Shortcode: `[bloom_intake]`, placed on the "Get Started" page. See `CHANGELOG.md` for every fix.

## Setup

Go to **Enquiries → Settings** in WordPress admin:

- **HubSpot private app token** (`pat-...`), with scopes `crm.objects.contacts.read` and `crm.objects.contacts.write`. Press **Test connection** to check it.
- **Send new enquiries to**: the team's email. Blank means the site admin email.

Or set them in `wp-config.php`, which overrides the settings page (safer for the token, because it stays out of the database and database backups):

```php
define( 'BLOOM_HUBSPOT_TOKEN', 'pat-...' );
define( 'BLOOM_NOTIFY_EMAIL', 'intake@yourdomain.com.au' );
```

The token can also come from a `BLOOM_HUBSPOT_TOKEN` environment variable. If no token is set, enquiries are still saved and emailed, and they sync once it is.

**WP-Cron:** HubSpot sync runs in WP-Cron. On a low-traffic site, set a real cron job to call `wp-cron.php` (and `DISABLE_WP_CRON`) so syncs aren't delayed.

**Page caching:** exclude the Get Started page from full-page caching, or cache it for less than 12 hours, so the form nonce stays valid.

## Decisions I made

- **Who can see enquiries:** `manage_options` (administrators). Use the `bloom_intake_capability` filter to let editors see them.
- **Email is required:** HubSpot matches contacts on email, so without it repeat enquiries would create duplicates.
- **Funding type is required when Approved:** an approved client who doesn't say how they're funded isn't useful to the Care Adviser.
- **Postcode is optional**, but must be 4 digits if entered.
- **Phone:** Australian mobiles and landlines only, stored as `+61…`. 1300/1800 numbers aren't accepted for a client's own number.
- **Stored select values stay as English labels**, which match what 1.0 saved, so old and new rows look the same.
- **Uninstall keeps the data** unless `BLOOM_INTAKE_DELETE_DATA` is defined. The settings (token, email) are always removed on uninstall.
- **Token on the settings page:** never printed back into the page (only the last 4 characters), and a blank field keeps the saved token. Only administrators can see the page, even if the enquiry list is opened to editors.
- **Existing rows** are marked `legacy` on upgrade so they aren't sent to HubSpot again.

## Client complaints and fixes

| Complaint | Cause | Fix (CHANGELOG #) |
|---|---|---|
| Form appears above the heading | Shortcode used `echo` | 13 |
| Phone numbers look wrong | `int(11)` column | 10 |
| Site slow on every page | `dbDelta` on every request, jQuery CDN, a 404 JS file on every page | 14, 15, 16 |
| No emails after SMTP plugin | `mail()` instead of `wp_mail()` | 9 |
| HubSpot outage: error page and lost enquiry | `wp_die()` on HubSpot failure | 8 |

## Not done yet (next steps)

- Rate limiting per IP, as well as the honeypot.
- A "Retry now" button for failed HubSpot syncs.
- Send funding status, type and call time to HubSpot custom properties (they need to be created in the portal first).
- Automated tests (PHPUnit with the WordPress test suite).
- A data retention policy: how long enquiries are kept.
