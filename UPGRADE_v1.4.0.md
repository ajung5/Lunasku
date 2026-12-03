# LunasKU v1.4.0 — Secure Finance Workspace

- New light/dark theme for all pages using shared layout, split login, persisted theme and OS fallback.
- CAPTCHA: local/testing arithmetic challenge (session, one use, 5-minute TTL); Cloudflare Turnstile required in non-local deployments. Set `APP_URL` to the real HTTPS host; allow this hostname in Cloudflare. No production bypass.
- Self-service recovery: Laravel password broker, 60-minute single-use token, 12–64 characters / max 72 bytes, existing admin temporary-password workflow retained. Recovery invalidates previous `auth_version` sessions. Password changes/admin credential issuance revoke old reset tokens.
- HTML and plaintext email templates for recovery and reminders. Reminder sends one email per unpaid installment per exact H-7/H-5/H-3/H-1, only to its owner. Archived/deleted debt and paid installments are skipped. Amount and name are included in body only, not subject.
- Additive migration only, no existing payment/debt modification. A unique database claim prevents repeated sends, with retry for caught mail failures. SMTP cannot guarantee exactly-once delivery; a crashed worker may leave a pending claim (sent_at NULL), which requires operator reconciliation with mail provider before releasing it. A payment arriving during delivery may still receive an already-in-flight reminder.

## Upgrade

1. Back up database and `.env` and commit local changes before applying patch. Keep APP_KEY unchanged.
2. `php artisan optimize:clear` then `php artisan test` (testing database only), then `php artisan migrate` (production: `--force` after review).
3. Update `.env` with values below; update APP_VERSION manually if set. Never commit secrets.

```dotenv
APP_VERSION=1.4.0
APP_URL=https://YOUR-REAL-HOST
LUNASKU_CAPTCHA=turnstile
TURNSTILE_SITE_KEY=
TURNSTILE_SECRET_KEY=
LUNASKU_REMINDERS_ENABLED=false
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=YOUR-SMTP-HOST
MAIL_PORT=465
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME=LunasKU
```

Use actual provider settings (465 SMTPS or 587 SMTP + STARTTLS as supported). Local: `APP_ENV=local`, `LUNASKU_CAPTCHA=math`, `MAIL_MAILER=log` (local only; log contains recovery URL and debt data, do not share). For local Turnstile testing, set `LUNASKU_CAPTCHA=turnstile` and Cloudflare test keys. For production create real keys; avoid test keys. Configure SPF/DKIM/DMARC. Verify reset with a test account and real inbox before enabling reminders. No npm build needed for the theme because new source assets are directly served from public/assets.

4. `php artisan optimize:clear`, verify login, theme persistence, admin/user pages and reset. `php artisan lunasku:remind --dry-run` lists counts only. After SMTP verification set `LUNASKU_REMINDERS_ENABLED=true`; clear/rebuild config cache.
5. Install cron as the application account (use real paths):

```cron
* * * * * cd /absolute/path/to/Lunasku && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

`php artisan schedule:list` should show `lunasku:remind`; hourly between 08:00–22:00 WIB, persistent deduplication; `php artisan lunasku:remind` manually sends actual emails when enabled. During development use `php artisan schedule:work` in a separate terminal. The command is synchronous; SMTP latency scales with number of reminders. No queue worker needed.

## Checks

`php artisan test --filter=SecureWorkspaceTest` includes CAPTCHA, reset, deduplication, ownership and lifecycle exclusion. Verify both modes at desktop/mobile sizes, select controls, donut charts, login, password reset, email rendering and actual SMTP manually. No production test keys. Use correct `APP_URL` and HTTPS to prevent unsafe recovery links. The scheduler does not backfill missed dates; reminders at later offsets remain eligible. Pending claims require manual review (do not indiscriminately delete reminder log rows).
