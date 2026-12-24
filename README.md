# Grading Management System

PHP 8+ and MySQL app designed to run in XAMPP.

## Setup
1. Start Apache and MySQL in XAMPP.
2. In phpMyAdmin, create a database named `grading_system` (utf8mb4).
3. If needed, update the centralized database settings in `backend/config.php` (XAMPP MySQL port is set to `3307`).
4. Create the administrator account directly in the `users` database table, then sign in. Admins can add teacher and student accounts from User management.
5. Sign in, create teacher and student accounts, then assign subjects to teachers.

For an existing database, import `migrate_student_assignments.sql` once in phpMyAdmin before using student–teacher assignment.

Teachers encode category grades (written work 30%, performance 50%, exam 20%) and submit them for admin review. Admins approve or lock submitted grades. Students can view released grades and print their report card from the browser.

## Modules
- Admin: class and teacher assignments, grade monitoring and approval, printable grade summaries, user accounts.
- Teacher: grade encoding and notifications.
- Student: released grades, printable report card, notifications.

This starter uses the local XAMPP defaults (`root`, blank password). Set a dedicated database account before deploying beyond a local development machine.
