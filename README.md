# Taurus CSP module #

### Main Features: ###

* Separate domain whitelist per CSP directive, so a domain is only added to the directives it is configured for

### Configuration ###

Stores > Configuration > Security > Content Security Policy > Whitelist

There is a textarea per CSP directive. One domain per line, wildcards allowed (E.g.: `*.google.com`).

| Field         | Config path                 |
|---------------|-----------------------------|
| `script-src`  | `csp/whitelist/script_src`  |
| `style-src`   | `csp/whitelist/style_src`   |
| `img-src`     | `csp/whitelist/img_src`     |
| `connect-src` | `csp/whitelist/connect_src` |
| `media-src`   | `csp/whitelist/media_src`   |
| `font-src`    | `csp/whitelist/font_src`    |
| `frame-src`   | `csp/whitelist/frame_src`   |
| `form-action` | `csp/whitelist/form_action` |

There are no default domains, every project is configured from scratch. The whitelist is cached in the config cache,
so flush the cache after a change.

### How to configure a project ###

1. Open the main frontend pages (home, category, product, cart, CMS pages) and go through the checkout.
2. Check the CSP errors and warnings in the browser console (`Refused to load ... because it violates the following Content Security Policy directive: "img-src ..."`).
3. Whitelist each domain only for the directive mentioned in the message. E.g. a Google Analytics script needs
   `*.googletagmanager.com` in `script-src` and `*.google-analytics.com` in `connect-src`, not in all directives.
4. Flush the cache and repeat until the console is clean.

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
Removing the fields doesn't reset values that were already saved, so check for overrides and remove them:

```
bin/magento config:show | grep csp/policies
```

```sql
DELETE FROM core_config_data WHERE path LIKE 'csp/policies/%';
```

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
