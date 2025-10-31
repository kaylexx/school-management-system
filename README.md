# PGCPS - Prince George's County Public Schools Management System

A comprehensive school management system with multi-portal access for teachers, students, parents, principals, and administrators.

## 🎯 Project Overview

This is a PHP-based school management system that provides different portals for various user roles with features including attendance tracking, SMS notifications, grade management, and automated absence marking.

## 🏗️ System Architecture

### User Portals
- **👨‍🏫 Teacher Portal** - Attendance, grades, student management, SMS communication
- **👨‍🎓 Student Portal** - View grades, assignments, attendance records
- **👨‍👩‍👧‍👦 Parent Portal** - Monitor child's progress and attendance
- **👨‍💼 Principal Portal** - School-wide oversight and management
- **⚙️ Admin Portal** - System administration and configuration

### Key Features
- **📱 SMS Integration** - Two-way SMS communication via Twilio
- **📊 Auto-Absence System** - Automated student absence marking
- **📈 Grade Management** - Comprehensive grading system
- **📅 Schedule Management** - Teacher and student scheduling
- **🔐 Secure Authentication** - Role-based access control

## 🛠️ Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: Bootstrap 4, jQuery, AdminLTE
- **SMS Service**: Twilio API
- **Server**: XAMPP (Apache + MySQL)
- **Development**: Local development with Ngrok tunneling

## 📁 Project Structure

```
pgcps/
├── portal/                    # Main application directory
│   ├── admin/                # Admin portal
│   ├── teacher/              # Teacher portal
│   │   ├── index.php         # Teacher dashboard
│   │   ├── attendance.php    # Manual attendance
│   │   ├── auto_absence.php  # Auto-absence system
│   │   ├── messages.php      # SMS management
│   │   ├── handle_sms_replies.php # SMS webhook handler
│   │   └── sms_functions.php # SMS utility functions
│   ├── student/              # Student portal
│   ├── parent/               # Parent portal
│   ├── principal/            # Principal portal
│   ├── essentials/           # Core configuration
│   │   └── config.php        # Database configuration
│   └── baltimoreschool.sql   # Database schema
├── essentials/               # Global configuration
└── README.md                # This file
```

## 🚀 Installation & Setup

### Prerequisites
- XAMPP (Apache + MySQL)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Twilio Account (for SMS features)
- Ngrok (for webhook testing)

### Installation Steps

1. **Clone/Download Project**
   ```bash
   # Place project files in XAMPP htdocs folder
   C:\XAMPP\htdocs\pgcps\
   ```

2. **Database Setup**
   - Start XAMPP (Apache + MySQL)
   - Open phpMyAdmin: `http://localhost/phpmyadmin`
   - Create database: `baltimoreschool`
   - Import: `portal/baltimoreschool.sql`

3. **Database Configuration**
   - Update `essentials/config.php` with your database credentials
   - Ensure MySQL is running on default port 3306

4. **Twilio Setup** (for SMS features)
   - Create Twilio account
   - Get Account SID, Auth Token, and Phone Number
   - Update Twilio credentials in SMS functions

5. **Ngrok Setup** (for webhook testing)
   ```bash
   ngrok http 80
   ```
   - Use the Ngrok URL for Twilio webhook configuration

## 🔧 Configuration

### Database Configuration
Edit `essentials/config.php`:
```php
$host = 'localhost';
$dbname = 'baltimoreschool';
$username = 'root';
$password = '';
```

### Twilio Configuration
Update SMS functions with your Twilio credentials:
```php
define('TWILIO_ACCOUNT_SID', 'your_account_sid');
define('TWILIO_AUTH_TOKEN', 'your_auth_token');
define('TWILIO_PHONE_NUMBER', 'your_twilio_number');
```

### Webhook Configuration
Set Twilio webhook URL to:
```
https://your-ngrok-url/pgcps/portal/teacher/handle_sms_replies.php
```

## 📱 SMS Features

### Two-Way SMS Communication
- **Outbound**: Teachers send absence notifications to parents
- **Inbound**: Parents reply to notifications
- **Management**: Teachers view and respond to parent replies

### Auto-Absence System
- Automatically marks students absent after class start time
- Configurable absence rates and timing
- SMS notifications sent to parents
- Dashboard for monitoring and management

## 🔐 User Roles & Access

### Teacher Portal
- Mark attendance manually or automatically
- Send SMS notifications
- Manage grades and assignments
- View student information
- Respond to parent messages

### Student Portal
- View grades and assignments
- Check attendance records
- Access schedule information

### Parent Portal
- Monitor child's academic progress
- Receive SMS notifications
- Reply to school communications

### Principal Portal
- School-wide oversight
- Teacher and student management
- Reports and analytics

### Admin Portal
- System configuration
- User management
- Database administration

## 🗄️ Database Schema

### Key Tables
- `usertable` - User accounts and profiles
- `teacherstudenttable` - Teacher-student relationships
- `teacherschedule` - Teacher class schedules
- `attendance` - Student attendance records
- `sms_replies` - SMS communication history
- `studentparenttable` - Student-parent relationships

## 🚨 Troubleshooting

### Common Issues

1. **"Bad Gateway" Error**
   - Ensure XAMPP Apache and MySQL are running
   - Check if port 80 is available

2. **Database Connection Failed**
   - Verify MySQL is running
   - Check database credentials in config.php
   - Ensure database exists and is imported

3. **SMS Not Working**
   - Verify Twilio credentials
   - Check webhook URL configuration
   - Ensure Ngrok tunnel is active

4. **Login Issues**
   - Check session configuration
   - Verify user credentials in database
   - Clear browser cache

### Error Logs
- PHP errors: Check XAMPP error logs
- SMS errors: Check Twilio console logs
- Database errors: Check MySQL error logs

## 📞 Support

For technical support or questions:
- Check the troubleshooting section above
- Review error logs for specific issues
- Ensure all prerequisites are installed correctly

## 🔄 Recent Updates

### SMS Reply System
- ✅ Two-way SMS communication implemented
- ✅ Parent reply handling via webhook
- ✅ Teacher response management
- ✅ Status tracking (Needs Response → Responded)

### Auto-Absence System
- ✅ Dynamic schedule-based absence marking
- ✅ Configurable absence rates
- ✅ SMS notifications with correct subject names
- ✅ Dashboard monitoring

### Authentication Fixes
- ✅ Removed hardcoded user data
- ✅ Implemented proper session management
- ✅ Role-based access control

## 📄 License

This project is proprietary software developed for Prince George's County Public Schools.

---

**Last Updated**: December 2024  
**Version**: 1.0  
**Status**: Production Ready ✅
