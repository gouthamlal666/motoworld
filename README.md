# Motoworld — TALL stack rebuild

Rebuild of themotoworld.co.uk using **Tailwind CSS 4, Alpine.js, Laravel 13 and Livewire 4**, with a MySQL database (`motoworld_db`) and an admin back office.

## Setup

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate   # set DB_* and ADMIN_EMAIL / ADMIN_PASSWORD
mysql -uroot -e "CREATE DATABASE motoworld_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php artisan migrate --seed && php artisan storage:link
npm run build        # or: npm run dev
php artisan serve    # http://localhost:8000  ·  admin: /admin/login
```

The seeder creates the admin user from `ADMIN_EMAIL` / `ADMIN_PASSWORD` in `.env`, plus 11 demo cars, testimonials and sample leads. Demo car photos are hotlinked stock images: replace them in **Admin → Cars → Edit → Photos**.

Business details (phone, email, VAT, opening hours, socials, warranty, T&Cs version) live in `config/motoworld.php`.

## Public site

| Page | Route | Old ASP.NET URL (301 redirect) |
|---|---|---|
| Home / inventory | `/` | |
| Car details | `/cars/{slug}` | `/Home/CarDetails/{id}` |
| Enquiry | `/cars/{slug}/enquire` | `/Enquiry/Create/{id}` |
| Sell your car | `/sell-your-car` | `/Seller/Submit` |
| Contact | `/contact` | |
| About / Privacy / Terms | `/about`, `/privacy`, `/terms` | `/Home/About`, `/Home/Privacy` |
| Admin login | `/admin/login` | `/Account/Login` |

## Admin (`/admin`)
Dashboard (stock KPIs, 30-day lead chart, most-viewed cars, ageing-stock alert) · Cars (CRUD, photo upload/reorder, 40+ feature checkboxes, status and featured) · Enquiries inbox · Sell requests (photos, offers, notes) · Testimonials · Account (profile, password, staff users).
