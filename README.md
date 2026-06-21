# Brew & Bite Cafe — PHP + MySQL Website with Admin Panel

A complete mini-restaurant/cafe website: customers browse the menu, book a
table with a pickup/dine time, and pay either **online via eSewa** or
**in cash at the counter**. The admin panel manages categories, menu items,
orders, billing/invoices, and eSewa API credentials — with a **blinking red
alert** whenever a new prepaid (eSewa) order comes in.

## Features

- **Public site**: homepage, full menu (filterable by category), booking/ordering
  page with a live cart, and order confirmation.
- **Payments**:
  - **eSewa (pre-pay)** — uses eSewa's official ePay v2 API. Once paid, the order
    is automatically marked `paid` + `confirmed` — no admin action needed.
  - **Cash** — order is saved as `pending`; an admin must click **"Confirm Cash
    Paid"** to mark it billed.
- **Admin panel** (`/admin`):
  - Dashboard with stats + a **blinking red banner** that stays on until the
    admin marks new eSewa orders as "seen" (or opens their invoice).
  - Orders & Billing — filter by eSewa/Cash/unpaid, expand item lists, confirm
    cash payments, mark orders completed, **delete** orders.
  - Categories — add / rename / delete (blocked while items exist in it).
  - Menu Items — add / edit / delete, image URL or file upload, availability
    toggle.
  - Invoice Generator — printable receipt (paid, via eSewa) or bill (cash,
    pending) for every order, with a "Print / Save PDF" button.
  - Settings — eSewa merchant code, secret key, sandbox/live mode, cafe info.

## Requirements

- PHP 8.0+
- MySQL 5.7+ / MariaDB
- A web server (Apache/Nginx) or PHP's built-in server for local testing

## Setup

1. **Create the database.** Import the schema:
   ```bash
   mysql -u root -p < sql/schema.sql
   ```
   This creates the `cafe_db` database, all tables, a default admin account,
   sample categories/menu items, and default settings.

2. **Configure the DB connection.** Edit `config/db.php` and set your MySQL
   host/user/password if they differ from the defaults (`root` / empty
   password / `localhost`).

3. **Set folder permissions** so uploaded menu images can be saved:
   ```bash
   chmod -R 775 uploads/
   ```

4. **Run it.**
   - Local testing: `php -S localhost:8000` from the project root, then visit
     `http://localhost:8000`.
   - Production: point your Apache/Nginx document root at this folder.

5. **Log into the admin panel** at `/admin/login.php`:
   - Username: `admin`
   - Password: `admin123`

   **Change this password immediately** — easiest way is to generate a new
   hash with `php -r "echo password_hash('yourNewPassword', PASSWORD_DEFAULT);"`
   and update the `admins` table.

## Connecting your real eSewa account

Go to **Admin → eSewa & Settings**:
- Switch **Mode** to `Live` when you're ready to accept real payments (keep it
  on `Sandbox` while testing — sandbox credentials are pre-filled).
- Enter your **Merchant/Product Code** and **Secret Key** from your eSewa
  merchant dashboard.
- Sandbox test login (for trying the flow risk-free): eSewa ID `9806800001`,
  password `Nepal@123`, MPIN `1122`, OTP `123456`.

The integration uses eSewa's official **ePay v2** flow: a signed form POST to
eSewa, then a server-side **status verification call** on return (so a
tampered redirect can't fake a "paid" order).

## How the blinking alert works

Every order made with eSewa that is confirmed `paid` is flagged
`admin_seen = 0`. The admin dashboard/orders page:
- Shows a **red pulsing banner** + a **red badge** on the sidebar "Dashboard"
  link.
- Highlights the matching table row with a red blinking background.
- Polls `/admin/get_alert.php` every 8 seconds so the alert appears even
  without a page refresh.
- Clears automatically when the admin clicks **"Mark Seen"**, **"Mark all as
  seen"**, opens the order's **Invoice**, or deletes the order.

## Project structure

```
config/         DB connection + settings helper
includes/       Public site header/footer
admin/          Admin panel (auth, dashboard, orders, categories, menu, settings, invoice)
esewa/          eSewa signature/verification helper + initiate/success/failure pages
assets/css/     Site-wide stylesheet
uploads/        Uploaded menu item images
sql/schema.sql  Full database schema + seed data
```

## Notes

- Prices are recalculated **server-side** from the database when an order is
  placed, so a tampered client-side cart can't change totals.
- eSewa payments are verified via eSewa's **status-check API**, not just the
  redirect payload, before being marked paid.
