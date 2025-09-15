<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session Test - HomesHub</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .info { background: #f0f0f0; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .warning { background: #fff3cd; color: #856404; }
        .nav-links { margin: 20px 0; }
        .nav-links a { display: inline-block; margin: 5px; padding: 10px 15px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
        .nav-links a:hover { background: #0056b3; }
    </style>
</head>
<body>
    <h1>Session Test Page</h1>
    
    <div class="info">
        <h3>Session Information:</h3>
        <p><strong>Session ID:</strong> <?php echo session_id(); ?></p>
        <p><strong>User ID:</strong> <?php echo $_SESSION['user_id'] ?? 'Not set'; ?></p>
        <p><strong>User Name:</strong> <?php echo $_SESSION['user_name'] ?? 'Not set'; ?></p>
        <p><strong>User Email:</strong> <?php echo $_SESSION['user_email'] ?? 'Not set'; ?></p>
        <p><strong>User Role:</strong> <?php echo $_SESSION['user_role'] ?? 'Not set'; ?></p>
    </div>

    <?php if (isset($_SESSION['user_id'])): ?>
        <div class="info success">
            <h3>✅ User is logged in</h3>
            <p>You can access protected pages.</p>
        </div>
        
        <div class="nav-links">
            <h3>Navigation Links:</h3>
            <a href="index.php">Homepage</a>
            <a href="dashboard.php">User Dashboard</a>
            <a href="user-profile.php">My Profile</a>
            <?php if ($_SESSION['user_role'] === 'admin'): ?>
                <a href="admin/dashboard.php">Admin Dashboard</a>
            <?php endif; ?>
            <a href="logout.php">Logout</a>
        </div>
        
        <?php if ($_SESSION['user_role'] === 'admin'): ?>
            <div class="info success">
                <h3>✅ Admin Access</h3>
                <p>You have admin privileges and can access the admin dashboard.</p>
            </div>
        <?php else: ?>
            <div class="info warning">
                <h3>⚠️ Regular User</h3>
                <p>You are a regular user. Admin dashboard access is restricted.</p>
            </div>
        <?php endif; ?>
        
    <?php else: ?>
        <div class="info error">
            <h3>❌ User is not logged in</h3>
            <p>You need to log in to access protected pages.</p>
        </div>
        
        <div class="nav-links">
            <h3>Navigation Links:</h3>
            <a href="index.php">Homepage (Login)</a>
        </div>
    <?php endif; ?>

    <div class="info">
        <h3>Test Functions:</h3>
        <button onclick="testLogout()">Test Logout</button>
        <button onclick="testSessionCheck()">Test Session Check</button>
        <button onclick="clearStorage()">Clear Local Storage</button>
    </div>

    <script>
        function testLogout() {
            if (confirm('Test logout functionality?')) {
                window.location.href = 'logout.php';
            }
        }
        
        function testSessionCheck() {
            fetch('api/auth.php?action=current_user')
                .then(response => response.json())
                .then(data => {
                    alert('Session check result: ' + JSON.stringify(data));
                })
                .catch(error => {
                    alert('Session check failed: ' + error);
                });
        }
        
        function clearStorage() {
            localStorage.clear();
            sessionStorage.clear();
            alert('Local storage cleared');
        }
    </script>
</body>
</html>
