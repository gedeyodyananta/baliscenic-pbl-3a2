# Bali Scenic

Bali Scenic is a bilingual web application for discovering and booking tickets to paid natural attractions in Bali. It was developed by Group 3A2 as a Project Based Learning (PBL) project in the Software Engineering Technology program at Politeknik Negeri Bali.

The project brings destination information, ticket booking, payment verification, and electronic tickets into one website. Payments are simulated using Midtrans Sandbox; the application is not a live ticketing service.

## Features

- **Visitors:** browse destinations, search and filter by category, check ticket prices and availability, read travel articles, and switch between English and Indonesian.
- **Customers:** create an account, save destinations, book tickets, apply eligible vouchers, pay through Midtrans Sandbox, download verified e-tickets as PDFs, view booking history, receive notifications, and submit reviews after a visit.
- **Administrators:** manage destinations, bookings, users, articles, review moderation, customer feedback, and dashboard and CSV reports.

The public interface is responsive and available in English and Indonesian. The administration panel uses Indonesian.

## Technology

| Layer | Tools |
| --- | --- |
| Backend | PHP 8.2+, Laravel 12 |
| Frontend | Blade, Tailwind CSS 4, JavaScript, Vite |
| Database | MySQL |
| Payment | Midtrans Snap Sandbox |
| PDF tickets | Dompdf |
| Testing | PHPUnit, Laravel feature tests, JavaScript tests |

## Getting started

### Requirements

- PHP 8.2 or later, with GD and WebP support
- Composer
- MySQL
- Node.js 20.19+ or 22.12+
- Git

### Fresh local installation

Clone the repository:

```sh
git clone https://github.com/gedeyodyananta/baliscenic-pbl-3a2.git
cd baliscenic-pbl-3a2
```

Copy `.env.example` to `.env`. Create an empty MySQL database and configure the `DB_*` values in `.env`, then run:

```sh
composer install
npm ci
php artisan key:generate
php artisan migrate --seed
php artisan db:seed --class=ContentEnrichmentSeeder
php artisan db:seed --class=DestinationPhotographySeeder
npm run build
php artisan storage:link
php artisan serve
```

Open the URL printed by `php artisan serve`. In a separate terminal, run the scheduler:

```sh
php artisan schedule:work
```

On a deployed host, configure the Laravel scheduler to run every minute. Demo and isolated review fixture seeders are opt-in.

### Administration

Fresh installations do not automatically create an administrator. Provision one with your own account details:

```sh
php artisan admin:provision your-admin-username --name="Your Name" --email="you@example.com"
```

The command prompts for a password twice without displaying it. Sign in at `/admin/login`.

For an existing administrator previously provisioned with a default password, rotate it with:

```sh
php artisan admin:provision your-admin-username --rotate-password
```

Rotation invalidates prior sessions while preserving the account. Trusted automation can pass a password securely using `--password-stdin` from its secret store.

### Updating an existing local installation

Keep your existing `.env` file and database. Ensure PHP GD and WebP support are enabled, then run:

```sh
composer install
npm ci
php artisan migrate
php artisan db:seed --class=ContentEnrichmentSeeder
php artisan db:seed --class=DestinationPhotographySeeder
npm run build
```

Run `php artisan storage:link` if the public storage link is missing.

## Booking and payments

The main flow is destination selection → sign in or register → booking form → Midtrans Snap payment → verified e-ticket → booking history.

To test payments, set your own Sandbox credentials in `.env` using the Midtrans variables from `.env.example`. Keep `MIDTRANS_IS_PRODUCTION=false`. The system verifies payment notifications before granting access to the e-ticket. Sandbox transactions do not transfer real money.

Never commit `.env`, server keys, or other credentials.

## Testing

Run the application test suite and production build:

```sh
php artisan test
npm run build
```

The PHPUnit configuration uses an isolated SQLite in-memory database rather than application data. Historical test reports are available in [docs/testing](docs/testing); supporting screenshots and academic deliverables are maintained separately.

## Project scope

This is an academic prototype, focused on paid natural attractions and demonstrating the booking workflow. Real payment processing, live ticket quotas, and on-site QR-code scanning are outside the current scope.

