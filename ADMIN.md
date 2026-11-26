# Bali SCENIC — Admin Panel Guide

> **Internal use only.** Do not share this file or login details publicly.

---

## Admin Login URL

| Environment | URL |
|-------------|-----|
| Local (development) | `http://127.0.0.1:8000/admin/login` |
| Production | `https://your-domain.com/admin/login` |

The admin panel is **not linked** from the public website. You must type or bookmark the URL directly.

---

## Default Login Credentials

| Field | Value |
|-------|-------|
| **Email** | `admin@baliscenic.com` |
| **Password** | Set locally via `ADMIN_DEFAULT_PASSWORD` in `.env` |

Use a unique, strong password. Never commit the `.env` file or share its contents.

---

## Step-by-Step: How to Log In

1. Start the local server (if developing locally):
   ```bash
   php artisan serve
   ```
2. Open your browser and go to **`/admin/login`** (see table above).
3. Enter the email and password.
4. Click **Sign In to Dashboard**.
5. You will land on the admin dashboard at `/admin/dashboard`.

---

## After Login — What You Can Manage

| Section | Purpose |
|---------|---------|
| **Dashboard** | Overview of bookings & inquiries |
| **Multi-Day Tours** | Journey packages (Echoes of Ceylon, etc.) |
| **Day Tours** | Single-day excursions |
| **Bookings** | Client booking requests |
| **Inquiries** | Contact & plan-your-journey messages |
| **Pages** | Homepage, About, Journeys page content |
| **Destinations** | Destination pages |
| **Gallery** | Photo uploads |
| **Reviews** | Testimonials |
| **Blog** | Articles |
| **Settings** | Phone, email, WhatsApp, SEO |
| **Users** | Add/edit admin users (super admin only) |

---

## Log Out

- Click **Logout** in the admin sidebar, or visit `/admin/logout`.

---

## Change Admin Password

1. Log in as super admin.
2. Go to **Users** → edit your user.
3. Enter a new password and save.

Or via command line (local):
```bash
php artisan tinker
>>> $u = \App\Models\User::where('email', 'admin@baliscenic.com')->first();
>>> $u->password = 'YourNewStrongPassword';
>>> $u->save();
```

---

## Reset Admin User (if locked out)

Run the seeder to restore the default admin account:
```bash
php artisan db:seed --class=AdminUserSeeder
```
The seeder uses the password configured in `ADMIN_DEFAULT_PASSWORD`.

---

## Security Notes

- The public website **does not** show an Admin button (by design).
- `/admin/` is blocked in `robots.txt` from search engines.
- Admin login page uses `noindex, nofollow`.
- Use a strong unique password on production.
- Never commit real production passwords to git.

---

## Troubleshooting

| Problem | Solution |
|---------|----------|
| "These credentials do not match" | Check email/password; run `AdminUserSeeder` to reset |
| Redirect loop / blank page | Run `php artisan migrate` and `php artisan db:seed` |
| 404 on `/admin/login` | Ensure `php artisan serve` is running; check `routes/admin.php` exists |
| Session expires quickly | Check `.env` — `SESSION_LIFETIME=120` (minutes) |

---

*Bali SCENIC Admin — operated by Anton Nimesh & team*
