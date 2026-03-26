# QO-DSS: Queue Optimization and Decision Support System

**Web-Based Queue Management System for the Cashier's Office**  
Emilio Aguinaldo College – Cavite

## Overview

QO-DSS is a comprehensive queue management system designed to optimize cashier operations through intelligent queue prioritization, real-time analytics, and decision support features.

## Features

### Superadmin Module
- User management (create, edit, delete admin accounts)
- System configuration (priority weights, aging mechanism, thresholds)
- Queue statistics and analytics
- Activity logs monitoring
- Database backup and restore
- Window management

### Admin/Cashier Module
- Real-time queue dashboard
- Transaction management (call next, complete, skip)
- QO-DSS Decision Support Panel with live metrics
- Predictive congestion alerts
- Performance reports

### User Module
- Queue registration with transaction details
- Automatic queue number generation
- Priority status selection (PWD, Senior, Pregnant)
- Queue status tracking
- Digital ticket generation

### Public Display
- Large "Now Serving" display
- Next in line preview
- Real-time auto-refresh
- Congestion level indicator
- Audio notifications

## System Requirements

- XAMPP (Apache + MySQL + PHP 7.4+)
- Modern web browser
- Local network for internal deployment

## Installation

1. **Copy files to XAMPP htdocs:**
   ```
   C:\xampp\htdocs\thesis_prototype_2\
   ```

2. **Start XAMPP services:**
   - Start Apache
   - Start MySQL

3. **Install database:**
   - Open browser and navigate to:
   ```
   http://localhost/thesis_prototype_2/database/install.php
   ```
   - Or manually import `database/schema.sql` via phpMyAdmin

4. **Access the system:**
   ```
   http://localhost/thesis_prototype_2/
   ```

## Default Credentials

| Role | Username | Password |
|------|----------|----------|
| Superadmin | superadmin | password |

## System URLs

| Page | URL |
|------|-----|
| Queue Registration | `/thesis_prototype_2/` |
| Track Queue | `/thesis_prototype_2/track.php` |
| Public Display | `/thesis_prototype_2/display.php` |
| Login | `/thesis_prototype_2/login.php` |
| Superadmin Dashboard | `/thesis_prototype_2/superadmin/dashboard.php` |
| Cashier Dashboard | `/thesis_prototype_2/admin/dashboard.php` |

## Queue Optimization Algorithm

### Priority-Weighted Scheduling
- Each transaction type has a configurable priority weight
- Priority categories (PWD, Senior, Pregnant) receive higher priority multipliers

### Aging Mechanism
- Prevents starvation by gradually increasing priority score over time
- Configurable aging rate and maximum bonus

### Decision Support Features
- **Arrival Rate (λ):** Customers arriving per minute
- **Service Rate (μ):** Customers served per minute
- **Utilization (ρ):** Server workload percentage
- **Congestion Detection:** Low/Moderate/High based on thresholds
- **Staffing Recommendations:** Suggests opening/closing windows

## File Structure

```
thesis_prototype_2/
├── admin/                  # Cashier module pages
├── api/                    # REST API endpoints
├── assets/
│   ├── css/               # Stylesheets
│   ├── js/                # JavaScript files
│   └── audio/             # Notification sounds
├── classes/               # PHP classes
├── config/                # Configuration files
├── database/              # SQL schema and installer
├── includes/              # Header/footer templates
├── superadmin/            # Superadmin module pages
├── index.php              # Queue registration
├── login.php              # Authentication
├── track.php              # Queue tracking
├── display.php            # Public display
└── README.md
```

## Configuration

System parameters can be configured via Superadmin > Configuration:

- **Aging Rate:** Priority increase per minute waiting
- **Peak Threshold:** Queue length to trigger alerts
- **Utilization Warning/Critical:** Server load thresholds
- **Prediction Window:** Minutes ahead for congestion prediction
- **Display Settings:** Name visibility, audio notifications

## License

Developed for academic purposes.  
Emilio Aguinaldo College – Cavite

## Support

For technical support, contact the system administrator.
