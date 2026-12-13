# JJ Inventory / Spare Parts ERP

PHP and MySQL inventory and point-of-sale application intended for local XAMPP deployment.

## Requirements
- Windows with XAMPP (Apache and MySQL)
- PHP with PDO MySQL enabled
- MySQL/MariaDB

## Local setup
1. Copy this project folder into `C:\xampp\htdocs\jj-inventory`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Create a MySQL database named `spareparts`.
4. Import `database/schema.sql` using phpMyAdmin.
5. Review `config/config.php` and set database credentials for your local environment. The included configuration uses the common XAMPP local defaults (`127.0.0.1`, database `spareparts`, user `root`, empty password); change these if your MySQL setup differs.
6. Open `http://localhost/jj-inventory/` in your browser.

## LAN deployment
For a small office LAN, host Apache and MySQL on the designated server PC and let client PCs access the server's private LAN IP. Do not expose phpMyAdmin or MySQL directly to the internet. Configure Windows Firewall to allow HTTP only from the trusted local network, use a strong MySQL password, and maintain tested database backups.

## Security note
Do not commit real customer data, database exports, credentials, `.env` files, or runtime backups. This repository is a source-code baseline; review and harden local credentials before deployment.

## Project structure
- `config/` - application and database configuration
- `database/schema.sql` - database schema
- `views/` - application pages
- `assets/` - CSS and JavaScript
- `uploads/` - included application logo assets
