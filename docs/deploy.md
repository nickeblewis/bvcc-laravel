# Deploying to Laravel Cloud

Plan, not spec: the steps are written down but not yet run. Change this line
once staging is up.

How the site runs on [Laravel Cloud](https://cloud.laravel.com). The first
target is a **staging** copy at its `*.laravel.cloud` address, hidden from
search engines, for the committee to check before go-live. Moving
bvcc.org.uk across is a later step (see "Going live" below).

The Cloud dashboard details here were written from memory on 18 December
2026, not checked against Cloud's own docs. Where the dashboard differs, follow
the dashboard and fix this page.

## What the app needs from the host

| Need                 | On Cloud                          | Why                                                                             |
| -------------------- | --------------------------------- | ------------------------------------------------------------------------------- |
| PHP 8.4, Node 22     | App settings                      | `composer.lock` needs PHP 8.4 or newer. Node builds the front end and runs SSR. |
| Postgres             | Laravel Postgres database         | Members, events, bookings, pages. SQLite is for local use only.                 |
| A bucket for uploads | Object storage, public visibility | Photos and documents. Cloud's own disk is wiped on every deploy.                |
| The scheduler        | Scheduler switch on the app       | `bvcc:expire-memberships` runs at 02:00 every night.                            |
| The SSR process      | Inertia SSR switch on the app     | Page body is in the HTML for search engines. Pages still work without it.       |
| A queue worker       | Not yet                           | Email is sent during the request. Add a worker once mail is queued.             |

## Setting up staging

1. **Account.** Create the Laravel Cloud account and organisation and choose a
   plan. Connect GitHub with access to `nickeblewis/bvcc-laravel` only.
2. **App.** New application from that repository. Region: London, or the
   nearest EU region. Environment `staging` on branch `main`. PHP 8.4, Node 22.
3. **Database.** Create a Laravel Postgres database and attach it to the
   environment. Cloud sets the `DB_*` variables.
4. **Bucket.** Create an object storage bucket with **public** visibility and
   attach it. If Cloud lets you name the disk, name it `public`. Either way,
   also set `PUBLIC_DISK_DRIVER=s3` (below), which points the app's `public`
   disk at the `AWS_*` settings Cloud adds.
5. **Build commands:**

    ```sh
    composer install --no-dev --optimize-autoloader
    npm ci
    npm run build:ssr
    ```

    **Deploy commands:**

    ```sh
    php artisan migrate --force
    ```

6. **Compute.** Turn on Inertia SSR (or add a background process running
   `php artisan inertia:start-ssr`) and the scheduler. If hibernation stops
   the scheduler, leave hibernation off.
7. **Environment variables.** Type secrets into Cloud only, never into the
   repository or a chat.

    | Variable                              | Staging value                                         |
    | ------------------------------------- | ----------------------------------------------------- |
    | `APP_ENV`                             | `staging` (keeps every page `noindex`)                |
    | `APP_DEBUG`                           | `false`                                               |
    | `APP_URL`                             | `https://<app>.laravel.cloud`                         |
    | `APP_KEY`                             | From `php artisan key:generate --show`, see below     |
    | `PUBLIC_DISK_DRIVER`                  | `s3`                                                  |
    | `MAIL_MAILER`                         | `log` until an email provider is chosen               |
    | `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | `noreply@bvcc.org.uk`, `Blackwater Valley Canoe Club` |
    | `SESSION_DRIVER`, `CACHE_STORE`       | `database`                                            |
    | `QUEUE_CONNECTION`                    | `database`                                            |
    | `INERTIA_SSR_ENABLED`                 | `true`                                                |
    | `SITE_LEGACY_URL`                     | `https://bvcc.org.uk`                                 |
    | `SITE_PAYMENT_INSTRUCTIONS`           | Leave empty on staging: it holds bank details         |

    **`APP_KEY`** encrypts sessions and members' emergency contacts and
    medical notes. Losing it loses that data. Keep a copy in the club's
    password manager.

8. **Deploy**, then run these once in Cloud's Commands tab:

    ```sh
    php artisan db:seed --class=ClubSeeder --force
    php artisan bvcc:import-wp
    php artisan bvcc:staff --name="Full Name" --email=you@example.com --role=admin
    ```

    `ClubSeeder` loads the club's reference data. Name it: the default seeder
    adds demo members only in `local`, but don't rely on that. `bvcc:import-wp`
    copies news, policy pages and about 22 MB of photos from the WordPress
    site into the bucket. `bvcc:staff` with options asks no questions; it
    prints a password-reset link, valid for 60 minutes, rather than a
    password. Open it to set the password, then sign in at `/admin`.

9. **Share** the staging address with the committee for go-live steps 1 to 5
   in [spec.md](spec.md#to-do-before-go-live).

## Checking a deploy

- `curl -s https://<app>.laravel.cloud/ | grep -E '<title>|noindex'` shows the
  page title (SSR is working) and `noindex` (staging is hidden).
  `/robots.txt` says `Disallow: /`.
- The home page, `/events`, an event, `/news` and an imported article load,
  and their photos load from `/img/…`. Redeploy and check the photos are still
  there: that proves they are in the bucket.
- In `/admin`, upload a photo to an event and see it on the public page.
  Upload a document and download it from `/club/documents`.
- Register at `/register`: the verification email is in Cloud's logs.
- After 02:00, the scheduler shows `bvcc:expire-memberships` ran.

## If something goes wrong

- **Links or `og:url` start `http://`:** Cloud's proxy isn't trusted. Add
  `$middleware->trustProxies(at: '*')` in `bootstrap/app.php`.
- **A migration fails on Postgres:** the tests run on SQLite, so Postgres is
  first tried here. Read the deploy log, fix the migration on a branch, and
  redeploy.
- **The build fails at Wayfinder:** the Vite build runs `php artisan`. Check
  the build log for the PHP error.
- **Roll back:** redeploy the previous deployment from Cloud's deployments
  list. Migrations aren't rolled back by this.

## Going live (later)

Not part of staging. Each needs its own plan once the committee has signed
staging off:

1. Choose an email provider and add its DNS records for `bvcc.org.uk`.
2. A `production` environment with `APP_ENV=production`,
   `APP_URL=https://bvcc.org.uk` and the bank details in
   `SITE_PAYMENT_INSTRUCTIONS`.
3. Move WordPress to a subdomain, point bvcc.org.uk at Cloud, and keep the
   role inboxes' email (MX) records unchanged.
4. Submit the sitemap to Google Search Console and Bing Webmaster Tools.
