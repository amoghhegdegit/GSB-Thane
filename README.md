# GSB Temple Management System

A comprehensive web-based management system for GSB (Goud Saraswat Brahmin) temples, featuring booking management, ticket generation with QR codes, financial tracking, and community forum capabilities.

## 🏛️ Project Overview

The GSB Temple Management System is designed to streamline temple operations, manage devotee bookings for seva and pooja services, track financial transactions, and foster community engagement through an integrated forum system.

## ✨ Key Features

### 🎫 Booking & Ticket Management
- **Online Booking System**: Devotees can book seva and pooja services online
- **QR Code Tickets**: Automatic generation of tickets with unique QR codes
- **Ticket Validation**: QR code scanner for staff to validate and check-in devotees
- **Status Tracking**: Real-time tracking of booking status, check-ins, and prasad collection

### 👥 User Management
- **Role-Based Access Control**: Admin, Moderator, and User roles
- **User Authentication**: Secure login/registration system
- **Profile Management**: User profile and membership management

### 💰 Financial Management
- **Invoice Generation**: Automated invoice creation for bookings
- **Receipt Management**: Digital receipts with PDF generation
- **Financial Dashboard**: Comprehensive financial reporting and analytics
- **Payment Tracking**: Track payments and outstanding amounts

### 🗣️ Community Features
- **Forum System**: Community discussion platform
- **Post Creation**: Users can create and share posts
- **Voting System**: Upvote/downvote functionality for posts
- **Comments**: Threaded comment system

### 📱 Staff Tools
- **QR Code Scanner**: Mobile-friendly scanner interface
- **Booking Management**: Comprehensive booking management dashboard
- **Check-in System**: Track devotee arrivals and prasad distribution
- **Real-time Updates**: Live updates of booking status and check-ins

## 🏗️ System Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    GSB Temple Management System             │
├─────────────────────────────────────────────────────────────┤
│                     Presentation Layer                      │
│  ┌─────────────┐ ┌─────────────┐ ┌─────────────┐           │
│  │   Web UI    │ │   Mobile    │ │    Admin    │           │
│  │  (Bootstrap)│ │  Interface  │ │   Panel     │           │
│  └─────────────┘ └─────────────┘ └─────────────┘           │
├─────────────────────────────────────────────────────────────┤
│                    Application Layer                        │
│  ┌─────────────┐ ┌─────────────┐ ┌─────────────┐           │
│  │   Booking   │ │   Ticket    │ │  Financial  │           │
│  │  Management │ │  Generation │ │  Management │           │
│  └─────────────┘ └─────────────┘ └─────────────┘           │
│  ┌─────────────┐ ┌─────────────┐ ┌─────────────┐           │
│  │    Forum    │ │    User     │ │   Reports   │           │
│  │   System    │ │ Management  │ │ & Analytics │           │
│  └─────────────┘ └─────────────┘ └─────────────┘           │
├─────────────────────────────────────────────────────────────┤
│                      Data Layer                             │
│  ┌─────────────┐ ┌─────────────┐ ┌─────────────┐           │
│  │    JSON     │ │   File      │ │   Session   │           │
│  │  Database   │ │   Storage   │ │  Management │           │
│  └─────────────┘ └─────────────┘ └─────────────┘           │
└─────────────────────────────────────────────────────────────┘
```

## 📊 Database Schema

### Core Entities

```mermaid
erDiagram
    USERS {
        string id PK
        string name
        string email
        string phone
        string password
        string role
        datetime created_at
    }
    
    SERVICES {
        string id PK
        string name
        string type
        decimal price
        integer duration
        string description
    }
    
    BOOKINGS {
        string id PK
        string user_id FK
        string service_id FK
        date booking_date
        time booking_time
        string status
        decimal amount
        string special_requests
        datetime created_at
    }
    
    TICKETS {
        string id PK
        string booking_id FK
        string qr_code
        boolean checked_in
        datetime checked_in_at
        boolean prasad_collected
        datetime prasad_collected_at
    }
    
    POSTS {
        string id PK
        string user_id FK
        string title
        string content
        string category
        integer votes
        datetime created_at
    }
    
    USERS ||--o{ BOOKINGS : makes
    SERVICES ||--o{ BOOKINGS : booked_for
    BOOKINGS ||--|| TICKETS : generates
    USERS ||--o{ POSTS : creates
```

## 🚀 Installation & Setup

### Prerequisites

- **PHP 7.4+** with the following extensions:
  - `json`
  - `session`
  - `gd` (for QR code generation)
- **Web Server** (Apache/Nginx) or PHP built-in server
- **Modern Web Browser** with camera support (for QR scanning)

### Quick Start

1. **Clone the Repository**
   ```bash
   git clone https://github.com/yourusername/gsb-temple-management.git
   cd gsb-temple-management
   ```

2. **Set Up the Environment**
   ```bash
   # Make sure PHP is installed
   php --version
   
   # Install dependencies (if using Composer)
   # composer install
   ```

3. **Initialize the Database**
   ```bash
   php init_file_db.php
   ```

4. **Start the Development Server**
   ```bash
   php -S localhost:8000
   ```

5. **Access the Application**
   - Open your browser and navigate to `http://localhost:8000`
   - Register a new account or use the default admin credentials

### Default Admin Account

- **Email**: `admin@gsb.com`
- **Password**: `admin123`

## 📁 Project Structure

```
GSB/
├── 📄 index.php                 # Main landing page
├── 🔐 login.php                 # User authentication
├── 📝 register.php              # User registration
├── 📋 bookings.php              # Booking management
├── 🎫 ticket-scanner.php        # QR code scanner interface
├── 👤 profile.php               # User profile management
├── 💰 financial-dashboard.php   # Financial reporting
├── 🗣️ forum.php                 # Community forum
├── 
├── 📁 config/
│   ├── config.php               # Application configuration
│   └── database.php             # Database connection
├── 
├── 📁 includes/
│   ├── header.php               # Common header
│   └── footer.php               # Common footer
├── 
├── 📁 assets/
│   ├── css/
│   │   └── style.css            # Custom styles
│   └── js/
│       └── script.js            # Custom JavaScript
├── 
├── 📁 data/                     # JSON database files
│   ├── users.json
│   ├── bookings.json
│   ├── tickets.json
│   ├── services.json
│   ├── posts.json
│   └── ...
├── 
└── 📁 vendor/                   # Third-party libraries
    └── phpqrcode/               # QR code generation
```

## 🔧 Configuration

### Environment Setup

1. **Copy Configuration File**
   ```bash
   cp config/config.example.php config/config.php
   ```

2. **Update Configuration**
   ```php
   // config/config.php
   define('SITE_NAME', 'Your Temple Name');
   define('SITE_URL', 'http://localhost:8000');
   define('ADMIN_EMAIL', 'admin@yourtemple.com');
   ```

### File Permissions

Ensure the following directories are writable:
```bash
chmod 755 data/
chmod 644 data/*.json
```

## 🎯 Usage Guide

### For Devotees

1. **Registration**: Create an account with email and phone
2. **Browse Services**: View available seva and pooja services
3. **Make Booking**: Select service, date, and time
4. **Get Ticket**: Receive QR code ticket via email/download
5. **Temple Visit**: Show QR code for check-in

### For Temple Staff

1. **Login**: Use moderator/admin credentials
2. **Scan QR Codes**: Use the scanner interface to validate tickets
3. **Manage Bookings**: View and manage all bookings
4. **Track Check-ins**: Monitor devotee arrivals and prasad distribution
5. **Generate Reports**: Access financial and booking reports

### For Administrators

1. **User Management**: Manage user accounts and roles
2. **Service Management**: Add/edit seva and pooja services
3. **Financial Oversight**: Monitor income and generate reports
4. **System Configuration**: Manage system settings and preferences

## 🔒 Security Features

- **Password Hashing**: Secure password storage using PHP's `password_hash()`
- **CSRF Protection**: Cross-Site Request Forgery protection
- **Role-Based Access**: Granular permission system
- **Session Management**: Secure session handling
- **Input Validation**: Comprehensive input sanitization
- **QR Code Encryption**: Secure QR code data encoding

## 📱 Mobile Compatibility

The system is fully responsive and mobile-friendly:
- **Responsive Design**: Bootstrap 5 framework
- **Touch-Friendly**: Optimized for touch interfaces
- **Camera Integration**: Native camera access for QR scanning
- **Offline Capability**: Basic offline functionality for critical features

## 🔌 API Endpoints

### Booking Management
- `GET /get-bookings-management.php` - Fetch filtered bookings
- `POST /update-booking-status.php` - Update booking status

### Ticket Operations
- `GET /view-ticket.php?id={booking_id}` - View ticket details
- `POST /ticket-scanner.php` - Validate QR code

### Financial Operations
- `GET /generate-receipt.php?id={booking_id}` - Generate receipt
- `GET /financial-dashboard.php` - Financial reports

## 🧪 Testing

### Manual Testing Checklist

- [ ] User registration and login
- [ ] Service booking flow
- [ ] Ticket generation and QR codes
- [ ] QR code scanning and validation
- [ ] Payment processing
- [ ] Report generation
- [ ] Mobile responsiveness
- [ ] Cross-browser compatibility

### Test Data

Use the sample data generator:
```bash
php sample_data.php
```

## 🚀 Deployment

### Production Deployment

1. **Server Requirements**
   - PHP 7.4+ with required extensions
   - Web server (Apache/Nginx)
   - SSL certificate (recommended)

2. **Environment Configuration**
   ```bash
   # Set production environment
   export APP_ENV=production
   
   # Configure file permissions
   chmod 755 data/
   chmod 644 data/*.json
   ```

3. **Security Hardening**
   - Enable HTTPS
   - Configure proper file permissions
   - Set up regular backups
   - Enable error logging

### Docker Deployment

```dockerfile
FROM php:7.4-apache
COPY . /var/www/html/
RUN chmod 755 /var/www/html/data/
EXPOSE 80
```

## 🤝 Contributing

1. **Fork the Repository**
2. **Create Feature Branch**
   ```bash
   git checkout -b feature/amazing-feature
   ```
3. **Commit Changes**
   ```bash
   git commit -m 'Add amazing feature'
   ```
4. **Push to Branch**
   ```bash
   git push origin feature/amazing-feature
   ```
5. **Open Pull Request**

## 📝 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🆘 Support

For support and questions:
- **Email**: support@gsbtemple.com
- **Documentation**: [Wiki](https://github.com/yourusername/gsb-temple-management/wiki)
- **Issues**: [GitHub Issues](https://github.com/yourusername/gsb-temple-management/issues)

## 🙏 Acknowledgments

- **Bootstrap** - UI Framework
- **PHPQRCode** - QR Code Generation
- **Instascan** - QR Code Scanning
- **Font Awesome** - Icons
- **GSB Community** - Requirements and Testing

## 📈 Roadmap

### Version 2.0 (Planned)
- [ ] SMS notifications
- [ ] Online payment integration
- [ ] Advanced reporting dashboard
- [ ] Multi-language support
- [ ] Mobile app (React Native)
- [ ] API documentation
- [ ] Automated testing suite

### Version 3.0 (Future)
- [ ] AI-powered analytics
- [ ] Blockchain integration for donations
- [ ] IoT integration for temple automation
- [ ] Advanced security features

---

**Made with ❤️ for the GSB Community**