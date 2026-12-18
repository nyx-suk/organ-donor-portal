LIFELINK - ORGAN DONOR REGISTRATION PORTAL
===========================================

TECHNOLOGIES
- HTML5
- CSS3
- Bootstrap 5.3
- JavaScript
- jQuery 3.7
- PHP (scratch-coded procedural PHP)
- MySQL
- MySQLi prepared statements

FEATURES
1. Online donor registration form.
2. Personal, contact, medical, donation and emergency contact details.
3. Multiple organ/tissue checkbox selections.
4. Medical history checkbox selections.
5. Optional PDF/JPG/PNG document upload (max 3 MB).
6. Client-side validation using HTML and jQuery.
7. Server-side validation using PHP.
8. Insert submitted data into MySQL.
9. Store multiple checkbox selections in related tables.
10. Display submitted information on a confirmation page.
11. Fetch and display all registrations from MySQL in donors.php.
12. Responsive Bootstrap UI and jQuery animations.

SETUP (XAMPP)
1. Install and open XAMPP.
2. Start Apache and MySQL.
3. Copy the complete 'organ_donor_portal' folder into:
   C:\xampp\htdocs\
4. Open phpMyAdmin:
   http://localhost/phpmyadmin
5. Select Import and import:
   organ_donor_portal/database/organ_donor.sql
   OR open the SQL file and execute it in phpMyAdmin.
6. Check db_connect.php:
   host=localhost, username=root, password="" and database=organ_donor_db.
   Change the values if your MySQL setup uses a different password.
7. Ensure the uploads folder is writable by the web server.
8. Open:
   http://localhost/organ_donor_portal/

PAGES
- index.php: registration form and INSERT operations.
- success.php: fetches and displays the submitted donor record.
- donors.php: retrieves and displays all donor records.
- db_connect.php: database connection.
- assets/css/style.css: custom theme.
- assets/js/validation.js: jQuery validation and animations.

DATABASE TABLES
- donors: main registration information.
- medical_history: multiple medical history selections.
- organ_preferences: multiple organ/tissue preferences.
- documents: optional document metadata table reserved for extension.

IMPORTANT NOTES
- This is an academic demonstration, not an official donor registration service.
- Do not use real sensitive personal or medical data in a classroom demo.
- The donors.php page is intentionally a simple demonstration listing. Add login,
  role-based access control, CSRF protection, audit logging and stronger privacy
  controls before any real deployment.
- Configure PHP upload_max_filesize and post_max_size if needed.
- Bootstrap and jQuery are loaded from CDNs, so internet access is needed unless
  you download and serve those libraries locally.

EXPERIMENT REQUIREMENT MAPPING
- HTML/CSS/Bootstrap: registration UI and responsive styling.
- JavaScript/jQuery: animation, file feedback, checkbox interaction, validation.
- PHP scratch code: form processing, validation, upload, SQL statements.
- Database connection: db_connect.php using mysqli_connect.
- INSERT: donors, medical_history, organ_preferences.
- SELECT/retrieval: success.php and donors.php.
- Multiple checkbox storage: separate related tables.
- File upload: uploads/ with MIME and size checks.
