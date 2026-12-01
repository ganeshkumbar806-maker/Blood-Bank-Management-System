# LifeConnect – Advanced Blood Bank Management System

Academic full-stack project using PHP 8+, MySQL 8+, HTML, CSS, Bootstrap-style responsive CSS and JavaScript.

## 1. Requirements
- XAMPP with Apache, PHP 8.2+ and MySQL 8+
- VS Code or another code editor
- Browser

## 2. Installation
1. Extract the `LifeConnect` folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL in XAMPP.
3. Open `http://localhost/phpmyadmin`.
4. Import `database/lifeconnect_database.sql`.
5. Check `config/database.php`. XAMPP commonly uses user `root` and an empty password locally.
6. Visit `http://localhost/LifeConnect/setup_admin.php`.
7. Create the first administrator using a strong password (12+ characters).
8. DELETE `setup_admin.php` after creating the administrator.
9. Visit `http://localhost/LifeConnect/`.

## 3. Account setup
- Register Donor accounts at `/auth/register.php`.
- Register Hospital accounts at `/auth/register.php`.
- Admin verifies hospital accounts at Admin > Hospitals.
- Donors and hospitals sign in at `/auth/login.php`.

## 4. Main workflows
### Admin
- Review donor and hospital accounts.
- Record donation events.
- Add individual blood units to inventory. Use unique unit codes.
- Review hospital requests and update their review status.

### Donor
- Update profile.
- View donation history.
- Register for listed donation camps.

### Hospital
- Register an account.
- Wait for admin verification.
- Submit a request for a blood group, component and quantity.
- Track request status.

## 5. Inventory workflow
This prototype records donation and inventory separately. An authorized operator records screening and processing outside this educational workflow, then adds a blood unit with a unique code and expiry date. Units should remain `quarantined` until all required tests and approvals are complete. The demo does not implement clinical compatibility, donor eligibility, laboratory testing, component processing, cold-chain monitoring or real release authorization.

The database includes a trigger that checks unit/request-line matching, unit status and expiry when an issue-item record is inserted. Production release must additionally use a properly authorized, transaction-safe workflow with row locking and full audit trails.

## 6. Security notes
- Passwords are stored with PHP `password_hash()` and checked with `password_verify()`.
- SQL uses PDO prepared statements.
- Forms use session CSRF tokens.
- Output is HTML-escaped.
- Use HTTPS, secure cookies, rate limiting, stronger authorization checks, backups and secrets management before any real deployment.
- Restrict the setup script and delete it after initial administrator creation.

## 7. Important limitations
This is a student project starter implementation. It is not suitable for real blood-bank operations or patient-care decisions. Do not enter real patient-identifying or sensitive clinical information. Blood compatibility, donor eligibility, testing, storage and release must be handled by qualified professionals under applicable regulations.

## 8. Suggested viva topics
- Primary key vs foreign key
- 1NF, 2NF and 3NF
- INNER JOIN and LEFT JOIN
- Aggregate functions and GROUP BY
- Indexes
- Views
- Triggers
- Transactions and rollback
- Prepared statements
- Password hashing and session management
