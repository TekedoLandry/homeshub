<?php
require_once 'config/database.php';

echo "<h1>Real Estate Platform - Database Test</h1>";

// Test database connection
echo "<h2>Database Connection Test</h2>";
$testResult = $database->testConnection();
if ($testResult['success']) {
    echo "<p style='color: green;'>✅ " . $testResult['message'] . "</p>";
} else {
    echo "<p style='color: red;'>❌ " . $testResult['message'] . "</p>";
    echo "<p>Please check your database configuration in config/database.php</p>";
    exit;
}

// Test queries
echo "<h2>Database Content Test</h2>";

try {
    // Test users table
    echo "<h3>Users Table</h3>";
    $query = "SELECT COUNT(*) as count FROM users";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Total users: " . $result['count'] . "</p>";
    
    if ($result['count'] > 0) {
        $query = "SELECT id, name, email, role FROM users LIMIT 5";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>";
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>" . $user['id'] . "</td>";
            echo "<td>" . $user['name'] . "</td>";
            echo "<td>" . $user['email'] . "</td>";
            echo "<td>" . $user['role'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Test properties table
    echo "<h3>Properties Table</h3>";
    $query = "SELECT COUNT(*) as count FROM properties";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Total properties: " . $result['count'] . "</p>";
    
    if ($result['count'] > 0) {
        $query = "SELECT id, title, location, price, status FROM properties LIMIT 5";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Title</th><th>Location</th><th>Price</th><th>Status</th></tr>";
        foreach ($properties as $property) {
            echo "<tr>";
            echo "<td>" . $property['id'] . "</td>";
            echo "<td>" . $property['title'] . "</td>";
            echo "<td>" . $property['location'] . "</td>";
            echo "<td>" . $property['price'] . "</td>";
            echo "<td>" . $property['status'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Test payments table
    echo "<h3>Payments Table</h3>";
    $query = "SELECT COUNT(*) as count FROM payments";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Total payments: " . $result['count'] . "</p>";
    
    if ($result['count'] > 0) {
        $query = "SELECT payment_id, amount, currency, payment_type, status FROM payments LIMIT 5";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Payment ID</th><th>Amount</th><th>Currency</th><th>Type</th><th>Status</th></tr>";
        foreach ($payments as $payment) {
            echo "<tr>";
            echo "<td>" . $payment['payment_id'] . "</td>";
            echo "<td>" . $payment['amount'] . "</td>";
            echo "<td>" . $payment['currency'] . "</td>";
            echo "<td>" . $payment['payment_type'] . "</td>";
            echo "<td>" . $payment['status'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Test API endpoints
    echo "<h2>API Endpoints Test</h2>";
    echo "<p>Test the following URLs in your browser:</p>";
    echo "<ul>";
    echo "<li><a href='api/auth.php?action=get_user&user_id=1' target='_blank'>Get User API</a></li>";
    echo "<li><a href='api/properties.php?action=get_properties&status=approved' target='_blank'>Get Properties API</a></li>";
    echo "<li><a href='api/payments.php?action=get_payment_stats' target='_blank'>Get Payment Stats API</a></li>";
    echo "</ul>";
    
} catch(Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<h2>Next Steps</h2>";
echo "<ol>";
echo "<li>Make sure your MySQL server is running</li>";
echo "<li>Import the SQL file: <code>real_estate_platform.sql</code></li>";
echo "<li>Update database credentials in <code>config/database.php</code> if needed</li>";
echo "<li>Test the platform by visiting <a href='index.html'>index.html</a></li>";
echo "</ol>";

echo "<h2>Default Admin Account</h2>";
echo "<p><strong>Email:</strong> admin@realestate.com</p>";
echo "<p><strong>Password:</strong> admin123</p>";
?> 