# 🍽️ Web-Based POS and Inventory Monitoring for Prakas Grill Cebu

**Prakas Grill POS** is a **Laravel-based web Point-of-Sales and inventory management system** developed for *Prakas Grill Cebu*.  
It automates order handling, stock tracking, and receipt generation while ensuring web security compliance.  
The system highlights **secure receipt printing**, **live stock deduction**, and **analytics-ready sales reporting** validated through **OWASP ZAP** vulnerability scans.

---

## 🚀 Key Features

- 💻 **POS Dashboard** with real-time menu search and stock-aware cart  
- 🧾 **Secure Receipt Modal** with print-only CSS styling and sanitized output  
- 💰 **Cash vs. GCash Flow** — dynamically hides “cash tendered” field when digital payment is selected  
- 📦 **Inventory Management** — full CRUD operations and automatic stock deduction after checkout  
- 📊 **Sales Reports** — date filters, charts, CSV export, and printable header layout  
- 🧪 **Automated Testing** — 28 test cases / 85 assertions covering checkout, redirects, and Blade compilation  
- 🔒 **Security-Hardened Build** — DOM-XSS fixed after OWASP ZAP scan and JavaScript sanitization  

---

## 🛠️ Tech Stack

| Layer | Technology |
|:------|:------------|
| Framework | **Laravel 12 (PHP 8.2)** |
| Front-end | **Blade**, **vanilla JavaScript**, **Chart.js**, **Tailwind-inspired CSS** |
| Database | **SQLite** (testing) / **MySQL / MariaDB** (production) |
| Testing | **PHPUnit** |
| Security | **OWASP ZAP 2.16.1** (manual & automated scans) |

---

## ⚙️ Prerequisites

- PHP ≥ 8.2  
- Composer  
- Node + npm  
- Database (MySQL / MariaDB)  
- *(Optional)* OWASP ZAP for manual or automated security testing  

---

## 🧩 Installation

```bash
git clone https://github.com/<your-username>/prakas-grill-pos.git
cd prakas-grill-pos
composer install
cp .env.example .env
# Update DB credentials and APP_URL (http://127.0.0.1:8001)
php artisan key:generate
php artisan migrate --seed
npm install && npm run build   # or npm run dev for local
php artisan serve --host=127.0.0.1 --port=8001
▶️ Running the App
Admin Login: admin@example.com / password

Cashier Login: cashier@example.com / password

Default routes:

/pos – main cashier interface

/inventory – stock management

/report – sales summaries

🧾 GCash mode automatically hides the Cash Tendered field.
🖨️ “Print Receipt” generates a sanitized, print-only modal output.

✅ Testing
Run the test suite:

bash
Copy code
./vendor/bin/phpunit
Includes 28 tests / 85 assertions covering:

Checkout flow & rollback

Validation and redirects

Blade view compilation

Inventory updates and session handling

🧠 Security Checks
DOM-based XSS vulnerability fixed by HTML escaping and URL sanitization in public/js/pos.js.

To rerun OWASP ZAP scan:

Launch ZAP

Target URL: http://127.0.0.1:8001

Use Active Scan → Strong policy for full coverage

Laravel middleware adds security headers:

X-Frame-Options

X-Content-Type-Options

Referrer-Policy

🖼️ Screenshot Section
(Insert or link screenshots here)

POS Dashboard – live cart and price computation

Receipt Modal – sanitized thermal layout

Inventory Screen – stock CRUD interface

Sales Report – charts and printable summary

☁️ Deployment Notes
bash
Copy code
php artisan migrate --force
npm run build
Configure environment variables in .env for production

Serve over HTTPS with a valid SSL certificate

Set up queue workers if asynchronous jobs are added later

Perform OWASP ZAP and PHPUnit regression tests before each update

📜 License / Credits
License: MIT (default Laravel license)

Developers: Kc Sarmiento
            Carl Anthony Ulep
            Johnklien Villanueva
            Kurt Patrick Cariaga

Acknowledgments: Prakas Grill Cebu management for cooperation during testing and deployment

💡 Developed as part of an academic project aligned with SDG 9 — Industry, Innovation, and Infrastructure.
