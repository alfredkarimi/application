MUKURE WARD BURSARY APPLICATION - SETUP

FILES
- index.html, index.css, index.js: applicant-facing form and design.
- submit.php: validates and saves submissions and uploaded documents.
- admin_login.php: standalone admin login page.
- admin.php: password-protected admin dashboard to view applicants, approve/reject, and export Excel.
- config.php: MySQL connection settings and admin login settings.
- database.sql: creates the database and applications table.
- uploads/: stores uploaded ID documents; direct web access is denied by .htaccess.

REQUIREMENTS
- PHP 8.0+ with PDO MySQL and Fileinfo extensions enabled.
- MySQL or MariaDB.
- Apache (for the included uploads/.htaccess protection) or equivalent server-side access rules.

LOCAL SETUP WITH XAMPP
1. Copy the complete mukure_bursary_application folder into C:\\xampp\\htdocs\\.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Open http://localhost/phpmyadmin and import database.sql.
4. Open config.php and set the correct database username and password.
5. Ensure the uploads folder is writable by the PHP process. Keep it non-public; the supplied .htaccess blocks direct access when using Apache.
6. Open http://localhost/mukure_bursary_application/ in your browser.

LIVE HOSTING
Upload all files to a PHP-enabled hosting account, create a MySQL database and database user in the hosting control panel, import database.sql, then update config.php with the hosting database credentials. Ensure uploaded documents are stored outside the public web root where possible; otherwise retain server rules that deny direct access to uploads. Use HTTPS.

ADMIN PANEL
- Open /admin_login.php (the top-left Admin login button) and sign in.
- After login, you are redirected to /admin.php for applicants and approval.
- Default starter credentials: username "admin", password "Admin@12345" (configured in config.php as a password hash).
- Change ADMIN_USERNAME and ADMIN_PASSWORD_HASH in config.php before going live.
- The "Export to Excel" button downloads an Excel-compatible .xls file containing all applicant records.

BEHAVIOUR
- National ID is mandatory; voters card is optional.
- Each upload accepts PDF, JPG or PNG up to 5 MB. PHP also checks actual MIME type.
- After a successful server/database submission, the applicant can download a PDF copy of the entered form details. Uploaded ID images/documents are not embedded in that PDF.
- The PDF library is loaded from a CDN, so the applicant needs an internet connection when downloading the PDF.

SECURITY / PRODUCTION NOTES
- Do not publish database credentials or make config.php downloadable. Keep PHP execution enabled only where required.
- Change the default admin password before deployment and use HTTPS so login credentials are protected in transit.
- Restrict database access to the application host and create a database user with only the required privileges.
- Add a privacy notice, retention policy, stronger admin access controls (IP allowlist/2FA), audit logging, backups, and any required consent/legal basis before collecting real applicant identity documents. Consider storing uploads outside the public web root.
- This starter implementation does not include applicant login, email notifications, or an application editing workflow.
