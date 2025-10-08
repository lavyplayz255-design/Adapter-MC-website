# Adapter MC - Digital Product Selling Website

A comprehensive, responsive digital product marketplace built with PHP, MySQL, and Bootstrap. Features modern UI/UX design with mobile-first approach and complete e-commerce functionality.

## 🚀 Features

### 🔹 User Side (Frontend)
- **Authentication System**
  - User registration and login
  - Password reset functionality
  - Profile management
  - Session management

- **Product Browsing**
  - Responsive product catalog
  - Advanced filtering and search
  - Category-based navigation
  - Product detail pages with image galleries

- **Shopping Experience**
  - Shopping cart functionality
  - Secure checkout process
  - Multiple payment gateway support (eSewa, PayPal, Stripe)
  - Coupon and discount system

- **Order Management**
  - Order history and tracking
  - Secure digital product downloads
  - Download link expiration system
  - Order receipts and invoices

- **Support System**
  - Contact form
  - FAQ section
  - Support ticket system

### 🔹 Admin Side (Backend)
- **Dashboard & Analytics**
  - Sales reports and statistics
  - User activity monitoring
  - Revenue tracking

- **Product Management**
  - Add/Edit/Delete products
  - File upload and management
  - Category management
  - Product status control

- **Order Management**
  - Order processing
  - Payment status tracking
  - Refund management

- **User Management**
  - User account management
  - Block/Unblock users
  - Purchase history tracking

- **System Settings**
  - Payment gateway configuration
  - Tax and pricing settings
  - Website branding
  - Email notifications

## 🛠️ Technology Stack

- **Frontend**: PHP, HTML5, CSS3, JavaScript
- **UI Framework**: Bootstrap 5.3, MDBootstrap components
- **Backend**: PHP 8.0+
- **Database**: MySQL 8.0+
- **Icons**: Font Awesome 6.4
- **Server**: Apache (XAMPP recommended)

## 📱 Responsive Design

### Mobile View (Native App Experience)
- Material Design inspired UI components
- AppBar with logo and menu
- Bottom Navigation Bar (Home, Products, Cart, Profile)
- Touch-friendly interface
- Vertical scrolling product cards
- Native-style transitions and animations

### Desktop View (Professional Website)
- Professional landing page with navbar
- Grid-based product layouts
- Sidebar navigation for dashboard
- Modern eCommerce styling
- Full responsive scaling

## 🎨 Design Features

- **Dark/Light Mode Support** (Coming Soon)
- **Smooth Animations** and transitions
- **Modern Card-based Layout**
- **Gradient Backgrounds**
- **Interactive Elements**
- **Mobile-First Design**

## 📦 Installation

### Prerequisites
- XAMPP (or similar LAMP/WAMP stack)
- PHP 8.0 or higher
- MySQL 8.0 or higher
- Web browser

### Setup Instructions

1. **Clone/Download the project**
   ```bash
   # Place the project in your XAMPP htdocs folder
   C:\xampp\htdocs\Adapter MC\
   ```

2. **Start XAMPP Services**
   - Start Apache
   - Start MySQL

3. **Create Database**
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Import the database schema from `database/schema.sql`
   - Or run the SQL commands directly

4. **Configure Database Connection**
   - Edit `config/database.php` if needed
   - Default settings work with standard XAMPP installation

5. **Access the Website**
   - Frontend: http://localhost/Adapter%20MC/
   - Admin Panel: http://localhost/Adapter%20MC/admin/

### Default Admin Credentials
- **Email**: admin@adaptermc.com
- **Password**: admin123

## 📂 Project Structure

```
Adapter MC/
├── assets/
│   ├── css/
│   │   └── style.css          # Main stylesheet
│   └── js/
│       └── main.js            # Main JavaScript file
├── auth/
│   ├── login.php              # User login
│   ├── signup.php             # User registration
│   ├── logout.php             # Logout handler
│   ├── forgot-password.php    # Password reset request
│   └── reset-password.php     # Password reset form
├── admin/
│   ├── index.php              # Admin dashboard
│   ├── login.php              # Admin login
│   └── logout.php             # Admin logout
├── api/
│   └── cart.php               # Cart API endpoints
├── config/
│   ├── config.php             # Main configuration
│   └── database.php           # Database connection
├── database/
│   └── schema.sql             # Database structure
├── products/                  # Digital product files
├── uploads/                   # User uploaded files
├── index.php                  # Homepage
├── products.php               # Product listing
├── product.php                # Product details
├── cart.php                   # Shopping cart
├── checkout.php               # Checkout process
├── order-success.php          # Order confirmation
├── dashboard.php              # User dashboard
├── orders.php                 # Order history
├── profile.php                # User profile
├── download.php               # File download handler
├── contact.php                # Contact form
├── faq.php                    # FAQ page
└── README.md                  # This file
```

## 🔧 Configuration

### Payment Gateways
Configure payment gateways in the admin settings:
- **eSewa**: Add merchant ID
- **PayPal**: Add client ID and secret
- **Stripe**: Add publishable and secret keys

### Email Settings
Configure SMTP settings for email notifications:
- Order confirmations
- Password reset emails
- Support ticket notifications

### File Upload Settings
- Maximum file size limits
- Allowed file types
- Storage directory permissions

## 🚀 Usage

### For Customers
1. **Browse Products**: Visit the homepage and explore products
2. **Create Account**: Sign up for a new account
3. **Add to Cart**: Add desired products to cart
4. **Checkout**: Complete the purchase process
5. **Download**: Access purchased products from dashboard

### For Administrators
1. **Login**: Access admin panel with credentials
2. **Add Products**: Upload and manage digital products
3. **Process Orders**: Monitor and manage customer orders
4. **Manage Users**: Handle user accounts and support
5. **Configure Settings**: Customize website settings

## 🔒 Security Features

- **Password Hashing**: Secure password storage
- **Session Management**: Secure session handling
- **SQL Injection Prevention**: Prepared statements
- **XSS Protection**: Input sanitization
- **Download Security**: Token-based file access
- **Admin Role Management**: Role-based access control

## 📈 Performance Features

- **Responsive Images**: Optimized image loading
- **Lazy Loading**: Efficient content loading
- **Caching**: Browser and server-side caching
- **Minified Assets**: Optimized CSS and JS
- **Database Optimization**: Indexed queries

## 🌟 Key Features Highlights

### User Experience
- **One-Click Checkout**: Streamlined purchase process
- **Instant Downloads**: Immediate access to products
- **Mobile Optimized**: Perfect mobile experience
- **Search & Filter**: Advanced product discovery
- **Wishlist**: Save products for later

### Business Features
- **Revenue Tracking**: Comprehensive sales analytics
- **Customer Management**: Complete user lifecycle
- **Inventory Control**: Digital product management
- **Marketing Tools**: Coupons and promotions
- **Support System**: Customer service tools

## 🔮 Future Enhancements

- **Payment Gateway Integration**: Complete eSewa, PayPal, Stripe integration
- **Dark Mode**: Full dark/light theme support
- **Multi-language**: Internationalization support
- **Advanced Analytics**: Detailed reporting dashboard
- **API Development**: RESTful API for mobile apps
- **Social Login**: OAuth integration
- **Advanced Search**: Elasticsearch integration
- **CDN Integration**: Global content delivery

## 🐛 Known Issues

- Payment gateways need API integration
- Email functionality requires SMTP configuration
- File upload limits depend on server configuration

## 📞 Support

For support and questions:
- **Email**: support@adaptermc.com
- **Contact Form**: Available on website
- **Documentation**: This README file

## 📄 License

This project is developed for educational and commercial use. Please ensure compliance with all applicable laws and regulations when deploying.

## 👨‍💻 Development

Built with modern web development practices:
- **Responsive Design**: Mobile-first approach
- **Clean Code**: Well-structured and documented
- **Security First**: Following security best practices
- **User-Centered**: Focused on user experience
- **Scalable Architecture**: Built for growth

---

**Adapter MC** - Your trusted source for premium digital products! 🚀
