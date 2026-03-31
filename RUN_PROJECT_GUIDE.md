# Fashion Connect - How to Run the Project

## Prerequisites

Before running the Fashion Connect project, you need to have the following installed:

1. **XAMPP** - Download from https://www.apachefriends.org/
   - Includes Apache (web server)
   - Includes MySQL (database)
   - Includes PHP (server-side language)

2. **Web Browser** - Chrome, Firefox, Edge, or Safari

## Step-by-Step Setup Guide

### Step 1: Install and Start XAMPP

1. Download and install XAMPP from https://www.apachefriends.org/
2. Open XAMPP Control Panel
3. Start **Apache** and **MySQL** services
   - Click "Start" next to Apache
   - Click "Start" next to MySQL
   - Both should show green status indicators

### Step 2: Set Up the Database

1. Open your web browser and go to: `http://localhost/phpmyadmin`
2. Click on "New" in the left sidebar
3. Create a new database named: `fashion_connect`
4. Click "Create"

5. Import the database schema:
   - Click on the `fashion_connect` database in the left sidebar
   - Click on "Import" tab
   - Click "Choose File" and select: `database/fashion_connect.sql`
   - Click "Go" to import

6. (Optional) Import additional designs table:
   - Click on "Import" tab again
   - Click "Choose File" and select: `database/add_designs_table.sql`
   - Click "Go" to import

### Step 3: Place Project Files in XAMPP htdocs

1. Copy the entire `fashion_connect` folder to:
   - Windows: `C:\xampp\htdocs\`
   - Mac: `/Applications/XAMPP/htdocs/`
   - Linux: `/opt/lampp/htdocs/`

2. Verify the folder structure:
   ```
   C:\xampp\htdocs\fashion_connect\
   ├── index.html
   ├── login.html
   ├── register.html
   ├── admin/
   ├── assets/
   ├── config/
   ├── controllers/
   ├── customer/
   ├── database/
   ├── designer/
   ├── includes/
   ├── models/
   └── routes/
   ```

### Step 4: Configure Database Connection

1. Open `config/database.php` in a text editor
2. Verify the database settings:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'fashion_connect');
   define('DB_USER', 'root');
   define('DB_PASS', ''); // XAMPP default: empty password
   ```
3. Save the file (no changes needed for default XAMPP setup)

### Step 5: Test Database Connection

1. Open your web browser
2. Go to: `http://localhost/fashion_connect/config/test_connection.php`
3. You should see a green success message:
   - "✅ Successfully connected to database: fashion_connect"
   - List of tables with record counts
4. If you see an error, check:
   - XAMPP MySQL is running
   - Database name is correct
   - Database was imported successfully

### Step 6: Run the Application

1. Open your web browser
2. Go to: `http://localhost/fashion_connect/index.html`
3. You should see the Fashion Connect homepage

## Testing the Application

### Test API Connectivity

1. Go to: `http://localhost/fashion_connect/test_api.html`
2. Click "Run All Tests"
3. All tests should pass (green checkmarks)
4. If any tests fail, check the console for error messages

### Test User Registration

1. Go to: `http://localhost/fashion_connect/register.html`
2. Fill in the registration form:
   - Name: Test User
   - Email: test@example.com
   - Password: password123
   - Confirm Password: password123
   - Role: Customer
   - Phone: (optional)
3. Click "Register"
4. You should see a success message
5. You should be redirected to login page

### Test User Login

1. Go to: `http://localhost/fashion_connect/login.html`
2. Enter credentials:
   - Email: test@example.com
   - Password: password123
   - Role: Customer
3. Click "Login"
4. You should be redirected to customer dashboard
5. You should see welcome message with your name

### Test Designer Login

1. Go to: `http://localhost/fashion_connect/login.html`
2. Enter credentials:
   - Email: designer1@example.com
   - Password: password123
   - Role: Designer
3. Click "Login"
4. You should be redirected to designer dashboard

### Test Admin Login

1. Go to: `http://localhost/fashion_connect/login.html`
2. Enter credentials:
   - Email: admin@fashionconnect.com
   - Password: admin123
   - Role: Admin
3. Click "Login"
4. You should be redirected to admin dashboard

## Default Test Accounts

The database comes with pre-configured test accounts:

### Admin Account
- Email: `admin@fashionconnect.com`
- Password: `admin123`
- Role: Admin

### Designer Accounts
- Email: `designer1@example.com`
- Password: `password123`
- Role: Designer

- Email: `designer2@example.com`
- Password: `password123`
- Role: Designer

### Customer Account
- Email: `customer1@example.com`
- Password: `password123`
- Role: Customer

## Troubleshooting

### Issue 1: "Database connection failed"

**Solution:**
1. Check if XAMPP MySQL is running
2. Verify database name is `fashion_connect`
3. Run `config/test_connection.php` to diagnose
4. Import database schema if not done

### Issue 2: "Page not found" or 404 error

**Solution:**
1. Check if XAMPP Apache is running
2. Verify files are in `C:\xampp\htdocs\fashion_connect\`
3. Check URL is correct: `http://localhost/fashion_connect/`

### Issue 3: "API error" or "Network error"

**Solution:**
1. Check if XAMPP Apache is running
2. Open browser console (F12) for error details
3. Run `test_api.html` to diagnose
4. Check PHP error logs in XAMPP

### Issue 4: "Session not working" or "Login not persisting"

**Solution:**
1. Check browser console for CORS errors
2. Verify cookies are enabled in browser
3. Check PHP error logs for session errors
4. Clear browser cookies and try again

### Issue 5: "JSON encoding error"

**Solution:**
1. Check PHP error logs for details
2. Verify database connection is working
3. Run `config/test_connection.php` to check database

## Viewing Error Logs

### PHP Error Logs

1. Open XAMPP Control Panel
2. Click "Logs" next to Apache
3. Select "Apache (error.log)"
4. Check for any error messages

### Browser Console Logs

1. Open browser Developer Tools (F12)
2. Go to "Console" tab
3. Look for error messages (red text)
4. Look for API request/response logs

### Network Tab

1. Open browser Developer Tools (F12)
2. Go to "Network" tab
3. Reload the page
4. Click on API requests to see details
5. Check for failed requests (red text)

## Project Structure

```
fashion_connect/
├── index.html              # Homepage
├── login.html              # Login page
├── register.html           # Registration page
├── test_api.html           # API test page
├── admin/                  # Admin pages
│   ├── dashboard.html
│   ├── users.html
│   └── categories.html
├── assets/                 # Static assets
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── app.js
├── config/                 # Configuration files
│   ├── database.php
│   └── test_connection.php
├── controllers/            # PHP controllers
│   ├── AuthController.php
│   ├── AppointmentController.php
│   ├── CategoryController.php
│   ├── DesignerController.php
│   ├── AdminController.php
│   └── NotificationController.php
├── customer/               # Customer pages
│   ├── dashboard.html
│   ├── categories.html
│   ├── designers.html
│   ├── booking.html
│   └── appointments.html
├── database/               # Database files
│   ├── fashion_connect.sql
│   └── add_designs_table.sql
├── designer/               # Designer pages
│   ├── dashboard.html
│   ├── requests.html
│   ├── availability.html
│   └── profile.html
├── includes/               # PHP includes
│   ├── auth.php
│   └── helpers.php
├── models/                 # PHP models
│   ├── UserModel.php
│   ├── DesignerModel.php
│   ├── CategoryModel.php
│   ├── AppointmentModel.php
│   └── NotificationModel.php
└── routes/                 # API routes
    └── index.php
```

## Quick Start Commands

### Start XAMPP
1. Open XAMPP Control Panel
2. Start Apache
3. Start MySQL

### Access Application
- Homepage: `http://localhost/fashion_connect/index.html`
- Login: `http://localhost/fashion_connect/login.html`
- Register: `http://localhost/fashion_connect/register.html`
- API Test: `http://localhost/fashion_connect/test_api.html`
- Database Test: `http://localhost/fashion_connect/config/test_connection.php`

### Access Database
- phpMyAdmin: `http://localhost/phpmyadmin`
- Database: `fashion_connect`

## Next Steps

After successfully running the project:

1. **Test all features:**
   - User registration and login
   - Browse categories and designers
   - Book appointments
   - Manage appointments (accept/reject/complete)
   - Admin user management

2. **Check browser console:**
   - Look for any error messages
   - Verify API requests are working
   - Check session cookies are being set

3. **Review documentation:**
   - `API_FIXES_SUMMARY.md` - API fixes
   - `JSON_AND_SILENT_FAILURE_FIXES.md` - JSON fixes
   - `SESSION_FIXES_SUMMARY.md` - Session fixes

4. **Customize as needed:**
   - Modify styles in `assets/css/style.css`
   - Update JavaScript in `assets/js/app.js`
   - Add new features to controllers

## Support

If you encounter any issues:

1. Check browser console for error messages
2. Check PHP error logs in XAMPP
3. Run `test_api.html` to diagnose API issues
4. Run `config/test_connection.php` to check database
5. Review the documentation files for specific fixes

The project should now be fully functional with all the fixes applied for API connectivity, JSON handling, and session management.
