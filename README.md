# HomesHub - Real Estate Platform

A comprehensive real estate platform built with PHP, MySQL, and JavaScript, designed for property listings, user management, and payment processing with Orange Money integration.

## Features

### For Visitors
- Browse properties without registration
- Search properties by keyword, type, location, and price range
- View property details and amenities
- Register as customer or property owner

### For Property Owners
- Create and manage property listings
- Upload property images and details
- Choose subscription plans:
  - **Standard**: 2,000 XAF per listing (basic visibility)
  - **Featured**: 10,000 XAF/week (top of search results + "Verified" tag)
  - **Bronze Professional**: 15,000 XAF/month (10 listings + contact unlocks)
  - **Gold Professional**: 30,000 XAF/month (unlimited listings + profile badge + analytics)
- Mark listings as unavailable when needed
- View contact requests from potential buyers

### For Customers
- Search and filter properties
- Save properties as favorites
- Rate and review properties
- Contact property owners (requires payment)
- View similar property suggestions

### For Administrators
- Approve, reject, or delete property listings
- Manage user accounts (activate, suspend, delete)
- Send notifications to users
- View payment history and statistics
- Access all customer and property owner features

### Payment Integration
- Orange Money payment processing
- Multiple payment types (listing fees, subscriptions, contact fees)
- Payment history tracking
- Transaction verification

## System Requirements

- XAMPP (Apache + MySQL + PHP)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Modern web browser with JavaScript enabled

## Installation Instructions

### 1. Setup XAMPP
1. Download and install XAMPP from [https://www.apachefriends.org/](https://www.apachefriends.org/)
2. Start Apache and MySQL services from XAMPP Control Panel

### 2. Database Setup
1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Create a new database named `homeshub`
3. Import the database structure:
   - Go to the "Import" tab
   - Select the file `database/homeshub.sql`
   - Click "Go" to import the database

### 3. File Setup
1. Copy the entire `real-estate-platform` folder to your XAMPP htdocs directory:
   ```
   C:\xampp\htdocs\real-estate-platform\
   ```
2. Ensure all files and folders are copied correctly

### 4. Configuration
1. Open `config/database.php`
2. Update the database credentials if needed:
   ```php
   private $host = 'localhost';
   private $db_name = 'homeshub';
   private $username = 'root'; // Default XAMPP username
   private $password = ''; // Default XAMPP password is empty
   ```

### 5. Orange Money Integration
1. Update the Orange Money phone number in `api/payments.php`:
   ```php
   private $orange_money_phone = '+237 657079181'; // Your Orange Money number
   ```
2. For production, you'll need to integrate with the actual Orange Money API

### 6. Access the Platform
1. Open your web browser
2. Navigate to: `http://localhost/real-estate-platform/`
3. The platform should now be accessible

## Default Data

The database comes pre-loaded with:
- Property types (House, Apartment, Land, Commercial, Rental)
- Locations in Cameroon (Douala, Yaoundé, Bamenda, etc.)
- Common amenities (Parking, Garden, Pool, Security, etc.)
- System settings and pricing

## Admin Access

To create an admin account:
1. Register a new user account
2. Manually update the user's role in the database:
   ```sql
   UPDATE users SET role = 'admin' WHERE email = 'your-email@example.com';
   ```
3. Access the admin panel at: `http://localhost/real-estate-platform/admin/dashboard.php`

## File Structure

```
real-estate-platform/
├── admin/
│   ├── dashboard.php          # Admin dashboard
│   ├── admin.css              # Admin styles (internal)
│   └── admin.js               # Admin JavaScript (internal)
├── api/
│   ├── auth.php               # Authentication API
│   ├── properties.php         # Properties management API
│   └── payments.php           # Payment processing API
├── assets/
│   ├── css/                   # CSS files (internal styling used)
│   ├── js/                    # JavaScript files (internal scripting used)
│   └── images/                # Property images
├── config/
│   └── database.php           # Database configuration
├── database/
│   └── homeshub.sql           # Database structure and sample data
├── index.php                  # Main platform homepage
├── payment-success.html       # Payment success page
├── payment-cancel.html        # Payment cancellation page
└── README.md                  # This file
```

## Features in Detail

### Property Management
- **Create Listings**: Property owners can create detailed listings with images, descriptions, and amenities
- **Subscription Tiers**: Different subscription levels with varying benefits
- **Status Management**: Properties can be marked as pending, approved, rejected, sold, or unavailable
- **Image Upload**: Support for multiple property images
- **Amenities**: Pre-defined amenities that can be assigned to properties

### User Management
- **Role-based Access**: Customers, Property Owners, and Administrators
- **Profile Management**: Users can update their profiles and contact information
- **Subscription Tracking**: Automatic subscription expiration and renewal
- **Account Status**: Active, inactive, or suspended accounts

### Search and Discovery
- **Advanced Search**: Filter by keyword, property type, location, price range, bedrooms, bathrooms
- **Similar Properties**: AI-powered suggestions based on property characteristics
- **Favorites System**: Users can save and manage favorite properties
- **Rating System**: Property ratings and reviews

### Payment System
- **Orange Money Integration**: Secure payment processing
- **Multiple Payment Types**: Listing fees, subscriptions, contact fees
- **Payment History**: Complete transaction tracking
- **Automatic Processing**: Payment verification and status updates

### Admin Features
- **Dashboard Analytics**: Overview of users, properties, and revenue
- **Property Moderation**: Approve, reject, or delete listings
- **User Management**: Manage user accounts and permissions
- **Notification System**: Send system-wide or user-specific notifications
- **Payment Monitoring**: Track all payment transactions

## Security Features

- **Password Hashing**: Secure password storage using PHP's password_hash()
- **SQL Injection Prevention**: Prepared statements for all database queries
- **Session Management**: Secure user session handling
- **Input Validation**: Server-side validation for all user inputs
- **CSRF Protection**: Form token validation

## Customization

### Styling
- All CSS is internal for easy XAMPP deployment
- Modern, responsive design using CSS Grid and Flexbox
- Customizable color scheme and branding

### Functionality
- Modular API structure for easy feature additions
- Configurable pricing and subscription plans
- Extensible property types and amenities

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Ensure MySQL is running in XAMPP
   - Check database credentials in `config/database.php`
   - Verify database `homeshub` exists

2. **Page Not Found (404)**
   - Ensure Apache is running in XAMPP
   - Check file permissions
   - Verify file paths are correct

3. **Payment Issues**
   - Orange Money integration is simulated for development
   - For production, integrate with actual Orange Money API
   - Check payment configuration in `api/payments.php`

4. **Image Upload Issues**
   - Ensure `assets/images/` directory is writable
   - Check PHP upload limits in `php.ini`
   - Verify image file types are supported

### Performance Optimization

1. **Database Indexing**: Indexes are already created for optimal performance
2. **Image Optimization**: Consider compressing uploaded images
3. **Caching**: Implement caching for frequently accessed data
4. **CDN**: Use CDN for static assets in production

## Support

For technical support or feature requests:
- Check the code comments for implementation details
- Review the API documentation in each PHP file
- Test thoroughly in development environment before production

## License

This project is provided as-is for educational and development purposes. Please ensure compliance with local regulations when deploying in production.

## Future Enhancements

- Mobile app development
- Advanced analytics dashboard
- Email notification system
- Property comparison tools
- Virtual tour integration
- Multi-language support
- Advanced search filters
- Property valuation tools 