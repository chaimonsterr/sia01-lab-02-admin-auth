# Tarangkahan: University Admin Login

SIA01 Laboratory 2. A PHP and MySQL website where university admins can sign up, log in, log out and reset a forgotten password. The dashboard shows a log of these events.

## What you need

- XAMPP with PHP 8.1 or newer (or PHP and MySQL installed separately)

## How to run it

1. Download this repository (**Code > Download ZIP**) and extract it.
2. Open XAMPP and start **MySQL**.
3. Go to phpMyAdmin (start **Apache** too, then open http://localhost/phpmyadmin) and create a database named `sia01_admin`. The tables are created automatically.
4. Open a terminal in the project folder and run:

   ```
   php -S 127.0.0.1:8080
   ```

   If Windows says `php` is not recognized, use `C:\xampp\php\php.exe -S 127.0.0.1:8080`.
5. Open http://127.0.0.1:8080 in your browser.

The app uses the XAMPP default database login: user `root`, no password. If yours is different, change it in `db.php`.

## How to try it

1. **Sign up** with an email ending in `@university.example` and a password of at least 12 characters with a letter and a number. Example: `admin@university.example`
2. **Log in** to see the dashboard.
3. **Log out**, then click **Forgot your password?** The reset link appears on the page because this lab does not send real emails.

After 5 wrong passwords, that email is blocked for 15 minutes.

## Run the tests (optional)

```
php tests/run.php
php tests/my_tests.php
```

Diagrams are in `diagrams/`. Screenshots and test results are in `evidence/`.
