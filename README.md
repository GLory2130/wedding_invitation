# Wedding Invitation Management System (Plain PHP)

Professional and user-friendly wedding invitation platform built with **PHP 8+**, **MySQL**, and **Bootstrap 5** (no Laravel).

## Implemented Modules

- **Authentication:** register, login, logout, role-based access (couple/admin)
- **Wedding Event Management:** full wedding profile form with customization options
- **Guest Management:** add guests with category, email, and phone
- **Invitation Delivery:** create invitation records with unique guest token links
- **Invitation View + RSVP:** public invitation page and RSVP response form
- **Dashboard Analytics:** total guests, sent, accepted, declined, pending
- **Admin Panel:** manage and monitor registered users
- **Logs & Tracking Foundation:** SMS and email logs tables, invitation statuses

## Tech Stack

- PHP 8+
- MySQL (PDO)
- Bootstrap 5
- Apache Rewrite (`public/.htaccess`)

## Project Structure

- `public/index.php` - Front controller and route handling
- `app/Core` - Config and database helpers
- `app/views` - Public, dashboard, invitation, and admin pages
- `database/schema.sql` - Database schema and admin seed user
- `public/assets/css/app.css` - Professional UI styles

## Setup Instructions

1. Create database:
   - `CREATE DATABASE wedding_invitation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
2. Import schema:
   - `mysql -u root -p wedding_invitation < database/schema.sql`
3. Configure environment variables (or edit defaults in `config/config.php`):
   - `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `APP_URL`
4. Point Apache/Nginx document root to `public/`.
5. Open app and register a couple account.

## Default Admin Account

- Email: `admin@elegantinvite.test`
- Password hash is seeded in SQL (replace with your own secure password in production)

## Notes for Production Hardening

- Integrate real SMS/Email providers (Twilio, Africa's Talking, SendGrid, Mailgun)
- Add file upload validation/storage for couple photos
- Add invitation open tracking and QR code generation
- Add CSV/Excel guest import and password reset/email verification flow
- Add background queue processing for delivery jobs