# PHP Web Application Boilerplate

A secure, reusable, and role-based PHP web application boilerplate built with Core PHP, MySQL, PDO, Bootstrap, HTML, CSS, and JavaScript.

Designed to provide a structured foundation for building web applications with authentication, user management, role-based access control, and essential security features.

## Key Features

### Authentication & Authorization
- User Registration
- Secure Login and Logout
- Password Hashing
- Forgot and Reset Password
- Change Password
- Remember Me Functionality
- Role-Based Access Control

### User Management
- Admin Dashboard
- Manager Dashboard
- User Dashboard
- Add, Edit, Delete, and View Users
- User Profile Management
- Profile Picture Upload and Removal

### Security Features
- PDO Prepared Statements
- CSRF Protection
- Brute Force Login Protection
- Login Attempt Tracking
- Account Lockout
- Automatic Session Timeout
- Session ID Regeneration
- Session Version Validation
- Secure Remember Me Tokens
- Protected Upload Directory
- Apache `.htaccess` Security Rules

## Screenshots

### Login Page
![Login Page](screenshots/login.png)

### Admin Dashboard
![Admin Dashboard](screenshots/admin-dashboard.png)

### Manage Users
![Manage Users](screenshots/manage-users.png)

### Add User
![Add User](screenshots/add-user.png)

### Edit User
![Edit User](screenshots/edit-user.png)

### Registration Page
![Registration Page](screenshots/register.png)

### Manager Dashboard
![Manager Dashboard](screenshots/manager-dashboard.png)

### User Dashboard
![User Dashboard](screenshots/user-dashboard.png)

### User Profile
![User Profile](screenshots/user-profile.png)

## Technology Stack

| Technology | Purpose |
|---|---|
| PHP | Backend Development |
| MySQL | Database Management |
| PDO | Database Connectivity |
| HTML5 | Page Structure |
| CSS3 | Styling |
| JavaScript | Client-Side Functionality |
| Bootstrap 5 | Responsive UI |
| Apache | Local Web Server |
| XAMPP | Local Development Environment |
| Git & GitHub | Version Control |

## Project Structure

```text
web-app-boilerplate/
│
├── admin/
│   ├── add_user.php
│   ├── dashboard.php
│   ├── delete_user.php
│   ├── edit_user.php
│   └── manage_users.php
│
├── auth/
│   ├── change_password.php
│   ├── forgot_password.php
│   ├── login.php
│   ├── logout.php
│   ├── profile_picture.php
│   ├── register.php
│   └── reset_password.php
│
├── classes/
│   ├── Auth.php
│   └── SessionManager.php
│
├── config/
│   └── database.example.php
│
├── database/
│   └── web_app_boilerplate_schema.sql
│
├── manager/
│   ├── dashboard.php
│   └── manage_users.php
│
├── uploads/
│   └── profiles/
│
├── user/
│   ├── dashboard.php
│   ├── edit_profile.php
│   └── profile.php
│
├── index.php
├── .htaccess
├── .gitignore
└── README.md
```

## Getting Started

### Prerequisites

Install the following:

- XAMPP
- PHP
- MySQL
- Web Browser
- Git (optional)

### Installation

**1. Clone the Repository**

```bash
git clone https://github.com/sujal-kuveskar/web-app-boilerplate.git
```

**2. Move the Project**

Move the cloned folder into the XAMPP `htdocs` directory.

**3. Start XAMPP**

Start:
- Apache
- MySQL

**4. Create the Database**

1. Open phpMyAdmin.
2. Create a database named `web_app_boilerplate`.
3. Select the database.
4. Import `database/web_app_boilerplate_schema.sql`.

Note: The exported SQL file contains the database structure. It does not include existing user accounts or passwords. Configure the initial role records and administrator account before using the application.

**5. Configure Database Connection**

1. Open the `config` directory.
2. Copy `database.example.php`.
3. Rename the copied file to `database.php`.
4. Update the database credentials according to your local environment.

Do not upload `database.php` or real database credentials to GitHub.

**6. Run the Application**

Open your browser and visit:

```text
http://localhost/web-app-boilerplate/
```

## User Roles

| Role | Access |
|---|---|
| Admin | Administrative dashboard and user management |
| Manager | Manager dashboard and permitted user viewing |
| User | User dashboard and personal profile management |

## Security Considerations

- Use strong passwords.
- Keep database credentials private.
- Use HTTPS in production.
- Configure secure session cookies for production.
- Configure a production-ready email service for password recovery.
- Review security settings before deployment.

## Future Improvements

- Improve application setup and initial administrator creation.
- Add automated testing.
- Add deployment documentation.
- Improve application logging and monitoring.

## Author

**Sujal Vidhyadhar Kuveskar**

Computer Engineering Student  
Aspiring Software Engineer

GitHub: https://github.com/sujal-kuveskar

## License

This project is intended for educational and personal development purposes. Add an appropriate open-source license before redistributing it.