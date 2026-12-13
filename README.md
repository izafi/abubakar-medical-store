<p align="center">
  <img src="public/images/logo.png" alt="Abubakar Medical Store Logo" width="150" />
</p>

<h1 align="center">Abubakar Medical Store</h1>

<p align="center">
  <strong>Pharmacy Management, Inventory Control &amp; Point of Sale (POS) System</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 13" />
  <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3+" />
  <img src="https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white" alt="Tailwind CSS 4" />
  <img src="https://img.shields.io/badge/Alpine.js-3-8BC0D0?style=flat-square&logo=alpinedotjs&logoColor=white" alt="Alpine.js 3" />
  <img src="https://img.shields.io/badge/MySQL-8+-4479A1?style=flat-square&logo=mysql&logoColor=white" alt="MySQL" />
</p>

---

## Overview

**Abubakar Medical Store** is a full-stack pharmacy management and Point of Sale (POS) web application built with **Laravel 13**, **MySQL**, **Blade**, **Alpine.js**, and **Tailwind CSS v4**. It provides end-to-end pharmacy operations including real-time stock and expiry tracking, FEFO (First-Expired, First-Out) batch dispensing, keyboard-first POS billing, printable A4 and 80mm thermal invoices, customer returns, role-based staff permissions, and 13 financial & inventory audit reports.

---

## Key Features

- **Dashboard Overview**
  - Real-time KPI summary cards (revenue, sales, active catalog, low stock, near-expiry, and expired alerts).
  - Sales trends and category analytics with quick one-click restock actions.
- **Medicine Counter**
  - Fast dispensing counter with instant search, category/dosage filtering, list & grid views, and direct add-to-POS bill workflow.
- **Medicines Catalog**
  - Manage brand names, optional generic names/strengths, distributors, manufacturers, therapeutic categories, dosage forms, and reorder thresholds.
  - Quick KPI filters for Total Catalog, Out of Stock, and Expired / Near Expiry items.
- **Inventory & Batch Management**
  - Batch-level tracking with rack/shelf locations, purchase & selling prices, expiry dates, stock adjustments, and complete stock movement audit history.
  - Live low-stock and expiry notifications in the header bell and sidebar badge without requiring page reloads.
- **Billing & POS**
  - Keyboard-first billing table (`F2` Save, `F4` Add Row, `F8` New Bill, `F9` Save & Print, arrow-key field navigation).
  - Supports **Cash**, **Card**, **JazzCash**, **EasyPaisa**, and **Bank Transfer** payment methods, discounts (`%` or fixed amount), and change calculation.
  - Printable **A4 Tax Invoice** and **80mm Thermal Receipt** with store branding, salesman details, and Urdu return policy terms.
- **Sales History & Customer Returns**
  - Filterable invoice history by payment method, date range, and search query, with expandable line-item details and customer return processing.
- **Staff & Roles (RBAC)**
  - Admin and staff account management with granular per-module permissions (`view`, `add`, `edit`, `delete`).
- **Financial & Inventory Reports**
  - 13 real-time printable reports covering daily/weekly/monthly sales, revenue, best-selling medicines, category stock valuation, low stock, out of stock, near expiry, expired stock, and batch audits.
- **System Settings**
  - Configurable store profile, contact info, drug license number, currency, low-stock and near-expiry thresholds, dispensing safety policies, and password management.
- **Responsive Design**
  - Optimized for desktop monitors, laptops, tablets, and mobile screens.

---

## Tech Stack

| Layer | Technology |
| --- | --- |
| **Backend** | Laravel 13, PHP 8.3+, Laravel Sanctum |
| **Database** | MySQL / MariaDB |
| **Frontend** | Blade Templates, Alpine.js 3, Tailwind CSS v4, Vite 8 |
| **Icons & Alerts** | Lucide Icons, SweetAlert2 |
| **Testing** | PHPUnit 12 |

---

## Local Installation

### Prerequisites
- PHP `^8.3` with required Laravel extensions (`pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`)
- Composer `2.x`
- Node.js `18+` & npm
- MySQL `8.0+` or MariaDB `10.6+`

### Step-by-Step Setup

1. **Clone the repository**
   ```bash
   git clone https://github.com/izafi/abubakar-medical-store.git
   cd abubakar-medical-store
   ```

2. **Install PHP & JavaScript dependencies**
   ```bash
   composer install
   npm install
   ```

3. **Configure environment variables**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Open `.env` and update your database credentials:
   ```env
   APP_NAME="Abubakar Medical Store"
   APP_URL=http://127.0.0.1:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=abubakar_medical_store
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Run database migrations & seeders**
   ```bash
   php artisan migrate --seed
   ```

5. **Build frontend assets**
   ```bash
   npm run build
   ```

6. **Start the local server**
   ```bash
   php artisan serve
   ```
   Visit `http://127.0.0.1:8000` in your browser.

---

## Development & Testing

- **Run Vite dev server with hot reload:**
  ```bash
  npm run dev
  ```
- **Run the automated test suite:**
  ```bash
  php artisan test
  ```

---

## Project Structure

```text
├── app/
│   ├── Constants/           # Pharmacy defaults & constants
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/V1/      # REST API endpoints
│   │   │   └── Web/         # Blade page controllers
│   │   └── Middleware/      # Auth, cookie token & RBAC checks
│   ├── Models/              # Eloquent models (Medicine, Batch, Sale, Invoice, Employee, ...)
│   └── Services/            # Core business logic (FEFO SaleService)
├── database/
│   ├── migrations/          # Schema migrations
│   └── seeders/             # Default settings & employee seeders
├── resources/
│   ├── css/                 # Tailwind CSS v4 styles
│   ├── js/                  # Alpine.js modules & API client
│   └── views/               # Blade layouts, pages, modals & components
├── routes/
│   ├── api.php              # /api/v1 routes
│   └── web.php              # Web application routes
└── tests/                   # Feature & unit test suite
```

---

## License

This project is licensed under the [MIT License](https://opensource.org/licenses/MIT).
