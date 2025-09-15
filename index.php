<?php
session_start();
require_once 'config/database.php';

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Get featured properties for homepage
$featured_query = "SELECT p.*, u.name as owner_name, pt.name as property_type
                   FROM properties p
                   LEFT JOIN users u ON p.owner_id = u.id
                   LEFT JOIN property_types pt ON p.property_type_id = pt.id
                   WHERE p.status = 'approved' AND p.is_featured = 1
                   ORDER BY p.created_at DESC LIMIT 6";
$featured_stmt = $db->prepare($featured_query);
$featured_stmt->execute();
$featured_properties = $featured_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent properties
$recent_query = "SELECT p.*, u.name as owner_name, pt.name as property_type
                 FROM properties p
                 LEFT JOIN users u ON p.owner_id = u.id
                 LEFT JOIN property_types pt ON p.property_type_id = pt.id
                 WHERE p.status = 'approved'
                 ORDER BY p.created_at DESC LIMIT 8";
$recent_stmt = $db->prepare($recent_query);
$recent_stmt->execute();
$recent_properties = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get property types for search
$types_query = "SELECT * FROM property_types ORDER BY name";
$types_stmt = $db->prepare($types_query);
$types_stmt->execute();
$property_types = $types_stmt->fetchAll(PDO::FETCH_ASSOC);

// Locations will be handled by text input for now
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HomesHub - Find Your Dream Home</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Reset and Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f8f9fa;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        /* Navigation */
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 2rem;
        }

        .nav-logo h2 {
            color: white;
            margin: 0;
            font-size: 1.5rem;
        }

        .nav-menu {
            display: flex;
            list-style: none;
            gap: 2rem;
            align-items: center;
        }

        .nav-link {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .nav-link:hover {
            background-color: rgba(255,255,255,0.2);
        }

        .auth-buttons {
            display: flex;
            gap: 1rem;
        }

        .btn-login, .btn-register {
            padding: 0.5rem 1.5rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-login {
            background: transparent;
            color: white;
            border: 2px solid white;
        }

        .btn-login:hover {
            background: white;
            color: #667eea;
        }

        .btn-register {
            background: white;
            color: #667eea;
        }

        .btn-register:hover {
            background: #f8f9fa;
            transform: translateY(-2px);
        }

        .user-menu, .admin-menu {
            display: none;
        }

        .user-dropdown {
            position: relative;
        }

        .user-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 5px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            min-width: 200px;
            display: none;
            z-index: 1000;
        }

        .dropdown-menu.show {
            display: block;
        }

        .dropdown-menu a {
            display: block;
            padding: 0.75rem 1rem;
            color: #333;
            text-decoration: none;
            transition: background-color 0.3s;
        }

        .dropdown-menu a:hover {
            background-color: #f8f9fa;
        }

        .admin-link {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            text-decoration: none;
            transition: background-color 0.3s;
        }

        .admin-link:hover {
            background-color: rgba(255,255,255,0.3);
        }

        .hamburger {
            display: none;
            flex-direction: column;
            cursor: pointer;
        }

        .bar {
            width: 25px;
            height: 3px;
            background-color: white;
            margin: 3px 0;
            transition: 0.3s;
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 4rem 0;
            text-align: center;
        }

        .hero-content h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .hero-content p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        .search-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .search-form {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .search-row {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr auto;
            gap: 1rem;
            align-items: end;
        }

        .search-group input,
        .search-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .search-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: background-color 0.3s;
        }

        .search-btn:hover {
            background: #5a6fd8;
        }

        /* Properties Section */
        .properties-section {
            padding: 4rem 0;
        }

        .properties-section h2 {
            text-align: center;
            margin-bottom: 3rem;
            font-size: 2.5rem;
            color: #333;
        }

        .properties-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .property-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }

        .property-card:hover {
            transform: translateY(-5px);
        }

        .property-card.featured {
            border: 2px solid #667eea;
        }

        .property-image {
            position: relative;
            height: 200px;
            overflow: hidden;
        }

        .property-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .property-badge {
            position: absolute;
            top: 1rem;
            left: 1rem;
            background: #667eea;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .property-status {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: #28a745;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .property-content {
            padding: 1.5rem;
        }

        .property-content h3 {
            margin-bottom: 0.5rem;
            color: #333;
            font-size: 1.2rem;
        }

        .property-location,
        .property-type {
            color: #666;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .property-details {
            display: flex;
            gap: 1rem;
            margin: 1rem 0;
            color: #666;
            font-size: 0.9rem;
        }

        .property-details span {
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .property-price {
            font-size: 1.3rem;
            color: #667eea;
            margin-bottom: 1rem;
        }

        .property-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .btn-view {
            background: #667eea;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: background-color 0.3s;
            flex: 1;
        }

        .btn-view:hover {
            background: #5a6fd8;
        }

        .btn-favorite {
            background: transparent;
            border: 2px solid #667eea;
            color: #667eea;
            padding: 0.75rem;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-favorite:hover {
            background: #667eea;
            color: white;
        }

        /* Plans Section */
        .plans-section {
            padding: 4rem 0;
            background: white;
        }

        .plans-section h2 {
            text-align: center;
            margin-bottom: 3rem;
            font-size: 2.5rem;
            color: #333;
        }

        .plans-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
        }

        .plan-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s;
            border: 2px solid transparent;
        }

        .plan-card:hover {
            transform: translateY(-5px);
        }

        .plan-card.featured {
            border-color: #667eea;
            transform: scale(1.05);
        }

        .plan-card.premium {
            border-color: #ffd700;
        }

        .plan-card h3 {
            color: #333;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }

        .plan-price {
            font-size: 2rem;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 1rem;
        }

        .plan-card p {
            color: #666;
            margin-bottom: 1.5rem;
        }

        .plan-card ul {
            list-style: none;
            margin-bottom: 2rem;
            text-align: left;
        }

        .plan-card li {
            padding: 0.5rem 0;
            color: #666;
            position: relative;
            padding-left: 1.5rem;
        }

        .plan-card li:before {
            content: '✓';
            position: absolute;
            left: 0;
            color: #28a745;
            font-weight: bold;
        }

        .btn-plan {
            background: #667eea;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: background-color 0.3s;
            width: 100%;
        }

        .btn-plan:hover {
            background: #5a6fd8;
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

        .modal-content.large {
            max-width: 800px;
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

        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .submit-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 0.75rem;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: background-color 0.3s;
        }

        .submit-btn:hover {
            background: #5a6fd8;
        }

        .auth-switch {
            text-align: center;
            margin-top: 1rem;
        }

        .auth-switch a {
            color: #667eea;
            text-decoration: none;
        }

        .auth-switch a:hover {
            text-decoration: underline;
        }

        /* Property Modal */
        .property-modal-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }

        .property-modal-images img {
            width: 100%;
            border-radius: 10px;
        }

        .property-modal-info h2 {
            margin-bottom: 1rem;
            color: #333;
        }

        .property-modal-info .property-description,
        .property-modal-info .property-amenities {
            margin: 1.5rem 0;
        }

        .property-modal-info h3 {
            margin-bottom: 0.5rem;
            color: #333;
        }

        .amenities-list {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .amenity-item {
            background: #f8f9fa;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            color: #666;
        }

        /* Payment Modal */
        .payment-form {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        /* Footer */
        .footer {
            background: #333;
            color: white;
            padding: 3rem 0 1rem;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .footer-section h3,
        .footer-section h4 {
            margin-bottom: 1rem;
        }

        .footer-section ul {
            list-style: none;
        }

        .footer-section ul li {
            margin-bottom: 0.5rem;
        }

        .footer-section a {
            color: #ccc;
            text-decoration: none;
        }

        .footer-section a:hover {
            color: white;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid #555;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .nav-menu {
                position: fixed;
                left: -100%;
                top: 70px;
                flex-direction: column;
                background-color: #667eea;
                width: 100%;
                text-align: center;
                transition: 0.3s;
                padding: 2rem 0;
            }

            .nav-menu.active {
                left: 0;
            }

            .hamburger {
                display: flex;
            }

            .hamburger.active .bar:nth-child(2) {
                opacity: 0;
            }

            .hamburger.active .bar:nth-child(1) {
                transform: translateY(8px) rotate(45deg);
            }

            .hamburger.active .bar:nth-child(3) {
                transform: translateY(-8px) rotate(-45deg);
            }

            .hero-content h1 {
                font-size: 2rem;
            }

            .search-row {
                grid-template-columns: 1fr;
            }

            .properties-grid {
                grid-template-columns: 1fr;
            }

            .plans-grid {
                grid-template-columns: 1fr;
            }

            .property-modal-content {
                grid-template-columns: 1fr;
            }

            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
            }
        }

        /* Message Styles */
        .message {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem 2rem;
            border-radius: 5px;
            color: white;
            z-index: 1001;
            animation: slideIn 0.3s ease;
        }

        .message.success {
            background: #28a745;
        }

        .message.error {
            background: #dc3545;
        }

        .message.info {
            background: #17a2b8;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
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
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <h2><i class="fas fa-home"></i> HomesHub</h2>
            </div>
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="#home" class="nav-link">Home</a>
                </li>
                <li class="nav-item">
                    <a href="#properties" class="nav-link">Properties</a>
                </li>
                <li class="nav-item">
                    <a href="#about" class="nav-link">About</a>
                </li>
                <li class="nav-item">
                    <a href="#contact" class="nav-link">Contact</a>
                </li>
                <li class="nav-item auth-buttons" id="authButtons">
                    <button class="btn-login" onclick="showLoginModal()">Login</button>
                    <button class="btn-register" onclick="showRegisterModal()">Register</button>
                </li>
                <li class="nav-item user-menu" id="userMenu" style="display: none;">
                    <div class="user-dropdown">
                        <button class="user-btn" onclick="toggleUserMenu()">
                            <i class="fas fa-user"></i>
                            <span id="userName">User</span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="dropdown-menu" id="dropdownMenu">
                            <a href="dashboard.php">My Dashboard</a>
                            <a href="user-profile.php">My Profile</a>
                            <a href="#" onclick="showMyProperties()">My Properties</a>
                            <a href="create-property.php">Add Property</a>
                            <a href="#" onclick="showFavorites()">Favorites</a>
                            <a href="#" onclick="showPaymentHistory()">Payment History</a>
                            <a href="#" onclick="showSubscriptions()">Subscriptions</a>
                            <a href="logout.php">Logout</a>
                        </div>
                    </div>
                </li>
                <li class="nav-item admin-menu" id="adminMenu" style="display: none;">
                    <a href="admin/dashboard.php" class="nav-link admin-link">
                        <i class="fas fa-cog"></i> Admin Panel
                    </a>
                </li>
            </ul>
            <div class="hamburger">
                <span class="bar"></span>
                <span class="bar"></span>
                <span class="bar"></span>
            </div>
        </div>
    </nav>

    <!-- Login Modal -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('loginModal')">&times;</span>
            <h2>Login to HomesHub</h2>
            <form id="loginForm" class="auth-form">
                <div class="form-group">
                    <input type="email" id="loginEmail" placeholder="Email" required>
                </div>
                <div class="form-group">
                    <input type="password" id="loginPassword" placeholder="Password" required>
                </div>
                <button type="submit" class="submit-btn">Login</button>
            </form>
            <p class="auth-switch">Don't have an account? <a href="#" onclick="switchToRegister()">Register here</a></p>
        </div>
    </div>

    <!-- Register Modal -->
    <div id="registerModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('registerModal')">&times;</span>
            <h2>Join HomesHub</h2>
            <form id="registerForm" class="auth-form">
                <div class="form-group">
                    <input type="text" id="registerName" placeholder="Full Name" required>
                </div>
                <div class="form-group">
                    <input type="email" id="registerEmail" placeholder="Email" required>
                </div>
                <div class="form-group">
                    <input type="password" id="registerPassword" placeholder="Password" required>
                </div>
                <div class="form-group">
                    <input type="password" id="registerConfirmPassword" placeholder="Confirm Password" required>
                </div>
                <div class="form-group">
                    <input type="tel" id="registerPhone" placeholder="Phone Number">
                </div>
                <div class="form-group">
                    <textarea id="registerAddress" placeholder="Address"></textarea>
                </div>
                <div class="form-group">
                    <select id="registerRole" required>
                        <option value="">Select Role</option>
                        <option value="customer">Customer (Looking to buy/rent)</option>
                        <option value="property_owner">Property Owner (Want to list properties)</option>
                    </select>
                </div>
                <button type="submit" class="submit-btn">Register</button>
            </form>
            <p class="auth-switch">Already have an account? <a href="#" onclick="switchToLogin()">Login here</a></p>
        </div>
    </div>

    <!-- Hero Section -->
    <section id="home" class="hero">
        <div class="hero-content">
            <h1>Find Your Dream Home</h1>
            <p>Discover the perfect property with HomesHub - Your trusted real estate platform</p>
            
            <!-- Search Section -->
            <div class="search-container">
                <form id="searchForm" class="search-form">
                    <div class="search-row">
                        <div class="search-group">
                            <input type="text" id="searchKeyword" placeholder="Search by keyword, location...">
                        </div>
                        <div class="search-group">
                            <select id="searchType">
                                <option value="">All Types</option>
                                <?php foreach($property_types as $type): ?>
                                    <option value="<?php echo $type['id']; ?>"><?php echo htmlspecialchars($type['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="search-group">
                            <input type="text" id="searchLocation" placeholder="Location">
                        </div>
                        <div class="search-group">
                            <select id="searchPrice">
                                <option value="">Any Price</option>
                                <option value="0-50000">Under 50,000 XAF</option>
                                <option value="50000-100000">50,000 - 100,000 XAF</option>
                                <option value="100000-200000">100,000 - 200,000 XAF</option>
                                <option value="200000-500000">200,000 - 500,000 XAF</option>
                                <option value="500000+">500,000+ XAF</option>
                            </select>
                        </div>
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- Featured Properties -->
    <section id="properties" class="properties-section">
        <div class="container">
            <h2>Featured Properties</h2>
            <div class="properties-grid" id="featuredProperties">
                <?php foreach($featured_properties as $property): ?>
                    <div class="property-card featured">
                        <div class="property-image">
                            <img src="<?php echo htmlspecialchars($property['image_url'] ?: 'assets/images/default-property.jpg'); ?>" alt="<?php echo htmlspecialchars($property['title']); ?>">
                            <div class="property-badge">Featured</div>
                            <?php if($property['badge']): ?>
                                <div class="property-status"><?php echo htmlspecialchars($property['badge']); ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="property-content">
                            <h3><?php echo htmlspecialchars($property['title']); ?></h3>
                            <p class="property-location">
                                <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($property['location']); ?>
                            </p>
                            <p class="property-type">
                                <i class="fas fa-home"></i> <?php echo htmlspecialchars($property['property_type'] ?: 'Property'); ?>
                            </p>
                            <div class="property-details">
                                <?php if($property['bedrooms']): ?>
                                    <span><i class="fas fa-bed"></i> <?php echo $property['bedrooms']; ?> beds</span>
                                <?php endif; ?>
                                <?php if($property['bathrooms']): ?>
                                    <span><i class="fas fa-bath"></i> <?php echo $property['bathrooms']; ?> baths</span>
                                <?php endif; ?>
                                <?php if($property['area_sqft']): ?>
                                    <span><i class="fas fa-ruler-combined"></i> <?php echo $property['area_sqft']; ?> sqft</span>
                                <?php endif; ?>
                            </div>
                            <div class="property-price">
                                <strong><?php echo number_format($property['price']); ?> XAF</strong>
                            </div>
                            <div class="property-actions">
                                <a href="property-details.php?id=<?php echo $property['id']; ?>" class="btn-view">View Details</a>
                                <button class="btn-favorite" onclick="toggleFavorite(<?php echo $property['id']; ?>)" data-property-id="<?php echo $property['id']; ?>">
                                    <i class="far fa-heart"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Recent Properties -->
    <section class="properties-section">
        <div class="container">
            <h2>Recent Properties</h2>
            <div class="properties-grid" id="recentProperties">
                <?php foreach($recent_properties as $property): ?>
                    <div class="property-card">
                        <div class="property-image">
                            <img src="<?php echo htmlspecialchars($property['image_url'] ?: 'assets/images/default-property.jpg'); ?>" alt="<?php echo htmlspecialchars($property['title']); ?>">
                            <?php if($property['badge']): ?>
                                <div class="property-status"><?php echo htmlspecialchars($property['badge']); ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="property-content">
                            <h3><?php echo htmlspecialchars($property['title']); ?></h3>
                            <p class="property-location">
                                <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($property['location']); ?>
                            </p>
                            <p class="property-type">
                                <i class="fas fa-home"></i> <?php echo htmlspecialchars($property['property_type'] ?: 'Property'); ?>
                            </p>
                            <div class="property-details">
                                <?php if($property['bedrooms']): ?>
                                    <span><i class="fas fa-bed"></i> <?php echo $property['bedrooms']; ?> beds</span>
                                <?php endif; ?>
                                <?php if($property['bathrooms']): ?>
                                    <span><i class="fas fa-bath"></i> <?php echo $property['bathrooms']; ?> baths</span>
                                <?php endif; ?>
                                <?php if($property['area_sqft']): ?>
                                    <span><i class="fas fa-ruler-combined"></i> <?php echo $property['area_sqft']; ?> sqft</span>
                                <?php endif; ?>
                            </div>
                            <div class="property-price">
                                <strong><?php echo number_format($property['price']); ?> XAF</strong>
                            </div>
                            <div class="property-actions">
                                <a href="property-details.php?id=<?php echo $property['id']; ?>" class="btn-view">View Details</a>
                                <button class="btn-favorite" onclick="toggleFavorite(<?php echo $property['id']; ?>)" data-property-id="<?php echo $property['id']; ?>">
                                    <i class="far fa-heart"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Subscription Plans -->
    <section class="plans-section">
        <div class="container">
            <h2>Choose Your Plan</h2>
            <div class="plans-grid">
                <div class="plan-card">
                    <h3>Standard Listing</h3>
                    <div class="plan-price">2,000 XAF</div>
                    <p>Basic visibility for your property</p>
                    <ul>
                        <li>Property listing on platform</li>
                        <li>Basic search visibility</li>
                        <li>Contact form access</li>
                        <li>30-day listing duration</li>
                    </ul>
                    <button class="btn-plan" onclick="showPaymentModal('standard', 2000)">Choose Plan</button>
                </div>
                
                <div class="plan-card featured">
                    <h3>Featured Listing</h3>
                    <div class="plan-price">10,000 XAF/week</div>
                    <p>Premium visibility with verified tag</p>
                    <ul>
                        <li>Top of search results</li>
                        <li>Verified property badge</li>
                        <li>Priority customer support</li>
                        <li>Enhanced property details</li>
                        <li>Social media promotion</li>
                    </ul>
                    <button class="btn-plan" onclick="showPaymentModal('featured', 10000)">Choose Plan</button>
                </div>
                
                <div class="plan-card">
                    <h3>Bronze Professional</h3>
                    <div class="plan-price">15,000 XAF/month</div>
                    <p>For frequent users and small agencies</p>
                    <ul>
                        <li>10 property listings</li>
                        <li>Contact information unlocked</li>
                        <li>Basic analytics</li>
                        <li>Email support</li>
                        <li>Property management tools</li>
                    </ul>
                    <button class="btn-plan" onclick="showPaymentModal('bronze', 15000)">Choose Plan</button>
                </div>
                
                <div class="plan-card premium">
                    <h3>Gold Professional</h3>
                    <div class="plan-price">30,000 XAF/month</div>
                    <p>For large agencies and professionals</p>
                    <ul>
                        <li>Unlimited property listings</li>
                        <li>Premium profile badge</li>
                        <li>Advanced analytics dashboard</li>
                        <li>Priority customer support</li>
                        <li>API access</li>
                        <li>Custom branding options</li>
                    </ul>
                    <button class="btn-plan" onclick="showPaymentModal('gold', 30000)">Choose Plan</button>
                </div>
            </div>
        </div>
    </section>

    <!-- Property Details Modal -->
    <div id="propertyModal" class="modal">
        <div class="modal-content large">
            <span class="close" onclick="closeModal('propertyModal')">&times;</span>
            <div id="propertyDetails"></div>
        </div>
    </div>

    <!-- Payment Modal -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('paymentModal')">&times;</span>
            <h2>Complete Payment</h2>
            <div id="paymentDetails"></div>
            <form id="paymentForm" class="payment-form">
                <div class="form-group">
                    <label>Phone Number (Orange Money)</label>
                    <input type="tel" id="paymentPhone" placeholder="+237 657079181" required>
                </div>
                <div class="form-group">
                    <label>Amount to Pay</label>
                    <input type="text" id="paymentAmount" readonly>
                </div>
                <div class="form-group">
                    <label>Plan Type</label>
                    <input type="text" id="paymentPlan" readonly>
                </div>
                <button type="submit" class="submit-btn">Pay with Orange Money</button>
            </form>
        </div>
    </div>

    <!-- About Section -->
    <section id="about" class="about">
        <div class="container">
            <div class="about-content">
                <div class="about-text">
                    <h2>About Our Platform</h2>
                    <p>We are dedicated to helping you find the perfect property that matches your lifestyle and budget. Our team of experienced real estate professionals is committed to providing exceptional service and guidance throughout your property search journey.</p>
                    <div class="features">
                        <div class="feature">
                            <i class="fas fa-shield-alt"></i>
                            <h3>Trusted</h3>
                            <p>Verified properties and trusted sellers</p>
                        </div>
                        <div class="feature">
                            <i class="fas fa-clock"></i>
                            <h3>Fast</h3>
                            <p>Quick response and efficient service</p>
                        </div>
                        <div class="feature">
                            <i class="fas fa-handshake"></i>
                            <h3>Reliable</h3>
                            <p>Professional support and guidance</p>
                        </div>
                    </div>
                </div>
                <div class="about-image">
                    <img src="assets/images/about.jpg" alt="About Us">
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>HomesHub</h3>
                    <p>Your trusted real estate platform for finding and listing properties.</p>
                </div>
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="#home">Home</a></li>
                        <li><a href="#properties">Properties</a></li>
                        <li><a href="#about">About</a></li>
                        <li><a href="#contact">Contact</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Contact Info</h4>
                    <p><i class="fas fa-phone"></i> +237 657079181</p>
                    <p><i class="fas fa-envelope"></i> info@homeshub.com</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 HomesHub. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // HomesHub Main JavaScript

        let currentUser = null;

        // Initialize the application
        document.addEventListener('DOMContentLoaded', function() {
            initializeApp();
            setupEventListeners();
            loadInitialData();
        });

        function initializeApp() {
            // Check if user is logged in
            checkUserSession();
            
            // Initialize hamburger menu
            const hamburger = document.querySelector('.hamburger');
            const navMenu = document.querySelector('.nav-menu');
            
            if (hamburger && navMenu) {
                hamburger.addEventListener('click', function() {
                    hamburger.classList.toggle('active');
                    navMenu.classList.toggle('active');
                });
            }
        }

        function setupEventListeners() {
            // Auth forms
            document.getElementById('loginForm')?.addEventListener('submit', handleLogin);
            document.getElementById('registerForm')?.addEventListener('submit', handleRegister);
            
            // Search form
            document.getElementById('searchForm')?.addEventListener('submit', handleSearch);
            
            // Payment form
            document.getElementById('paymentForm')?.addEventListener('submit', handlePayment);
            
            // Close modals when clicking outside
            window.addEventListener('click', function(event) {
                const modals = document.querySelectorAll('.modal');
                modals.forEach(modal => {
                    if (event.target === modal) {
                        modal.style.display = 'none';
                    }
                });
            });
        }

        function loadInitialData() {
            // Load property types and locations for search filters
            loadPropertyTypes();
            loadLocations();
        }

        // User Authentication
        function checkUserSession() {
            fetch('api/auth.php?action=current_user')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        currentUser = data.user;
                        initializeUserSession(currentUser);
                    }
                })
                .catch(error => {
                    console.error('Error checking user session:', error);
                });
        }

        function initializeUserSession(user) {
            const authButtons = document.getElementById('authButtons');
            const userMenu = document.getElementById('userMenu');
            const adminMenu = document.getElementById('adminMenu');
            const userName = document.getElementById('userName');
            
            if (authButtons) authButtons.style.display = 'none';
            if (userMenu) userMenu.style.display = 'block';
            if (userName) userName.textContent = user.name;
            
            if (user.role === 'admin' && adminMenu) {
                adminMenu.style.display = 'block';
            }
        }

        function handleLogin(e) {
            e.preventDefault();
            
            const email = document.getElementById('loginEmail').value;
            const password = document.getElementById('loginPassword').value;
            
            fetch('api/auth.php?action=login', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ email, password })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    currentUser = data.user;
                    initializeUserSession(currentUser);
                    closeModal('loginModal');
                    showMessage('Login successful!', 'success');
                    location.reload(); // Refresh to update the page
                } else {
                    showMessage(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('Login failed. Please try again.', 'error');
            });
        }

        function handleRegister(e) {
            e.preventDefault();
            
            const formData = {
                name: document.getElementById('registerName').value,
                email: document.getElementById('registerEmail').value,
                password: document.getElementById('registerPassword').value,
                confirmPassword: document.getElementById('registerConfirmPassword').value,
                phone: document.getElementById('registerPhone').value,
                address: document.getElementById('registerAddress').value,
                role: document.getElementById('registerRole').value
            };
            
            if (formData.password !== formData.confirmPassword) {
                showMessage('Passwords do not match', 'error');
                return;
            }
            
            fetch('api/auth.php?action=register', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(formData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage('Registration successful! Please login.', 'success');
                    switchToLogin();
                } else {
                    showMessage(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('Registration failed. Please try again.', 'error');
            });
        }

        function logout() {
            fetch('api/auth.php?action=logout', {
                method: 'POST'
            })
            .then(response => response.json())
                            .then(data => {
                    if (data.success) {
                        currentUser = null;
                        window.location.href = 'logout.php';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    window.location.href = 'logout.php';
                });
        }

        // Property Management
        function handleSearch(e) {
            e.preventDefault();
            
            const formData = {
                keyword: document.getElementById('searchKeyword').value,
                property_type_id: document.getElementById('searchType').value,
                location_id: document.getElementById('searchLocation').value,
                price_range: document.getElementById('searchPrice').value
            };
            
            // Parse price range
            if (formData.price_range) {
                const [min, max] = formData.price_range.split('-');
                if (min) formData.min_price = min;
                if (max && max !== '+') formData.max_price = max;
            }
            
            searchProperties(formData);
        }

        function searchProperties(filters) {
            const params = new URLSearchParams();
            Object.keys(filters).forEach(key => {
                if (filters[key]) {
                    params.append(key, filters[key]);
                }
            });
            
            fetch(`api/properties.php?action=list&${params.toString()}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displaySearchResults(data.properties);
                    } else {
                        showMessage('Error searching properties', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showMessage('Search failed. Please try again.', 'error');
                });
        }

        function displaySearchResults(properties) {
            const container = document.getElementById('recentProperties');
            if (!container) return;
            
            container.innerHTML = '';
            
            if (properties.length === 0) {
                container.innerHTML = '<div class="no-results"><p>No properties found matching your criteria.</p></div>';
                return;
            }
            
            properties.forEach(property => {
                const propertyCard = createPropertyCard(property);
                container.appendChild(propertyCard);
            });
        }

        function createPropertyCard(property) {
            const card = document.createElement('div');
            card.className = 'property-card';
            if (property.is_premium) card.classList.add('featured');
            
            card.innerHTML = `
                <div class="property-image">
                    <img src="${property.image_url || 'assets/images/default-property.jpg'}" alt="${property.title}">
                    ${property.is_premium ? '<div class="property-badge">Featured</div>' : ''}
                    ${property.badge ? `<div class="property-status">${property.badge}</div>` : ''}
                </div>
                <div class="property-content">
                    <h3>${property.title}</h3>
                    <p class="property-location">
                        <i class="fas fa-map-marker-alt"></i> ${property.location}
                    </p>
                    <p class="property-type">
                        <i class="fas fa-home"></i> ${property.property_type}
                    </p>
                    <div class="property-details">
                        ${property.bedrooms ? `<span><i class="fas fa-bed"></i> ${property.bedrooms} beds</span>` : ''}
                        ${property.bathrooms ? `<span><i class="fas fa-bath"></i> ${property.bathrooms} baths</span>` : ''}
                        ${property.area_sqft ? `<span><i class="fas fa-ruler-combined"></i> ${property.area_sqft} sqft</span>` : ''}
                    </div>
                    <div class="property-price">
                        <strong>${numberFormat(property.price)} XAF</strong>
                    </div>
                    <div class="property-actions">
                        <a href="property-details.php?id=${property.id}" class="btn-view">View Details</a>
                        <button class="btn-favorite" onclick="toggleFavorite(${property.id})" data-property-id="${property.id}">
                            <i class="${property.is_favorite ? 'fas' : 'far'} fa-heart"></i>
                        </button>
                    </div>
                </div>
            `;
            
            return card;
        }

        function viewProperty(propertyId) {
            fetch(`api/properties.php?action=get&id=${propertyId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showPropertyModal(data.property);
                    } else {
                        showMessage('Error loading property details', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showMessage('Error loading property details', 'error');
                });
        }

        function showPropertyModal(property) {
            const modal = document.getElementById('propertyModal');
            const content = document.getElementById('propertyDetails');
            
            if (!modal || !content) return;
            
            content.innerHTML = `
                <div class="property-modal-content">
                    <div class="property-modal-images">
                        <img src="${property.image_url || 'assets/images/default-property.jpg'}" alt="${property.title}">
                    </div>
                    <div class="property-modal-info">
                        <h2>${property.title}</h2>
                        <p class="property-location">
                            <i class="fas fa-map-marker-alt"></i> ${property.location}
                        </p>
                        <p class="property-type">
                            <i class="fas fa-home"></i> ${property.property_type}
                        </p>
                        <div class="property-details">
                            ${property.bedrooms ? `<span><i class="fas fa-bed"></i> ${property.bedrooms} beds</span>` : ''}
                            ${property.bathrooms ? `<span><i class="fas fa-bath"></i> ${property.bathrooms} baths</span>` : ''}
                            ${property.area_sqft ? `<span><i class="fas fa-ruler-combined"></i> ${property.area_sqft} sqft</span>` : ''}
                        </div>
                        <div class="property-price">
                            <strong>${numberFormat(property.price)} XAF</strong>
                        </div>
                        <div class="property-description">
                            <h3>Description</h3>
                            <p>${property.description}</p>
                        </div>
                        ${property.amenities && property.amenities.length > 0 ? `
                            <div class="property-amenities">
                                <h3>Amenities</h3>
                                <div class="amenities-list">
                                    ${property.amenities.map(amenity => `
                                        <span class="amenity-item">
                                            <i class="${amenity.icon}"></i> ${amenity.name}
                                        </span>
                                    `).join('')}
                                </div>
                            </div>
                        ` : ''}
                        <div class="property-actions">
                            <button class="btn-primary" onclick="contactOwner(${property.id})">Contact Owner</button>
                            <button class="btn-secondary" onclick="toggleFavorite(${property.id})">
                                <i class="${property.is_favorite ? 'fas' : 'far'} fa-heart"></i> 
                                ${property.is_favorite ? 'Remove from Favorites' : 'Add to Favorites'}
                            </button>
                        </div>
                    </div>
                </div>
            `;
            
            modal.style.display = 'block';
        }

        function toggleFavorite(propertyId) {
            if (!currentUser) {
                showMessage('Please login to add favorites', 'error');
                return;
            }
            
            fetch('api/properties.php?action=toggle_favorite', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ property_id: propertyId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage(data.message, 'success');
                    // Update favorite button
                    const button = document.querySelector(`[data-property-id="${propertyId}"]`);
                    if (button) {
                        const icon = button.querySelector('i');
                        if (data.is_favorite) {
                            icon.className = 'fas fa-heart';
                        } else {
                            icon.className = 'far fa-heart';
                        }
                    }
                } else {
                    showMessage(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('Error updating favorite', 'error');
            });
        }

        function contactOwner(propertyId) {
            if (!currentUser) {
                showMessage('Please login to contact the owner', 'error');
                return;
            }
            
            const message = prompt('Enter your message to the property owner:');
            if (!message) return;
            
            fetch('api/properties.php?action=request_contact', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    property_id: propertyId,
                    message: message,
                    contact_phone: currentUser.phone,
                    contact_email: currentUser.email
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage(data.message, 'success');
                    // Show payment modal for contact cost
                    showContactPaymentModal(propertyId);
                } else {
                    showMessage(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('Error sending contact request', 'error');
            });
        }

        // Payment Management
        function showPaymentModal(type, amount) {
            if (!currentUser) {
                showMessage('Please login to make payments', 'error');
                return;
            }
            
            const modal = document.getElementById('paymentModal');
            const details = document.getElementById('paymentDetails');
            const amountInput = document.getElementById('paymentAmount');
            const planInput = document.getElementById('paymentPlan');
            
            if (!modal || !details || !amountInput || !planInput) return;
            
            const planNames = {
                'standard': 'Standard Listing',
                'featured': 'Featured Listing',
                'bronze': 'Bronze Professional',
                'gold': 'Gold Professional'
            };
            
            details.innerHTML = `
                <h3>${planNames[type]}</h3>
                <p>Amount: ${numberFormat(amount)} XAF</p>
                <p>Payment Method: Orange Money</p>
            `;
            
            amountInput.value = numberFormat(amount) + ' XAF';
            planInput.value = planNames[type];
            
            modal.style.display = 'block';
        }

        function showContactPaymentModal(propertyId) {
            const modal = document.getElementById('paymentModal');
            const details = document.getElementById('paymentDetails');
            const amountInput = document.getElementById('paymentAmount');
            const planInput = document.getElementById('paymentPlan');
            
            if (!modal || !details || !amountInput || !planInput) return;
            
            details.innerHTML = `
                <h3>Contact Payment</h3>
                <p>Amount: 500 XAF</p>
                <p>Payment Method: Orange Money</p>
                <p>This will unlock the property owner's contact information.</p>
            `;
            
            amountInput.value = '500 XAF';
            planInput.value = 'Contact Information';
            
            modal.style.display = 'block';
        }

        function handlePayment(e) {
            e.preventDefault();
            
            const phone = document.getElementById('paymentPhone').value;
            const amount = document.getElementById('paymentAmount').value;
            const plan = document.getElementById('paymentPlan').value;
            
            // Extract amount from string
            const amountValue = parseInt(amount.replace(/[^\d]/g, ''));
            
            const paymentData = {
                amount: amountValue,
                payment_type: plan.toLowerCase().includes('contact') ? 'contact' : 'subscription',
                plan_type: plan.toLowerCase().includes('contact') ? null : plan.toLowerCase().split(' ')[0],
                orange_money_phone: phone
            };
            
            fetch('api/payments.php?action=create', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(paymentData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage('Payment initiated successfully', 'success');
                    closeModal('paymentModal');
                    // Redirect to Orange Money payment
                    window.open(data.payment_url, '_blank');
                } else {
                    showMessage(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('Payment failed. Please try again.', 'error');
            });
        }

        // User Profile Functions
        function showProfile() {
            if (!currentUser) return;
            showMessage('Profile feature coming soon!', 'info');
        }

        function showMyProperties() {
            if (!currentUser) return;
            showMessage('My Properties feature coming soon!', 'info');
        }

        function showAddProperty() {
            if (!currentUser) return;
            showMessage('Add property feature coming soon!', 'info');
        }

        function showFavorites() {
            if (!currentUser) return;
            showMessage('Favorites feature coming soon!', 'info');
        }

        function showPaymentHistory() {
            if (!currentUser) return;
            showMessage('Payment history feature coming soon!', 'info');
        }

        function showSubscriptions() {
            if (!currentUser) return;
            showMessage('Subscriptions feature coming soon!', 'info');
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

        // Modal Functions
        function showLoginModal() {
            document.getElementById('loginModal').style.display = 'block';
        }

        function showRegisterModal() {
            document.getElementById('registerModal').style.display = 'block';
        }

        function switchToRegister() {
            closeModal('loginModal');
            showRegisterModal();
        }

        function switchToLogin() {
            closeModal('registerModal');
            showLoginModal();
        }

        function toggleUserMenu() {
            const dropdown = document.getElementById('dropdownMenu');
            if (dropdown) {
                dropdown.classList.toggle('show');
            }
        }

        // Load property types and locations
        function loadPropertyTypes() {
            // Property types are already loaded in PHP
        }

        function loadLocations() {
            // Locations are already loaded in PHP
        }

        // Initialize user session
        <?php if(isset($_SESSION['user_id'])): ?>
            currentUser = {
                id: <?php echo $_SESSION['user_id']; ?>,
                name: '<?php echo htmlspecialchars($_SESSION['user_name']); ?>',
                role: '<?php echo $_SESSION['user_role']; ?>'
            };
            initializeUserSession(currentUser);
        <?php endif; ?>
    </script>
</body>
</html> 