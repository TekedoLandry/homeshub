<?php
session_start();
require_once '../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    // Debug: Log the issue
    error_log("Admin access denied - User ID: " . ($_SESSION['user_id'] ?? 'not set') . ", Role: " . ($_SESSION['user_role'] ?? 'not set'));
    header('Location: ../index.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get dashboard statistics
$stats_query = "SELECT 
    (SELECT COUNT(*) FROM users WHERE role != 'admin') as total_users,
    (SELECT COUNT(*) FROM properties) as total_properties,
    (SELECT COUNT(*) FROM properties WHERE status = 'pending') as pending_properties,
    (SELECT COUNT(*) FROM payments WHERE status = 'completed') as completed_payments,
    (SELECT SUM(amount) FROM payments WHERE status = 'completed') as total_revenue";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get recent properties
$recent_properties_query = "SELECT p.*, u.name as owner_name, pt.name as property_type 
                           FROM properties p 
                           LEFT JOIN users u ON p.owner_id = u.id 
                           LEFT JOIN property_types pt ON p.property_type_id = pt.id 
                           ORDER BY p.created_at DESC LIMIT 10";
$recent_properties_stmt = $db->prepare($recent_properties_query);
$recent_properties_stmt->execute();
$recent_properties = $recent_properties_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent users
$recent_users_query = "SELECT * FROM users WHERE role != 'admin' ORDER BY created_at DESC LIMIT 10";
$recent_users_stmt = $db->prepare($recent_users_query);
$recent_users_stmt->execute();
$recent_users = $recent_users_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - HomesHub</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Admin Dashboard Styles */
        .admin-navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .admin-navbar .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 2rem;
        }

        .admin-navbar .nav-logo h2 {
            color: white;
            margin: 0;
            font-size: 1.5rem;
        }

        .admin-navbar .nav-menu {
            display: flex;
            list-style: none;
            margin: 0;
            padding: 0;
            gap: 2rem;
        }

        .admin-navbar .nav-link {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .admin-navbar .nav-link:hover,
        .admin-navbar .nav-link.active {
            background-color: rgba(255,255,255,0.2);
        }

        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* Dashboard Section */
        .dashboard-section h1 {
            color: #333;
            margin-bottom: 2rem;
            font-size: 2.5rem;
        }

        /* Statistics Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: transform 0.3s;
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
            font-size: 1.5rem;
            color: white;
        }

        .stat-card:nth-child(1) .stat-icon {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .stat-card:nth-child(2) .stat-icon {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .stat-card:nth-child(3) .stat-icon {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .stat-card:nth-child(4) .stat-icon {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }

        .stat-content h3 {
            margin: 0;
            font-size: 2rem;
            color: #333;
        }

        .stat-content p {
            margin: 0;
            color: #666;
            font-size: 0.9rem;
        }

        /* Recent Activity */
        .recent-activity {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }

        .activity-section {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .activity-section h3 {
            margin: 0 0 1.5rem 0;
            color: #333;
            font-size: 1.3rem;
        }

        .activity-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .activity-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            border-radius: 8px;
            background: #f8f9fa;
            transition: background-color 0.3s;
        }

        .activity-item:hover {
            background: #e9ecef;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #667eea;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }

        .activity-content {
            flex: 1;
        }

        .activity-content h4 {
            margin: 0 0 0.25rem 0;
            font-size: 1rem;
            color: #333;
        }

        .activity-content p {
            margin: 0 0 0.5rem 0;
            color: #666;
            font-size: 0.9rem;
        }

        .activity-status {
            padding: 0.25rem 0.5rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-approved {
            background: #d4edda;
            color: #155724;
        }

        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-suspended {
            background: #f8d7da;
            color: #721c24;
        }

        .activity-actions {
            display: flex;
            gap: 0.5rem;
        }

        /* Management Sections */
        .management-section {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .management-section h2 {
            margin: 0 0 2rem 0;
            color: #333;
            font-size: 1.8rem;
        }

        .management-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .search-box {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .search-box input {
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            min-width: 250px;
        }

        .search-box button {
            padding: 0.75rem 1rem;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .search-box button:hover {
            background: #5a6fd8;
        }

        .filter-controls {
            display: flex;
            gap: 1rem;
        }

        .filter-controls select {
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            min-width: 150px;
        }

        /* Data Tables */
        .data-table {
            overflow-x: auto;
        }

        .data-table table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .data-table th {
            background: #f8f9fa;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #dee2e6;
        }

        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid #dee2e6;
            color: #666;
        }

        .data-table tr:hover {
            background: #f8f9fa;
        }

        /* Buttons */
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: transform 0.3s;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
        }

        .btn-small {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background-color 0.3s;
        }

        .btn-approve {
            background: #28a745;
            color: white;
        }

        .btn-approve:hover {
            background: #218838;
        }

        .btn-reject {
            background: #dc3545;
            color: white;
        }

        .btn-reject:hover {
            background: #c82333;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 2rem;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
            position: relative;
        }

        .close {
            position: absolute;
            right: 1rem;
            top: 1rem;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
        }

        .close:hover {
            color: #333;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #333;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .admin-navbar .nav-menu {
                flex-direction: column;
                gap: 1rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .recent-activity {
                grid-template-columns: 1fr;
            }
            
            .management-controls {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-box input {
                min-width: auto;
            }
            
            .filter-controls {
                flex-direction: column;
            }
            
            .data-table {
                font-size: 0.9rem;
            }
            
            .data-table th,
            .data-table td {
                padding: 0.75rem 0.5rem;
            }
        }

        /* Loading States */
        .loading {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2rem;
            color: #666;
        }

        .loading::after {
            content: '';
            width: 20px;
            height: 20px;
            border: 2px solid #ddd;
            border-top: 2px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-left: 0.5rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Success/Error Messages */
        .message {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .message.warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
    </style>
</head>
<body>
    <!-- Admin Navigation -->
    <nav class="admin-navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <h2><i class="fas fa-cog"></i> HomesHub Admin</h2>
            </div>
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="#dashboard" class="nav-link active">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a href="#properties" class="nav-link">Properties</a>
                </li>
                <li class="nav-item">
                    <a href="#users" class="nav-link">Users</a>
                </li>
                <li class="nav-item">
                    <a href="#payments" class="nav-link">Payments</a>
                </li>
                <li class="nav-item">
                    <a href="#notifications" class="nav-link">Notifications</a>
                </li>
                <li class="nav-item">
                    <a href="#" onclick="backToSite()" class="nav-link">Back to Site</a>
                </li>
                <li class="nav-item">
                    <a href="#" onclick="logout()" class="nav-link">Logout</a>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Dashboard Content -->
    <div class="admin-container">
        <!-- Dashboard Overview -->
        <section id="dashboard" class="dashboard-section">
            <h1>Admin Dashboard</h1>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['total_users']); ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-home"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['total_properties']); ?></h3>
                        <p>Total Properties</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['pending_properties']); ?></h3>
                        <p>Pending Approvals</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo number_format($stats['total_revenue'] ?? 0); ?> XAF</h3>
                        <p>Total Revenue</p>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="recent-activity">
                <div class="activity-section">
                    <h3>Recent Properties</h3>
                    <div class="activity-list">
                        <?php foreach($recent_properties as $property): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-home"></i>
                                </div>
                                <div class="activity-content">
                                    <h4><?php echo htmlspecialchars($property['title']); ?></h4>
                                    <p>By <?php echo htmlspecialchars($property['owner_name']); ?> - <?php echo htmlspecialchars($property['property_type']); ?></p>
                                    <span class="activity-status status-<?php echo $property['status']; ?>"><?php echo ucfirst($property['status']); ?></span>
                                </div>
                                <div class="activity-actions">
                                    <button class="btn-small" onclick="viewProperty(<?php echo $property['id']; ?>)">View</button>
                                    <?php if($property['status'] === 'pending'): ?>
                                        <button class="btn-small btn-approve" onclick="approveProperty(<?php echo $property['id']; ?>)">Approve</button>
                                        <button class="btn-small btn-reject" onclick="rejectProperty(<?php echo $property['id']; ?>)">Reject</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="activity-section">
                    <h3>Recent Users</h3>
                    <div class="activity-list">
                        <?php foreach($recent_users as $user): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="activity-content">
                                    <h4><?php echo htmlspecialchars($user['name']); ?></h4>
                                    <p><?php echo htmlspecialchars($user['email']); ?> - <?php echo ucfirst($user['role']); ?></p>
                                    <span class="activity-status status-<?php echo $user['status']; ?>"><?php echo ucfirst($user['status']); ?></span>
                                </div>
                                <div class="activity-actions">
                                    <button class="btn-small" onclick="viewUser(<?php echo $user['id']; ?>)">View</button>
                                    <?php if($user['status'] === 'suspended'): ?>
                                        <button class="btn-small btn-approve" onclick="activateUser(<?php echo $user['id']; ?>)">Activate</button>
                                    <?php else: ?>
                                        <button class="btn-small btn-reject" onclick="suspendUser(<?php echo $user['id']; ?>)">Suspend</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- Properties Management -->
        <section id="properties" class="management-section" style="display: none;">
            <h2>Properties Management</h2>
            
            <div class="management-controls">
                <div class="search-box">
                    <input type="text" id="propertySearch" placeholder="Search properties...">
                    <button onclick="searchProperties()"><i class="fas fa-search"></i></button>
                </div>
                <div class="filter-controls">
                    <select id="statusFilter">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="sold">Sold</option>
                    </select>
                    <select id="typeFilter">
                        <option value="">All Types</option>
                        <option value="1">House</option>
                        <option value="2">Apartment</option>
                        <option value="3">Land</option>
                        <option value="4">Commercial</option>
                        <option value="5">Rental</option>
                    </select>
                </div>
            </div>

            <div class="data-table">
                <table id="propertiesTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Owner</th>
                            <th>Type</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="propertiesTableBody">
                        <!-- Properties will be loaded here -->
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Users Management -->
        <section id="users" class="management-section" style="display: none;">
            <h2>Users Management</h2>
            
            <div class="management-controls">
                <div class="search-box">
                    <input type="text" id="userSearch" placeholder="Search users...">
                    <button onclick="searchUsers()"><i class="fas fa-search"></i></button>
                </div>
                <div class="filter-controls">
                    <select id="roleFilter">
                        <option value="">All Roles</option>
                        <option value="customer">Customer</option>
                        <option value="property_owner">Property Owner</option>
                        <option value="admin">Admin</option>
                    </select>
                    <select id="userStatusFilter">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="suspended">Suspended</option>
                    </select>
                </div>
            </div>

            <div class="data-table">
                <table id="usersTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Subscription</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="usersTableBody">
                        <!-- Users will be loaded here -->
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Payments Management -->
        <section id="payments" class="management-section" style="display: none;">
            <h2>Payments Management</h2>
            
            <div class="management-controls">
                <div class="search-box">
                    <input type="text" id="paymentSearch" placeholder="Search payments...">
                    <button onclick="searchPayments()"><i class="fas fa-search"></i></button>
                </div>
                <div class="filter-controls">
                    <select id="paymentStatusFilter">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="completed">Completed</option>
                        <option value="failed">Failed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                    <select id="paymentTypeFilter">
                        <option value="">All Types</option>
                        <option value="listing">Listing</option>
                        <option value="subscription">Subscription</option>
                        <option value="contact">Contact</option>
                        <option value="featured">Featured</option>
                    </select>
                </div>
            </div>

            <div class="data-table">
                <table id="paymentsTable">
                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>User</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="paymentsTableBody">
                        <!-- Payments will be loaded here -->
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Notifications Management -->
        <section id="notifications" class="management-section" style="display: none;">
            <h2>Notifications Management</h2>
            
            <div class="management-controls">
                <button class="btn-primary" onclick="showSendNotificationModal()">
                    <i class="fas fa-plus"></i> Send Notification
                </button>
            </div>

            <div class="data-table">
                <table id="notificationsTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Read</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="notificationsTableBody">
                        <!-- Notifications will be loaded here -->
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- Send Notification Modal -->
    <div id="notificationModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('notificationModal')">&times;</span>
            <h2>Send Notification</h2>
            <form id="notificationForm">
                <div class="form-group">
                    <label>Recipient</label>
                    <select id="notificationUser" required>
                        <option value="">Select User</option>
                        <option value="all">All Users</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" id="notificationTitle" required>
                </div>
                <div class="form-group">
                    <label>Message</label>
                    <textarea id="notificationMessage" required></textarea>
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select id="notificationType">
                        <option value="info">Info</option>
                        <option value="success">Success</option>
                        <option value="warning">Warning</option>
                        <option value="error">Error</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary">Send Notification</button>
            </form>
        </div>
    </div>

    <script>
        // Admin Dashboard JavaScript

        // Session refresh to prevent timeout
        function refreshSession() {
            fetch('../api/auth.php?action=current_user')
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        window.location.href = '../index.php';
                    }
                })
                .catch(error => {
                    console.error('Session check failed:', error);
                });
        }

        // Refresh session every 5 minutes
        setInterval(refreshSession, 300000);

        // Navigation
        document.addEventListener('DOMContentLoaded', function() {
            // Navigation handling
            const navLinks = document.querySelectorAll('.nav-link');
            const sections = document.querySelectorAll('.management-section, .dashboard-section');
            
            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    // Remove active class from all links
                    navLinks.forEach(l => l.classList.remove('active'));
                    
                    // Add active class to clicked link
                    this.classList.add('active');
                    
                    // Hide all sections
                    sections.forEach(section => section.style.display = 'none');
                    
                    // Show target section
                    const targetId = this.getAttribute('href').substring(1);
                    const targetSection = document.getElementById(targetId);
                    if (targetSection) {
                        targetSection.style.display = 'block';
                    }
                });
            });
            
            // Load initial data
            loadProperties();
            loadUsers();
            loadPayments();
            loadNotifications();
        });

        // Properties Management
        function loadProperties() {
            const tbody = document.getElementById('propertiesTableBody');
            if (!tbody) return;
            
            tbody.innerHTML = '<tr><td colspan="8" class="loading">Loading properties...</td></tr>';
            
            fetch('../api/properties.php?action=list&limit=50')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayProperties(data.properties);
                    } else {
                        tbody.innerHTML = '<tr><td colspan="8">Error loading properties</td></tr>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    tbody.innerHTML = '<tr><td colspan="8">Error loading properties</td></tr>';
                });
        }

        function displayProperties(properties) {
            const tbody = document.getElementById('propertiesTableBody');
            if (!tbody) return;
            
            tbody.innerHTML = '';
            
            properties.forEach(property => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${property.id}</td>
                    <td>${property.title}</td>
                    <td>${property.owner_name}</td>
                    <td>${property.property_type}</td>
                    <td>${numberFormat(property.price)} XAF</td>
                    <td><span class="status-badge status-${property.status}">${property.status}</span></td>
                    <td>${formatDate(property.created_at)}</td>
                    <td>
                        <button class="btn-small" onclick="viewProperty(${property.id})">View</button>
                        ${property.status === 'pending' ? `
                            <button class="btn-small btn-approve" onclick="approveProperty(${property.id})">Approve</button>
                            <button class="btn-small btn-reject" onclick="rejectProperty(${property.id})">Reject</button>
                        ` : ''}
                        <button class="btn-small btn-reject" onclick="deleteProperty(${property.id})">Delete</button>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }

        function approveProperty(propertyId) {
            if (confirm('Are you sure you want to approve this property?')) {
                fetch('../api/properties.php?action=update_status', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        property_id: propertyId,
                        status: 'approved'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showMessage('Property approved successfully', 'success');
                        loadProperties();
                    } else {
                        showMessage('Error approving property', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showMessage('Error approving property', 'error');
                });
            }
        }

        function rejectProperty(propertyId) {
            if (confirm('Are you sure you want to reject this property?')) {
                fetch('../api/properties.php?action=update_status', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        property_id: propertyId,
                        status: 'rejected'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showMessage('Property rejected successfully', 'success');
                        loadProperties();
                    } else {
                        showMessage('Error rejecting property', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showMessage('Error rejecting property', 'error');
                });
            }
        }

        function deleteProperty(propertyId) {
            if (confirm('Are you sure you want to delete this property? This action cannot be undone.')) {
                fetch('../api/properties.php?action=delete', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        property_id: propertyId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showMessage('Property deleted successfully', 'success');
                        loadProperties();
                    } else {
                        showMessage('Error deleting property', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showMessage('Error deleting property', 'error');
                });
            }
        }

        // Users Management
        function loadUsers() {
            const tbody = document.getElementById('usersTableBody');
            if (!tbody) return;
            
            tbody.innerHTML = '<tr><td colspan="8" class="loading">Loading users...</td></tr>';
            
            fetch('../api/auth.php?action=get_all_users')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayUsers(data.users);
                    } else {
                        tbody.innerHTML = '<tr><td colspan="8">Error loading users</td></tr>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    tbody.innerHTML = '<tr><td colspan="8">Error loading users</td></tr>';
                });
        }

        function displayUsers(users) {
            const tbody = document.getElementById('usersTableBody');
            if (!tbody) return;
            
            tbody.innerHTML = '';
            
            users.forEach(user => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${user.id}</td>
                    <td>${user.name}</td>
                    <td>${user.email}</td>
                    <td>${user.role}</td>
                    <td>${user.subscription_status || 'none'}</td>
                    <td><span class="status-badge status-${user.status}">${user.status}</span></td>
                    <td>${formatDate(user.created_at)}</td>
                    <td>
                        <button class="btn-small" onclick="viewUser(${user.id})">View</button>
                        ${user.status === 'suspended' ? `
                            <button class="btn-small btn-approve" onclick="activateUser(${user.id})">Activate</button>
                        ` : `
                            <button class="btn-small btn-reject" onclick="suspendUser(${user.id})">Suspend</button>
                        `}
                        <button class="btn-small btn-reject" onclick="deleteUser(${user.id})">Delete</button>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }

        function activateUser(userId) {
            if (confirm('Are you sure you want to activate this user?')) {
                fetch('../api/auth.php?action=update_user_status', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        user_id: userId,
                        status: 'active'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showMessage('User activated successfully', 'success');
                        loadUsers();
                    } else {
                        showMessage('Error activating user', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showMessage('Error activating user', 'error');
                });
            }
        }

        function suspendUser(userId) {
            if (confirm('Are you sure you want to suspend this user?')) {
                fetch('../api/auth.php?action=update_user_status', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        user_id: userId,
                        status: 'suspended'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showMessage('User suspended successfully', 'success');
                        loadUsers();
                    } else {
                        showMessage('Error suspending user', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showMessage('Error suspending user', 'error');
                });
            }
        }

        function deleteUser(userId) {
            if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
                fetch('../api/auth.php?action=delete_user', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        user_id: userId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showMessage('User deleted successfully', 'success');
                        loadUsers();
                    } else {
                        showMessage('Error deleting user', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showMessage('Error deleting user', 'error');
                });
            }
        }

        // Payments Management
        function loadPayments() {
            const tbody = document.getElementById('paymentsTableBody');
            if (!tbody) return;
            
            tbody.innerHTML = '<tr><td colspan="7" class="loading">Loading payments...</td></tr>';
            
            fetch('../api/payments.php?action=get_all_payments')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayPayments(data.payments);
                    } else {
                        tbody.innerHTML = '<tr><td colspan="7">Error loading payments</td></tr>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    tbody.innerHTML = '<tr><td colspan="7">Error loading payments</td></tr>';
                });
        }

        function displayPayments(payments) {
            const tbody = document.getElementById('paymentsTableBody');
            if (!tbody) return;
            
            tbody.innerHTML = '';
            
            payments.forEach(payment => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${payment.payment_id}</td>
                    <td>${payment.user_name}</td>
                    <td>${payment.payment_type}</td>
                    <td>${numberFormat(payment.amount)} XAF</td>
                    <td><span class="status-badge status-${payment.status}">${payment.status}</span></td>
                    <td>${formatDate(payment.payment_date)}</td>
                    <td>
                        <button class="btn-small" onclick="viewPayment('${payment.payment_id}')">View</button>
                        <button class="btn-small" onclick="verifyPayment('${payment.payment_id}')">Verify</button>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }

        // Notifications Management
        function loadNotifications() {
            const tbody = document.getElementById('notificationsTableBody');
            if (!tbody) return;
            
            tbody.innerHTML = '<tr><td colspan="7" class="loading">Loading notifications...</td></tr>';
            
            fetch('../api/notifications.php?action=get_all_notifications')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayNotifications(data.notifications);
                    } else {
                        tbody.innerHTML = '<tr><td colspan="7">Error loading notifications</td></tr>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    tbody.innerHTML = '<tr><td colspan="7">Error loading notifications</td></tr>';
                });
        }

        function displayNotifications(notifications) {
            const tbody = document.getElementById('notificationsTableBody');
            if (!tbody) return;
            
            tbody.innerHTML = '';
            
            notifications.forEach(notification => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${notification.id}</td>
                    <td>${notification.user_name}</td>
                    <td>${notification.title}</td>
                    <td><span class="status-badge status-${notification.type}">${notification.type}</span></td>
                    <td>${notification.is_read ? 'Yes' : 'No'}</td>
                    <td>${formatDate(notification.created_at)}</td>
                    <td>
                        <button class="btn-small" onclick="viewNotification(${notification.id})">View</button>
                        <button class="btn-small btn-reject" onclick="deleteNotification(${notification.id})">Delete</button>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }

        // Send Notification Modal
        function showSendNotificationModal() {
            const modal = document.getElementById('notificationModal');
            if (modal) {
                modal.style.display = 'block';
                loadUsersForNotification();
            }
        }

        function loadUsersForNotification() {
            const select = document.getElementById('notificationUser');
            if (!select) return;
            
            fetch('../api/auth.php?action=get_all_users')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        select.innerHTML = '<option value="">Select User</option><option value="all">All Users</option>';
                        data.users.forEach(user => {
                            const option = document.createElement('option');
                            option.value = user.id;
                            option.textContent = user.name + ' (' + user.email + ')';
                            select.appendChild(option);
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }

        // Notification Form Handler
        document.getElementById('notificationForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = {
                user_id: document.getElementById('notificationUser').value,
                title: document.getElementById('notificationTitle').value,
                message: document.getElementById('notificationMessage').value,
                type: document.getElementById('notificationType').value
            };
            
            fetch('../api/notifications.php?action=send_notification', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(formData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage('Notification sent successfully', 'success');
                    closeModal('notificationModal');
                    loadNotifications();
                } else {
                    showMessage('Error sending notification', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('Error sending notification', 'error');
            });
        });

        // Search Functions
        function searchProperties() {
            const keyword = document.getElementById('propertySearch').value;
            const status = document.getElementById('statusFilter').value;
            const type = document.getElementById('typeFilter').value;
            
            const params = new URLSearchParams();
            if (keyword) params.append('keyword', keyword);
            if (status) params.append('status', status);
            if (type) params.append('property_type_id', type);
            
            fetch(`../api/properties.php?action=list&${params.toString()}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayProperties(data.properties);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }

        function searchUsers() {
            const keyword = document.getElementById('userSearch').value;
            const role = document.getElementById('roleFilter').value;
            const status = document.getElementById('userStatusFilter').value;
            
            const params = new URLSearchParams();
            if (keyword) params.append('keyword', keyword);
            if (role) params.append('role', role);
            if (status) params.append('status', status);
            
            fetch(`../api/auth.php?action=get_all_users&${params.toString()}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayUsers(data.users);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }

        function searchPayments() {
            const keyword = document.getElementById('paymentSearch').value;
            const status = document.getElementById('paymentStatusFilter').value;
            const type = document.getElementById('paymentTypeFilter').value;
            
            const params = new URLSearchParams();
            if (keyword) params.append('keyword', keyword);
            if (status) params.append('status', status);
            if (type) params.append('payment_type', type);
            
            fetch(`../api/payments.php?action=get_all_payments&${params.toString()}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayPayments(data.payments);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }

        // Utility Functions
        function showMessage(message, type = 'info') {
            const messageDiv = document.createElement('div');
            messageDiv.className = `message message-${type}`;
            messageDiv.textContent = message;
            
            document.body.insertBefore(messageDiv, document.body.firstChild);
            
            setTimeout(() => {
                messageDiv.remove();
            }, 5000);
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'none';
            }
        }

        function numberFormat(number) {
            return new Intl.NumberFormat().format(number);
        }

        function formatDate(dateString) {
            return new Date(dateString).toLocaleDateString();
        }

        // Add event listeners for search inputs
        document.addEventListener('DOMContentLoaded', function() {
            // Property search
            document.getElementById('propertySearch')?.addEventListener('input', debounce(searchProperties, 500));
            document.getElementById('statusFilter')?.addEventListener('change', searchProperties);
            document.getElementById('typeFilter')?.addEventListener('change', searchProperties);
            
            // User search
            document.getElementById('userSearch')?.addEventListener('input', debounce(searchUsers, 500));
            document.getElementById('roleFilter')?.addEventListener('change', searchUsers);
            document.getElementById('userStatusFilter')?.addEventListener('change', searchUsers);
            
            // Payment search
            document.getElementById('paymentSearch')?.addEventListener('input', debounce(searchPayments, 500));
            document.getElementById('paymentStatusFilter')?.addEventListener('change', searchPayments);
            document.getElementById('paymentTypeFilter')?.addEventListener('change', searchPayments);
        });

        // Debounce function for search
        function debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }

        // Back to Site Function
        function backToSite() {
            window.location.href = '../index.php';
        }

        // Logout Function
        function logout() {
            if (confirm('Are you sure you want to log out?')) {
                // Clear any client-side data
                localStorage.clear();
                sessionStorage.clear();
                
                // Redirect to logout page
                window.location.href = '../logout.php';
            }
        }
    </script>
</body>
</html> 