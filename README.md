# 🎉 Event Management System

A complete, secure, and role-based **Event Management System** developed using **Core PHP, MySQL, PDO, and Bootstrap 5**. The system allows administrators, event organizers, and participants to manage events and registrations efficiently.

## ✨ Key Features

### 👑 Super Admin
- Dashboard with statistics and interactive charts.
- Manage users, organizers, and participants.
- Create, edit, approve, reject, and delete events.
- Manage event categories and registrations.
- Generate PDF and Excel reports.
- Configure system settings and notifications.

### 🎯 Event Organizer
- Create and manage personal events.
- Save event drafts and submit events for approval.
- Track event approval status.
- Approve or reject participant registrations.
- Manage participant lists and reports.

### 👤 Participant
- Register, log in, and manage profiles.
- Browse, search, and filter events.
- Register for available events.
- Cancel event registrations.
- Track registration status.
- Update personal information and passwords.

## 🔔 Additional Features
- In-app notifications.
- Registration status tracking.
- Event capacity management.
- Automatic event completion.
- Five report types with PDF and Excel export.
- Responsive dashboard with sidebar and navigation bar.

## 🔐 Security Features
- Secure password hashing using `password_hash()`.
- Password verification using `password_verify()`.
- PDO prepared statements to prevent SQL injection.
- Role-based access control.
- CSRF protection on POST forms.
- Session security and ID regeneration.
- Server-side input validation.
- Secure image upload validation.
- Login protection after repeated failed attempts.
- Protected configuration and system directories.

## 🛠️ Technologies Used

| Technology | Purpose |
|---|---|
| PHP 8+ | Backend development |
| MySQL / MariaDB | Database |
| PDO | Secure database connection |
| HTML5 & CSS3 | Frontend |
| Bootstrap 5.3 | Responsive design |
| JavaScript | Interactive functionality |
| Font Awesome 6 | Icons |
| Chart.js 4 | Dashboard charts |
| SweetAlert2 | Notifications and alerts |

## ⚙️ System Requirements
- XAMPP (Apache and MySQL).
- PHP 8.0 or higher.
- VS Code (optional).
- Browser with internet access for CDN assets.
- PHP extensions: `pdo_mysql`, `mbstring`, `fileinfo`.
- `zip` extension for XLSX export.

## 🚀 Installation Guide

1. Download and extract `Event_Management_System.zip`.
2. Copy the `event-management-system` folder into:

   `C:\xampp\htdocs\`

3. Open XAMPP Control Panel.
4. Start **Apache** and **MySQL**.
5. Open phpMyAdmin:

   `http://localhost/phpmyadmin`

6. Import the SQL file:

   `database/event_management_system.sql`

7. Open the project in your browser:

   `http://localhost/event-management-system/`

**Note:** Update database credentials in `config/config.php` if your MySQL configuration is different.

## 📌 Event & Registration Workflow

- Organizers create events and submit them for admin approval.
- Administrators approve or reject submitted events.
- Participants register for approved events.
- Organizers review and manage registration requests.
- Registration capacity is automatically managed.
- Completed events are updated automatically when their dates pass.

## 📁 Project Structure

```text
event-management-system/
│
├── admin/              # Super Admin dashboard
├── organizer/          # Organizer dashboard
├── participant/        # Participant dashboard
├── assets/             # CSS, JavaScript and images
├── auth/               # Authentication and access control
├── config/             # Database and application settings
├── database/           # SQL database file
├── includes/           # Shared functions and components
├── uploads/            # Uploaded event images
├── reports/            # Generated reports
│
├── index.php           # Public landing page
├── login.php           # Login page
├── register.php        # Registration page
├── logout.php          # Logout
└── README.md
```

## 📊 Reports & Exports

The system supports five report categories:

1. All Events
2. Participants
3. Event Registrations
4. Upcoming Events
5. Completed Events

Reports can be exported as **PDF and Excel files** without Composer or paid APIs.

## ⚠️ Important Notes

- Ensure upload and report directories have the correct permissions.
- An internet connection is required for external CDN resources.
- Change default passwords before production use.

---

**Developed with ❤️ using Core PHP and MySQL.**
