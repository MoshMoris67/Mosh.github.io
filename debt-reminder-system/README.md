# Debt Reminder System

A comprehensive web-based debt collection management system built with PHP, MySQL, HTML, CSS, and JavaScript. This system helps debt collection agencies manage debtor records, send SMS reminders, and track payment statuses efficiently.

## 🌟 Features

### 🔐 User Authentication
- Secure login and registration system
- Password hashing with PHP's `password_hash()`
- Session-based authentication with timeout protection
- CSRF token protection
- Account lockout after multiple failed attempts

### 📊 Admin Dashboard
- Real-time statistics (total debtors, overdue, due today, outstanding balance)
- Priority debtors list (overdue debts)
- SMS statistics and activity tracking
- Quick action buttons for common tasks
- Auto-refresh functionality

### 👥 Debtor Management
- Complete CRUD operations for debtor records
- Fields: Full Name, Phone Number, Debt Date, Maturity Date, Outstanding Balance, Notes
- Advanced search and filtering capabilities
- Status tracking (overdue, due today, due soon, upcoming)
- Bulk operations support

### 📱 SMS Integration
- Integration with SMS APIs (Twilio, Africa's Talking)
- Customizable SMS templates with placeholders
- Bulk SMS sending capabilities
- SMS delivery status tracking
- SMS history and logs

### 🎨 Modern UI/UX
- Responsive design using Bootstrap 5
- Professional blue/gray color scheme
- Interactive elements with smooth animations
- Toast notifications for user feedback
- Mobile-friendly interface

### 🔍 Advanced Features
- Live search functionality
- Real-time form validation
- Export capabilities
- Activity logging and audit trails
- Database views and stored procedures

## 🛠️ Tech Stack

- **Frontend**: HTML5, CSS3, JavaScript (ES6+), Bootstrap 5, Font Awesome
- **Backend**: PHP 7.4+, Object-Oriented Programming
- **Database**: MySQL 5.7+
- **APIs**: SMS providers (Twilio, Africa's Talking)
- **Security**: CSRF protection, XSS prevention, SQL injection protection

## 📋 Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Composer (optional, for dependencies)
- SSL certificate (recommended for production)

## 🚀 Installation

### 1. Clone the Repository
```bash
git clone https://github.com/yourusername/debt-reminder-system.git
cd debt-reminder-system
```

### 2. Set Up Web Server
- Place the project in your web server's document root
- Ensure PHP and MySQL are properly configured
- Enable required PHP extensions: `pdo`, `pdo_mysql`, `json`, `curl`

### 3. Database Setup
1. Create a MySQL database:
   ```sql
   CREATE DATABASE debt_reminder_system;
   ```

2. Import the database schema:
   ```bash
   mysql -u your_username -p debt_reminder_system < database/schema.sql
   ```

3. Update database configuration in `config/database.php`:
   ```php
   private const DB_HOST = 'localhost';
   private const DB_NAME = 'debt_reminder_system';
   private const DB_USER = 'your_username';
   private const DB_PASS = 'your_password';
   ```

### 4. Configuration
1. Update `config/config.php` with your settings:
   - Set `APP_URL` to your domain
   - Configure timezone
   - Update email settings (if needed)

2. Set up directory permissions:
   ```bash
   chmod 755 logs/
   chmod 755 uploads/
   ```

### 5. SMS Configuration (Optional)
1. Sign up for an SMS provider (Twilio, Africa's Talking)
2. Update SMS settings in the admin panel or database
3. Configure API credentials in system settings

## 🔑 Default Login

After installation, you can log in with the default admin account:
- **Email**: admin@debtreminder.com
- **Password**: admin123

**⚠️ Important**: Change the default password immediately after first login!

## 📁 Project Structure

```
debt-reminder-system/
├── api/                    # API endpoints
│   ├── auth.php           # Authentication API
│   ├── dashboard.php      # Dashboard data API
│   ├── debtors.php       # Debtor management API
│   └── sms.php           # SMS functionality API
├── assets/                # Static assets
│   ├── css/
│   │   └── style.css     # Main stylesheet
│   └── js/
│       ├── auth.js       # Authentication JavaScript
│       ├── dashboard.js  # Dashboard functionality
│       └── debtors.js    # Debtor management
├── classes/               # PHP classes
│   ├── User.php          # User management
│   ├── Debtor.php        # Debtor operations
│   └── SMS.php           # SMS functionality
├── config/                # Configuration files
│   ├── config.php        # Main configuration
│   └── database.php      # Database connection
├── database/              # Database files
│   └── schema.sql        # Database schema
├── logs/                  # Application logs
├── uploads/               # File uploads
├── index.html            # Login page
├── register.html         # Registration page
├── dashboard.php         # Main dashboard
└── README.md             # This file
```

## 🔧 Configuration Options

### Security Settings
- `SESSION_TIMEOUT`: Session timeout in seconds (default: 3600)
- `MAX_LOGIN_ATTEMPTS`: Maximum failed login attempts (default: 5)
- `LOGIN_LOCKOUT_TIME`: Account lockout duration (default: 900)

### SMS Settings
- `SMS_DAILY_LIMIT`: Maximum SMS messages per day (default: 1000)
- `SMS_RATE_LIMIT_PER_MINUTE`: Rate limiting (default: 60)
- `SMS_MAX_LENGTH`: Maximum SMS length (default: 160)

### Display Settings
- `RECORDS_PER_PAGE`: Records per page in listings (default: 25)
- `CURRENCY_SYMBOL`: Currency symbol (default: $)
- `DATE_FORMAT`: Date format for database (default: Y-m-d)

## 📱 SMS Integration

### Supported Providers
1. **Twilio**
   - Sign up at https://www.twilio.com
   - Get Account SID, Auth Token, and Phone Number
   - Configure in system settings

2. **Africa's Talking**
   - Sign up at https://africastalking.com
   - Get API Key and Username
   - Configure in system settings

### SMS Templates
The system supports customizable SMS templates with placeholders:
- `[DEBTOR_NAME]`: Debtor's full name
- `[DEBT_DATE]`: Date debt was taken
- `[MATURITY_DATE]`: Debt maturity date
- `[BALANCE]`: Outstanding balance
- `[DAYS_OVERDUE]`: Number of days overdue

Example template:
```
Hello [DEBTOR_NAME], this is a reminder that you took a loan on [DEBT_DATE] with a maturity date of [MATURITY_DATE]. Your outstanding balance is $[BALANCE]. Kindly clear it as soon as possible.
```

## 🔒 Security Features

### Authentication
- Secure password hashing with bcrypt
- Session management with timeout
- CSRF token protection
- Account lockout mechanism

### Data Protection
- Input sanitization and validation
- SQL injection prevention using prepared statements
- XSS protection with output encoding
- Secure headers implementation

### Access Control
- Role-based access (admin users only)
- Session-based authentication
- Protected API endpoints
- Activity logging

## 📊 Database Schema

### Main Tables
- **users**: Admin user accounts
- **debtors**: Debtor records and information
- **sms_logs**: SMS sending history and status
- **sms_templates**: Customizable SMS templates
- **system_settings**: Application configuration
- **audit_logs**: Activity and change tracking

### Views and Procedures
- **debtor_summary**: Comprehensive debtor view with status
- **GetDashboardStats()**: Stored procedure for dashboard statistics
- **GetOverdueDebtors()**: Get overdue debtors list
- **GetDebtorsDueToday()**: Get debtors due today

## 🎯 Usage Guide

### Adding a New Debtor
1. Navigate to Dashboard
2. Click "Add Debtor" button
3. Fill in required information:
   - Full Name
   - Phone Number
   - Debt Date
   - Maturity Date
   - Outstanding Balance
   - Notes (optional)
4. Click "Add Debtor" to save

### Sending SMS Reminders
1. Go to SMS section or Dashboard
2. Select debtors (individual or bulk)
3. Choose or customize SMS template
4. Click "Send SMS"
5. Monitor delivery status in SMS logs

### Managing Debtors
- **View**: Click eye icon to view debtor details
- **Edit**: Click edit icon to modify debtor information
- **Delete**: Click delete icon to remove debtor (soft delete)
- **Search**: Use search bar to find specific debtors
- **Filter**: Use status filter to view specific categories

## 🔍 Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check database credentials in `config/database.php`
   - Ensure MySQL service is running
   - Verify database exists and user has permissions

2. **Login Issues**
   - Clear browser cache and cookies
   - Check if account is locked due to failed attempts
   - Verify email and password are correct

3. **SMS Not Sending**
   - Check SMS API credentials
   - Verify phone number format
   - Check SMS daily limits
   - Review SMS logs for error messages

4. **Permission Errors**
   - Ensure web server has write permissions to `logs/` and `uploads/`
   - Check file ownership and permissions

### Debug Mode
Enable debug mode by setting in `config/config.php`:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## 🔄 Backup and Maintenance

### Database Backup
```bash
mysqldump -u username -p debt_reminder_system > backup_$(date +%Y%m%d).sql
```

### Log Rotation
Set up log rotation to prevent log files from growing too large:
```bash
# Add to crontab
0 0 * * 0 find /path/to/logs -name "*.log" -mtime +7 -delete
```

### Updates
1. Backup database and files
2. Pull latest changes
3. Run any database migrations
4. Clear cache and restart web server

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 📞 Support

For support and questions:
- Create an issue on GitHub
- Email: support@debtreminder.com
- Documentation: https://github.com/yourusername/debt-reminder-system/wiki

## 🙏 Acknowledgments

- Bootstrap team for the excellent CSS framework
- Font Awesome for the beautiful icons
- PHP community for security best practices
- SMS providers for integration support

---

**Built with ❤️ for efficient debt collection management**