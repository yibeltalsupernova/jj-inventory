# JJ Inventory / Spare Parts ERP

PHP and MySQL inventory and point-of-sale application.

## Deploy to EthioDeploy

This branch is prepared for EthioDeploy's PHP + Nginx hosting. EthioDeploy serves only `public/` when `public/index.php` exists; the legacy PHP application, configuration and SQL schema stay outside the public web root. The public dispatcher forwards only approved PHP entry points and static assets.

1. Sign in to [EthioDeploy](https://ethiodeploy.com/) with GitHub.
2. Authorize the EthioDeploy GitHub App for **yibeltalsupernova/jj-inventory**.
3. Create a PHP project from this repository and select the branch configured for deployment. This project's current EthioDeploy connection is using **main**.
4. In the project's **Addons** tab, add a managed **MySQL** database. EthioDeploy injects its connection URL as `DATABASE_URL`; the application reads it automatically.
5. Import `database/schema.sql` into the new, empty provisioned database using EthioDeploy's Database tab / SQL import. The schema creates the application's tables, uses whole-number stock quantities, includes the `Rejected` stock-count status, and does not create a default administrator or fake product/sales records. Do not run it again over a database that already contains business data.
6. Open the project's HTTPS URL. If the schema is imported and the database has no users, the app routes to one-time administrator setup.
7. Create a unique username and a strong password (at least 12 characters), then sign in.

EthioDeploy redeploys on every push to the connected branch. Its MySQL addon is separate from the app filesystem, so database records persist across deployments.

### Free-plan limitations and safety

- The app sleeps after 30 minutes without traffic; the first visit after sleep can be slower.
- Free MySQL has 512 MB storage and is reachable from the hosted app and dashboard SQL editor, not directly from your PC.
- App-container files are wiped on every deployment. Uploaded shop logos are not persistent on this free setup; re-upload after a deploy or add object storage on a suitable paid plan.
- Use this hosted copy as a demonstration/test instance only. Do not enter real customer, supplier, employee, or financial records until the application has received a complete security and operational review.
- Never share your `DATABASE_URL`, administrator password, or database exports.

## Database and operational notes

- The `expenses` table and CSV import/export fields use the same columns as the expense screen: `description`, `amount`, and `category`.
- User accounts are created and managed inside the application; CSV import deliberately does not import user credentials.
- Inventory, sale, purchase, and physical-count quantities are whole units. Prices and money remain decimal values.
- The GitHub Actions PHP syntax workflow runs on pushes to `main` and `ethiDeploy-ready`.

## Local XAMPP setup

1. Copy the repository into `C:\xampp\htdocs\jj-inventory`.
2. Start Apache and MySQL.
3. Create a database named `spareparts` and import `database/schema.sql`.
4. Open `http://localhost/jj-inventory/`. The first visit opens the one-time administrator setup.
5. Local connection defaults are `127.0.0.1`, database `spareparts`, user `root`, empty password. Override with `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` as needed.

## LAN deployment

For a small office LAN, host Apache and MySQL on the designated server PC and let client PCs access the server's private LAN IP. Do not expose phpMyAdmin or MySQL directly to the internet. Configure Windows Firewall to allow HTTP only from the trusted local network, use a strong MySQL password, and maintain tested database backups.

## Project structure

- `public/` - EthioDeploy public entry point; Nginx serves this directory only
- `config/` - application and database configuration (outside public web root)
- `database/schema.sql` - initial schema (outside public web root)
- `views/` - application pages
- `assets/` - CSS and JavaScript, served through the public dispatcher
- `uploads/` - runtime uploaded assets; ephemeral on EthioDeploy
