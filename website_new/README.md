# Sorglosverkauf – standalone test website with KBA 2026 data

This folder is a standalone copy of the website. The original site outside this folder is unchanged.

## New vehicle search data

- Official source: Kraftfahrt-Bundesamt (KBA), **FZ Hersteller Handelsnamen Kfz**.
- Reference date: **1 January 2026**.
- 63,260 HSN/TSN records and 1,654 per-HSN runtime files.
- Only HSN, TSN, manufacturer brand, and trade/model name are used for vehicle records.
- The API continues to load only the requested HSN file rather than downloading the complete multi-megabyte JSON file in the browser.
- `data/brands.json` was rebuilt against the new 2026 manufacturer index.

Dataset: https://data.gov.de/suche/daten/fz-hersteller-handelsnamen-kfz?ids=c1e3a0b6-0d34-4e99-8181-91bdfb639208

Licence: **Datenlizenz Deutschland – Namensnennung – Version 2.0** (`dl-de/by-2-0`): https://www.govdata.de/dl-de/by-2-0

The required source attribution and modification notice are accessible through **Impressum & Nachweise** and are also documented in `LICENSES.md`.

## Service-area landing pages

The site includes a regional hub at `/autoankauf-nuernberg-umgebung/` and city pages for Fürth, Erlangen, Schwabach, Herzogenaurach, Forchheim, and Roth. The pages use local registration guidance and official information links rather than invented branch addresses, reviews, or response promises. Each completed page has a self-canonical, breadcrumbs, Service structured data, unique visible content, and a sitemap entry.

The homepage contact facts and map are intentionally omitted. The real Nürnberg business address remains in Impressum and structured data. City pages link to the main enquiry form instead of duplicating the wizard.

## Built-in bot protection

The enquiry form uses no external CAPTCHA or tracking service. Protection is provided by a session CSRF token, a session-specific honeypot, mandatory timing checks, a small browser proof-of-work challenge, token-request limits, submission burst limits, and atomic file locking for the IP rate limiter.

Production defaults are documented in `api/config.example.php`. The most important values are `rate_send_per_hour`, `rate_send_per_10min`, `rate_send_min_interval`, `rate_token_per_10min`, `bot_min_token_age`, and `pow_difficulty`. The local test configuration intentionally uses lower proof-of-work difficulty.

## Local test

A safe local-only `api/config.php` is included for testing. It uses reserved `.test` email addresses and contains no credentials. Replace it with the production SMTP configuration before deployment.

From this folder, with PHP 8 and the required extensions enabled:

```bash
php -S 127.0.0.1:18089 tools/dev-router.php
```

Open:

- Homepage: http://127.0.0.1:18089/
- Example lookup: http://127.0.0.1:18089/api/hsn-tsn.php?action=lookup&hsn=0603&tsn=AZS
- Top brands: http://127.0.0.1:18089/api/hsn-tsn.php?action=top-brands

The local PHP installation used during setup required the extensions to be enabled explicitly for the server process (`mbstring`, `fileinfo`, `openssl`, `curl`, and `gd`).

## Hostinger email delivery

A successful form response means the lead was saved. It does not, by itself, prove that either email was delivered. If the business notification fails, the success view now shows an additional warning.

For Hostinger Web/Cloud hosting, create or use a real domain mailbox and configure `api/config.php` as follows:

```php
'notify_email' => 'sorglosverkauf@gmail.com',
'mail_from' => 'info@sorglosverkauf.de',
'smtp' => [
    'enabled' => true,
    'host' => 'smtp.hostinger.com',
    'port' => 465,
    'secure' => 'ssl',
    'auth' => true,
    'user' => 'info@sorglosverkauf.de',
    'pass' => 'YOUR_HOSTINGER_MAILBOX_PASSWORD',
],
```

`mail_from` and `smtp.user` must match the authenticated Hostinger mailbox. The Gmail address is only the recipient; Gmail SMTP credentials are not required. Hostinger also supports STARTTLS on port 587 (`secure => tls`) if SSL/465 is unavailable.

Each lead now contains `mail-status.json` with `business_sent` and `confirmation_sent`. SMTP errors are written to the PHP error log. For the unauthenticated `mail()` fallback, Hostinger documents a sendmail log at `/home/<account>/.logs/exim.log` and limits of 10 messages per minute and 100 per day. Authenticated SMTP is therefore recommended.

If SMTP reports success but Gmail does not show the message, check Gmail spam and the domain's SPF, DKIM, and DMARC configuration.

## Google Analytics consent

Every cookie banner explicitly warns about Google Analytics cookies and possible transfers to Google. Google Analytics is loaded only after consent and only when `analyticsId` is configured in `assets/js/site-config.js`. The privacy page documents the necessary session cookie, Google as provider, consent as legal basis, possible third-country transfers, and withdrawal through Cookie-Einstellungen.

A Measurement ID is intentionally not configured in the test copy. Accepting analytics therefore sets no Analytics cookies. To activate it, add the `G-...` ID and extend the Content Security Policy in `.htaccess` for `https://www.googletagmanager.com` and the Google Analytics connection endpoints. Keep `analyticsId` empty to prevent all Google Analytics requests even after consent.

## Public access and protected data

The root `.htaccess` applies recursively to the homepage, regional pages, and all directories. Directory browsing is disabled. Raw lead data, rate-limit files, configuration files, PHP libraries, tools, documentation, Markdown files, and internal logo-mapping JSON files are denied. The public HTML pages, stylesheets, fonts, logos, `robots.txt`, and `sitemap.xml` remain accessible for visitors and search engines. API endpoints required by the website remain available but carry `noindex, nofollow` and use application rate limits.

The sitemap contains the homepage, all seven regional pages, Datenschutz, and Impressum. Do not place `KBA_new`, backups, or other raw source files in the public document root. Allowing public pages to be crawled while guaranteeing that nobody can scrape their visible HTML is not technically possible; the protected paths are intended for private/server-side data.

## Deployment

Serve this folder as its own document root. Do not upload it as a publicly accessible subdirectory of the existing production site. Replace the local test configuration, test the form and mail delivery, and keep `data/`, `tools/`, and configuration files blocked as configured in `.htaccess`.
