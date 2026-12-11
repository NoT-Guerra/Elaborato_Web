# University Marketplace

[![CI](https://github.com/NoT-Guerra/Elaborato_Web/actions/workflows/ci.yml/badge.svg)](https://github.com/NoT-Guerra/Elaborato_Web/actions/workflows/ci.yml)

A web marketplace where university students buy and sell textbooks, notes and study material, both physical items and digital PDF notes. Team project for the *Web Technologies* course at the University of Bologna (Cesena campus).

## Screenshots

| Home page (mockup) | Admin panel |
|---|---|
| ![Home page mockup](mockup/pc/Index.png) | ![Admin panel](docs/screenshots/admin.png) |

## Features

**Authentication and profile**
- Registration and login with separate user and admin roles (passwords stored with `password_hash`).
- Password reset by an admin.
- User profile with faculty preference.

**Listings**
- Listings for physical books and for digital notes (PDF upload with preview).
- Filters by category, condition, faculty and degree course.
- Persistent cart and wishlist (favourites).
- "My listings" and "My purchases" pages.

**Checkout**
- Simulated checkout with order summary.
- Immediate download of purchased digital content.

**Admin panel**
- User management and listing moderation.
- Management of faculties and courses.
- Marketplace statistics.

## Tech stack

- **Backend**: PHP (mysqli, prepared statements)
- **Database**: MySQL, normalised to 3NF
- **Frontend**: HTML5, CSS, JavaScript, Bootstrap 5, Bootstrap Icons, Font Awesome
- **Web server**: Apache (XAMPP or Docker)
- **DevOps**: Docker Compose (Apache + PHP 8.3, MariaDB), GitHub Actions
- Responsive design, with desktop and mobile mockups in `mockup/`

## Database design

The schema (`facolta`, `utenti`, `corso_studio`, `categoria_prodotto`, `condizione_prodotto`, `annuncio`, `annuncio_pdf`, `carrello`, `preferiti`, `vendita`) is normalised to 3NF.

- A listing (`annuncio`) represents the act of selling, separated from the item details and the attached PDF (`annuncio_pdf`).
- Digital notes have unlimited quantity: every sale is recorded in `vendita` without removing the listing, so the same notes can be sold many times.

## Project structure

```
app/config/database.php  Database connection settings
app/security.php         CSRF helpers and private PDF storage path
db/                      SQL scripts: schema ("Creazione db.sql"), sample data ("Popolazione db.sql") and migrations/
public/                  Application entry point (index.php) and pages
  auth/                  Login, registration, logout, password reset
  shop/                  Listing details, publishing, cart, checkout, PDF download
  user/                  My listings, purchases, favourites
  admin/                 Admin panel
  assets/                CSS, images and uploaded files
storage/pdf/             Sold PDFs, outside the web root (demo files included)
mockup/                  Desktop and mobile UI mockups
```

## Getting started

### Quick start with Docker

```bash
docker compose up --build
```

Then open <http://localhost:8080>. On the first start MariaDB creates the schema and loads the sample data. Only `public/` is served, so `app/`, `db/` and `storage/` are not reachable from the browser.

### With XAMPP

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Clone the repository into XAMPP's `htdocs` directory.
3. Create the database by running `db/Creazione db.sql` (creates `marketplace_universitario`), then `db/Popolazione db.sql` for sample data.
4. Set your MySQL credentials in `app/config/database.php`, or with the `DB_HOST`, `DB_USER`, `DB_PASSWORD` and `DB_NAME` environment variables.
   If you created the database before the `is_attivo` column was added, run `db/migrations/001_add_utenti_is_attivo.sql` once.
5. Open <http://localhost/Elaborato_Web/public/index.php>.

### Demo accounts

All sample users have the password `password`. `marco.bianchi@university.it` is the admin, and the others (e.g. `giulia.rossi@studio.unibo.it`) are students.

### Sample images

The photos used by the sample listings and the "Chi siamo" page are stored in `public/assets/img/sample-*.jpg`, so the demo works offline and does not depend on external hotlinks. They come from [Unsplash](https://unsplash.com) and are used under the [Unsplash License](https://unsplash.com/license).

### Continuous integration

GitHub Actions checks the syntax of every PHP file, then starts the stack with Docker Compose and runs a smoke test (home page, demo login, private PDF storage).

## Security notes

- Passwords are hashed with `password_hash`, and all queries with user input use prepared statements.
- Sold PDFs are stored in `storage/pdf/`, outside `public/`, and are served only by `public/shop/download_pdf.php` after checking that the logged-in user bought them. `storage/.htaccess` blocks direct access when the whole repository sits under Apache's document root.
- The listing form and all admin actions (add/remove faculties, courses and listings, remove users, reset passwords) require a CSRF token.
- Removing a user who bought or sold something deactivates the account and hides their listings instead of deleting them, so buyers keep access to the PDFs they purchased.

## Authors

- Nicholas Guerra ([@NoT-Guerra](https://github.com/NoT-Guerra))
- Matteo Botteghi
- Cristian Qorri
