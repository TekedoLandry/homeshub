<?php
/**
 * Dashboard Page
 * User dashboard with links to manage properties, subscribe, etc.
 */

session_start();
require_once '../includes/config.php';
requireLogin();

$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - HomesHub</title>
    <style>
        /* Internal CSS */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f8f9fa; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; margin-bottom: 20px; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 4px; }
        .btn:hover { background: #0056b3; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #545b62; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Welcome, <?php echo htmlspecialchars($user['name']); ?>!</h2>
        <div class="actions">
            <?php if ($user['role'] === 'property_owner'): ?>
                <a href="manage_properties.php" class="btn">Manage Properties</a>
                <a href="add_property.php" class="btn">Add Property</a>
            <?php elseif ($user['role'] === 'customer'): ?>
                <a href="search.php" class="btn">Search Properties</a>
                <a href="favorites.php" class="btn">My Favorites</a>
            <?php endif; ?>
            <a href="subscribe.php" class="btn">Subscribe</a>
            <a href="logout.php" class="btn btn-secondary">Logout</a>
        </div>
        <?php if ($user['role'] === 'admin'): ?>
            <h3>Admin Actions</h3>
            <a href="../admin/dashboard.php" class="btn">Admin Panel</a>
            <a href="send_notification.php" class="btn">Send Notification</a>
        <?php endif; ?>
    </div>
</body>
</html>