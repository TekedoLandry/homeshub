-- HomesHub Real Estate Platform Database
-- SQL file for importing into MySQL

-- Create database (uncomment if needed)
-- CREATE DATABASE homeshub;
-- USE homeshub;

-- Drop tables if they exist (for clean import)
DROP TABLE IF EXISTS property_ratings;
DROP TABLE IF EXISTS property_favorites;
DROP TABLE IF EXISTS user_subscriptions;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS contact_requests;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS property_amenities;
DROP TABLE IF EXISTS properties;
DROP TABLE IF EXISTS amenities;
DROP TABLE IF EXISTS property_types;
DROP TABLE IF EXISTS locations;
DROP TABLE IF EXISTS users;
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
    profile_image VARCHAR(500),
    is_verified BOOLEAN DEFAULT FALSE,
    subscription_status ENUM('none', 'bronze', 'gold') DEFAULT 'none',
    subscription_expires TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active'
);

-- Create property_types table
CREATE TABLE property_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(50),
    listing_fee DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create locations table
CREATE TABLE locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    city VARCHAR(100),
    country VARCHAR(100) DEFAULT 'Cameroon',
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
    currency VARCHAR(3) DEFAULT 'XAF',
    property_type_id INT,
    location_id INT,
    owner_id INT NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'sold', 'unavailable') DEFAULT 'pending',
    payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    is_premium BOOLEAN DEFAULT FALSE,
    is_featured BOOLEAN DEFAULT FALSE,
    bedrooms INT,
    bathrooms INT,
    area_sqft DECIMAL(10,2),
    features TEXT,
    image_url VARCHAR(500),
    additional_images TEXT,
    badge VARCHAR(50) DEFAULT 'For Sale',
    contact_cost DECIMAL(10,2) DEFAULT 500.00,
    views_count INT DEFAULT 0,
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
    currency VARCHAR(3) DEFAULT 'XAF',
    payment_type ENUM('listing', 'subscription', 'contact', 'featured') NOT NULL,
    plan_type VARCHAR(50),
    orange_money_phone VARCHAR(20),
    status ENUM('pending', 'completed', 'failed', 'cancelled') DEFAULT 'pending',
    transaction_id VARCHAR(255),
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE SET NULL
);

-- Create user_subscriptions table
CREATE TABLE user_subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subscription_type ENUM('bronze', 'gold') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    start_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    end_date TIMESTAMP NOT NULL,
    status ENUM('active', 'expired', 'cancelled') DEFAULT 'active',
    payment_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL
);

-- Create property_favorites table
CREATE TABLE property_favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    property_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    UNIQUE KEY unique_favorite (user_id, property_id)
);

-- Create property_ratings table
CREATE TABLE property_ratings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    property_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    UNIQUE KEY unique_rating (user_id, property_id)
);

-- Create contact_requests table
CREATE TABLE contact_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    requester_id INT NOT NULL,
    property_id INT NOT NULL,
    owner_id INT NOT NULL,
    message TEXT,
    contact_phone VARCHAR(20),
    contact_email VARCHAR(255),
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    payment_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (requester_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL
);

-- Create notifications table
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create system_settings table
CREATE TABLE system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default data
INSERT INTO property_types (name, description, icon, listing_fee) VALUES
('House', 'Single family homes and townhouses', 'fas fa-home', 2000.00),
('Apartment', 'Condominiums and apartments', 'fas fa-building', 2000.00),
('Land', 'Vacant land and plots', 'fas fa-map', 1500.00),
('Commercial', 'Office spaces and retail properties', 'fas fa-store', 3000.00),
('Rental', 'Properties available for rent', 'fas fa-key', 1500.00);

INSERT INTO locations (name, city, country) VALUES
('Douala', 'Douala', 'Cameroon'),
('Yaoundé', 'Yaoundé', 'Cameroon'),
('Bamenda', 'Bamenda', 'Cameroon'),
('Bafoussam', 'Bafoussam', 'Cameroon'),
('Kribi', 'Kribi', 'Cameroon'),
('Limbe', 'Limbe', 'Cameroon'),
('Kribi', 'Kribi', 'Cameroon'),
('Garoua', 'Garoua', 'Cameroon'),
('Maroua', 'Maroua', 'Cameroon'),
('Bertoua', 'Bertoua', 'Cameroon');

INSERT INTO amenities (name, description, icon) VALUES
('Parking', 'Parking space available', 'fas fa-car'),
('Garden', 'Private garden or yard', 'fas fa-seedling'),
('Pool', 'Swimming pool', 'fas fa-swimming-pool'),
('Security', 'Security system', 'fas fa-shield-alt'),
('Air Conditioning', 'Air conditioning system', 'fas fa-snowflake'),
('Internet', 'High-speed internet', 'fas fa-wifi'),
('Kitchen', 'Fully equipped kitchen', 'fas fa-utensils'),
('Balcony', 'Balcony or terrace', 'fas fa-door-open'),
('Elevator', 'Elevator access', 'fas fa-arrow-up'),
('Gym', 'Fitness center', 'fas fa-dumbbell');

INSERT INTO system_settings (setting_key, setting_value, description) VALUES
('site_name', 'HomesHub', 'Website name'),
('contact_phone', '+237 657079181', 'Contact phone number'),
('contact_email', 'info@homeshub.com', 'Contact email address'),
('standard_listing_fee', '2000', 'Standard listing fee in XAF'),
('featured_listing_fee', '10000', 'Featured listing fee in XAF per week'),
('bronze_subscription_fee', '15000', 'Bronze subscription fee in XAF per month'),
('gold_subscription_fee', '30000', 'Gold subscription fee in XAF per month'),
('contact_cost', '500', 'Cost to contact property owner in XAF'),
('orange_money_phone', '+237 657079181', 'Orange Money phone number for payments');

-- Create indexes for better performance
CREATE INDEX idx_properties_status ON properties(status);
CREATE INDEX idx_properties_owner ON properties(owner_id);
CREATE INDEX idx_properties_type ON properties(property_type_id);
CREATE INDEX idx_properties_premium ON properties(is_premium);
CREATE INDEX idx_properties_featured ON properties(is_featured);
CREATE INDEX idx_payments_status ON payments(status);
CREATE INDEX idx_payments_user ON payments(user_id);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_subscription ON users(subscription_status);
CREATE INDEX idx_favorites_user ON property_favorites(user_id);
CREATE INDEX idx_ratings_property ON property_ratings(property_id);
CREATE INDEX idx_contact_requests_property ON contact_requests(property_id);
CREATE INDEX idx_notifications_user ON notifications(user_id);

-- Create views for common queries
CREATE VIEW approved_properties AS
SELECT p.*, u.name as owner_name, pt.name as property_type, l.name as location_name
FROM properties p
LEFT JOIN users u ON p.owner_id = u.id
LEFT JOIN property_types pt ON p.property_type_id = pt.id
LEFT JOIN locations l ON p.location_id = l.id
WHERE p.status = 'approved';

CREATE VIEW pending_properties AS
SELECT p.*, u.name as owner_name, pt.name as property_type, l.name as location_name
FROM properties p
LEFT JOIN users u ON p.owner_id = u.id
LEFT JOIN property_types pt ON p.property_type_id = pt.id
LEFT JOIN locations l ON p.location_id = l.id
WHERE p.status = 'pending';

CREATE VIEW completed_payments AS
SELECT p.*, u.name as user_name, prop.title as property_title
FROM payments p
LEFT JOIN users u ON p.user_id = u.id
LEFT JOIN properties prop ON p.property_id = prop.id
WHERE p.status = 'completed';

CREATE VIEW property_stats AS
SELECT 
    p.id,
    p.title,
    COUNT(DISTINCT pf.id) as favorites_count,
    COUNT(DISTINCT pr.id) as ratings_count,
    AVG(pr.rating) as average_rating,
    COUNT(DISTINCT cr.id) as contact_requests_count
FROM properties p
LEFT JOIN property_favorites pf ON p.id = pf.property_id
LEFT JOIN property_ratings pr ON p.id = pr.property_id
LEFT JOIN contact_requests cr ON p.id = cr.property_id
GROUP BY p.id, p.title; 