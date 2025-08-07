# Debt Reminder System

A comprehensive web-based debt collection management system built with HTML, CSS, JavaScript, PHP, and MySQL.

## Features

- 🔐 Secure user authentication with password hashing
- 📋 Admin dashboard with debt overview
- 📄 Complete debtor management (CRUD operations)
- 📲 SMS messaging system with logging
- 🎨 Responsive and professional UI/UX
- 🔍 Live search and filtering capabilities

## Tech Stack

- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Backend**: PHP 7.4+ (Object-Oriented)
- **Database**: MySQL 5.7+
- **SMS API**: Twilio (with sandbox for testing)

## Installation & Setup

### Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Composer (for dependencies)

### Database Setup

1. Create a new MySQL database:
```sql
CREATE DATABASE debt_reminder_system;
```

2. Import the database schema:
```bash
mysql -u your_username -p debt_reminder_system < database/schema.sql
```

### Configuration

1. Copy `config/config.example.php` to `config/config.php`
2. Update the database credentials in `config/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'debt_reminder_system');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
```

3. For SMS functionality, update Twilio credentials:
```php
define('TWILIO_ACCOUNT_SID', 'your_account_sid');
define('TWILIO_AUTH_TOKEN', 'your_auth_token');
define('TWILIO_PHONE_NUMBER', 'your_twilio_number');
```

### Installation

1. Clone or download the project files
2. Set up your web server to point to the project directory
3. Ensure the `uploads/` directory is writable
4. Access the application via your web browser

### Default Admin Account

- **Username**: admin@debtreminder.com
- **Password**: admin123

**Important**: Change the default password after first login!

## Project Structure

```
debt-reminder-system/
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
├── config/
├── database/
├── includes/
├── uploads/
├── index.php
├── login.php
├── dashboard.php
└── README.md
```

## Usage

1. **Login**: Access the system with admin credentials
2. **Dashboard**: View debt overview and quick actions
3. **Debtors**: Manage debtor records (add, edit, delete)
4. **SMS**: Send reminder messages to debtors
5. **Reports**: View SMS logs and system activity

## Security Features

- Password hashing using PHP's `password_hash()`
- Session-based authentication
- SQL injection prevention with prepared statements
- XSS protection with input sanitization
- CSRF protection

## SMS Integration

The system integrates with Twilio for SMS functionality. For testing:
- Use Twilio's sandbox environment
- Free trial accounts available
- SMS logs are stored for audit purposes

## License

This project is open source and available under the MIT License.

## Support

For issues or questions, please check the documentation or create an issue in the repository. 
