# School Attendance & Study Monitoring System

This is a complete web application for managing school attendance in real-time using QR codes and geofencing, built with PHP, MySQL, HTML, and CSS.

## System Features
- **Role-Based Access:** Super Admin, Teacher, and Student roles with different permissions.
- **QR Code Attendance:** Teachers generate unique QR codes for each study session.
- **Geofence Validation:** Student attendance is only marked if they are within a specified radius of the session location.
- **Real-time Tracking:** Attendance is recorded instantly in the database.
- **User & Class Management:** Admins have full CRUD (Create, Read, Update, Delete) control over users and classes.
- **Reporting:** Generate and export reports on attendance and absentees.
- **Audit Logs:** All major actions are logged for security and data consistency tracking.

---

## How to Run the System

To run this application, you need a local web server environment that supports PHP and MySQL. The easiest way to get this is by installing **XAMPP** or **WAMP**.

- **XAMPP:** [Download XAMPP](https://www.apachefriends.org/index.html) (Recommended for Windows, macOS, and Linux)
- **WAMP:** [Download WAMP](https://www.wampserver.com/en/) (Windows only)

### Step-by-Step Installation Guide

**Step 1: Place the Project Files**
1.  Download or copy all the project files into a single folder (e.g., `school-attendance`).
2.  Move this folder into your web server's root directory.
    -   If you are using **XAMPP**, this directory is typically `C:/xampp/htdocs/`.
    -   If you are using **WAMP**, this directory is typically `C:/wamp64/www/`.

**Step 2: Create the Database**
1.  Start the Apache and MySQL services from your XAMPP or WAMP control panel.
2.  Open your web browser and navigate to `http://localhost/phpmyadmin`.
3.  Click on the **"Databases"** tab.
4.  Under "Create database", enter the name `school_attendance` and click **Create**.

**Step 3: Import the Database Schema**
1.  Select the `school_attendance` database you just created from the left-hand menu in phpMyAdmin.
2.  Click on the **"Import"** tab at the top.
3.  Click on **"Choose File"** and select the `database.sql` file from this project.
4.  Scroll to the bottom and click **Go**. This will create all the necessary tables and insert the default user accounts.

**Step 4: Configure the Application**
1.  Open the `config.php` file in a code editor.
2.  Update the database credentials to match your local environment. For a default XAMPP installation, the settings are usually correct:
    ```php
    // Database configuration
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root'); // Default XAMPP username
    define('DB_PASS', '');     // Default XAMPP password is empty
    define('DB_NAME', 'school_attendance');
    ```
3.  **Important:** Also update the `APP_URL` to match your project folder name. For example, if your folder is named `school-attendance`, change it to:
    ```php
    define('APP_URL', 'http://localhost/school-attendance');
    ```

**Step 5: Launch the Application**
1.  Open your web browser and navigate to the URL you set in `config.php`.
2.  For example: `http://localhost/school-attendance`
3.  You should see the login page.

---

## Default Login Credentials

You can log in with these default accounts which were added during the database import.

-   **Super Admin:**
    -   Username: `admin`
    -   Password: `admin123`

-   **Teacher:**
    -   Username: `teacher1`
    -   Password: `teacher123`

-   **Student:**
    -   Username: `student1`
    -   Password: `student123`

The system is now ready to be used.
