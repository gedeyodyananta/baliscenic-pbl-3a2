<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Bali Scenic release setup

For a fresh checkout, copy `.env.example` to `.env`, create an empty MySQL database, and set the `DB_*` values in `.env`. Use PHP 8.2 or newer with GD and WebP support, Composer, and Node.js 20.19+ or 22.12+.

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

Open the URL shown by `php artisan serve`. Set your own Midtrans Sandbox keys in `.env` to exercise online payments. Historical test reports are tracked under `docs/testing`, and their screenshot evidence is kept locally.

For an existing local installation, keep its environment file and database. Enable PHP GD with WebP support, then run:

```sh
composer install
npm ci
php artisan migrate
php artisan db:seed --class=ContentEnrichmentSeeder
php artisan db:seed --class=DestinationPhotographySeeder
npm run build
```

Run `php artisan storage:link` if the public storage link is missing. Run `php artisan schedule:work` in a separate local terminal. On a deployed host, configure the Laravel scheduler to run every minute. Demo and isolated review fixture seeders are opt-in.

Fresh installations create administrators only through explicit provisioning. Run the command below with your own account details. It prompts twice for a password without echoing it.

```sh
php artisan admin:provision your-admin-username --name="Your Name" --email="you@example.com"
```

For an existing administrator previously set up with a default password, use `php artisan admin:provision your-admin-username --rotate-password`. Rotation invalidates prior sessions while preserving the account. Trusted automation can add `--password-stdin` and pipe in a password fetched from its secret store.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
