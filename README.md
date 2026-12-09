# Taurus CSP module #

### Main Features: ###

* Separate domain whitelist per CSP directive, so a domain is only added to the directives it is configured for
* Whitelists inline scripts in block HTML and in the page head, instead of the `Yireo_CspWhitelistInlineJs` plugin (disabled in `etc/frontend/di.xml`)
* Uses its own `Taurus\Csp\Util\ScriptFinder`, so it works with `yireo/magento2-csp-whitelist-inline-js` 0.1.x, which removed its `ScriptFinder` class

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
