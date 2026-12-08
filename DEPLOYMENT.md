# Shopyze — Production Deployment Checklist

Production: `https://ecommerce.aeworkspvtltd.com` (Hostinger / StackCP).
Tenant stores live at `https://<slug>.ecommerce.aeworkspvtltd.com`.

## 1. `.env` (server only, never commit)

| Key | Value | Why |
|---|---|---|
| `APP_ENV` | `production` | |
| `APP_DEBUG` | **`false`** | **Mandatory.** `true` renders full stack traces on any error page, exposing environment values such as DB credentials and `APP_KEY` to anyone. |
| `APP_URL` | `https://ecommerce.aeworkspvtltd.com` | Must be `https`. Generated URLs are then forced to https (`FORCE_HTTPS`, default on). |
| `CENTRAL_DOMAIN` | `ecommerce.aeworkspvtltd.com` | **Required.** Bare host, no scheme/port. Tenant creation refuses to run without it. |
| `SESSION_DOMAIN` | `null` | Keep host-only. A shared `.domain` cookie would share one session across all stores. |
| `SESSION_SECURE_COOKIE` | `true` | Session cookie is never sent over plain http. |
| `LOG_LEVEL` | `error` (or `warning`) | |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | Hostinger SMTP | `MAIL_MAILER=log` (the local default) sends nothing. Password-reset, welcome and order emails depend on this. |
| `CONTACT_EMAIL` | your support inbox | Receives the marketing contact form (falls back to `MAIL_FROM_ADDRESS`). |
| `QUEUE_CONNECTION` | `database` + cron worker (below), or `sync` | Welcome and order emails are queued; without a worker they are never sent. |

After **any** `.env` change: `php artisan optimize:clear && php artisan optimize`.

## 2. DNS + SSL for tenant subdomains

- [ ] Wildcard DNS: `*.ecommerce.aeworkspvtltd.com` → same server as `ecommerce.aeworkspvtltd.com`.
- [ ] Hosting: all `*.ecommerce.aeworkspvtltd.com` hosts served by this app (wildcard subdomain/alias pointing at the same document root).
- [ ] Wildcard SSL certificate covering `*.ecommerce.aeworkspvtltd.com` (Let's Encrypt wildcard needs DNS validation). Without it new stores load over http or show certificate errors, which breaks login.
- [ ] Document root = the app's `public/` directory.

## 3. Deploy commands

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build        # public/build is gitignored: build here, or build locally and upload public/build/
php artisan migrate --force    # adds password-reset token tables + remember_token columns
php artisan optimize           # config/route/view cache — safe now that routing is host-independent
```

## 4. Cron (hPanel / StackCP → Cron Jobs)

```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
* * * * * cd /path/to/app && php artisan queue:work --stop-when-empty --max-time=55 >> /dev/null 2>&1
```

`schedule:run` drives the hourly `subscriptions:expire`. The `queue:work` line is not needed if `QUEUE_CONNECTION=sync`.

## 5. Data check (one-off)

Tenants created while `CENTRAL_DOMAIN` was missing got a `slug.localhost` domain record:

```sql
SELECT id, tenant_id, domain FROM domains WHERE domain LIKE '%.localhost';
```

Such stores still resolve via the `<slug>.<CENTRAL_DOMAIN>` fallback. Update the rows to `<slug>.ecommerce.aeworkspvtltd.com` so links and the admin lists are correct.

## 6. Verify after deploy

- [ ] `https://ecommerce.aeworkspvtltd.com/does-not-exist` shows a plain 404 page, **no stack trace** (`APP_DEBUG=false`).
- [ ] Marketing header "Super Admin" goes to `https://ecommerce.aeworkspvtltd.com/admin/login`.
- [ ] Super-admin creates a test tenant → welcome email arrives → its `https://` link opens the store login → owner signs in → dashboard. No "Page Expired".
- [ ] If "Page Expired" still appears: browser DevTools → Network → the failing `POST /admin/login`. Check the request URL scheme (`https`), whether the `shopyze-session` cookie was sent, and the response `Set-Cookie`.
- [ ] "Forgot your password?" email arrives for the super-admin, a store admin and a customer.
- [ ] `php artisan schedule:list` shows `subscriptions:expire`.

## Known limitations (not production features yet)

- **Payments are simulated** (signup, subscription renewal, storefront checkout marks orders paid). Needs a real gateway integration.
- **Custom domains are auto-verified** with no DNS ownership check.
- Storefront About/FAQ/Returns/Privacy/Terms pages and the platform Privacy/Terms pages are sensible **default text**: have them reviewed, and merchant-editable page content is a future feature.
- The empty legacy `carts` / `cart_items` tables remain (their models were removed); drop them in a migration when convenient.
