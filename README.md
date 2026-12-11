# University Marketplace

A web marketplace where university students buy and sell textbooks, notes and study material, both physical items and digital PDF notes. Team project for the *Web Technologies* course at the University of Bologna (Cesena campus).

## Features

**Authentication and profile**
- Registration and login with separate user and admin roles (passwords stored with `password_hash`).
- Password reset.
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
- **Web server**: Apache (XAMPP)
- Responsive design, with desktop and mobile mockups in `mockup/`

## Database design

The schema (`facolta`, `utenti`, `corso_studio`, `categoria_prodotto`, `condizione_prodotto`, `annuncio`, `annuncio_pdf`, `carrello`, `preferiti`, `vendita`) is normalised to 3NF.

- A listing (`annuncio`) represents the act of selling, separated from the item details and the attached PDF (`annuncio_pdf`).
- Digital notes have unlimited quantity: every sale is recorded in `vendita` without removing the listing, so the same notes can be sold many times.

## Project structure

```
app/config/database.php  Database connection settings
db/                      SQL scripts: schema ("Creazione db.sql") and sample data ("Popolazione db.sql")
public/                  Application entry point (index.php) and pages
  auth/                  Login, registration, logout, password reset
  shop/                  Listing details, publishing, cart, checkout, PDF download
  user/                  My listings, purchases, favourites
  admin/                 Admin panel
  assets/                CSS, images and uploaded files
mockup/                  Desktop and mobile UI mockups
```

## Getting started

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Clone the repository into XAMPP's `htdocs` directory.
3. Create the database by running `db/Creazione db.sql` (creates `marketplace_universitario`), then `db/Popolazione db.sql` for sample data.
4. Set your MySQL credentials in `app/config/database.php`.
5. Open <http://localhost/Elaborato_Web/public/index.php>.

## Authors

- Nicholas Guerra ([@NoT-Guerra](https://github.com/NoT-Guerra))
- Matteo Botteghi
- Cristian Qorri
