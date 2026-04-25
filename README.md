# OrderFlow — Order Management Dashboard
## Assignment #15 | Student: DOUALA CHANYON GILVANO

---

## 📋 Project Overview

A complete, professional Order Management Dashboard built with:
- **Frontend:** HTML5, CSS3 (custom animations & transitions), JavaScript
- **Backend:** PHP 8.0+
- **Database:** MySQL / MariaDB

---

## 📂 File Structure

```
order-dashboard/
├── index.php              ← Screen 1: Login
├── dashboard.php          ← Screen 2: Main Dashboard
├── orders.php             ← Screen 3: Orders List
├── order_detail.php       ← Screen 4: Order Details
├── status_update.php      ← Screen 5: Status Update
├── reports.php            ← Screen 6: Reports
├── profile.php            ← Screen 7: Profile & Requirements
├── logout.php             ← Logout handler
├── database.sql           ← Full SQL with seed data
├── css/
│   ├── main.css           ← Main styles
│   └── animations.css     ← All animations & transitions
├── js/
│   └── main.js            ← JavaScript logic
├── includes/
│   ├── config.php         ← DB config, helpers
│   ├── header.php         ← Shared header/nav
│   └── footer.php         ← Shared footer
└── api/
    └── pending_count.php  ← AJAX endpoint
```

---

## ⚡ Setup Instructions

### 1. Requirements
- PHP 8.0 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Apache or Nginx with PHP support (XAMPP, WAMP, Laragon, etc.)

### 2. Database Setup
```sql
-- In phpMyAdmin or MySQL CLI:
SOURCE /path/to/order-dashboard/database.sql;
```
Or paste the contents of `database.sql` into phpMyAdmin's SQL editor.

### 3. Configure Database
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');   // Your DB host
define('DB_USER', 'root');        // Your DB username
define('DB_PASS', '');            // Your DB password
define('DB_NAME', 'order_management');
```

### 4. Deploy
Copy the entire `order-dashboard/` folder to your web server's document root:
- **XAMPP:** `C:/xampp/htdocs/order-dashboard/`
- **WAMP:** `C:/wamp64/www/order-dashboard/`
- **Linux:** `/var/www/html/order-dashboard/`

### 5. Access
Open your browser: `http://localhost/order-dashboard/`

---

## 🔐 Demo Login Credentials

| Email | Password | Role |
|-------|----------|------|
| admin@orderdash.com | password | Admin |
| manager@orderdash.com | password | Manager |

---

## ✅ Implemented Screens

| # | Screen | File | Features |
|---|--------|------|---------|
| 1 | Login | `index.php` | Form validation, session auth, error handling |
| 2 | Orders List | `orders.php` | Search, filter by status/payment, pagination |
| 3 | Order Details | `order_detail.php` | Progress tracker, items table, status history timeline |
| 4 | Status Update | `status_update.php` | Live preview, quick actions, status logging |
| 5 | Reports | `reports.php` | Revenue charts, donut chart, top customers, KPIs |
| 6 | Profile | `profile.php` | Edit profile, change password, system requirements |
| Dashboard | Dashboard | `dashboard.php` | Stats overview, recent orders, charts |

---

## 🎨 Design Features

- **Dark professional theme** with custom CSS variables
- **Smooth animations:** page entry, staggered rows, bar chart fill, timeline dots
- **Micro-interactions:** hover states, badge previews, live filter
- **Responsive:** mobile sidebar with overlay, responsive grids
- **Typography:** Syne (display) + DM Sans (body)
- **Donut charts** built with inline SVG
- **Bar charts** with animated fill-on-load

---

## 📊 Database Schema

- `users` — admin accounts
- `customers` — customer records
- `products` — product catalog
- `orders` — main orders table
- `order_items` — order line items
- `status_logs` — full audit trail of status changes
