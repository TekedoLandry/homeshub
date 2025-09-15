<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    error_log("Dashboard access denied - No user ID in session");
    header('Location: index.php');
    exit;
}

require_once 'config/database.php';

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'] ?? '';

try {
    $db = $database->getConnection();
    
    // Get user details
    $user_query = "SELECT * FROM users WHERE id = ?";
    $user_stmt = $db->prepare($user_query);
    $user_stmt->execute([$user_id]);
    $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get user's properties
    $properties_query = "SELECT p.*, pt.name as property_type, l.name as location_name
                        FROM properties p
                        LEFT JOIN property_types pt ON p.property_type_id = pt.id
                        LEFT JOIN locations l ON p.location_id = l.id
                        WHERE p.owner_id = ?
                        ORDER BY p.created_at DESC";
    $properties_stmt = $db->prepare($properties_query);
    $properties_stmt->execute([$user_id]);
    $properties = $properties_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get user's payments
    $payments_query = "SELECT p.*, prop.title as property_title
                       FROM payments p
                       LEFT JOIN properties prop ON p.property_id = prop.id
                       WHERE p.user_id = ?
                       ORDER BY p.payment_date DESC";
    $payments_stmt = $db->prepare($payments_query);
    $payments_stmt->execute([$user_id]);
    $payments = $payments_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get user's notifications
    $notifications_query = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10";
    $notifications_stmt = $db->prepare($notifications_query);
    $notifications_stmt->execute([$user_id]);
    $notifications = $notifications_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get unread notification count
    $unread_query = "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0";
    $unread_stmt = $db->prepare($unread_query);
    $unread_stmt->execute([$user_id]);
    $unread_count = $unread_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
} catch(Exception $e) {
    $error_message = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - HomesHub</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f8f9fa;
            color: #333;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 2rem;
            font-weight: 600;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            text-align: center;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 1.5rem;
            color: white;
        }

        .stat-icon.properties {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .stat-icon.payments {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }

        .stat-icon.notifications {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .stat-label {
            color: #666;
            font-size: 1.1rem;
        }

        .section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f8f9fa;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #333;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .property-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .property-card {
            border: 1px solid #e9ecef;
            border-radius: 10px;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .property-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .property-image {
            height: 200px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
        }

        .property-content {
            padding: 20px;
        }

        .property-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: #333;
        }

        .property-details {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            font-size: 0.9rem;
            color: #666;
        }

        .property-price {
            font-size: 1.3rem;
            font-weight: 700;
            color: #28a745;
            margin-bottom: 15px;
        }

        .property-status {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-approved {
            background: #d4edda;
            color: #155724;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th,
        .table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }

        .table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }

        .notification-item {
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
            transition: background 0.3s ease;
        }

        .notification-item:hover {
            background: #f8f9fa;
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-title {
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
        }

        .notification-message {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .notification-time {
            color: #999;
            font-size: 0.8rem;
        }

        .unread {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 20px;
            color: #ccc;
        }

        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .property-grid {
                grid-template-columns: 1fr;
            }
            
            .header-content {
                flex-direction: column;
                gap: 15px;
            }
            
            .section-header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-tachometer-alt"></i> My Dashboard</h1>
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($user['name']); ?></div>
                    <div style="opacity: 0.8; font-size: 0.9rem;"><?php echo htmlspecialchars($user['email']); ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if (isset($error_message)): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="dashboard-grid">
            <div class="stat-card">
                <div class="stat-icon properties">
                    <i class="fas fa-home"></i>
                </div>
                <div class="stat-number"><?php echo count($properties); ?></div>
                <div class="stat-label">My Properties</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon payments">
                    <i class="fas fa-credit-card"></i>
                </div>
                <div class="stat-number"><?php echo count($payments); ?></div>
                <div class="stat-label">Total Payments</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon notifications">
                    <i class="fas fa-bell"></i>
                </div>
                <div class="stat-number"><?php echo $unread_count; ?></div>
                <div class="stat-label">Unread Notifications</div>
            </div>
        </div>

        <!-- My Properties -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title"><i class="fas fa-home"></i> My Properties</h2>
                <?php if (in_array($user_role, ['admin', 'property_owner'])): ?>
                    <a href="create-property.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add New Property
                    </a>
                <?php endif; ?>
            </div>
            
            <?php if (empty($properties)): ?>
                <div class="empty-state">
                    <i class="fas fa-home"></i>
                    <h3>No Properties Yet</h3>
                    <p>You haven't added any properties yet.</p>
                    <?php if (in_array($user_role, ['admin', 'property_owner'])): ?>
                        <a href="create-property.php" class="btn btn-primary" style="margin-top: 15px;">
                            <i class="fas fa-plus"></i> Add Your First Property
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="property-grid">
                    <?php foreach ($properties as $property): ?>
                        <div class="property-card">
                            <div class="property-image">
                                <i class="fas fa-home"></i>
                            </div>
                            <div class="property-content">
                                <div class="property-title"><?php echo htmlspecialchars($property['title']); ?></div>
                                <div class="property-details">
                                    <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($property['location_name'] ?? 'N/A'); ?></span>
                                    <span><i class="fas fa-home"></i> <?php echo htmlspecialchars($property['property_type'] ?? 'Property'); ?></span>
                                </div>
                                <div class="property-price"><?php echo number_format($property['price']); ?> XAF</div>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span class="property-status status-<?php echo $property['status']; ?>">
                                        <?php echo ucfirst($property['status']); ?>
                                    </span>
                                    <a href="property-details.php?id=<?php echo $property['id']; ?>" class="btn btn-secondary">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Payments -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title"><i class="fas fa-credit-card"></i> Recent Payments</h2>
            </div>
            
            <?php if (empty($payments)): ?>
                <div class="empty-state">
                    <i class="fas fa-credit-card"></i>
                    <h3>No Payments Yet</h3>
                    <p>You haven't made any payments yet.</p>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Payment ID</th>
                                <th>Amount</th>
                                <th>Property</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($payments, 0, 10) as $payment): ?>
                                <tr>
                                    <td>#<?php echo $payment['id']; ?></td>
                                    <td><?php echo number_format($payment['amount']); ?> XAF</td>
                                    <td><?php echo htmlspecialchars($payment['property_title'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($payment['payment_date'])); ?></td>
                                    <td>
                                        <span class="property-status status-<?php echo $payment['status']; ?>">
                                            <?php echo ucfirst($payment['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Notifications -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title"><i class="fas fa-bell"></i> Recent Notifications</h2>
                <?php if (!empty($notifications)): ?>
                    <button class="btn btn-secondary" onclick="markAllAsRead()">
                        <i class="fas fa-check-double"></i> Mark All as Read
                    </button>
                <?php endif; ?>
            </div>
            
            <?php if (empty($notifications)): ?>
                <div class="empty-state">
                    <i class="fas fa-bell"></i>
                    <h3>No Notifications</h3>
                    <p>You don't have any notifications yet.</p>
                </div>
            <?php else: ?>
                <div>
                    <?php foreach ($notifications as $notification): ?>
                        <div class="notification-item <?php echo $notification['is_read'] ? '' : 'unread'; ?>" 
                             data-id="<?php echo $notification['id']; ?>">
                            <div class="notification-title"><?php echo htmlspecialchars($notification['title']); ?></div>
                            <div class="notification-message"><?php echo htmlspecialchars($notification['message']); ?></div>
                            <div class="notification-time">
                                <?php echo date('M d, Y H:i', strtotime($notification['created_at'])); ?>
                                <?php if (!$notification['is_read']): ?>
                                    <span style="color: #2196f3; margin-left: 10px;">• New</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick Actions -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title"><i class="fas fa-bolt"></i> Quick Actions</h2>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                <a href="index.php" class="btn btn-primary" style="text-align: center;">
                    <i class="fas fa-home"></i> Browse Properties
                </a>
                <?php if (in_array($user_role, ['admin', 'property_owner'])): ?>
                    <a href="create-property.php" class="btn btn-primary" style="text-align: center;">
                        <i class="fas fa-plus"></i> Add Property
                    </a>
                <?php endif; ?>
                <?php if ($user_role === 'admin'): ?>
                    <a href="admin/dashboard.php" class="btn btn-primary" style="text-align: center;">
                        <i class="fas fa-cog"></i> Admin Panel
                    </a>
                <?php endif; ?>
                <a href="api/auth.php?action=logout" class="btn btn-secondary" style="text-align: center;">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </div>

    <script>
        // Mark notification as read when clicked
        document.querySelectorAll('.notification-item').forEach(item => {
            item.addEventListener('click', function() {
                const notificationId = this.dataset.id;
                if (!this.classList.contains('unread')) return;
                
                fetch('api/notifications.php?action=mark_read', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        notification_id: notificationId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        this.classList.remove('unread');
                        // Update unread count
                        const unreadCount = document.querySelector('.stat-number');
                        const currentCount = parseInt(unreadCount.textContent);
                        unreadCount.textContent = currentCount - 1;
                    }
                })
                .catch(error => console.error('Error:', error));
            });
        });

        // Mark all notifications as read
        function markAllAsRead() {
            fetch('api/notifications.php?action=mark_all_read', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.querySelectorAll('.notification-item').forEach(item => {
                        item.classList.remove('unread');
                    });
                    document.querySelector('.stat-number').textContent = '0';
                }
            })
            .catch(error => console.error('Error:', error));
        }
    </script>
</body>
</html>
