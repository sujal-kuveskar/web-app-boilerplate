# PHP Web Application Boilerplate

A secure and reusable PHP web application boilerplate built using Core PHP, MySQL, PDO, HTML, CSS, JavaScript and Bootstrap.

This project provides a ready-to-use foundation for developing role-based web applications with authentication, user management and security features.

## Features

### Authentication
- User Registration
- Secure Login and Logout
- Password Hashing
- Forgot Password
- Reset Password
- Change Password
- Remember Me Functionality

### Role-Based Access Control
- Admin Dashboard
- Manager Dashboard
- User Dashboard
- Role-Based Authorization
- Protected Routes

### User Management
- Add Users
- Edit Users
- Delete Users
- View Users
- Update User Profile
- Profile Picture Upload and Removal

### Security
- PDO Prepared Statements
- CSRF Protection
- Brute Force Login Protection
- Account Lockout
- Session Timeout
- Session ID Regeneration
- Session Version Validation
- Secure Remember Me Tokens
- Protected Upload Directory
- .htaccess Security Rules

## Technology Stack

- PHP
- MySQL
- HTML5
- CSS3
- JavaScript
- Bootstrap
- PDO
- Apache (XAMPP)

## Project Structure

```text
web-app-boilerplate/
│
├── admin/
├── auth/
├── classes/
├── config/
├── database/
├── includes/
├── manager/
├── user/
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
│
├── uploads/
│   └── profiles/
│
├── index.php
├── .htaccess
├── .gitignore
└── README.md
```

## Installation

### 1. Clone the Repository

```bash
git clone YOUR_GITHUB_REPOSITORY_URL
```

### 2. Move the Project

Move the project folder into your XAMPP `htdocs` directory.

### 3. Create Database

1. Start Apache and MySQL using XAMPP.
2. Open phpMyAdmin.
3. Create a database named:

```text
web_app_boilerplate
```

4. Import the SQL file provided in the `database/` directory, if available.

### 4. Configure Database

1. Open the `config/` directory.
2. Copy `database.example.php`.
3. Rename the copied file to `database.php`.
4. Update your database credentials.

### 5. Run the Application

Open your browser and visit:

```text
http://localhost/web-app-boilerplate/
```

## Default Roles

| Role | Access |
|---|---|
| Admin | Full user management and administrative access |
| Manager | Manager dashboard and permitted user viewing |
| User | User dashboard and personal profile management |

## Security Notes

- Use strong passwords.
- Configure secure HTTPS cookies in production.
- Configure a production-ready database account.
- Configure a proper email service for password recovery.
- Never commit database credentials or private user data.
- Review all security settings before production deployment.

## Author

**Sujal Vidhyadhar Kuveskar**

Computer Engineering Student  
Interested in Software Engineering and Full-Stack Development.

## License

This project is available for educational and personal development purposes. Add a suitable open-source license before redistributing it.