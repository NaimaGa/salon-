# Coffer Salon Management System

Modern PHP + MySQL salon management for women salons in Somaliland.

## Requirements

- PHP 8+
- MySQL (MariaDB)
- Web server (XAMPP, WAMP, or PHP built-in server)

## Install on a new computer

1. Copy the entire `coffer` folder to the web server (e.g. `C:\xampp\htdocs\coffer`).
2. Start **Apache** and **MySQL**.
3. Open **`http://localhost/coffer/install.php`** in your browser.
4. Enter MySQL **host**, **database name**, **username**, and **password**.
5. Choose your **admin account** (username and password for login).
6. Click **Install** — the installer creates:
   - Database and tables (including `users.photo` and `services.image`)
   - Upload folders for staff photos, service images, and logos
   - Stock salon images (banners & card photos)
7. Go to **Login** and sign in with the admin account you created.

If the app is not installed, any page automatically redirects to `install.php`.

### Manual install (optional)

Import `database/schema.sql` in phpMyAdmin, then copy `config/config.sample.php` to `config/config.php` and edit your credentials.

## Re-install

Delete `config/config.php` and `config/installed.lock`, then open `install.php` again.

**Warning:** Re-installing runs `DROP TABLE` and will erase existing data.

## Features

- Dashboard with stats and charts
- Client management
- Appointments (daily/weekly views)
- Services catalog
- Payments (Zaad, Edahab, Cash) with receipts
- Reports with CSV export and print
- Admin settings (branding, theme, currency)
