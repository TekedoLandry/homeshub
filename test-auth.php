<?php
require_once 'config/database.php';

echo "<h1>Authentication Test Page</h1>";

try {
    $db = $database->getConnection();
    
    // Test user login
    echo "<h2>Testing User Login</h2>";
    
    $test_users = [
        ['email' => 'admin@homeshub.com', 'password' => 'admin123', 'name' => 'Admin User'],
        ['email' => 'john@example.com', 'password' => 'password123', 'name' => 'John Smith'],
        ['email' => 'sarah@example.com', 'password' => 'password123', 'name' => 'Sarah Johnson'],
        ['email' => 'michael@example.com', 'password' => 'password123', 'name' => 'Michael Brown']
    ];
    
    foreach ($test_users as $test_user) {
        $query = "SELECT id, name, email, password, role FROM users WHERE email = ? AND status = 'active'";
        $stmt = $db->prepare($query);
        $stmt->execute([$test_user['email']]);
        
        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (password_verify($test_user['password'], $user['password'])) {
                echo "<p style='color: green;'>✅ <strong>{$test_user['name']}</strong> - Login successful (Role: {$user['role']})</p>";
            } else {
                echo "<p style='color: red;'>❌ <strong>{$test_user['name']}</strong> - Invalid password</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ <strong>{$test_user['name']}</strong> - User not found</p>";
        }
    }
    
    echo "<h2>Available Test Accounts</h2>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Name</th><th>Email</th><th>Password</th><th>Role</th></tr>";
    echo "<tr><td>Admin User</td><td>admin@homeshub.com</td><td>admin123</td><td>admin</td></tr>";
    echo "<tr><td>John Smith</td><td>john@example.com</td><td>password123</td><td>property_owner</td></tr>";
    echo "<tr><td>Sarah Johnson</td><td>sarah@example.com</td><td>password123</td><td>customer</td></tr>";
    echo "<tr><td>Michael Brown</td><td>michael@example.com</td><td>password123</td><td>property_owner</td></tr>";
    echo "<tr><td>Emily Davis</td><td>emily@example.com</td><td>password123</td><td>customer</td></tr>";
    echo "</table>";
    
    echo "<h2>API Endpoints Test</h2>";
    echo "<p>Test these API endpoints:</p>";
    echo "<ul>";
    echo "<li><a href='api/auth.php?action=current_user' target='_blank'>Current User API</a></li>";
    echo "<li><a href='api/properties.php?action=list' target='_blank'>Properties List API</a></li>";
    echo "<li><a href='api/properties.php?action=get&id=1' target='_blank'>Property Details API</a></li>";
    echo "</ul>";
    
    echo "<br><br>";
    echo "<p><a href='index.php'>Go to Homepage</a></p>";
    
} catch(Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
