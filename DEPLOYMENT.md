# GetShopyze — Production Deployment Checklist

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

> **The order matters: maintenance mode, backup, new code, build, migrations, back online.** New code on the old database answers every page of every store with an error 500 (the storefront reads tables that the migrations create). In maintenance mode visitors get a short "Service Unavailable" page (503) instead, and search engines come back later.

On the server, from the app folder:

1. **Maintenance mode.**

   ```bash
   php artisan down --render=errors::503 --retry=60
   ```

2. **Back up the database**, every time there are new migrations. Do it now, while nobody can place an order. `2026_12_29_000006_create_shared_sales_tables` copies the theme prices and purchases to new tables and then **drops the old ones** (`theme_listings`, `theme_purchases`), and MySQL can't undo half a migration. Fill in the names from `.env`; it asks for the password:

   ```bash
   mysqldump --single-transaction --no-tablespaces -h <DB_HOST> -u <DB_USERNAME> -p <DB_DATABASE> > ~/backup-$(date +%F-%H%M).sql
   ls -lh ~/backup-*.sql                                    # not empty
   tail -n 1 "$(ls -t ~/backup-*.sql | head -n 1)"          # says "Dump completed"
   ```

   Keep it outside the app folder: it holds customers' details. Without SSH, export the database in phpMyAdmin. If the code is uploaded rather than pulled, also keep a copy of the old code.

3. **New code, build, migrations, back online.**

   ```bash
   bash deploy.sh
   ```

   With git it fetches the new code itself (don't run `git pull` first). Without git, upload the code now, after steps 1 and 2, and then run it. It ends with `php artisan up`, only when everything before that worked.

**The first deploy with this script:** the `deploy.sh` still on the server is the old one, which doesn't fetch the code or end maintenance mode. After steps 1 and 2 run `git pull --ff-only` (or upload), and then `bash deploy.sh`.

**If it stops halfway**, the site stays in maintenance mode on purpose. Fix what it says and run `bash deploy.sh` again. To go back instead: put the old code back, restore the backup (`mysql -h <DB_HOST> -u <DB_USERNAME> -p <DB_DATABASE> < ~/backup-....sql`), run `composer install --no-dev --optimize-autoloader`, build, `php artisan optimize:clear && php artisan optimize`, and `php artisan up`.

While the site is down no scheduled task or queued email runs, and payment webhooks are refused; all of it catches up afterwards (`payments:check` asks about payments whose webhook was missed).

> **MANDATORY on every deploy: build the front-end assets.** Run `npm run build` after every deploy, however small the change. A deploy is not complete until `php artisan assets:verify` prints "Front-end assets OK".
>
> `public/build` is gitignored, so pulling or uploading code never updates it. A stale build makes pages that use a newer asset return 500 with "Unable to locate file in Vite manifest". This happened in production with `resources/js/editor.js`, breaking Pages → Add, Blog → Add/Edit and Sections → Add/Edit.
>
> `deploy.sh` does this. If the server has no Node/npm, run `npm ci && npm run build` locally on the same code and upload the **whole** `public/build/` folder after step 2, then run `bash deploy.sh`.

What `deploy.sh` runs, and the few commands needed only once:

```bash
php artisan down --render=errors::503 --retry=60   # FIRST, before the new code
git fetch && git merge --ff-only @{upstream}       # or upload the code
composer install --no-dev --optimize-autoloader
npm ci && npm run build        # MANDATORY every deploy (or build locally and upload all of public/build/)
php artisan assets:verify      # MANDATORY: fails if public/build is missing or older than the code
php artisan migrate --force    # AFTER the backup. Adds password-reset token tables, remember_token columns, custom-domain
                               # verification columns (run the custom-domain check in section 5 FIRST)
php artisan storage:link       # once per server: public/storage -> storage/app/public (see below)
php artisan pages:seed-defaults   # once, after the migration that adds CMS pages (see below)
php artisan nav:seed-defaults     # once, after the migration that adds menus (see below)
php artisan optimize:clear && php artisan optimize   # config/route/view cache — safe now that routing is host-independent
php artisan up                 # LAST
```

**Phase 13 migrations** (`2026_12_29_000007` to `000014`) only add columns and tables, and existing stores look the same after them. New since then:

- **Staff invitations** are queued emails, like the order emails: they need the mail settings (section 1) and the cron worker (section 4). The owner can also copy the invitation link from Store admin → Staff.
- **Header and footer in the page builder.** A store has rows for them (`storefront_sections.region`) only after its owner publishes a change. Rolling back `000014` deletes those rows, and the store shows the standard header and footer again.

**Phase 14 migrations** (`2026_12_29_000015` to `000022` and `2026_12_30_000001` to `000003`) only add columns and tables, except `2026_12_30_000002`, which removes one foreign key. Existing stores look the same after them. New since then:

- **Staff keep access to everything they had**, and also get the new screens. An owner narrows it per person under Store admin → Staff.
- **Email campaigns** (Store admin → Campaigns) go out through the queue, one email per customer: they need the mail settings (section 1) and the cron worker (section 4). A store can start three in 24 hours. All stores share one mail account, so check how many emails per hour and day your mail host allows before you promote this feature.
- **Reminders for abandoned checkouts** are sent by the store. Only the first one can go out by itself, an hour after the shopper left (`checkouts:remind`), in stores that turn this on under Settings → General; it is off everywhere at first. The data is deleted after 90 days (`checkouts:prune`).
- **The shopper's currency by country** works only when the site is behind Cloudflare with IP Geolocation on (it reads the `CF-IPCountry` header). Without it shoppers choose the currency themselves. Orders are always in the store's own currency.
- **Bookings** use the store's time zone (Store admin → Bookings → Opening hours). Until the owner saves it, it is guessed from the store's currency.

**Phase 15 migrations** (`2026_12_31_000001` to `000009`). **Back up the database first:** `000001` moves the stock of products and variants into `stock_levels` and then drops the old `stock_qty` columns. `000008` writes down since when each order has its status. The others only add columns and tables, and existing stores look the same after them. New since then:

- **Stock per location.** Every store gets one location that holds all its stock. Only the default location is for sale.
- **Cancelled orders put their goods back in stock.** Orders cancelled before this deploy are left as they are.
- **Shoppers can pay online**, at the store's own Safepay account. The owner enters the keys under Store admin → Settings → Payments, which also shows the webhook address to add in Safepay. With sandbox keys only signed-in staff see the choice at checkout. The keys are stored encrypted with `APP_KEY`: with another key they can't be read and have to be entered again. `orders:check-payments` asks Safepay about open payments every ten minutes, and cancels an order that was not paid within two hours.
- **Subscriptions, automations and webhooks need both cron lines** (section 4): `reorders:remind`, `automations:run`, and the queue for the emails and webhooks themselves. All stores share one mail account: check how many emails your mail host allows.
- **Custom Webhook** makes requests from this server to addresses that store owners give. It refuses private addresses. If the server has services on its own *public* address that trust it, close them.
- **Signup no longer asks for an address.** It is made from the store's name, and the owner changes it under Store admin → Settings → Store address. This needs the wildcard DNS record and certificate for `*.<CENTRAL_DOMAIN>` (section 1 and 2), as before. An old address leads to the new one and stays reserved for the store.
- **Owners add their own domain themselves**, on plans that include one. When its DNS is verified, a support ticket "Set up <domain>" arrives under Super admin → Support Tickets: do steps 4 to 6 of section 7, then answer it.

**Phase 17 migrations** (`2027_01_01_000001` to `000009`) only add columns, tables and indexes. `000001` also notes on each older order which coupon it used, and `000003` replaces an index of `company_prices`. Existing stores look the same after them, and their storefront stays in English.

**Phase 18 migrations** (`2027_01_02_000001` to `000003`) only add columns to `tenants`, and existing stores look the same after them. New since then:

- **Owners can add their own CSS and JavaScript** to their storefront (Store admin → Appearance → Custom Code). The dashboard is on the store's own address, so a script there runs with the rights of an owner who visits their storefront while signed in. That is why only owners can write it, never staff. If a store reports a broken page, look there first (`tenants.custom_js`, `custom_css`).
- **The "Custom HTML" block** runs in a sandboxed frame. If you add a `Content-Security-Policy` header to the server, allow inline styles and scripts, and frames from `maps.google.com` and `www.google.com` for the map block.
- **New stores choose a theme at the first sign-in** and get a setup guide on the dashboard. Stores that exist already are not asked, and can open the guide from their dashboard.
- **Six new themes are free** until you give them a price under Super-admin → Themes.

**Phase 19 migration** (`2027_01_03_000001`) adds the `organizations` table and one column each to `tenants`, `plans` and `subscriptions`. Existing stores stay as they are. It lets one owner have up to 10 stores:

- **Check which plans allow it.** The migration turns it on for plans with "Enterprise" in their name. For any other plan: Super-admin → Plans → Edit → *More Stores for the Same Owner*.
- **The discount** for each store after the first is under Super-admin → Plans (20% to begin with). A new store keeps the discount of the day it was added; changing the setting later changes only stores added after that.
- **Owners see "Add a Store"** once one of their stores has such a plan, is active and is marked *Paid plan*. A new store starts with the normal free trial, then you activate it like any other.
- **Record payments per store**, also when an owner pays for all of them at once: Super-admin → Subscriptions → Manage shows what to receive after the discount. The owner sees all stores and the total on their Billing page.
- **When the first store is deleted**, or moves to a plan without this, the owner's oldest other store becomes the first one and loses its discount. A former first store that is still there gets the discount for extra stores instead. When only one store is left, it becomes an ordinary store at the full price.
- **Stores that were signed up separately can't be joined** to each other yet.
- Each store keeps its own address and its own sign-in, and the owner is signed in on the way from one to the other. This needs `SESSION_DOMAIN` to stay `null` and a cache that all requests share (`CACHE_STORE=database` or `redis`, not `array`).

**`storage:link` is required.** Uploaded logos, banners and favicons are saved under `storage/app/public/uploads/<store id>/` and served from `/storage/...`. That URL only works through the `public/storage` link. The link is gitignored, so it is never part of a deploy and must be created on the server once:

- Check: `ls -la public/storage` should show `storage -> .../storage/app/public`.
- If `storage:link` fails because `symlink()` is disabled, create the link over SSH instead: `cd public && ln -s ../storage/app/public storage`.
- If the hosting document root is a separate `public_html/` folder rather than the app's `public/`, the link must be at `public_html/storage`.

Without the link, every uploaded image returns 404, while images given as URLs keep working.

**`pages:seed-defaults` (one-time backfill).** Store pages (About, FAQ, Returns, Privacy, Terms) are now editable database records instead of fixed templates. New stores get them when they are created. **Existing stores have none until this command runs**, and until then their footer links to `/pages/about`, `/pages/returns` and so on return 404.

- Run it once right after `migrate`.
- It prints one line per store.
- It is safe to re-run: it only creates pages a store is missing and never changes pages an owner has edited.
- To limit it to some stores: `--tenant=<id or slug>` (repeatable).

**`nav:seed-defaults` (one-time backfill).** The storefront header and its menu drawer now show the store's own **Navigation** menu, which the owner curates under Store admin → Navigation. **Until this command runs, existing stores' headers show no links.**

- For each store without a header menu, it creates one matching the old automatic header: "All Products", then every top-level category by name, with its sub-categories as a dropdown.
- Categories created afterwards are **not** added automatically.
- It is safe to re-run: stores that already have a header menu are skipped, including one the owner emptied on purpose.
- `--tenant=<id or slug>` limits it to some stores.

**Media library uploads.** Store admin → Media Library accepts JPG, PNG, GIF and WebP images of up to 5 MB each, and up to 20 files at a time. Files go to `storage/app/public/uploads/<store id>/library/`, so they also depend on `storage:link`. PHP's limits must allow this, or larger files fail before Laravel sees them:

- `upload_max_filesize` must be at least `5M`.
- `post_max_size` must be at least `5M`, or about `100M` to allow a full batch of 20.
- `max_file_uploads` must be at least `20`.

**Product videos.** An owner can upload a video of up to 30 MB (MP4 or WebM) for a product. For that, `upload_max_filesize` must be at least `30M` and `post_max_size` at least `35M`. With lower limits the form asks for smaller files, as small as PHP takes. The files go to `storage/app/public/uploads/<store id>/videos/`.

On shared hosting these are in hPanel → Advanced → PHP Configuration. SVG is deliberately not accepted, because an SVG can carry script.

**Store currency.** The migration gives every existing store the currency USD ($), which is what all storefronts showed before, and records USD on every existing order. A store owner changes it under Store admin → Settings → Currency. Changing it does not convert prices: the owner re-enters prices in the new currency. Orders keep the currency they were placed in. To offer another currency, add one line to `App\Support\Currency::CURRENCIES`.

**Category URLs.** Category pages moved from `/?category=<id>` to `/category/<slug>`. The migration gives every existing category a slug made from its name and unique within its store, so "Shoes" becomes `shoes`, and a second "Shoes" in the same store becomes `shoes-2`. Old `/?category=<id>` links, such as bookmarks and search results, return a permanent (301) redirect to the new URL, so nothing breaks on deploy. Owners can edit a category's URL under Store admin → Categories. Renaming a category keeps its URL. Changing the URL itself breaks links to the old one, as with pages.

## 4. Cron (hPanel / StackCP → Cron Jobs)

```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
* * * * * cd /path/to/app && php artisan queue:work --stop-when-empty --max-time=55 >> /dev/null 2>&1
```

`schedule:run` drives the hourly `subscriptions:expire`, and `payments:check` every ten minutes, which asks the payment gateway about purchases of themes and plugins still pending. Once a day (04:00 UTC) `payments:check --paid` asks about the paid ones of the last 100 days, to find refunds made in the gateway's dashboard whose webhook never arrived. At 03:30 UTC `checkouts:prune` deletes abandoned checkouts older than 90 days. `orders:check-payments` does the same for shoppers' payments every ten minutes, and `checkouts:remind` sends the first reminders of abandoned checkouts every ten minutes. Once a day `model:prune` deletes the list of webhooks sent more than 30 days ago (03:40), `reorders:remind` emails customers whose next order of a subscription product is due (06:00), `automations:run` does what stores' automations do some days later (07:00; those that act at once need no cron line), and `reviews:ask` asks customers for a review in stores that turned this on (08:00).

The `queue:work` line is not needed if `QUEUE_CONNECTION=sync`, but then failed webhooks are not tried again.

## 5. Data check (one-off)

Tenants created while `CENTRAL_DOMAIN` was missing got a `slug.localhost` domain record:

```sql
SELECT id, tenant_id, domain FROM domains WHERE domain LIKE '%.localhost';
```

Such stores still resolve via the `<slug>.<CENTRAL_DOMAIN>` fallback. Update the rows to `<slug>.ecommerce.aeworkspvtltd.com` so links and the admin lists are correct.

**Before running the migrations**, list existing custom domains:

```sql
SELECT d.id, d.domain, t.slug FROM domains d JOIN tenants t ON t.id = d.tenant_id WHERE d.type = 'custom';
```

They were auto-verified with no ownership proof. The migration resets every one of them to **Pending verification** with a new token, so **they stop loading the store until verified** (the store's subdomain keeps working). For each row:

- tell the store owner, who will find the TXT record on their Store Settings page;
- then follow section 7.

If this returns no rows, nothing to do.

## 6. Verify after deploy

- [ ] `php artisan assets:verify` prints "Front-end assets OK", and Store admin → Pages → Add page and Blog → New post open without an error.

- [ ] `https://ecommerce.aeworkspvtltd.com/does-not-exist` shows a plain 404 page, **no stack trace** (`APP_DEBUG=false`).
- [ ] `https://ecommerce.aeworkspvtltd.com/robots.txt` ends with a `Sitemap:` line and `/sitemap.xml` lists the marketing pages. Submit that sitemap once in Google Search Console.
- [ ] "Store login" in the marketing header, given a store's address, opens that store's `/admin/login`.
- [ ] Marketing footer "Super Admin" goes to `https://ecommerce.aeworkspvtltd.com/admin/login`.
- [ ] Super-admin creates a test tenant → welcome email arrives → its `https://` link opens the store login → owner signs in → dashboard. No "Page Expired".
- [ ] If "Page Expired" still appears: browser DevTools → Network → the failing `POST /admin/login`. Check the request URL scheme (`https`), whether the `shopyze-session` cookie was sent, and the response `Set-Cookie`.
- [ ] "Forgot your password?" email arrives for the super-admin, a store admin and a customer.
- [ ] `php artisan schedule:list` shows `subscriptions:expire`, `checkouts:prune`, `checkouts:remind`, `payments:check`, `payments:check --paid`, `orders:check-payments`, `reorders:remind`, `automations:run`, `reviews:ask` and `model:prune`.
- [ ] Sign up for a test store: you arrive in its dashboard, signed in. Change its address under Settings → Store address: you stay signed in, and the old address leads to the new one.
- [ ] With a paid store on a plan that allows more stores: Add a Store makes a second one and takes you into it. The store list at the top of the menu takes you back, without a login page.
- [ ] `https://<a store>/robots.txt` lists `Disallow: /admin` etc. and ends with a `Sitemap:` line, and `https://<a store>/sitemap.xml` is XML. If robots.txt only says `User-agent: * / Disallow:`, the old static `public/robots.txt` is still on the server: delete it. It was removed from the repo, but an upload-based deploy won't remove it, and it shadows every store's own robots.txt.
- [ ] A store's header category links point to `/category/<name>`, and an old `/?category=<id>` link redirects there.
- [ ] A store's page source has `<link rel="canonical" href="https://…">` on its custom domain, if it has a verified one, otherwise on its subdomain. All sitemap URLs are on that same host.

## 7. Activating a store's custom domain (every time one is added)

The app verifies **ownership**. The hosting side is **manual**, because shared hosting (Hostinger / StackCP) has no API the app can call to add domains or issue certificates.

1. [ ] **Add the domain.** The owner does it under Store admin → Settings → Store address, or you do it: Super-admin → Tenants → Edit store → **Domains** → *Add a custom domain*. Alternatively, enter it on *Provision Tenant Store*. It is created as **Pending verification**; a pending domain returns 404 and never routes to the store.
2. [ ] **Owner creates two DNS records** at their DNS provider. The edit page and the owner's Store Settings page both show the exact values.
   - **TXT** `_shopyze-verify.<domain>` = the token shown, which proves ownership.
   - **Routing**: point the domain at this server, either a `CNAME` to `ecommerce.aeworkspvtltd.com` (subdomains like `shop.example.com`) or an `A` record to the server's IP (root domains like `example.com`).
3. [ ] **Verify in the app.** Click **Verify Domain**; use **Re-check verification** if DNS hasn't propagated yet. The owner can also click it on their settings page. The badge turns **Verified** only when the TXT value matches exactly.
4. [ ] **Add the domain in the hosting control panel.** This is the manual step. Add it as a **Parked / Alias domain** (or an Addon domain) whose document root is the **same `public/` directory** as the main app, not a new empty folder. Without this, the web server never passes the request to the app, so the domain shows a hosting placeholder or error even though it is verified in the app.
5. [ ] **SSL.** Make sure a certificate is issued for the domain in the panel (SSL / Let's Encrypt). With a root domain, also cover `www.` if the owner uses it. Issuance usually needs step 2's routing record to be live first. Without a valid certificate, `https://<domain>` shows a browser warning and logins fail.
6. [ ] **Check.** `https://<domain>/` shows the storefront and `https://<domain>/admin/login` shows the store login with a valid padlock. Sign in once to confirm there is no "Page Expired".

`SESSION_DOMAIN` must stay empty/`null` (host-only cookies). A value like `.ecommerce.aeworkspvtltd.com` would break logins on every custom domain.

**Replacing a domain:**

1. Add the new one and complete steps 2–6.
2. Remove the old one on the edit page (custom domains only; the platform subdomain can't be removed).
3. Remove the old domain from the hosting panel too.

Once a custom domain is verified, it becomes the store's canonical host, used for canonical tags, social sharing tags, sitemap.xml and robots.txt (if the store's plan allows custom domains). The subdomain keeps working, and its pages point search engines at the custom domain. In Google Search Console, add the custom domain and submit `https://<custom domain>/sitemap.xml`.

## 8. Selling themes and plugins through Safepay

Until this is done, `PAYMENT_GATEWAY` is `fake`, which refuses to run in production: the Buy button answers with an error. Don't put a theme (Super-admin → Themes) or a plugin (Super-admin → Plugins) up for sale before it. Both use the same keys and the same webhook.

1. [ ] In the Safepay dashboard (sandbox first, then live), open **Developers → API** and copy the public key (`sec_...`) and the secret key.
2. [ ] Under **Developers → Endpoints**, add `https://<CENTRAL_DOMAIN>/webhooks/payments/safepay` and subscribe it to the **2.0.0** events `payment.succeeded`, `payment.failed`, `payment.refunded`, `void.succeeded` and `authorization.reversed`. Copy its **shared secret**.
3. [ ] In `.env`: `PAYMENT_GATEWAY=safepay`, `SAFEPAY_ENVIRONMENT` (`sandbox` or `production`), `SAFEPAY_API_KEY`, `SAFEPAY_SECRET_KEY`, `SAFEPAY_WEBHOOK_SECRET`. Then `php artisan optimize:clear && php artisan optimize`.
4. [ ] Buy a theme or a plugin. The purchase must show **Paid** in the store's Purchase history and under Super-admin → Sales, a plugin must have turned itself on, and `payment_events` must have a `payment.succeeded` row with a `processed_at`.

**Never leave `SAFEPAY_ENVIRONMENT=sandbox` on the live site while themes or plugins are for sale:** anyone could unlock them with Safepay's public test cards. Sandbox and live keys are different, and so are their webhook secrets.

## Known limitations (not production features yet)

- **Plans can't be paid online yet.** Signup starts a free trial (length: Super admin → Plans). When it ends the store pauses and its owner is told to contact you: once they have paid, open Super admin → Subscriptions → Manage, choose Paid plan, Active and the new expiry date, and fill in the payment received. It then shows on Invoices and in the dashboard's revenue.
- **Shoppers pay in cash** (on delivery, on pickup, or at their appointment), or online if the store has connected its own Safepay account. Orders of companies can be paid by invoice. Appointments and orders that the store writes itself can't be paid online. Part of an online payment can be refunded only once Safepay has settled it. For a sale at the counter the store can note that it was paid by card, on its own card machine; nothing is charged by the app. Refunds of cash are written down, and the store hands the money back itself. Orders start as "Payment pending" and the store marks them paid (Orders → Details → Mark as Paid). Orders placed before this change were marked paid by the old simulated checkout.
- **Subscription products** are never charged automatically: customers get an email with a link to order again.
- **Markets** set the currency and delivery options for a country. They have no import duties, languages or domains of their own, and gift cards can't pay in another currency.
- **Appointments** can't be moved (cancel the order and book again), and no reminder is sent before them.
- **Custom-domain hosting setup is manual** (section 7): the app verifies DNS ownership, but adding the domain to the hosting panel and getting SSL issued can't be automated on shared hosting.
- Custom-domain ownership is checked **once**. Deleting the TXT record later does not deactivate a verified domain: remove the domain in the app instead.
- Store pages start with sensible **default text** that owners can now edit (Store admin → Pages). The platform's own Privacy/Terms pages are still fixed text; have both reviewed.
- The storefront **footer** links are still fixed: the Shop column lists top-level categories automatically, and the policy links point at `/pages/about`, `/pages/returns` and so on. If an owner deletes, unpublishes or changes the slug of one of those five pages, its footer link returns 404. A footer menu (same builder, location "footer") is the natural next step. The header is fully menu-driven.
- The empty legacy `carts` / `cart_items` tables remain (their models were removed); drop them in a migration when convenient.
