# Debt Reminder App

Simple PHP web app for admins to import debtor data via CSV and send one-time reminders via SMS (Africa's Talking). WhatsApp is stubbed (logged).

## Features
- Admin-only login
- CSV import (columns: `invoice_id,name,phone,amount,due_date,message`)
- One-time SMS reminders, bulk or per debtor
- SQLite storage, zero-config
- Clean Bootstrap UI

## Requirements
- PHP 8.1+ with PDO SQLite and cURL enabled
- Composer (optional, for future Excel import and SDK)

## Quick start
1. Copy `.env.example` to `.env` and set values (especially `AT_USERNAME`, `AT_API_KEY`). Optionally change admin credentials.
2. Run a local PHP server:
   ```bash
   php -S localhost:8000 -t /path/to/debt-reminder
   ```
3. Open `http://localhost:8000` and login (default admin/admin123 if not overridden in `.env`).
4. Import a CSV, then send reminders (bulk or per debtor).

## Cron (optional)
Use the CLI script to send any unsent reminders:
```bash
php scripts/send_reminders.php
```

## Notes
- WhatsApp is currently stubbed and logs to `logs/whatsapp.log`.
- For Excel (`.xlsx`) import, install Composer deps and wire `PhpSpreadsheet` in `dashboard.php` where CSV is handled.
- If you prefer MySQL/PostgreSQL, update `includes/db.php` accordingly.