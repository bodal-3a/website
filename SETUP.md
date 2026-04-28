# 🚀 QUICK START GUIDE - ScooterRent

## ⚡ 5-Minute Setup

### Step 1: Verify XAMPP is Running
- Open XAMPP Control Panel
- Ensure **Apache** is running (green status)
- Ensure **MySQL** is running (green status)

### Step 2: Import Database

**Option A: phpMyAdmin (Easiest)**
1. Open browser: `http://localhost/phpmyadmin`
2. Click **"New"** on left sidebar
3. Type: `scooter_rental` (Database name)
4. Click **"Create"**
5. Click on `scooter_rental` database
6. Go to **"Import"** tab
7. Select **`database.sql`** from project folder
8. Click **"Import"** button
9. ✅ Database ready!

**Option B: Command Line**
```bash
# Open command prompt in project directory
mysql -u root -p scooter_rental < database.sql
# Press Enter when prompted for password (leave blank and hit Enter)
```

### Step 3: Access the Application
- Open browser
- Go to: **`http://localhost/scooter-rental/`**
- 🎉 You should see the landing page!

## 🔑 Login Information

### Admin Access
- **Email**: `admin@scooter.com`
- **Password**: `password123`
- **URL**: Go to login → Admin gets redirected to `/admin/dashboard.php`

### User Access
- **Email**: `jean@email.com`
- **Password**: `password123`
- **URL**: Go to login → User gets redirected to `/dashboard.php`

## 🗂️ File Location

The project should be in:
```
C:\xampp\htdocs\scooter-rental\
```

Or on Mac:
```
/Applications/XAMPP/htdocs/scooter-rental/
```

## ✅ Verify Installation

After setup, you should be able to:
1. ✅ See landing page with hero section
2. ✅ Click "Se connecter" to login page
3. ✅ Login with admin@scooter.com
4. ✅ See admin dashboard with stats
5. ✅ Manage scooters in admin panel

## 🛠️ Troubleshooting

### Issue: "Cannot connect to database"
```
Solution:
1. Make sure MySQL is running
2. Open phpMyAdmin: http://localhost/phpmyadmin
3. Should see database listed
4. Check /includes/db.php credentials
```

### Issue: "Page not found"
```
Solution:
1. Verify URL is: http://localhost/scooter-rental/
2. Check project is in: C:\xampp\htdocs\scooter-rental\
3. Check all files are copied correctly
4. Restart Apache
```

### Issue: "Login fails"
```
Solution:
1. Check database was imported successfully
2. Verify users table has data: SELECT * FROM users;
3. Try re-importing database.sql
4. Clear browser cache and cookies
```

## 📁 Project Files

Key files to verify exist:
```
scooter-rental/
├── index.php ✅
├── login.php ✅
├── database.sql ✅
├── includes/db.php ✅
├── includes/auth.php ✅
├── includes/functions.php ✅
├── admin/dashboard.php ✅
├── assets/css/style.css ✅
├── assets/js/app.js ✅
└── README.md ✅
```

## 🎯 Next Steps

1. **Login** with admin account
2. **Explore** admin dashboard
3. **Add scooters** in admin panel
4. **Register** as new user
5. **Browse** available scooters
6. **Rent** a scooter
7. **Generate** invoice

## 🔒 Security Notes

- Password hashing: ✅ Implemented (BCRYPT)
- Session management: ✅ Implemented
- Role-based access: ✅ Implemented
- Input validation: ✅ Implemented

## 🎨 Customization

### Change App Name
1. Edit `/index.php` - Replace "ScooterRent"
2. Edit `/assets/css/style.css` - Change CSS variables
3. Edit navbar brand text across all PHP files

### Change Primary Color
Edit `/assets/css/style.css`:
```css
:root {
    --primary: #1976D2;        /* Change to your color */
}
```

## 📞 Support

If you encounter issues:
1. Check the main **README.md** file
2. See **TROUBLESHOOTING** section
3. Verify database connection
4. Check PHP error logs
5. Open browser console (F12) for JavaScript errors

## ✨ Features Overview

### For Users:
- 📍 Browse available scooters
- 🔍 Search and filter
- 💳 Rent scooters
- 📊 View rental history
- 🧾 Download invoices

### For Admins:
- 📈 View dashboards
- 🛴 Manage scooters (add/edit/delete)
- 👥 View users
- 📊 Analytics & revenue tracking
- 💰 Monitor payments

## 🚀 Production Deployment

When deploying to production:
1. Change database credentials
2. Update URLs to use HTTPS
3. Set strong admin password
4. Enable database backups
5. Configure proper error logging
6. Use environment variables for secrets

## 📝 Default Scooters

System comes with 6 sample scooters:
- Scooter Pro 1, 2 (€2.50/hour)
- Scooter Lite 1, 2 (€1.99/hour)
- Scooter Premium 1, 2 (€3.99/hour)

Plus 3 sample users for testing rentals.

## 💡 Tips

1. **Clear Cache**: Press `Ctrl+Shift+Delete` if pages don't update
2. **Check Console**: Press `F12` for JavaScript errors
3. **phpMyAdmin**: Access at `http://localhost/phpmyadmin`
4. **Logs**: Check Apache/MySQL logs in XAMPP folder
5. **Testing**: Login with different accounts to test workflows

---

**Version**: 1.0.0
**Status**: ✅ Ready to Use

Good luck! 🎉
