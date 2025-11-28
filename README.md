# 🛠️ Equipment Lending CMS

A comprehensive web-based system for managing equipment lending and borrowing operations. Built with modern web technologies, this CMS provides a robust solution for organizations that need to track, manage, and lend equipment to users.

## 🚀 Technologies Used

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Styling**: Custom CSS with responsive design
- **Icons**: Font Awesome 6.0
- **Server**: Apache/Nginx (XAMPP/WAMP compatible)
- **Security**: Session-based authentication, password hashing (bcrypt)

## 📋 Project Overview

The Equipment Lending CMS is designed to streamline the process of lending equipment to users within an organization. It provides a user-friendly interface for both administrators and regular users to manage equipment requests, track borrowing history, and maintain an organized inventory system.

### Key Benefits
- **Centralized Management**: All equipment and lending operations in one place
- **User-Friendly Interface**: Intuitive design for both admins and users
- **Real-time Tracking**: Monitor equipment status and user activities
- **Secure Access**: Role-based permissions and secure authentication
- **Responsive Design**: Works seamlessly on desktop and mobile devices

## ✨ Key Features

### 🔐 Authentication & Security
- Secure user registration and login system
- Role-based access control (Admin/User)
- Session management and security
- Password hashing with bcrypt

### 👥 User Management
- User registration and profile management
- Role assignment (Admin/User)
- User status management (Active/Inactive)
- Profile editing and password changes

### 🛠️ Equipment Management
- Add, edit, and delete equipment
- Equipment categorization system
- Status tracking (Available/Borrowed/Maintenance)
- Serial number management
- Equipment descriptions and details

### 📋 Lending System
- Equipment request submission
- Admin approval/rejection workflow
- Borrowing and return tracking
- Expected return date management
- Admin notes and communication

### 📊 Dashboard & Analytics
- User dashboard with personal statistics
- Admin panel with system overview
- Equipment availability status
- Loan history and statistics
- User activity tracking

### 🎨 Modern UI/UX
- Professional and clean design
- Responsive layout for all devices
- Intuitive navigation
- Consistent styling throughout
- Loading states and user feedback

## 👤 User Roles

### 🔑 Administrator
- **Full System Access**: Manage all aspects of the system
- **User Management**: Create, edit, and manage user accounts
- **Equipment Control**: Add, edit, delete, and categorize equipment
- **Loan Oversight**: Approve, reject, and manage all loan requests
- **System Reports**: Access to comprehensive system analytics
- **Category Management**: Organize equipment into logical groups

### 👤 Regular User
- **Profile Management**: Update personal information and change passwords
- **Equipment Browsing**: View available equipment and categories
- **Loan Requests**: Submit equipment borrowing requests
- **History Tracking**: View personal loan history and statistics
- **Equipment Details**: Access detailed information about equipment

## 📁 Project Structure

```
equipment-lending-cms/
├── admin/                  # Admin panel files
│   ├── equipment.php      # Equipment management
│   ├── users.php          # User management
│   ├── categories.php     # Category management
│   ├── loans.php          # Loan management
│   └── reports.php        # Reports (under construction)
├── config/                 # Configuration files
│   ├── database.php       # Database connection
│   └── path.php          # Path configuration for redirects
├── index.php              # Landing page
├── login.php              # User login
├── register.php           # User registration
├── dashboard.php          # User dashboard
├── profile.php            # User profile management
├── equipment.php          # Equipment browsing
├── my_loans.php          # User loan history
├── equipment_details.php  # Equipment details view
├── admin_panel.php        # Admin dashboard
├── logout.php             # Logout functionality
└── README.md              # Project documentation
```

## 🚀 Setup Instructions

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- XAMPP/WAMP/MAMP (for local development)

### Installation Steps

1. **Clone/Download the Project**
   ```bash
   # Download and extract to your web server directory
   # Example: C:\xampp\htdocs\equipment-lending-cms\
   ```

2. **Database Setup**
   - Create a new MySQL database named `equipment_lending_cms`
   - Import the database structure (if available)
   - Update database credentials in `config/database.php` if needed

3. **Web Server Configuration**
   - Ensure your web server is running (Apache/Nginx on default port 80)
   - Navigate to the project directory in your browser
   - **Important**: Access the project at `http://localhost/equipment-lending-cms/` (not `http://localhost:8080/...`)
   - The project uses relative paths for all redirects, so it will work correctly in any subdirectory
   - If you need to use a different port, ensure your web server is configured to use port 80 or update your server configuration

4. **Initial Setup**
   - Register a new user account
   - Access the admin panel (if you have admin privileges)
   - Add equipment categories and items
   - Configure user roles as needed

### Database Configuration
The system uses the following default database settings:
- **Host**: localhost
- **Database**: equipment_lending_cms
- **Username**: root
- **Password**: (empty)

Update these in `config/database.php` if your setup differs.

## 📖 Usage

### For Regular Users
1. **Registration**: Create a new account
2. **Login**: Access your personal dashboard
3. **Browse Equipment**: View available equipment by category
4. **Request Loans**: Submit borrowing requests for equipment
5. **Track History**: Monitor your loan history and status
6. **Manage Profile**: Update personal information and change passwords

### For Administrators
1. **User Management**: Oversee user accounts and permissions
2. **Equipment Management**: Maintain equipment inventory and categories
3. **Loan Processing**: Approve, reject, and manage loan requests
4. **System Monitoring**: Track system usage and statistics
5. **Reports**: Generate and analyze system data (coming soon)

## 🎯 Intended Use

This CMS is designed for:
- **Educational Institutions**: Manage lab equipment, tools, and resources
- **Small Businesses**: Track office equipment and shared resources
- **Community Organizations**: Manage community center equipment
- **Libraries**: Handle non-book item lending
- **Tool Libraries**: Manage tool sharing programs
- **Any Organization**: That needs to track equipment lending

### Use Cases
- **Equipment Tracking**: Know where each piece of equipment is at all times
- **User Accountability**: Track who has borrowed what and when
- **Maintenance Scheduling**: Monitor equipment status and maintenance needs
- **Resource Optimization**: Understand equipment usage patterns
- **Compliance**: Maintain records for audit and compliance purposes

## 🔧 Customization

The system is built with customization in mind:
- **Modular Design**: Easy to add new features and modify existing ones
- **Responsive CSS**: Customizable styling and themes
- **Database Schema**: Flexible structure for additional fields
- **Role System**: Extensible permission system

## 🐛 Troubleshooting

### Common Issues
1. **Database Connection**: Ensure MySQL is running and credentials are correct
2. **File Permissions**: Check web server file access permissions
3. **PHP Extensions**: Ensure required PHP extensions are enabled
4. **Session Issues**: Check PHP session configuration
5. **URL/Port Issues**: 
   - The project is configured to work with `http://localhost/project_name` (port 80)
   - If you're redirected to `http://localhost:8080/project_name`, check your web server configuration
   - Ensure Apache/Nginx is running on port 80 (default HTTP port)
   - All redirects use relative paths, so they work correctly regardless of the project's subdirectory location

### Support
For technical support or customization requests, please refer to the license terms below.

---

# 📄 License

**License for RiverTheme**

RiverTheme makes this project available for demo, instructional, and personal use. You can ask for or buy a license from [RiverTheme.com](https://RiverTheme.com) if you want a pro website, sophisticated features, or expert setup and assistance. A Pro license is needed for production deployments, customizations, and commercial use.

**Disclaimer**

The free version is offered "as is" with no warranty and might not function on all devices or browsers. It might also have some coding or security flaws. For additional information or to get a Pro license, please get in touch with [RiverTheme.com](https://RiverTheme.com).

---

**© 2025 RiverTheme. All rights reserved.**
