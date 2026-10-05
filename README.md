# Light Studios — Admin Backend (PHP + MySQL)

This is the backend admin webapp for Light Studios, built to manage the business behind the
original marketing site (kept in `public-site/` for reference). It implements 5 management
modules, each with full CRUD and the sub-functions you specified.

## Modules included

1. **Package Management** (`packages/`) — add, update, view, activate/deactivate, delete photoshoot packages.
   *Admin only for edit/delete/status; Viewer can only view.* (Full spec: see the separate PDF.)
2. **Customer Management** (`customers/`) — add, update, view, delete customers, upload a reference image per customer.
3. **Booking Management** (`bookings/`) — create bookings (package, date, time, location), assign a photographer,
   reschedule/update, cancel, mark completed.
4. **Finance Management**
   - **Enquiries** (`finance/enquiries/`) — record enquiry, auto-generate a reference token (e.g. `ENQ-4F2A9C`),
     update status, notify customer about availability, delete.
   - **Billing** (`finance/billing/`) — generate an invoice from a completed booking, apply discounts,
     update payment status (unpaid/partial/paid).
5. **Inventory Management** (`inventory/`) — add equipment, assign equipment to a booking, update availability
   status, view full allocation history, mark equipment as returned.

Every module enforces: **Admin** can view + edit; **Viewer** can only view. This is done two ways:
- UI: edit buttons/forms are hidden entirely for Viewer.
- Server: every add/edit/delete/status script calls `requireAdmin()` first, so a Viewer can't
  bypass the restriction by visiting the URL directly.

There's no login system yet (as requested) — use the **role switcher** dropdown in the top-right
of every page to flip between Admin and Viewer and see the permission differences live.

## Setup

1. **Create the database**
   ```bash
   mysql -u root -p < database/schema.sql
   ```
   This creates the `light_studios` database, all tables, and a few sample packages/equipment rows.

2. **Configure the connection**
   Edit `config/db.php` and set your MySQL credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'light_studios');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

3. **Make the uploads folder writable** (used for customer reference images)
   ```bash
   chmod -R 775 uploads/
   ```

4. **Run it**
   - With PHP's built-in server (quick local test):
     ```bash
     php -S localhost:8000
     ```
     Then open `http://localhost:8000/index.php`
   - Or place the whole `app/` folder in your Apache/Nginx + PHP webroot (e.g. XAMPP's `htdocs/`).

## Landing page (index.php)

`index.php` is now your **original site design, unchanged** — same hero, wave, services,
banner slider, video section, testimonials, team, appointment form, contact, and about
sections, using the same `style.css` and `main.js` (copied to the project root).

The only thing changed is the **nav menu**: "Home", "About", "Contact", and "Book" were
removed and replaced with links to the 5 management systems — **Packages, Customers,
Bookings, Finance, Inventory** — pointing straight at their admin screens. "Explore" was
kept as-is (still scrolls to the services section on the same page).

**Images/icons/gifs/video**: your original files (`portrait.jpg`, the testimonial icons,
team gifs, slider images, `video1.mp4`, etc.) were never uploaded to me, so the `assets/`
folder here is just the empty structure the page expects:
```
assets/images/         -- portrait.jpg, wedding.jpg, newborn.jpg, event.jpg, camera.jpg
assets/slider-images/  -- mountain-field.jpg, swiss.jpg, iceberg.jpg, ...
assets/slider2-images/ -- china-temple.jpg, bali-dance.jpg, ...
assets/videos/         -- video1.mp4
assets/Icons/          -- Frame 1.png, anonymous.png, instagram.png, facebook.png, ...
assets/gif/            -- avatar1.gif, avatar2.gif, boy.gif, thomas.gif
```
Just drop your real files into these folders with the exact same filenames and everything
will display — no code changes needed.

The previous stats/module-card dashboard I built earlier is kept as a backup at
`dashboard-admin/admin-home.php` in case you want it back.

## Folder structure

```
app/
  config/db.php              -- database connection
  includes/role.php          -- role switcher + requireAdmin() guard
  includes/header.php,footer.php
  public/assets/admin.css    -- admin panel styling
  database/schema.sql        -- full schema + seed data
  index.php                  -- dashboard
  packages/                  -- Module 1
  customers/                 -- Module 2
  bookings/                  -- Module 3
  finance/enquiries/         -- Module 4a
  finance/billing/           -- Module 4b
  inventory/                 -- Module 5
  uploads/customers/         -- uploaded reference images
  public-site/               -- your original customer-facing marketing site (unchanged)
```

## Next steps you may want later
- Real authentication (replace the role dropdown with a login system + `users` table).
- Email/SMS integration for the "notify customer" action (currently just updates status).
- PDF invoice generation/download for the Billing module.
- Server-side validation hardening (rate limiting, CSRF tokens) before going to production.
