-- HomesHub Real Estate Platform Database Schema
-- This file contains the SQL commands to create the database and tables for the HomesHub platform.
-- Import this file into MySQL to set up the database.

-- Create the database if it doesn't exist
CREATE DATABASE IF NOT EXISTS homeshub;
USE homeshub;

-- Users table: Stores user information including role (customer, owner, admin)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL, -- Hashed password
    role ENUM('customer', 'property_owner', 'admin') DEFAULT 'customer',
    phone VARCHAR(20),
    address TEXT, -- User address
    subscription_status ENUM('none', 'bronze', 'gold') DEFAULT 'none',
    subscription_expires DATE NULL,
    is_verified BOOLEAN DEFAULT FALSE,
    profile_image VARCHAR(255), -- Path to profile image
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    status ENUM('active', 'suspended', 'deleted') DEFAULT 'active'
);

-- Property Types table: Stores property type options
CREATE TABLE property_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Locations table: Stores location options
CREATE TABLE locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Amenities table: Stores amenity options
CREATE TABLE amenities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    icon VARCHAR(50) DEFAULT 'fas fa-check',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Properties table: Stores property listings
CREATE TABLE properties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    location VARCHAR(255) NOT NULL,
    price DECIMAL(15,2) NOT NULL, -- Price in XAF
    property_type_id INT DEFAULT 1, -- Foreign key to property_types
    location_id INT, -- Foreign key to locations
    owner_id INT NOT NULL, -- Foreign key to users table (owner)
    bedrooms INT,
    bathrooms INT,
    area_sqft DECIMAL(10,2), -- Area in square feet
    features TEXT, -- JSON string of features
    image_url VARCHAR(500), -- Main image URL
    additional_images TEXT, -- JSON array of additional image URLs
    badge VARCHAR(50) DEFAULT 'For Sale', -- Property badge
    status ENUM('pending', 'approved', 'rejected', 'sold') DEFAULT 'pending',
    payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    is_featured BOOLEAN DEFAULT FALSE, -- For featured listings
    is_premium BOOLEAN DEFAULT FALSE, -- For premium listings
    views_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (property_type_id) REFERENCES property_types(id),
    FOREIGN KEY (location_id) REFERENCES locations(id)
);

-- Subscriptions table: Stores user subscription plans
CREATE TABLE subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    plan ENUM('standard', 'featured', 'bronze', 'gold') NOT NULL,
    amount DECIMAL(10,2) NOT NULL, -- Amount paid in XAF
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM('active', 'expired', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Property Favorites table: Stores user's favorite properties
CREATE TABLE property_favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    property_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    UNIQUE KEY unique_favorite (user_id, property_id)
);

-- Property Ratings table: Stores property ratings and reviews
CREATE TABLE property_ratings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    property_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
);

-- Property Amenities table: Links properties to amenities
CREATE TABLE property_amenities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    property_id INT NOT NULL,
    amenity_id INT NOT NULL,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    FOREIGN KEY (amenity_id) REFERENCES amenities(id) ON DELETE CASCADE,
    UNIQUE KEY unique_property_amenity (property_id, amenity_id)
);

-- Contact Requests table: Stores contact requests between users
CREATE TABLE contact_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    requester_id INT NOT NULL,
    property_id INT NOT NULL,
    owner_id INT NOT NULL,
    message TEXT,
    contact_phone VARCHAR(20),
    contact_email VARCHAR(255),
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (requester_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Notifications table: Stores notifications for users
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'warning', 'success', 'error') DEFAULT 'info',
    read_status BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Payments table: Stores payment transactions for subscriptions
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subscription_id INT,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('orange_money', 'momo') NOT NULL,
    transaction_id VARCHAR(255), -- From payment provider
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE SET NULL
);

-- Indexes for better performance
CREATE INDEX idx_properties_location ON properties(location);
CREATE INDEX idx_properties_price ON properties(price);
CREATE INDEX idx_properties_type ON properties(property_type);
CREATE INDEX idx_properties_status ON properties(status);
CREATE INDEX idx_subscriptions_user ON subscriptions(user_id);
CREATE INDEX idx_favorites_user ON favorites(user_id);
CREATE INDEX idx_ratings_property ON ratings(property_id);
CREATE INDEX idx_notifications_user ON notifications(user_id);

-- Sample data insertion (for testing)
INSERT INTO users (name, email, password, role) VALUES ('Admin User', 'admin@homeshub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
INSERT INTO users (name, email, password, role, phone, address) VALUES ('Property Owner', 'owner@homeshub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'property_owner', '+237682976746', 'Douala, Cameroon');
INSERT INTO users (name, email, password, role) VALUES ('Customer User', 'customer@homeshub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer');

INSERT INTO property_types (name) VALUES ('House'), ('Apartment'), ('Land'), ('Commercial'), ('Rental');

INSERT INTO properties (title, description, location, price, property_type_id, location_id, owner_id, bedrooms, bathrooms, area_sqft, image_url, status) VALUES ('Beautiful House in Yaoundé', '3 bedrooms, 2 bathrooms, modern house', 'Yaoundé Center', 5000000, 1, 1, 2, 3, 2, 2000, 'https://images.unsplash.com/photo-1564013799919-ab600027ffc6?w=800', 'approved');
INSERT INTO properties (title, description, location, price, property_type_id, location_id, owner_id, bedrooms, bathrooms, area_sqft, image_url, status) VALUES ('Modern Apartment in Douala', '2 bedrooms, 1 bathroom, city center', 'Douala Central', 3500000, 2, 2, 2, 2, 1, 1200, 'https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=800', 'approved');
INSERT INTO properties (title, description, location, price, property_type_id, location_id, owner_id, bedrooms, bathrooms, area_sqft, image_url, status) VALUES ('Luxury Villa in Buea', '4 bedrooms, 3 bathrooms, garden', 'Buea Hills', 8000000, 1, 3, 2, 4, 3, 3000, 'https://images.unsplash.com/photo-1613977257363-707ba9348227?w=800', 'approved');
INSERT INTO properties (title, description, location, price, property_type_id, location_id, owner_id, bedrooms, bathrooms, area_sqft, image_url, status) VALUES ('Commercial Space in Limbe', 'Prime location for business', 'Limbe Downtown', 6000000, 4, 4, 2, 0, 2, 1500, 'https://images.unsplash.com/photo-1497366216548-37526070297c?w=800', 'approved');
INSERT INTO properties (title, description, location, price, property_type_id, location_id, owner_id, bedrooms, bathrooms, area_sqft, image_url, status) VALUES ('Cozy Cottage in Bamenda', '1 bedroom, countryside', 'Bamenda Rural', 2000000, 1, 5, 2, 1, 1, 800, 'https://images.unsplash.com/photo-1449844908441-8829872d2607?w=800', 'approved');