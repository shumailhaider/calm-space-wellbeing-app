# Calm Space: Mental Wellbeing Web App

A full stack web app that helps people build small, calming habits. Users can browse wellbeing activities, plan them in a personal diary, and follow a guided breathing exercise. Admins manage all the content from their own dashboard.

Built with PHP, MySQL and vanilla JavaScript as a university project (COM6011), using a three-tier design: presentation, logic and data.

![Calm Space home page](screenshots/homepage.png)

## Features

**For users**
- Register, log in and manage their account
- Browse wellbeing activities by category (Mindfulness, Breathing, Sleep, Journaling, Movement)
- **My Plan diary:** add activities to a dated plan, mark them done or skipped, add notes. Updates happen instantly without reloading the page.
- **Guided breathing tool:** an animated timer for patterns like box breathing, with completed sessions saved to the user's history

**For admins**
- Dashboard to create, edit, hide and delete activities and categories
- Manage breathing patterns (inhale, hold and exhale lengths)
- Upload images for activities

| My Plan | Guided breathing |
|---|---|
| ![My Plan diary](screenshots/my-plan.png) | ![Guided breathing tool](screenshots/guided-breathing.png) |

## REST API

The diary and breathing features talk to JSON endpoints using `fetch()`:

| Method | Endpoint | What it does |
|---|---|---|
| `GET` | `api/diary.php` | List the user's plan entries |
| `POST` | `api/diary.php` | Add an entry |
| `PATCH` | `api/diary.php?id=5` | Update status, date or notes |
| `DELETE` | `api/diary.php?id=5` | Remove an entry |
| `GET` / `POST` | `api/breathing.php` | Read and save breathing sessions |

Responses use proper HTTP status codes (`201`, `400`, `404`, `405`, `422`) and return field-level validation errors as JSON.

## Security

- Passwords hashed with `password_hash()`, never stored as plain text
- Every database query uses PDO prepared statements (protects against SQL injection)
- CSRF tokens on every form and every API request that changes data
- All output escaped to prevent XSS
- Role-based access: only admins can reach `/admin/`
- Uploads checked for size and real image type, saved under random file names
- `.htaccess` files block direct browser access to `includes/`, `models/` and `sql/`

## Project structure

```
├── api/          JSON endpoints called by the frontend
├── admin/        Admin dashboard pages
├── assets/       CSS, JavaScript and images
├── includes/     Shared setup: database, auth, CSRF, helpers, layout
├── models/       One class per table (User, Activity, DiaryEntry, ...)
├── sql/          Database schema and sample data
└── *.php         Public pages (home, activities, diary, breathe, login, ...)
```

![Three-tier architecture](screenshots/architecture.png)

## Database

MySQL with six related tables: `users`, `categories`, `activities`, `diary_entries`, `breathing_patterns` and `breathing_sessions`. Foreign keys protect related data. For example, a category can't be deleted while activities still use it.

## Run it locally

1. Install a local PHP + MySQL server such as [XAMPP](https://www.apachefriends.org/) or [MAMP](https://www.mamp.info/).
2. Put this folder in the server's web folder (`htdocs`).
3. Create a database, then run `sql/schema.sql` followed by `sql/seed.sql` (for example in phpMyAdmin's SQL tab).
4. Copy `includes/config.example.php` to `includes/config.php` and fill in your database details.
5. Open the site in your browser, e.g. `http://localhost/calm-space/`.

The sample data creates an admin account (username `admin`, password `ChangeMe!2026`). Change it after your first login.

## Built with

PHP 8 · MySQL · PDO · JavaScript (Fetch API) · HTML5 · CSS3

## What I learned

Designing a database with real relationships, building a JSON API with proper status codes and validation, and securing a web app properly: hashed passwords, prepared statements, CSRF tokens and safe file uploads. The trickiest part was making the diary update instantly with `fetch()` while still validating everything on the server.
