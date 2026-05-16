# ✈️ SkyBook AI — Full-Stack Flight Booking System

## 🚀 Quick Setup on XAMPP

### Step 1 — Install XAMPP
Download from https://www.apachefriends.org and install.

### Step 2 — Copy Project
Copy the entire `SkyBook-AI` folder to:
```
C:\xampp\htdocs\SkyBook-AI\
```

### Step 3 — Start XAMPP
Open XAMPP Control Panel → Start **Apache** and **MySQL**.

### Step 4 — Create Database
1. Open browser → go to `http://localhost/phpmyadmin`
2. Click **New** → name it `skybook_ai` → click **Create**
3. Click the `skybook_ai` database → click **Import** tab
4. Choose file: `SkyBook-AI/database/skybook.sql`
5. Click **Go** — all tables and seed data will be imported

### Step 5 — Configure (if needed)
Open `includes/config.php` and verify:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // your MySQL password
define('DB_NAME', 'skybook_ai');
define('APP_URL',  'http://localhost/SkyBook-AI');
```

### Step 6 — Open the App
```
http://localhost/SkyBook-AI/index.html
```

---

## 🔐 Default Login Credentials

### User Account
- Email: `john@example.com`
- Password: `password`

### Admin Account
- URL: `http://localhost/SkyBook-AI/admin/index.php`
- Email: `admin@skybook.ai`
- Password: `password`

---

## 📁 Project Structure

```
SkyBook-AI/
├── index.html              ← Home page (hero, search, destinations, offers)
├── login.php               ← User login
├── register.php            ← User registration
├── dashboard.php           ← User dashboard (bookings, profile, notifications)
├── search-flight.php       ← Flight search results
├── seat-booking.php        ← Interactive seat map + AI recommendations
├── payment.php             ← Payment gateway (UPI, card, net banking)
├── ticket.php              ← E-ticket with QR code
├── logout.php              ← Session logout
│
├── admin/
│   ├── index.php           ← Admin login
│   ├── admin-dashboard.php ← Overview stats + charts
│   ├── manage-flights.php  ← Add/Edit/Delete flights
│   ├── manage-users.php    ← View/Block/Delete users
│   ├── bookings.php        ← All bookings management
│   ├── analytics.php       ← Revenue charts, route stats
│   ├── sidebar.php         ← Shared sidebar component
│   └── admin-logout.php    ← Admin logout
│
├── css/
│   ├── style.css           ← Main styles (glassmorphism, animations)
│   └── dashboard.css       ← Dashboard/admin styles
│
├── js/
│   ├── script.js           ← Main JS (dark mode, chatbot, validation)
│   └── seat-map.js         ← Interactive seat map class
│
├── includes/
│   ├── config.php          ← App configuration
│   ├── db.php              ← Database singleton (PDO-style with MySQLi)
│   ├── functions.php       ← All helper functions
│   ├── validate_coupon.php ← AJAX coupon validation
│   └── ai_recommend.php    ← AJAX AI seat recommendation
│
└── database/
    └── skybook.sql         ← Complete database schema + seed data
```

---

## ✨ Features

| Feature | Status |
|---------|--------|
| User Registration & Login | ✅ |
| Secure Password Hashing (bcrypt) | ✅ |
| Flight Search (city, date, class, pax) | ✅ |
| Interactive Seat Map (click to select) | ✅ |
| AI Seat Recommendations | ✅ |
| Meal & Baggage Options | ✅ |
| Coupon Code Validation (AJAX) | ✅ |
| Payment (UPI/Card/Net Banking) | ✅ |
| E-Ticket Generation | ✅ |
| Print / Download Ticket | ✅ |
| User Dashboard | ✅ |
| Booking Cancellation | ✅ |
| Notifications System | ✅ |
| Admin Dashboard with Charts | ✅ |
| Flight Management (CRUD) | ✅ |
| User Management (Block/Delete) | ✅ |
| Booking Management | ✅ |
| Analytics & Revenue Reports | ✅ |
| Dark Mode Toggle | ✅ |
| AI Chatbot (SkyBot) | ✅ |
| Mobile Responsive | ✅ |
| SQL Injection Prevention | ✅ |
| XSS Prevention | ✅ |

---

## 🎁 Coupon Codes (Pre-loaded)

| Code | Discount | Min Amount |
|------|----------|------------|
| `SUMMER20` | 20% off | ₹3,000 |
| `FIRST500` | ₹500 off | ₹2,000 |
| `INTL15` | 15% off | ₹15,000 |
| `WEEKEND1000` | ₹1,000 off | ₹5,000 |

---

## 🛡️ Security Features
- All DB queries use prepared statements (no SQL injection)
- Passwords hashed with bcrypt (cost 12)
- Input sanitized with `htmlspecialchars` + `strip_tags`
- Session-based auth with `httponly` cookies
- Admin and user sessions are separate

---

## 📞 Support
Built with ❤️ — SkyBook AI v1.0.0
