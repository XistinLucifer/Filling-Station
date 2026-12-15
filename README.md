# FuelStation — Authentication & Admin Demo\n\n> Faculty demonstration branch: `test-auth-admin`. This branch keeps the existing visual styling and focuses the public account login/signup/logout flow plus the protected admin dashboard. The main branch remains the complete project.\n\n## Demo scope\n\n- Customer login, signup, and logout from the existing customer portal.\n- Admin login, protected dashboard, and admin logout.\n- Existing admin dashboard layout and management panels are retained.\n\n---\n\n# FuelStation — Filling Station Website

A full-stack website for a filling / petrol station: a modern public site (live fuel
prices, services, gallery, testimonials, contact form) plus a password-protected
admin dashboard to customize everything — no code editing required after setup.

- **Backend:** Python (Flask)
- **Database:** MySQL
- **Frontend:** HTML/CSS/JS (server-rendered with Jinja2, no build step)

---

## 1. Requirements

- Python 3.9+
- MySQL Server 8.0+ (or MariaDB 10.4+) running locally or remotely

## 2. Set up the database

```bash
mysql -u root -p < schema.sql   # creates the `fuelstation` database + tables
mysql -u root -p < seed.sql     # loads sample fuel prices, services, testimonials
```

## 3. Install Python dependencies

```bash
python -m venv venv
source venv/bin/activate        # Windows: venv\Scripts\activate
pip install -r requirements.txt
```

## 4. Configure the database connection

The app reads its MySQL credentials from environment variables (see `config.py`).
Either export them, or create a `.env` file (loaded automatically):

```
MYSQL_HOST=localhost
MYSQL_PORT=3306
MYSQL_USER=root
MYSQL_PASSWORD=your_mysql_password
MYSQL_DB=fuelstation
SECRET_KEY=some-long-random-string
```

## 5. Create your admin login

Passwords are hashed, so the admin account is created with a script rather than
written directly into SQL:

```bash
python create_admin.py admin YourStrongPassword "Station Manager"
```

## 6. Run it

```bash
python app.py
```

- Public site: **http://localhost:5000**
- Admin dashboard: **http://localhost:5000/admin** (log in with the account from step 5)

## 7. Run locally with XAMPP

For a local XAMPP installation at `C:\xampp`, run `setup_xampp.bat` once. It starts
MySQL and Apache, creates/imports the database, enables Apache proxy support, and
registers `xampp_apache.conf`.

Install Python packages, start the Flask server, and then open the XAMPP URL:

```powershell
.venv\Scripts\python.exe -m pip install -r requirements.txt
start_local.bat
```

- Public site: **http://localhost/**
- Admin dashboard: **http://localhost/admin**
- Direct Flask server: **http://127.0.0.1:5000/**

The app uses XAMPP MySQL by default through `.env`. To use SQLite instead, set
`DB_BACKEND=sqlite` in `.env`.

---

## What you can customize from the admin dashboard

No code changes needed for day-to-day updates:

- **Fuel Prices** — add/edit/hide fuel or gas grades and their per-unit price; shown
  live on the homepage's pump-display card.
- **Services** — add/edit/hide services (car wash, tyre check, EV charging, etc.),
  each with a title, description and icon.
- **Testimonials** — manage customer reviews shown on the homepage.
- **Messages** — read enquiries submitted through the public contact form.
- **Site Settings** — station name, tagline, phone, email, address, opening hours,
  Facebook link, and the site's two theme colors (accent + secondary) — change
  these and the whole site's look updates instantly.
- **Security** — change the admin password.

## Project structure

```
fuelstation/
├── app.py                   # Flask app: routes, public API, admin API
├── config.py                # DB / secret-key configuration (env vars)
├── create_admin.py          # CLI tool to create/reset the admin login
├── schema.sql               # Database schema
├── seed.sql                 # Sample starter content
├── requirements.txt
├── templates/
│   ├── index.html            # Public homepage
│   └── admin/
│       ├── login.html
│       └── dashboard.html
└── static/
    ├── css/                  # Public and admin stylesheets
    └── js/                   # Public and admin scripts
```

## Notes on going to production

- Set `debug=False` in `app.py` and run behind a real WSGI server (gunicorn/uWSGI)
  and a reverse proxy (nginx).
- Set a strong, random `SECRET_KEY` and never commit `.env` to source control.
- Use a dedicated MySQL user with only the privileges this app needs, rather than `root`.
- Serve the site over HTTPS so the admin login and session cookie are protected.
