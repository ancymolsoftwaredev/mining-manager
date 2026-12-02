# Mining Manager

A small Laravel 12 app where a logged-in user manages their mining machines:
add a miner (name, IP, pool URL, worker), change its pool, and see a history
of every pool change. Built for the MM International technical task.

- **Part 1** – the app (this repo)
- **Part 2** – code review: [docs/code-review.md](docs/code-review.md)
- **Part 3** – deployment & backups: [below](#deployment-fresh-ubuntu-2404)

## Running it locally

Requires PHP 8.2+ with the `gd`, `pdo_sqlite`, `mbstring`, `fileinfo` and `openssl` extensions, and Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Open http://localhost:8000 and log in as `demo@example.com` / `password`
(seed data only), or register a new account.

```bash
php artisan test
```

## How each requirement is handled

| Requirement | Where |
|---|---|
| Register / login | `app/Http/Controllers/Auth/*` – plain controllers, no starter kit, so the flow is easy to follow. Passwords hashed via the `hashed` cast (bcrypt). Login throttled per email+IP. |
| 2FA (TOTP) | Implemented. `TwoFactorController` (setup with QR code, confirm, disable with password), `TwoFactorChallengeController` (login step), `Services/TwoFactorAuthenticator`. Uses `pragmarx/google2fa`. |
| Add miner, change pool of **own** miners only | `MinerPolicy` returns **404** for someone else's miner (doesn't reveal it exists). Checked in `UpdatePoolRequest::authorize()`, i.e. before validation. `user_id` is never mass-assignable; miners are always created through `$user->miners()`. |
| Validate pool URL | `app/Rules/StratumUrl.php`: only `stratum+tcp://` or `stratum+ssl://`, must have host + port 1–65535, no credentials / path / query, host must be a real hostname or IP. |
| Rate limit | Named limiters in `AppServiceProvider`, limits in `config/mining.php`. Pool update: 10/min per user. |
| Audit log | `miner_audit_logs` table: user, time, field, old value, new value, IP, user agent. Written in the **same DB transaction** as the change, with a row lock. The model refuses updates/deletes. Creating a miner logs the initial pool too. |
| Avatar upload, `.php` renamed to `.jpg` must never run | `Services/AvatarService.php` – see below. |
| Feature tests | `tests/Feature/*` |

### Interface

Blade + one hand-written CSS file (`public/css/app.css`) and one small JS file
(`public/js/app.js`). No Node build step, no CSS/JS framework, no CDN. Icons and the
rig illustration are inline SVG (`resources/views/components`).

- **Dashboard**: miner count, pool-change activity chart (7/30 days), pools-in-use donut, SSL share, security score, recent activity, quick actions.
- **Miners**: search (also from the top bar, `Ctrl+K`), filter by TCP/SSL, sort, copy pool URL, edit details, change pool, delete with a confirmation dialog.
- **Audit logs**: filter by miner and field, old → new diff, IP and time.
- **Profile**: name, password change, drag-and-drop avatar with preview.
- Light "latte" and dark "espresso" themes (remembered per browser), responsive down to phone width, respects `prefers-reduced-motion`.

Every number on the dashboard comes from the database. The app doesn't poll
miners, so there is deliberately no hashrate or online/offline status. Showing
made-up telemetry would be misleading. Adding a poller that talks to the miners'
cgminer API (port 4028) would be the next step.

### 2FA flow

1. User goes to **Security → Set up 2FA**. A secret is generated and kept in the session only; a QR code is shown.
2. They enter a code from the app. Only if it's correct is the secret saved on the user (encrypted with `APP_KEY` via the `encrypted` cast).
3. On login, a correct password does **not** log the user in. Their ID is put in the session for 5 minutes and they're sent to the code page. The code page is rate limited.
4. The last accepted TOTP time-step is stored, so a code can't be reused (replay protection).

Not done (would be next): recovery codes, and "remember this device".

### Why an uploaded PHP file can never run

1. The client's filename, extension and `Content-Type` are ignored.
2. Validation checks the real content (`mimes` uses finfo, `dimensions` has to parse the image). A text file with `<?php` fails here.
3. The bytes are decoded with GD and **re-encoded** to a fresh JPEG. A real image that also hides PHP (EXIF comment, appended data, polyglot) loses everything except pixels. The tests upload exactly such a file and check the stored file no longer contains the payload.
4. Saved as `avatars/<uuid>.jpg` on the **private** disk (`storage/app/private`), outside the web root.
5. Served via `GET /profile/avatar` with `Content-Type: image/jpeg` and `nosniff`.
6. On the server, Nginx only hands `index.php` to PHP-FPM, so nothing else under `public/` can execute anyway.

### Tests

| File | Covers |
|---|---|
| `MinerOwnershipTest` | can't change / view another user's miner (404, DB unchanged, no audit row), index only shows own miners, `user_id` in the request is ignored, guests redirected |
| `PoolUpdateTest` | valid change writes the audit row with old/new/user/IP, 14 invalid URL cases, valid IPv4/IPv6/ssl cases, no log when nothing changed, audit rows immutable, rate limit returns 429 |
| `AvatarUploadTest` | PHP-as-jpg rejected, `shell.php.jpg` rejected, JPEG+PHP polyglot neutralised, file not in `public/`, served as `image/jpeg`, old file deleted, SVG rejected |
| `TwoFactorAuthenticationTest` | password alone isn't enough, valid/invalid code, code replay blocked, setup needs confirmation, secret encrypted at rest, disabling needs password |
| `AuthenticationTest` | register, login/logout, wrong password, login rate limit |

---

## Live demo (Render, free plan)

The repo includes a `Dockerfile` (PHP 8.3 + Apache) and a `render.yaml` blueprint.
To run your own copy: Render dashboard → **New → Blueprint** → pick this repo.

- Free plan has no persistent disk, so `docker/start.sh` runs `migrate:fresh --seed` on every boot. The demo always starts clean.
- Demo login is shown on the sign-in page. That shared account can't change its password or turn on 2FA (`BlockOnSharedDemo` middleware), so one visitor can't lock others out. Register your own account to try 2FA.
- Apache only lets `public/index.php` execute as PHP (`docker/apache.conf`), same rule as the Nginx config below.
- The free instance sleeps when idle; the first request after that takes ~30–60 s.

---

## Deployment (fresh Ubuntu 24.04)

**Server basics**

```bash
adduser deploy && usermod -aG sudo deploy        # app owner; nobody logs in as root
# copy SSH key, then in /etc/ssh/sshd_config: PasswordAuthentication no, PermitRootLogin no
apt update && apt upgrade -y
apt install -y nginx mysql-server php8.3-fpm php8.3-{mysql,gd,mbstring,xml,curl,zip,intl,bcmath} \
               unzip git certbot python3-certbot-nginx unattended-upgrades fail2ban
```

**Firewall** – only SSH and HTTP/HTTPS; MySQL listens on 127.0.0.1 only.

```bash
ufw default deny incoming && ufw default allow outgoing
ufw allow OpenSSH && ufw allow 'Nginx Full'
ufw enable
```

**Database** – `mysql_secure_installation`, then a dedicated user with rights on one schema only:
`CREATE USER 'mining_app'@'localhost' IDENTIFIED BY '...'; GRANT SELECT,INSERT,UPDATE,DELETE,CREATE,ALTER,INDEX,DROP,REFERENCES ON mining_manager.* TO 'mining_app'@'localhost';`

**Code and permissions** – code is owned by `deploy`; PHP-FPM runs as `www-data` and can only write to `storage/` and `bootstrap/cache/`.

```bash
cd /var/www && git clone <repo> mining && cd mining
composer install --no-dev --optimize-autoloader
cp .env.example .env   # APP_ENV=production, APP_DEBUG=false, DB_*, SESSION_SECURE_COOKIE=true
php artisan key:generate && php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
chown -R deploy:www-data . && find . -type d -exec chmod 750 {} \; && find . -type f -exec chmod 640 {} \;
chmod -R ug+rwX storage bootstrap/cache
```

**Nginx** – root is `public/`, and *only* `index.php` reaches PHP:

```nginx
server {
    listen 80;
    server_name mining.example.com;
    root /var/www/mining/public;
    index index.php;
    client_max_body_size 4m;
    server_tokens off;

    location / { try_files $uri $uri/ /index.php?$query_string; }

    location = /index.php {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~ \.php$ { return 404; }      # any other .php: never executed
    location ~ /\.(?!well-known) { deny all; }
}
```

**SSL** – `certbot --nginx -d mining.example.com --redirect` (auto-renews via systemd timer). Then add HSTS.

**PHP** – in `/etc/php/8.3/fpm/php.ini`: `expose_php = Off`, `upload_max_filesize = 4M`, `post_max_size = 6M`, opcache on. `display_errors = Off`.

---

## Backups that the web server can't read or delete

The goal: if someone gets code execution as `www-data` (or steals the app's
`.env`), they still can't read the backups or destroy them before running
ransomware.

1. **Separate identity.** Backups run as a dedicated `backup` system user from a root-owned systemd timer. Its config (`/etc/backup/`, mode `700`, owner `backup`) holds a *separate* MySQL user with read-only rights (`SELECT, LOCK TABLES, SHOW VIEW, TRIGGER, EVENT`) – not the app's DB user. `www-data` has no sudo and can't read that directory.
2. **Encrypted before leaving the box, with a key the server doesn't have.** `mysqldump --single-transaction` + `storage/app/private` are piped through `age` (or `gpg`) using a **public key** only. The private key is kept offline / in a password manager. So even the `backup` user on the server can't decrypt old backups.
3. **Off-site, write-only, immutable.** Upload to an S3-compatible bucket (AWS S3, Backblaze B2, Wasabi) in a different account, with **Object Lock in compliance mode** (e.g. 30 days). The upload key is allowed only `s3:PutObject` – no `Get`, `List` or `Delete`. Even with that key, nobody (including us) can delete or overwrite a backup until the retention period ends.
4. **Retention.** Daily for 30 days, monthly for 12 months, via bucket lifecycle rules (not from the server).
5. **Restore testing.** Once a month, restore the latest backup on a throwaway VM with the offline key, run migrations status and a few row counts. A backup that's never been restored isn't a backup. Alert (healthchecks.io or similar) if a nightly job doesn't check in.

An alternative with the same properties is a **pull** model: a separate backup
server connects in over SSH and pulls the encrypted dump, so the web server
holds no backup credentials at all.

---

## Things I'd add with more time

- 2FA recovery codes and making 2FA mandatory for all accounts
- Edit / delete miner (the policy already has `delete`)
- Account lockout notification by email after repeated failed logins
- Ship audit logs to an external append-only store (the DB itself can still be edited by a DBA)
- CI on GitHub Actions running Pint + the test suite
