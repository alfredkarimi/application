# Mukure Ward Bursary Application Portal

A simple PHP/MySQL web application for collecting Mukure Ward bursary applications online. Applicants submit their details and required documents, and administrators can sign in to review submissions and export them to Excel.

## Features

- **Applicant form**: Clean, responsive bursary application form (`index.html`).
- **Required/optional uploads**: National ID (required) and voter's card (optional).
- **Server-side validation**: Required fields, email, location/ward checks, file type/size checks (`submit.php`).
- **Secure file handling**: Uploads stored in `uploads/` with direct web access blocked by `.htaccess`.
- **Database storage**: Applications saved to MySQL (`database.sql`, `config.php`).
- **Applicant PDF copy**: After successful submission, applicant can download a PDF summary of entered details.
- **Admin panel**: Password-protected admin page to view applicants and export records (`admin.php`).
- **Excel export**: Downloads all applicant records as an Excel-compatible `.xls` file.

## Tech Stack

- HTML, CSS, JavaScript (frontend)
- PHP 8+ (server-side, PDO)
- MySQL / MariaDB (database)
- jsPDF (CDN) for applicant-side PDF copy

## Project Structure

```text
.
├── index.html      # Applicant-facing application form
├── index.css       # Shared styling (form + admin panel)
├── index.js        # Form behavior, validation, submission, PDF download
├── submit.php      # Validates and saves application submissions
├── admin_login.php # Standalone admin login page
├── admin.php       # Admin dashboard, applicant table, approval, Excel export
├── config.php      # Database credentials + admin login settings
├── database.sql    # Database/table schema
├── uploads/        # Uploaded documents (protected from direct access)
├── .htaccess       # Apache upload-access protection
└── README.txt      # Setup/operations notes
```

## Requirements

- PHP 8.0+ with **PDO MySQL** and **Fileinfo** extensions enabled
- MySQL or MariaDB
- Apache (recommended, for included `.htaccess` protection) or equivalent server rules
- Internet connection for the jsPDF CDN (used for applicant PDF download)

## Local Setup (XAMPP)

1. Copy this project folder into `C:\xampp\htdocs\` (or your web root).
2. Start **Apache** and **MySQL**.
3. Import `database.sql` in phpMyAdmin (or run it in MySQL).
4. Update database credentials in `config.php`.
5. Ensure `uploads/` is writable by PHP.
6. Open the form: `http://localhost/<project-folder>/`

## Admin Panel

- Login page: `/admin_login.php` (the grey top-left **Admin login** button opens this page)
- After login, users are redirected to `/admin.php` to review applicants, approve/reject, and export records
- Default starter credentials (change before live use):
  - Username: `admin`
  - Password: `Admin@12345`
- Admin credentials are configured in `config.php`:
  - `ADMIN_USERNAME`
  - `ADMIN_PASSWORD_HASH`

To generate a new password hash:

```bash
php -r "echo password_hash('YOUR_NEW_PASSWORD', PASSWORD_DEFAULT), PHP_EOL;"
```

Paste the generated hash into `ADMIN_PASSWORD_HASH` in `config.php`.

## How It Works

1. Applicant completes the form and uploads required document(s).
2. `submit.php` validates input/files and stores the record in MySQL.
3. Uploaded files are saved in `uploads/` with randomized names.
4. On success, the applicant receives a reference number and can download a PDF summary.
5. Admin signs in at `admin.php` to review applications and export all records to Excel.

## Security Notes

- **Change the default admin password** before deployment.
- Use **HTTPS** in production.
- Do not expose `config.php` or database credentials.
- Keep `uploads/` non-public; store outside web root when possible.
- Create a DB user with least-privilege access.
- For real personal data, add: privacy notice, consent/legal basis, retention policy, backups, audit logging, and stronger admin controls (2FA/IP allowlist/rate limiting).
- This starter does not include applicant accounts, email notifications, or an application editing workflow.

## License

No license specified. Add a license file if you plan to distribute this project.
