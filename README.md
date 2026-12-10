# Taurus CSP module #

### Main Features: ###

* Separate domain whitelist per CSP directive, so a domain is only added to the directives it is configured for
* Endpoint that collects the CSP violations reported by browsers
* Admin grid with the reported domains, to whitelist them with one click

### Whitelist ###

System > Tools > CSP Whitelist

A list of domains per CSP directive (`script-src`, `style-src`, `img-src`, `connect-src`, `media-src`, `font-src`,
`frame-src`, `form-action`). Use "Add Domain" to add a custom domain, the "Delete" action to remove one.

* `https://www.google.com` allows only this domain (with this scheme)
* `www.google.com` allows this domain with any scheme
* `*.google.com` allows all subdomains, but not `google.com` itself

The whitelist is applied to the storefront only. There are no default domains, every project is configured from scratch.
The full page cache (and Varnish) stores the CSP header with each page, so it's marked as invalidated after every change.
Flush it to apply the change.

### Violation reports ###

System > Tools > CSP Reports

Browsers send every blocked request to the Report URI
(Stores > Configuration > Security > Content Security Policy (CSP) > Mode > Storefront Default / Admin Default > Report URI).
The module sets it to `/taurus_csp/report` by default for both. A path is sent to the domain of the page, so it works
for every store view domain and environment without extra configuration. If a project already saved a value
(an empty value also counts), tick "Use system value" to use the default.
The admin field validation is relaxed to allow a path (the core requires a full URL).

The grid shows one row per blocked domain and directive with the number of hits, the last blocked URL and the page
it was blocked on. Row actions:

* **Allow `https://www.google.com`**: whitelists the blocked domain with its scheme for the directive
* **Allow `*.google.com`**: whitelists all subdomains of the registrable domain for the directive
  (not shown if the blocked domain has no subdomain)
* **Delete**: removes the report (E.g. noise from a browser extension)

After a domain is whitelisted, all reports of the directive that it covers are removed.

Notes:

* Only http(s)/ws(s) domains are stored. Inline scripts/styles, `eval`, `data:`, `blob:` and browser extensions
  can't be whitelisted per domain and are ignored. Fix inline scripts in the templates instead.
* `script-src-elem`/`script-src-attr` and `style-src-elem`/`style-src-attr` violations are stored as `script-src` and
  `style-src`. Violations of other directives are ignored.
* Chromium browsers use the `Report-To` endpoint, which requires HTTPS. Locally (HTTP) use Firefox, or check the
  console as described below.
* The endpoint is public, so it stores at most 1000 reports and ignores bodies over 64 KB.

### How to configure a project ###

1. Check that the Report URI is set (see above). The default CSP mode on the storefront is "report only", so nothing
   is blocked yet.
2. Open the main frontend pages (home, category, product, cart, CMS pages) and go through the checkout, or let the
   reports come in from real visitors for a while.
3. Go through System > Tools > CSP Reports and allow the domains that are legitimate, each only for the reported
   directive. E.g. a Google Analytics script needs `*.googletagmanager.com` in `script-src` and
   `*.google-analytics.com` in `connect-src`, not in all directives. Delete the rest.
4. Flush the full page cache and repeat until no new reports come in.

Locally without HTTPS (Chromium) or without a Report URI, check the CSP errors and warnings in the browser console instead
(`Refused to load ... because it violates the following Content Security Policy directive: "img-src ..."`)
and add the domains under System > Tools > CSP Whitelist.

### Upgrading from 2.x ###

Version 3.0.0 moves the whitelist from Stores > Configuration > Security > Content Security Policy > Whitelist
(`csp/whitelist/*`) to System > Tools > CSP Whitelist. The old values are not migrated and are removed by the
`RemoveWhitelistConfig` data patch on `bin/magento setup:upgrade`. Note them down before upgrading and add them again,
or collect them again with the violation reports.

### Upgrading from 1.x ###

Version 2.0.0 replaces the single "Trusted Domains" field (`csp/whitelist/domains`) with a field per directive.
The old value is not copied into the new fields, since that would keep the CSP header as large as before.
It stays in `core_config_data` but is no longer used, so it can be used as a reference when configuring the new fields.
Remove it afterwards:

```sql
DELETE FROM core_config_data WHERE path = 'csp/whitelist/domains';
```

Version 2.0.0 also removes the inline script whitelisting (and the `yireo/magento2-csp-whitelist-inline-js` dependency).
It added a nonce to every inline script, including scripts injected through CMS content or the HTML head config,
which made the CSP on checkout useless. Inline scripts on pages that don't allow them (checkout) are now blocked unless
they are rendered with `$secureRenderer->renderTag()` (or `$hyvaCsp->registerInlineScript()` on Hyvä). Fix those
templates instead of allowing inline scripts. If the project requires `yireo/magento2-csp-whitelist-inline-js`
directly, remove it, since it does the same as the removed plugins:

```
composer remove yireo/magento2-csp-whitelist-inline-js
```

Version 2.0.0 also removes the "Policies" admin settings for checkout and admin order create
(`csp/policies/storefront_checkout_index_index/scripts/*` and `csp/policies/admin_sales_order_create_index/scripts/*`).
They allowed turning off the core CSP protection of these pages (inline scripts blocked) with one admin setting.
The values that were saved with these settings are removed by the `RemoveCspPolicyOverrides` data patch
on `bin/magento setup:upgrade`, so these pages use the core CSP policies again.

If a project really needs inline scripts on checkout temporarily, set it in `app/etc/config.php` (`bin/magento config:set`
refuses paths without an admin field):

```php
'system' => [
    'default' => [
        'csp' => [
            'policies' => [
                'storefront_checkout_index_index' => [
                    'scripts' => ['inline' => 1],
                ],
            ],
        ],
    ],
],
```
