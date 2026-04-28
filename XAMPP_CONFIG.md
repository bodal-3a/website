# 🔧 XAMPP CONFIGURATION GUIDE

## ✅ Pre-Installation Checklist

Before running the application, ensure:
- [ ] XAMPP is installed
- [ ] Apache module is available
- [ ] MySQL is installed
- [ ] PHP 7.4+ is available
- [ ] PHPMyAdmin works

## 🚀 Enable Mod_Rewrite (Optional but Recommended)

### For Windows XAMPP:

1. **Navigate to Apache config**
   - Open: `C:\xampp\apache\conf\httpd.conf`
   - Use Notepad or VS Code

2. **Enable rewrite module**
   - Find: `#LoadModule rewrite_module modules/mod_rewrite.so`
   - Remove `#` at the beginning
   - Should look like: `LoadModule rewrite_module modules/mod_rewrite.so`

3. **Allow .htaccess overrides**
   - Find: `<Directory "C:/xampp/htdocs">`
   - Find: `AllowOverride None` inside that section
   - Change to: `AllowOverride All`

4. **Save and Restart Apache**
   - Save file
   - Stop Apache in XAMPP Control Panel
   - Start Apache again

### For Mac XAMPP:

1. Open Terminal
2. Edit httpd.conf:
   ```bash
   sudo nano /Applications/XAMPP/etc/httpd.conf
   ```

3. Find and uncomment: `LoadModule rewrite_module`
4. Change `AllowOverride None` to `AllowOverride All`
5. Save (Ctrl+X, then Y, then Enter)
6. Restart Apache

## 🗄️ Database Connection

### Default XAMPP MySQL Credentials:
- **Host**: localhost
- **Username**: root
- **Password**: (empty - leave blank)
- **Port**: 3306

### File Location: `/includes/db.php`

If using different credentials, update:
```php
private $host = 'your_host';
private $db = 'scooter_rental';
private $user = 'your_username';
private $pass = 'your_password';
```

## 🔒 Security Configuration

### 1. Change Admin Password

After first login:
1. Go to `admin/users.php`
2. Change admin email/password through database
3. Update password in users table

### 2. Environment Variables (Production)

Create a `.env` file:
```
DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=scooter_rental
APP_DEBUG=false
APP_ENV=production
```

### 3. PHP Security Settings

Edit `php.ini` in XAMPP:
```ini
display_errors = Off
error_log = "C:\xampp\logs\php_error.log"
log_errors = On
session.cookie_httponly = On
session.use_only_cookies = On
```

## 📁 File Permissions

Ensure these directories are writable:
```bash
# Windows Command Prompt (as Administrator)
icacls "C:\xampp\htdocs\scooter-rental\uploads" /grant Everyone:F

# Mac/Linux Terminal
chmod -R 755 /Applications/XAMPP/htdocs/scooter-rental/uploads
```

## 🌐 Virtual Host Setup (Optional)

### For Local Development Domain

1. Edit hosts file:
   - **Windows**: `C:\Windows\System32\drivers\etc\hosts`
   - **Mac**: `/etc/hosts`

2. Add line:
   ```
   127.0.0.1   scooter-rental.local
   ```

3. Edit XAMPP `httpd-vhosts.conf`:
   ```apache
   <VirtualHost *:80>
       ServerName scooter-rental.local
       DocumentRoot "C:/xampp/htdocs/scooter-rental"
       <Directory "C:/xampp/htdocs/scooter-rental">
           Require all granted
           AllowOverride All
       </Directory>
   </VirtualHost>
   ```

4. Restart Apache

5. Access via: `http://scooter-rental.local`

## 🐛 Debugging

### Enable Debug Mode

1. Edit `/includes/db.php`
2. Change to:
   ```php
   public function __construct() {
       if (DEBUG_MODE) {
           error_reporting(E_ALL);
           ini_set('display_errors', 1);
       }
   }
   ```

### View Errors

1. Check browser console (F12)
2. Check XAMPP Apache error log:
   - `C:\xampp\apache\logs\error.log`
3. Check PHP error log:
   - `C:\xampp\logs\php_error.log`

## 📊 Performance Tuning

### Optimize MySQL

Edit `my.ini` in XAMPP:
```ini
[mysqld]
max_connections = 1000
innodb_buffer_pool_size = 1G
query_cache_size = 256M
```

### Enable Caching Headers

Already configured in `.htaccess`:
- CSS: Cache for 1 month
- JavaScript: Cache for 1 month
- Images: Cache for 1 year

## 🔐 SSL Certificate (HTTPS)

For development with HTTPS:

1. Generate self-signed certificate:
   ```bash
   openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
     -keyout server.key -out server.crt
   ```

2. Place in: `C:\xampp\apache\conf\ssl.crt\`

3. Update Apache config for SSL

## 📱 Mobile Development

### Test on Mobile Device

1. Find your computer's IP:
   - Windows: `ipconfig`
   - Mac: `ifconfig`

2. Access from phone:
   ```
   http://YOUR_IP:80/scooter-rental/
   ```

3. Ensure firewall allows connections

## ⚡ Performance Tips

1. **Compress assets**
   - Gzip enabled in .htaccess
   - Already optimized CSS/JS

2. **Database optimization**
   - Indexes created on foreign keys
   - Run: `ANALYZE TABLE users;`

3. **PHP optimization**
   - Enable OpCache in php.ini
   - Set: `opcache.enable = 1`

4. **Browser caching**
   - Already configured in .htaccess
   - Clear browser cache if needed

## 🚀 Production Checklist

Before deploying to production:

- [ ] Change all default passwords
- [ ] Enable HTTPS/SSL
- [ ] Disable debug mode
- [ ] Set up database backups
- [ ] Configure email notifications
- [ ] Test all features
- [ ] Optimize images
- [ ] Minify CSS/JS
- [ ] Set up monitoring
- [ ] Configure error logging
- [ ] Enable firewall
- [ ] Use strong admin credentials
- [ ] Regular security updates

## 📞 Common Issues & Solutions

### Issue: "404 Not Found" for .htaccess routes
**Solution**: Enable mod_rewrite (see section above)

### Issue: "MySQL connection error"
**Solution**: 
1. Verify MySQL is running
2. Check credentials in `/includes/db.php`
3. Verify database exists

### Issue: "Permission denied" errors
**Solution**:
1. Check file permissions (755)
2. Ensure Apache has write access
3. Check folder ownership

### Issue: "Session not persisting"
**Solution**:
1. Check PHP session folder permissions
2. Verify session.save_path in php.ini
3. Clear browser cookies

## 📚 Useful Resources

- XAMPP Manual: https://www.apachefriends.org/
- PHP Documentation: https://www.php.net/manual/
- MySQL Documentation: https://dev.mysql.com/doc/
- Apache Documentation: https://httpd.apache.org/docs/

## ✨ Additional Notes

- Application uses sessions for state management
- No external dependencies required
- All code is procedural for easy customization
- Database is fully normalized
- Easy to refactor to MVC architecture

---

**Last Updated**: 2024
**XAMPP Version Tested**: 8.0+
**PHP Version Required**: 7.4+

For more help, see README.md and SETUP.md
