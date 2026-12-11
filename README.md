# Online Application & Registration Portal

A responsive web application built with **HTML5, CSS3, JavaScript, jQuery, and PHP** for submitting an online application/registration form and displaying a formatted, printable registration confirmation upon success.

## Project Structure

- `index.html` — Semantic HTML5 registration form with jQuery 3.7.1 CDN
- `css/style.css` — Responsive CSS3 layout, pill controls, validation states, and `@media print` formatting
- `js/script.js` — JavaScript & jQuery client-side validation, live character/skill counters, AJAX submission, and DOM rendering
- `submit.php` — PHP 8+ server-side validation, sanitization, Application ID generation, JSON API response (for AJAX), and styled HTML fallback response
- `Dockerfile` — Container definition (`php:8.3-apache`) for cloud platforms like Render, Railway, and Fly.io
- `composer.json` — Empty manifest for PHP platform auto-detection (e.g., Railway / Heroku)

## Running Locally

Using PHP's built-in development server:

```bash
php -S localhost:8000
```

Then open `http://localhost:8000` in your browser. (Or copy the folder into `C:\xampp\htdocs\online-registration-app` and start Apache in XAMPP.)

## Hosting on a Cloud Platform

### Option 1: Render (Free Web Service via Docker)
1. Push this folder to a GitHub repository.
2. Go to [Render](https://render.com) -> **New +** -> **Web Service**.
3. Connect your GitHub repository.
4. Select **Docker** as the Runtime (Render automatically detects the included `Dockerfile`).
5. Choose the **Free** instance type and click **Create Web Service**.

### Option 2: Railway
1. Connect your GitHub repository (or deploy directly via Railway's CLI/plugin).
2. Railway automatically builds using the included `Dockerfile` or `composer.json` and exposes the live public URL.

### Option 3: Free PHP Shared Hosting (InfinityFree / AwardSpace)
1. Upload `index.html`, `submit.php`, `css/style.css`, and `js/script.js` into the `htdocs/` (or `public_html/`) folder via File Manager or FTP.
2. Visit your assigned subdomain to test the live form.
