# Project File Overview

This document provides a brief description of each file in the Student Tracking System project to help you understand the codebase.

## Core Application (Root)
These files implement the main user interface and business logic.

- **`index.php`**: The entry point of the application. It automatically checks if a user is logged in and redirects them to either `dashboard.php` (if logged in) or `login.php` (if not).
- **`login.php`**: The authentication page. It handles user login by validating credentials against the `advisors` database table and initializing the user session.
- **`logout.php`**: A simple script that destroys the current user session and redirects the user back to the login page.
- **`dashboard.php`**: The main landing page for logged-in users. It displays an overview of key statistics (total students, active enrollments, etc.) and visual charts representing academic standing.
- **`students.php`**: The student management interface. It lists all students and provides functionality to add new students, edit existing profiles, or delete records via modal forms.
- **`student_details.php`**: A detailed profile view for a specific student. It shows their personal information, GPA, academic standing, and a complete history of their course enrollments and grades.
- **`courses.php`**: Manages the course catalog. It lists available courses and allows administrators to add, update, or remove courses.
- **`enrollments.php`**: Manages student enrollments. It allows linking students to courses for specific semesters and updating their grades.
- **`reports.php`**: A dedicated page for analytics. It features charts and tables showing academic standing distributions, enrollment trends, and top-performing students.

## Configuration & Database
Files related to system configuration and data storage.

- **`config/database.php`**: Contains the `Database` class responsible for connecting to the MySQL database. It uses `PDO` for secure connections and loads credentials from the `.env` file.
- **`database/schema.sql`**: The SQL DDL (Data Definition Language) script that defines the database structure, including tables for `advisors`, `students`, `courses`, and `enrollments`. It also contains the very initial data like admin user, majors and courses.
- **`database/seed_data.sql`**: An SQL script pre-filled with dummy data (sample students, courses, enrollments) to populate the database for testing and development purposes.
- **`.env.example`**: A template file for environment variables. It shows the required format for database credentials (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`) that should be copied to a real `.env` file.

## Shared Components (Includes)
Reusable code blocks used across multiple pages.

- **`includes/auth.php`**: Contains helper functions for authentication security, such as `isLoggedIn()` to check session status, `requireLogin()` to protect pages, and CSRF token generation.
- **`includes/header.php`**: The global HTML header included at the top of every page. It loads CSS libraries (Bootstrap), opens the HTML structure, and renders the navigation bar and sidebar.
- **`includes/footer.php`**: The global HTML footer included at the bottom of every page. It closes the main HTML tags and loads necessary JavaScript libraries (Bootstrap, Chart.js).

## System & Deployment
Scripts and configuration for setting up and running the application.

- **`native_scripts.sh`**: A shell utility script for managing the application services. It provides a menu to start/stop Apache/MySQL, view logs, and backup/restore the database.
- **`setup_native.sh`**: An automated installation script for Linux environments. It installs the required LAMP stack (Linux, Apache, MySQL, PHP), configures the database, and deploys the application files.
- **`apache-config/000-default.conf`**: A sample Apache virtual host configuration file used by the deployment scripts to configure the web server.
- **`README.md`**: The primary documentation file for the project, containing setup instructions, project overview, and usage guides.
