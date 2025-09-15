-- Real Estate Platform Database
-- SQL file for importing into MySQL, PostgreSQL, or other SQL databases

-- Create database (uncomment if needed)
-- CREATE DATABASE real_estate_platform;
-- USE real_estate_platform;

-- Drop tables if they exist (for clean import)
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS properties;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS property_types;
DROP TABLE IF EXISTS locations;
DROP TABLE IF EXISTS amenities;
DROP TABLE IF EXISTS system_settings;

-- Create users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'property_owner', 'admin') NOT NULL DEFAULT 'customer',
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active'
);

-- Create property_types table
CREATE TABLE property_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    listing_fee DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create locations table
CREATE TABLE locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    city VARCHAR(100),
    country VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create amenities table
CREATE TABLE amenities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    icon VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create properties table
CREATE TABLE properties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    location VARCHAR(255) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'XOF',
    property_type_id INT,
    location_id INT,
    owner_id INT NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'sold') DEFAULT 'pending',
    payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    is_premium BOOLEAN DEFAULT FALSE,
    bedrooms INT,
    bathrooms INT,
    area_sqft DECIMAL(10,2),
    features TEXT,
    image_url VARCHAR(500),
    badge VARCHAR(50) DEFAULT 'For Sale',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (property_type_id) REFERENCES property_types(id),
    FOREIGN KEY (location_id) REFERENCES locations(id),
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create property_amenities junction table
CREATE TABLE property_amenities (
    property_id INT,
    amenity_id INT,
    PRIMARY KEY (property_id, amenity_id),
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    FOREIGN KEY (amenity_id) REFERENCES amenities(id) ON DELETE CASCADE
);

-- Create payments table
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    payment_id VARCHAR(255) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    property_id INT,
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'XOF',
    payment_type ENUM('listing_fee', 'premium_listing', 'deposit', 'subscription') NOT NULL,
    status ENUM('pending', 'completed', 'failed', 'cancelled') DEFAULT 'pending',
    orange_money_transaction_id VARCHAR(255),
    customer_phone VARCHAR(20),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE SET NULL
);

-- Create system_settings table
CREATE TABLE system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(255) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert sample data

-- Insert property types
INSERT INTO property_types (name, description, listing_fee) VALUES
('House', 'Single-family homes and townhouses', 5000.00),
('Apartment', 'Condominiums and apartment units', 3000.00),
('Villa', 'Luxury villas and estates', 10000.00);

-- Insert locations
INSERT INTO locations (name, description, city, country) VALUES
('Downtown', 'City center and business district', 'Abidjan', 'Ivory Coast'),
('Suburban Heights', 'Residential suburban areas', 'Abidjan', 'Ivory Coast'),
('Riverside District', 'Properties along the river', 'Abidjan', 'Ivory Coast'),
('Marina Bay', 'Waterfront properties', 'Abidjan', 'Ivory Coast'),
('Rural Retreat', 'Country and rural properties', 'Abidjan', 'Ivory Coast'),
('Green Meadows', 'Family-friendly suburban area', 'Abidjan', 'Ivory Coast'),
('Oakwood Estates', 'Luxury residential community', 'Abidjan', 'Ivory Coast'),
('Urban District', 'Modern urban living', 'Abidjan', 'Ivory Coast'),
('Skyline Tower', 'High-rise luxury apartments', 'Abidjan', 'Ivory Coast');

-- Insert amenities
INSERT INTO amenities (name, description, icon) VALUES
('Parking', 'Private parking space', 'fas fa-car'),
('Gym', 'Fitness center', 'fas fa-dumbbell'),
('Pool', 'Swimming pool', 'fas fa-swimming-pool'),
('Security', '24/7 security', 'fas fa-shield-alt'),
('Balcony', 'Private balcony', 'fas fa-home'),
('Garden', 'Private garden', 'fas fa-seedling'),
('Garage', 'Private garage', 'fas fa-warehouse'),
('Fireplace', 'Fireplace', 'fas fa-fire'),
('Kitchen Island', 'Kitchen island', 'fas fa-utensils'),
('Walk-in Closet', 'Walk-in closet', 'fas fa-door-open'),
('Patio', 'Private patio', 'fas fa-umbrella-beach'),
('Storage', 'Storage space', 'fas fa-box'),
('Central AC', 'Central air conditioning', 'fas fa-snowflake'),
('River View', 'River view', 'fas fa-water'),
('Concierge', 'Concierge service', 'fas fa-user-tie'),
('Modern Kitchen', 'Modern kitchen', 'fas fa-utensils'),
('Basement', 'Finished basement', 'fas fa-archive'),
('Private Dock', 'Private dock', 'fas fa-anchor'),
('Wine Cellar', 'Wine cellar', 'fas fa-wine-bottle'),
('Home Theater', 'Home theater', 'fas fa-tv'),
('Rooftop Terrace', 'Rooftop terrace', 'fas fa-building'),
('Smart Home', 'Smart home technology', 'fas fa-home'),
('Panoramic Views', 'Panoramic views', 'fas fa-mountain'),
('Private Elevator', 'Private elevator', 'fas fa-arrow-up'),
('Stables', 'Horse stables', 'fas fa-horse'),
('Tennis Court', 'Tennis court', 'fas fa-table-tennis');

-- Insert users
INSERT INTO users (name, email, password, role, phone, address) VALUES
('Admin User', 'admin@realestate.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '+225 0700000000', '123 Admin Street, Abidjan'),
('John Smith', 'john.smith@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', '+225 0700000001', '456 Customer Ave, Abidjan'),
('Sarah Johnson', 'sarah.johnson@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', '+225 0700000002', '789 Customer Blvd, Abidjan'),
('Michael Brown', 'michael.brown@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'property_owner', '+225 0700000003', '321 Owner Street, Abidjan'),
('Emily Davis', 'emily.davis@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'property_owner', '+225 0700000004', '654 Owner Ave, Abidjan'),
('David Wilson', 'david.wilson@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', '+225 0700000005', '987 Customer Lane, Abidjan'),
('Lisa Anderson', 'lisa.anderson@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'property_owner', '+225 0700000006', '147 Owner Blvd, Abidjan'),
('Robert Taylor', 'robert.taylor@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', '+225 0700000007', '258 Customer Road, Abidjan');

-- Insert properties
INSERT INTO properties (title, description, location, price, property_type_id, location_id, owner_id, status, payment_status, is_premium, bedrooms, bathrooms, area_sqft, features, image_url, badge) VALUES
('Modern Downtown Apartment', 'Beautiful modern apartment in the heart of downtown with stunning city views. Features include hardwood floors, granite countertops, and a private balcony.', 'Downtown, City Center', 450000.00, 2, 1, 1, 'approved', 'paid', FALSE, 2, 2, 1200, '2 Beds • 2 Baths • 1,200 sqft', 'assets/images/property1.jpg', 'For Sale'),
('Luxury Family Villa', 'Spacious family villa with premium finishes and large backyard. Perfect for families looking for comfort and luxury.', 'Suburban Heights', 850000.00, 3, 2, 4, 'approved', 'paid', FALSE, 4, 3, 2500, '4 Beds • 3 Baths • 2,500 sqft', 'assets/images/property2.jpg', 'For Sale'),
('Cozy Suburban House', 'Charming suburban house with a warm atmosphere and well-maintained garden. Ideal for small families.', 'Green Meadows', 650000.00, 1, 6, 5, 'approved', 'paid', FALSE, 3, 2, 1800, '3 Beds • 2 Baths • 1,800 sqft', 'assets/images/property3.jpg', 'For Sale'),
('Premium City Apartment', 'Elegant city apartment with river views and modern amenities. Perfect for young professionals.', 'Riverside District', 380000.00, 2, 3, 1, 'approved', 'paid', FALSE, 1, 1, 900, '1 Bed • 1 Bath • 900 sqft', 'assets/images/property4.jpg', 'For Sale'),
('Spacious Family Home', 'Large family home with plenty of space and modern conveniences. Features include a finished basement and large kitchen.', 'Oakwood Estates', 720000.00, 1, 7, 7, 'approved', 'paid', FALSE, 4, 3, 2200, '4 Beds • 3 Baths • 2,200 sqft', 'assets/images/property5.jpg', 'For Sale'),
('Exclusive Waterfront Villa', 'Luxurious waterfront villa with private dock and panoramic views. The ultimate in luxury living.', 'Marina Bay', 1200000.00, 3, 4, 1, 'approved', 'paid', TRUE, 5, 4, 3500, '5 Beds • 4 Baths • 3,500 sqft', 'assets/images/property6.jpg', 'For Sale'),
('Modern Townhouse', 'Contemporary townhouse with modern design and convenient location. Features include rooftop terrace and smart home technology.', 'Urban District', 580000.00, 1, 8, 4, 'pending', 'pending', FALSE, 3, 2, 1600, '3 Beds • 2.5 Baths • 1,600 sqft', 'assets/images/property7.jpg', 'Pending Approval'),
('Luxury Penthouse', 'Exclusive penthouse with panoramic city views and premium finishes. Includes private elevator and 24/7 concierge service.', 'Skyline Tower', 950000.00, 2, 9, 5, 'pending', 'pending', TRUE, 2, 2, 1800, '2 Beds • 2 Baths • 1,800 sqft', 'assets/images/property8.jpg', 'Pending Approval'),
('Country Estate', 'Magnificent country estate with extensive grounds, stables, and private lake. Perfect for those seeking privacy and luxury.', 'Rural Retreat', 1500000.00, 3, 5, 7, 'pending', 'pending', TRUE, 6, 5, 4200, '6 Beds • 5 Baths • 4,200 sqft', 'assets/images/property9.jpg', 'Pending Approval');

-- Insert property amenities (sample relationships)
INSERT INTO property_amenities (property_id, amenity_id) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5), -- Downtown Apartment
(2, 6), (2, 7), (2, 8), (2, 9), (2, 10), -- Family Villa
(3, 6), (3, 12), (3, 13), (3, 8), (3, 11), -- Suburban House
(4, 14), (4, 2), (4, 15), (4, 5), (4, 16), -- City Apartment
(5, 17), (5, 16), (5, 6), (5, 7), (5, 8), -- Family Home
(6, 18), (6, 3), (6, 6), (6, 19), (6, 20), -- Waterfront Villa
(7, 21), (7, 22), (7, 7), (7, 16), (7, 5), -- Townhouse
(8, 23), (8, 24), (8, 15), (8, 2), (8, 3), -- Penthouse
(9, 25), (9, 26), (9, 6), (9, 27), (9, 19); -- Country Estate

-- Insert payments
INSERT INTO payments (payment_id, user_id, property_id, amount, payment_type, status, orange_money_transaction_id, customer_phone, description) VALUES
('PAY001', 4, 2, 10000.00, 'listing_fee', 'completed', 'OM_TXN_001', '+225 0700000003', 'Listing fee for Luxury Family Villa'),
('PAY002', 5, 3, 5000.00, 'listing_fee', 'completed', 'OM_TXN_002', '+225 0700000004', 'Listing fee for Cozy Suburban House'),
('PAY003', 7, 5, 5000.00, 'listing_fee', 'completed', 'OM_TXN_003', '+225 0700000006', 'Listing fee for Spacious Family Home'),
('PAY004', 1, 6, 15000.00, 'premium_listing', 'completed', 'OM_TXN_004', '+225 0700000000', 'Premium listing for Exclusive Waterfront Villa'),
('PAY005', 4, 7, 5000.00, 'listing_fee', 'pending', 'OM_TXN_005', '+225 0700000003', 'Listing fee for Modern Townhouse'),
('PAY006', 5, 8, 15000.00, 'premium_listing', 'pending', 'OM_TXN_006', '+225 0700000004', 'Premium listing for Luxury Penthouse'),
('PAY007', 7, 9, 15000.00, 'premium_listing', 'pending', 'OM_TXN_007', '+225 0700000006', 'Premium listing for Country Estate'),
('PAY008', 2, 1, 10000.00, 'deposit', 'completed', 'OM_TXN_008', '+225 0700000001', 'Deposit for Modern Downtown Apartment'),
('PAY009', 3, 4, 10000.00, 'deposit', 'completed', 'OM_TXN_009', '+225 0700000002', 'Deposit for Premium City Apartment');

-- Insert system settings
INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
('site_name', 'Real Estate Platform', 'string', 'Website name'),
('contact_email', 'info@realestateplatform.com', 'string', 'Contact email address'),
('contact_phone', '+1 (555) 123-4567', 'string', 'Contact phone number'),
('address', '123 Real Estate Street, City, State 12345', 'string', 'Company address'),
('facebook_url', 'https://facebook.com/realestateplatform', 'string', 'Facebook page URL'),
('twitter_url', 'https://twitter.com/realestateplatform', 'string', 'Twitter page URL'),
('instagram_url', 'https://instagram.com/realestateplatform', 'string', 'Instagram page URL'),
('linkedin_url', 'https://linkedin.com/company/realestateplatform', 'string', 'LinkedIn page URL'),
('orange_money_api_key', 'your_orange_money_api_key', 'string', 'Orange Money API key'),
('orange_money_merchant_id', 'your_merchant_id', 'string', 'Orange Money merchant ID'),
('listing_fee_house', '5000', 'number', 'Listing fee for houses'),
('listing_fee_apartment', '3000', 'number', 'Listing fee for apartments'),
('listing_fee_villa', '10000', 'number', 'Listing fee for villas'),
('premium_listing_fee', '15000', 'number', 'Premium listing fee'),
('deposit_amount', '10000', 'number', 'Default deposit amount'),
('currency', 'XOF', 'string', 'Default currency'),
('maintenance_mode', 'false', 'boolean', 'Maintenance mode status');

-- Create indexes for better performance
CREATE INDEX idx_properties_status ON properties(status);
CREATE INDEX idx_properties_owner ON properties(owner_id);
CREATE INDEX idx_properties_type ON properties(property_type_id);
CREATE INDEX idx_payments_status ON payments(status);
CREATE INDEX idx_payments_user ON payments(user_id);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);

-- Create views for common queries
CREATE VIEW approved_properties AS
SELECT p.*, pt.name as property_type_name, l.name as location_name, u.name as owner_name
FROM properties p
JOIN property_types pt ON p.property_type_id = pt.id
JOIN locations l ON p.location_id = l.id
JOIN users u ON p.owner_id = u.id
WHERE p.status = 'approved';

CREATE VIEW pending_properties AS
SELECT p.*, pt.name as property_type_name, l.name as location_name, u.name as owner_name
FROM properties p
JOIN property_types pt ON p.property_type_id = pt.id
JOIN locations l ON p.location_id = l.id
JOIN users u ON p.owner_id = u.id
WHERE p.status = 'pending';

CREATE VIEW completed_payments AS
SELECT p.*, u.name as user_name, prop.title as property_title
FROM payments p
JOIN users u ON p.user_id = u.id
LEFT JOIN properties prop ON p.property_id = prop.id
WHERE p.status = 'completed';

-- Create stored procedures

-- Procedure to get property statistics
DELIMITER //
CREATE PROCEDURE GetPropertyStats()
BEGIN
    SELECT 
        COUNT(*) as total_properties,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_properties,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_properties,
        COUNT(CASE WHEN is_premium = 1 THEN 1 END) as premium_properties,
        SUM(CASE WHEN status = 'approved' THEN price END) as total_value
    FROM properties;
END //
DELIMITER ;

-- Procedure to get payment statistics
DELIMITER //
CREATE PROCEDURE GetPaymentStats()
BEGIN
    SELECT 
        COUNT(*) as total_payments,
        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_payments,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_payments,
        SUM(CASE WHEN status = 'completed' THEN amount END) as total_revenue
    FROM payments;
END //
DELIMITER ;

-- Procedure to get user statistics
DELIMITER //
CREATE PROCEDURE GetUserStats()
BEGIN
    SELECT 
        COUNT(*) as total_users,
        COUNT(CASE WHEN role = 'customer' THEN 1 END) as customers,
        COUNT(CASE WHEN role = 'property_owner' THEN 1 END) as property_owners,
        COUNT(CASE WHEN role = 'admin' THEN 1 END) as admins
    FROM users;
END //
DELIMITER ;

-- Create triggers

-- Trigger to update property updated_at timestamp
DELIMITER //
CREATE TRIGGER update_property_timestamp
BEFORE UPDATE ON properties
FOR EACH ROW
SET NEW.updated_at = CURRENT_TIMESTAMP;
//
DELIMITER ;

-- Trigger to update payment updated_at timestamp
DELIMITER //
CREATE TRIGGER update_payment_timestamp
BEFORE UPDATE ON payments
FOR EACH ROW
SET NEW.updated_at = CURRENT_TIMESTAMP;
//
DELIMITER ;

-- Trigger to update user updated_at timestamp
DELIMITER //
CREATE TRIGGER update_user_timestamp
BEFORE UPDATE ON users
FOR EACH ROW
SET NEW.updated_at = CURRENT_TIMESTAMP;
//
DELIMITER ;

-- Grant permissions (adjust as needed)
-- GRANT ALL PRIVILEGES ON real_estate_platform.* TO 'your_username'@'localhost';
-- FLUSH PRIVILEGES;

-- Show table information
SHOW TABLES;

-- Show sample data
SELECT 'Users' as table_name, COUNT(*) as count FROM users
UNION ALL
SELECT 'Properties' as table_name, COUNT(*) as count FROM properties
UNION ALL
SELECT 'Payments' as table_name, COUNT(*) as count FROM payments
UNION ALL
SELECT 'Property Types' as table_name, COUNT(*) as count FROM property_types
UNION ALL
SELECT 'Locations' as table_name, COUNT(*) as count FROM locations
UNION ALL
SELECT 'Amenities' as table_name, COUNT(*) as count FROM amenities; 