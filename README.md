# JobMandu — Job Portal

A full-stack job portal with **Laravel + Filament** (admin & company panels) and a **Next.js** frontend with **shadcn/ui**.

## Roles

| Role | Access |
|------|--------|
| **Admin** | Filament panel at `/admin` — business settings, CMS pages, reviews, enquiries, approve companies & job listings |
| **Company** | Filament panel at `/company` — post and manage job vacancies (after admin approval) |
| **User** | Next.js frontend — register, verify email via token, apply for published jobs |

## Stack

- **Backend:** Laravel 13, Sanctum API auth, Filament 4.9
- **Frontend:** Next.js 16, TypeScript, Tailwind CSS 4, shadcn/ui

## Quick start

### 1. Backend (Laravel only)

The API and admin panels are **only** in `backend/`. Start Laravel before the frontend:

```bash
cd backend
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan storage:link
php artisan serve --port=8001
```

Run Laravel on **port 8001** so it does not clash with other apps on `8000` (e.g. Django). The Next.js frontend uses `http://127.0.0.1:8001/api` (see `frontend/.env.local`).

**MySQL:** create the database first, then migrate:

```sql
CREATE DATABASE jobmandu;
```

Or use SQLite for local dev — in `backend/.env` set `DB_CONNECTION=sqlite` and comment out other `DB_*` lines.

Default admin (from seeder):

- Email: `admin@jobmandu.test`
- Password: `password`
- Panel: http://127.0.0.1:8001/admin

### 2. Frontend

```bash
cd frontend
cp .env.local.example .env.local
npm install
npm run dev
```

Open http://localhost:3000

### 3. Mail (email verification)

For local development, verification emails are written to the log (`MAIL_MAILER=log` in `.env`).

Check `backend/storage/logs/laravel.log` for the verification link after user registration.

Set `FRONTEND_URL=http://localhost:3000` in backend `.env` so links point to the Next.js app.

## User flows

### Job seeker

1. Register at `/register`
2. Open the verification link from email (`/verify-email?token=...`)
3. Log in at `/login`
4. Browse jobs and apply (resume upload required)

Unverified users cannot log in or apply.

### Company

1. Register at `/register/company`
2. Admin approves the company in `/admin` → Companies
3. Company user logs in at `/company`
4. Create job postings and submit as **Published** (saved as **pending** until admin approves)

### Admin

1. Log in at `/admin`
2. **Site → Business Settings** — logo, name, address, phone, email, social links
3. **Site → CMS Pages** — Privacy, Terms, and custom pages (rich text + images)
4. **Site → Reviews** — testimonials shown on the homepage
5. **Communication → Enquiries** — messages from the contact form
6. **Moderation → Companies** — approve or reject employer registrations
7. **Moderation → Job Listings** — approve or reject pending vacancies
8. Manage users and applications

## API (prefix `/api`)

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/auth/register` | Job seeker registration |
| POST | `/auth/register/company` | Company registration |
| POST | `/auth/login` | Login (returns Sanctum token) |
| POST | `/auth/verify-email` | Verify email with token |
| POST | `/auth/resend-verification` | Resend verification email |
| GET | `/jobs` | List published jobs |
| GET | `/jobs/{slug}` | Job details |
| POST | `/jobs/{slug}/apply` | Apply (auth + verified) |
| GET | `/applications` | My applications (auth) |
| GET | `/settings` | Public site settings (logo, contact, etc.) |
| GET | `/pages` | Published CMS page list |
| GET | `/pages/{slug}` | CMS page content |
| POST | `/enquiries` | Contact form submission |
| GET | `/reviews` | Published testimonials |

## Project structure

```
jobmandu/
├── backend/          # Laravel API + Filament panels
│   ├── app/Filament/           # Admin resources
│   └── app/Filament/Company/   # Company panel resources
└── frontend/         # Next.js public site
```

## Production notes

- Use MySQL/PostgreSQL instead of SQLite
- Configure real SMTP for `MAIL_*` settings
- Set `APP_URL`, `FRONTEND_URL`, and `NEXT_PUBLIC_API_URL` to production domains
- Enable HTTPS and restrict CORS in `config/cors.php`
