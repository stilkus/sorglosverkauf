# Deployment checklist

## Google Analytics – not yet active

- [ ] **Google Analytics itself remains inactive because no Measurement ID was provided. Activation requires your `G-...` ID and the corresponding CSP changes in `.htaccess`. If you previously saved a cookie choice, open `Cookie-Einstellungen` to review the new warning.**
- [ ] Enter the Measurement ID in `assets/js/site-config.js` and keep `analytics_id` in the production configuration consistent with it.
- [ ] Extend CSP `script-src` with `https://www.googletagmanager.com`.
- [ ] Extend CSP `connect-src` with `https://*.google-analytics.com https://region1.google-analytics.com`.
- [ ] Review the Analytics account's retention settings and keep Datenschutz consistent with the active configuration.
- [ ] Test both consent choices: no Google requests before consent or after rejection, and Analytics only after explicit acceptance with an ID configured.

## Hostinger form deployment

- [ ] Do not upload the local test `api/config.php` over the production configuration.
- [ ] Configure authenticated Hostinger SMTP and keep `mail_from` identical to `smtp.user`.
- [ ] Upload the current `assets/js/app.js`, all updated HTML/PHP pages, `api/send.php`, `api/token.php`, `api/lib.php`, and `.htaccess`.
- [ ] Keep the `?v=20261220-1` asset URLs. Increment the version when CSS/JS changes are deployed. CSS/JS now revalidate after one hour instead of using one-year immutable caching.
- [ ] Purge Hostinger/CDN caches after deployment and hard-refresh once. An old request containing only `website` and no `pow_nonce` is intentionally rejected as `bot_client` with a reload instruction.
- [ ] Submit a test enquiry and inspect `data/leads/<reference>/mail-status.json` plus the business and customer inboxes.

## Search and indexing

- [ ] Verify that public regional pages and `sitemap.xml` return 200 while `/data/` and `/api/config.php` return 403.
- [ ] Submit `https://sorglosverkauf.de/sitemap.xml` in Google Search Console.
- [ ] Inspect the regional URLs before using them as Google Ads landing pages.
