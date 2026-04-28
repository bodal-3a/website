# 🛴 ScooterRent - Electric Scooter Rental Platform

A professional SaaS-level web application for managing an electric scooter rental platform. Built with **HTML5**, **CSS3**, **Vanilla JavaScript**, **PHP**, and **MySQL**.

![ScooterRent](https://img.shields.io/badge/SaaS-Ready-green)
![Status](https://img.shields.io/badge/Status-Production%20Ready-blue)
![Version](https://img.shields.io/badge/Version-1.0.0-orange)

## ✨ Features

### 👤 User Features
- ✅ User registration and authentication
- ✅ Scooter browsing with search & filter
- ✅ Real-time rental management
- ✅ Payment system
- ✅ Rental history
- ✅ Invoice/Contract generation
- ✅ Beautiful responsive dashboard

### 🔐 Admin Features
- ✅ Complete scooter management (CRUD)
- ✅ User management and analytics
- ✅ Real-time statistics & charts
- ✅ Revenue tracking
- ✅ Status management
- ✅ Performance metrics

### 🎨 UI/UX Highlights
- ✅ Modern, clean dashboard design
- ✅ Responsive (mobile, tablet, desktop)
- ✅ Smooth animations & transitions
- ✅ Professional color scheme (Blue theme)
- ✅ Intuitive navigation
- ✅ Fast & optimized performance
- ✅ Accessibility features

## 📋 Table of Contents

1. [Requirements](#requirements)
2. [Installation](#installation)
3. [Configuration](#configuration)
4. [Usage](#usage)
5. [Project Structure](#project-structure)
6. [Database Schema](#database-schema)
7. [API Endpoints](#api-endpoints)
8. [Demo Accounts](#demo-accounts)
9. [Security Features](#security-features)
10. [Troubleshooting](#troubleshooting)

## 🔧 Requirements

- **XAMPP** (includes Apache, PHP 7.4+, MySQL 5.7+)
- **PHP 7.4+** with extensions:
  - MySQLi
  - Session
  - JSON
- **MySQL 5.7+**
- **Modern Web Browser** (Chrome, Firefox, Safari, Edge)
- **Text Editor** (VS Code recommended)

## 💿 Installation

### Step 1: Download XAMPP

If you don't have XAMPP installed:
1. Download from https://www.apachefriends.org/
2. Install following the wizard
3. Launch XAMPP Control Panel

### Step 2: Clone/Copy Project

```bash
# Navigate to XAMPP htdocs directory
cd C:\xampp\htdocs  # Windows
# or
cd /Applications/XAMPP/htdocs  # Mac
# or
cd /opt/lampp/htdocs  # Linux

# Copy the project folder here
# Or clone if using git
git clone <repository-url> scooter-rental
```

### Step 3: Start XAMPP Services

1. Open XAMPP Control Panel
2. Click **"Start"** for:
   - Apache
   - MySQL

### Step 4: Create Database

1. Open **phpMyAdmin**: http://localhost/phpmyadmin
2. Click **"New"** button
3. Create database named: `scooter_rental`
4. Go to the **"Import"** tab
5. Select the `database.sql` file from the project root
6. Click **"Import"**

### Alternative: Command Line Import

```bash
mysql -u root -p scooter_rental < database.sql
```

### Step 5: Access Application

Open your browser and go to:
```
http://localhost/scooter-rental/
```

✅ **Installation complete!**

## ⚙️ Configuration

### Database Configuration (includes/db.php)

If you need to change database credentials:

```php
private $host = 'localhost';      // Database host
private $db = 'scooter_rental';    // Database name
private $user = 'root';            // Database user
private $pass = '';                // Database password
```

### File Permissions

Ensure these directories are writable:
```bash
chmod 755 includes/
chmod 755 admin/
chmod 755 assets/
```

## 🚀 Usage

### Landing Page
Visit **http://localhost/scooter-rental/** for:
- Hero section with CTA
- How it works (3 steps)
- Benefits section
- Smooth scrolling navigation

### User Workflow

1. **Register** - Create new account
2. **Browse** - Search & filter scooters
3. **Rent** - Select and confirm rental
4. **Track** - View active rental in dashboard
5. **Pay** - Process payment
6. **History** - View rental history & invoices

### Admin Workflow

1. **Login** as admin (see demo accounts)
2. **Dashboard** - View key metrics
3. **Manage Scooters** - Add, edit, delete
4. **View Users** - See user statistics
5. **Analytics** - Monitor revenue & performance

## 📁 Project Structure

```
scooter-rental/
├── index.php                    # Landing page
├── login.php                    # Login page
├── register.php                 # Registration page
├── logout.php                   # Logout handler
├── dashboard.php                # User dashboard
├── scooters.php                 # Available scooters list
├── rent.php                     # Rental confirmation
├── payments.php                 # Payment management
├── documents.php                # Invoices & contracts
├── database.sql                 # Database schema
│
├── /admin
│   ├── dashboard.php            # Admin dashboard
│   ├── scooters.php             # Scooter management
│   ├── users.php                # User management
│   └── stats.php                # Analytics & statistics
│
├── /includes
│   ├── db.php                   # Database connection class
│   ├── auth.php                 # Authentication class
│   └── functions.php            # Utility functions
│
└── /assets
    ├── css/
    │   └── style.css            # Main stylesheet (responsive)
    ├── js/
    │   └── app.js               # Main JavaScript (vanilla)
    └── images/                  # Image assets
```

## 🗄️ Database Schema

### Users Table
```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### Scooters Table
```sql
CREATE TABLE scooters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    model VARCHAR(100),
    price_per_hour DECIMAL(10, 2) NOT NULL,
    battery_level INT DEFAULT 100,
    status ENUM('Disponible', 'Louée', 'En maintenance', 'Endommagée'),
    gps_location VARCHAR(255),
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### Rentals Table
```sql
CREATE TABLE rentals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    scooter_id INT NOT NULL,
    start_date DATETIME NOT NULL,
    end_date DATETIME,
    status ENUM('En cours', 'Terminé', 'Annulé'),
    total_price DECIMAL(10, 2),
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (scooter_id) REFERENCES scooters(id)
);
```

### Payments Table
```sql
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    rental_id INT,
    amount DECIMAL(10, 2) NOT NULL,
    status ENUM('Payé', 'Non payé', 'Remboursé'),
    payment_date DATETIME,
    payment_method VARCHAR(50),
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (rental_id) REFERENCES rentals(id)
);
```

## 🌐 API Summary

### Authentication Endpoints
- `POST /login.php` - User login
- `POST /register.php` - User registration
- `GET /logout.php` - User logout

### User Endpoints
- `GET /dashboard.php` - View dashboard
- `GET /scooters.php` - List available scooters
- `POST /rent.php` - Rent a scooter
- `GET /payments.php` - View payments
- `GET /documents.php` - Generate documents

### Admin Endpoints
- `GET /admin/dashboard.php` - Admin dashboard
- `GET/POST /admin/scooters.php` - Manage scooters
- `GET /admin/users.php` - View users
- `GET /admin/stats.php` - View statistics

## 👥 Demo Accounts

### Admin Account
```
Email:    admin@scooter.com
Password: password123
```

### User Account
```
Email:    jean@email.com
Password: password123
```

## 🔒 Security Features

✅ **Password Hashing**
- Uses `password_hash()` with BCRYPT
- Secure password verification

✅ **Session Management**
- Session-based authentication
- Automatic timeout protection
- CSRF-like protections

✅ **Input Validation**
- Server-side data validation
- SQL injection prevention via `real_escape_string()`
- XSS prevention with `htmlspecialchars()`

✅ **Role-Based Access Control**
- User vs Admin roles
- Protected admin routes
- Session-based authorization

✅ **Data Protection**
- Prepared statements ready (can be enhanced)
- Sensitive data not logged
- Secure error handling

## 🎨 Customization Guide

### Change Primary Color
Edit `/assets/css/style.css`:
```css
:root {
    --primary: #1976D2;        /* Change this */
    --primary-light: #64B5F6;
    --primary-dark: #0D47A1;
}
```

### Add New Scooter Status
1. Edit `database.sql` - ENUM in scooters table
2. Update `/includes/functions.php` - Add badge color
3. Update admin pages to allow selection

### Modify Rental Duration Calculation
Edit `/includes/functions.php` - `calculateRentalPrice()` function

## 📱 Responsive Breakpoints

- **Desktop**: 1200px+
- **Tablet**: 768px - 1199px
- **Mobile**: < 768px

All pages are optimized for these breakpoints.

## 🐛 Troubleshooting

### Problem: "Connection refused" error
**Solution**: 
- Ensure MySQL is running in XAMPP Control Panel
- Check database credentials in `/includes/db.php`
- Verify database name is `scooter_rental`

### Problem: "Database error: SQLSTATE[HY000]"
**Solution**:
- Import database.sql again
- Check database encoding is UTF-8mb4
- Verify MySQL username/password

### Problem: "Class not found" error
**Solution**:
- Verify includes/db.php and includes/auth.php exist
- Check file include paths
- Ensure PHP includes is configured correctly

### Problem: CSS/JS not loading
**Solution**:
- Clear browser cache (Ctrl+Shift+Delete)
- Check file paths in HTML
- Verify assets folder exists with css/js subfolders
- Check browser console for 404 errors

### Problem: Admin pages not accessible
**Solution**:
- Verify you're logged in as admin
- Check user role in database users table
- Clear session and login again

## 📈 Performance Optimization

✅ **Implemented**:
- Lightweight CSS (no frameworks)
- Vanilla JavaScript (no jQuery)
- Optimized database queries
- Efficient image assets
- Lazy loading ready
- Mobile-first responsive design

## 🚀 Future Enhancements

- [ ] Payment gateway integration (Stripe, PayPal)
- [ ] Real GPS tracking
- [ ] SMS notifications
- [ ] Email confirmations
- [ ] Advanced analytics
- [ ] Mobile app
- [ ] API versioning
- [ ] GraphQL support

## 📝 Code Quality

✅ **Best Practices**:
- Clean, readable code
- Consistent naming conventions
- Comments for complex logic
- DRY principle followed
- Prepared for MVC refactoring
- PSR-12 compatible

## 📞 Support

For issues or questions:
1. Check Troubleshooting section
2. Review code comments
3. Verify database schema
4. Check browser console for errors
5. Test with demo accounts

## 📄 License

This project is provided as-is for educational and commercial use.

## 🎓 Learning Resources

- [PHP Documentation](https://www.php.net/docs.php)
- [MySQL Documentation](https://dev.mysql.com/doc/)
- [CSS Reference](https://developer.mozilla.org/en-US/docs/Web/CSS)
- [JavaScript Guide](https://developer.mozilla.org/en-US/docs/Web/JavaScript)

## 🏆 Credits

Built as a professional SaaS application ready for production deployment.

---

**Last Updated**: 2024
**Version**: 1.0.0
**Status**: ✅ Production Ready

## Quick Start Summary

```bash
# 1. Start XAMPP (Apache + MySQL)
# 2. Copy folder to C:\xampp\htdocs\scooter-rental
# 3. Import database.sql in phpMyAdmin
# 4. Open http://localhost/scooter-rental/
# 5. Login with admin@scooter.com / password123
```

Enjoy! 🎉
