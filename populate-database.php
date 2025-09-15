<?php
require_once 'config/database.php';

echo "<h1>Populating Database with Sample Data</h1>";

try {
    $db = $database->getConnection();
    
    // Check if properties table exists and has data
    $check_query = "SELECT COUNT(*) as count FROM properties";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute();
    $property_count = $check_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($property_count > 0) {
        echo "<p style='color: orange;'>⚠️ Database already has {$property_count} properties. Skipping population.</p>";
        echo "<p><a href='index.php'>Go to Homepage</a></p>";
        exit;
    }
    
    echo "<h2>Creating Sample Users</h2>";
    
    // Create sample users
    $users = [
        ['name' => 'Admin User', 'email' => 'admin@homeshub.com', 'password' => password_hash('admin123', PASSWORD_DEFAULT), 'role' => 'admin', 'phone' => '+237 657079181'],
        ['name' => 'John Smith', 'email' => 'john@example.com', 'password' => password_hash('password123', PASSWORD_DEFAULT), 'role' => 'property_owner', 'phone' => '+237 123456789'],
        ['name' => 'Sarah Johnson', 'email' => 'sarah@example.com', 'password' => password_hash('password123', PASSWORD_DEFAULT), 'role' => 'customer', 'phone' => '+237 987654321'],
        ['name' => 'Michael Brown', 'email' => 'michael@example.com', 'password' => password_hash('password123', PASSWORD_DEFAULT), 'role' => 'property_owner', 'phone' => '+237 555666777'],
        ['name' => 'Emily Davis', 'email' => 'emily@example.com', 'password' => password_hash('password123', PASSWORD_DEFAULT), 'role' => 'customer', 'phone' => '+237 111222333']
    ];
    
    $user_ids = [];
    foreach ($users as $user) {
        $query = "INSERT INTO users (name, email, password, role, phone, is_verified, status) VALUES (?, ?, ?, ?, ?, 1, 'active')";
        $stmt = $db->prepare($query);
        $stmt->execute([$user['name'], $user['email'], $user['password'], $user['role'], $user['phone']]);
        $user_ids[] = $db->lastInsertId();
        echo "<p>✅ Created user: {$user['name']} ({$user['email']})</p>";
    }
    
    echo "<h2>Creating Sample Properties</h2>";
    
    // Get property types and locations
    $types_query = "SELECT id FROM property_types LIMIT 1";
    $types_stmt = $db->prepare($types_query);
    $types_stmt->execute();
    $property_type_id = $types_stmt->fetch(PDO::FETCH_ASSOC)['id'];
    
    $locations_query = "SELECT id FROM locations LIMIT 1";
    $locations_stmt = $db->prepare($locations_query);
    $locations_stmt->execute();
    $location_id = $locations_stmt->fetch(PDO::FETCH_ASSOC)['id'];
    
    // Create sample properties
    $properties = [
        [
            'title' => 'Modern Downtown Apartment',
            'description' => 'Beautiful modern apartment in the heart of downtown with stunning city views. Features include hardwood floors, granite countertops, and a private balcony.',
            'location' => 'Douala, City Center',
            'price' => 450000,
            'property_type_id' => $property_type_id,
            'location_id' => $location_id,
            'owner_id' => $user_ids[1], // John Smith
            'bedrooms' => 2,
            'bathrooms' => 2,
            'area_sqft' => 1200,
            'is_premium' => 1,
            'is_featured' => 1,
            'status' => 'approved',
            'badge' => 'For Sale'
        ],
        [
            'title' => 'Luxury Family Villa',
            'description' => 'Spacious family villa with premium finishes and large backyard. Perfect for families looking for comfort and luxury.',
            'location' => 'Yaoundé, Suburban Heights',
            'price' => 850000,
            'property_type_id' => $property_type_id,
            'location_id' => $location_id,
            'owner_id' => $user_ids[3], // Michael Brown
            'bedrooms' => 4,
            'bathrooms' => 3,
            'area_sqft' => 2500,
            'is_premium' => 1,
            'is_featured' => 1,
            'status' => 'approved',
            'badge' => 'For Sale'
        ],
        [
            'title' => 'Cozy Suburban House',
            'description' => 'Charming suburban house with a warm atmosphere and well-maintained garden. Ideal for small families.',
            'location' => 'Bamenda, Green Meadows',
            'price' => 650000,
            'property_type_id' => $property_type_id,
            'location_id' => $location_id,
            'owner_id' => $user_ids[1], // John Smith
            'bedrooms' => 3,
            'bathrooms' => 2,
            'area_sqft' => 1800,
            'is_premium' => 0,
            'is_featured' => 0,
            'status' => 'approved',
            'badge' => 'For Sale'
        ],
        [
            'title' => 'Premium City Apartment',
            'description' => 'Elegant city apartment with river views and modern amenities. Perfect for young professionals.',
            'location' => 'Douala, Riverside District',
            'price' => 380000,
            'property_type_id' => $property_type_id,
            'location_id' => $location_id,
            'owner_id' => $user_ids[3], // Michael Brown
            'bedrooms' => 1,
            'bathrooms' => 1,
            'area_sqft' => 900,
            'is_premium' => 1,
            'is_featured' => 0,
            'status' => 'approved',
            'badge' => 'For Sale'
        ],
        [
            'title' => 'Spacious Family Home',
            'description' => 'Large family home with plenty of space and modern conveniences. Features include a finished basement and large kitchen.',
            'location' => 'Bafoussam, Oakwood Estates',
            'price' => 720000,
            'property_type_id' => $property_type_id,
            'location_id' => $location_id,
            'owner_id' => $user_ids[1], // John Smith
            'bedrooms' => 4,
            'bathrooms' => 3,
            'area_sqft' => 2200,
            'is_premium' => 0,
            'is_featured' => 0,
            'status' => 'approved',
            'badge' => 'For Sale'
        ],
        [
            'title' => 'Exclusive Waterfront Villa',
            'description' => 'Luxurious waterfront villa with private dock and panoramic views. The ultimate in luxury living.',
            'location' => 'Kribi, Marina Bay',
            'price' => 1200000,
            'property_type_id' => $property_type_id,
            'location_id' => $location_id,
            'owner_id' => $user_ids[3], // Michael Brown
            'bedrooms' => 5,
            'bathrooms' => 4,
            'area_sqft' => 3500,
            'is_premium' => 1,
            'is_featured' => 1,
            'status' => 'approved',
            'badge' => 'For Sale'
        ],
        [
            'title' => 'Modern Townhouse',
            'description' => 'Contemporary townhouse with modern design and convenient location. Features include rooftop terrace and smart home technology.',
            'location' => 'Limbe, Urban District',
            'price' => 580000,
            'property_type_id' => $property_type_id,
            'location_id' => $location_id,
            'owner_id' => $user_ids[1], // John Smith
            'bedrooms' => 3,
            'bathrooms' => 2,
            'area_sqft' => 1600,
            'is_premium' => 0,
            'is_featured' => 0,
            'status' => 'approved',
            'badge' => 'For Sale'
        ],
        [
            'title' => 'Luxury Penthouse',
            'description' => 'Exclusive penthouse with panoramic city views and premium finishes. Includes private elevator and 24/7 concierge service.',
            'location' => 'Douala, Skyline Tower',
            'price' => 950000,
            'property_type_id' => $property_type_id,
            'location_id' => $location_id,
            'owner_id' => $user_ids[3], // Michael Brown
            'bedrooms' => 2,
            'bathrooms' => 2,
            'area_sqft' => 1800,
            'is_premium' => 1,
            'is_featured' => 1,
            'status' => 'approved',
            'badge' => 'For Sale'
        ]
    ];
    
    foreach ($properties as $property) {
        $query = "INSERT INTO properties (title, description, location, price, property_type_id, location_id, owner_id, bedrooms, bathrooms, area_sqft, is_premium, is_featured, status, badge) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        $stmt->execute([
            $property['title'],
            $property['description'],
            $property['location'],
            $property['price'],
            $property['property_type_id'],
            $property['location_id'],
            $property['owner_id'],
            $property['bedrooms'],
            $property['bathrooms'],
            $property['area_sqft'],
            $property['is_premium'],
            $property['is_featured'],
            $property['status'],
            $property['badge']
        ]);
        echo "<p>✅ Created property: {$property['title']} - {$property['price']} XAF</p>";
    }
    
    echo "<h2>Creating Sample Payments</h2>";
    
    // Create sample payments
    $payments = [
        [
            'payment_id' => 'PAY_' . time() . '_1',
            'user_id' => $user_ids[1],
            'amount' => 2000,
            'payment_type' => 'listing',
            'plan_type' => 'standard',
            'status' => 'completed'
        ],
        [
            'payment_id' => 'PAY_' . time() . '_2',
            'user_id' => $user_ids[3],
            'amount' => 10000,
            'payment_type' => 'featured',
            'plan_type' => 'featured',
            'status' => 'completed'
        ]
    ];
    
    foreach ($payments as $payment) {
        $query = "INSERT INTO payments (payment_id, user_id, amount, payment_type, plan_type, status) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        $stmt->execute([
            $payment['payment_id'],
            $payment['user_id'],
            $payment['amount'],
            $payment['payment_type'],
            $payment['plan_type'],
            $payment['status']
        ]);
        echo "<p>✅ Created payment: {$payment['payment_id']} - {$payment['amount']} XAF</p>";
    }
    
    echo "<h2>Database Population Complete!</h2>";
    echo "<p style='color: green;'>✅ Successfully created:</p>";
    echo "<ul>";
    echo "<li>" . count($users) . " users</li>";
    echo "<li>" . count($properties) . " properties</li>";
    echo "<li>" . count($payments) . " payments</li>";
    echo "</ul>";
    
    echo "<h3>Test Accounts:</h3>";
    echo "<ul>";
    echo "<li><strong>Admin:</strong> admin@homeshub.com / admin123</li>";
    echo "<li><strong>Property Owner:</strong> john@example.com / password123</li>";
    echo "<li><strong>Customer:</strong> sarah@example.com / password123</li>";
    echo "</ul>";
    
    echo "<p><a href='index.php' style='background: #667eea; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Homepage</a></p>";
    
} catch(Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
