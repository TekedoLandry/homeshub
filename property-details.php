<?php
session_start();
require_once 'config/database.php';

$property_id = $_GET['id'] ?? null;
$error_message = '';
$success_message = '';

if (!$property_id) {
    header('Location: index.php');
    exit;
}

try {
    $db = $database->getConnection();
    
    // Get property details
    $query = "SELECT p.*, u.name as owner_name, u.phone as owner_phone, u.email as owner_email,
                     pt.name as property_type, l.name as location_name,
                     (SELECT COUNT(*) FROM property_favorites WHERE property_id = p.id) as favorites_count,
                     (SELECT AVG(rating) FROM property_ratings WHERE property_id = p.id) as average_rating,
                     (SELECT COUNT(*) FROM property_ratings WHERE property_id = p.id) as ratings_count
              FROM properties p
              LEFT JOIN users u ON p.owner_id = u.id
              LEFT JOIN property_types pt ON p.property_type_id = pt.id
              LEFT JOIN locations l ON p.location_id = l.id
              WHERE p.id = ? AND p.status = 'approved'";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$property_id]);
    
    if ($stmt->rowCount() === 0) {
        header('Location: index.php');
        exit;
    }
    
    $property = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get ratings
    $ratings_query = "SELECT pr.*, u.name as user_name FROM property_ratings pr
                      LEFT JOIN users u ON pr.user_id = u.id
                      WHERE pr.property_id = ?
                      ORDER BY pr.created_at DESC";
    $ratings_stmt = $db->prepare($ratings_query);
    $ratings_stmt->execute([$property_id]);
    $ratings = $ratings_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get similar properties
    $similar_query = "SELECT p.*, u.name as owner_name, pt.name as property_type
                      FROM properties p
                      LEFT JOIN users u ON p.owner_id = u.id
                      LEFT JOIN property_types pt ON p.property_type_id = pt.id
                      WHERE p.status = 'approved' 
                      AND p.id != ? 
                      AND (p.property_type_id = ? OR p.location_id = ?)
                      ORDER BY p.created_at DESC LIMIT 4";
    $similar_stmt = $db->prepare($similar_query);
    $similar_stmt->execute([$property_id, $property['property_type_id'], $property['location_id']]);
    $similar_properties = $similar_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Check if user has already rated this property
    $user_rating = null;
    if (isset($_SESSION['user_id'])) {
        $user_rating_query = "SELECT * FROM property_ratings WHERE user_id = ? AND property_id = ?";
        $user_rating_stmt = $db->prepare($user_rating_query);
        $user_rating_stmt->execute([$_SESSION['user_id'], $property_id]);
        $user_rating = $user_rating_stmt->fetch(PDO::FETCH_ASSOC);
    }
    
} catch(Exception $e) {
    $error_message = "Database error: " . $e->getMessage();
}

// Handle rating submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'rate') {
    if (!isset($_SESSION['user_id'])) {
        $error_message = "You must be logged in to rate properties";
    } else {
        $rating = (int)$_POST['rating'];
        $comment = trim($_POST['comment'] ?? '');
        
        if ($rating < 1 || $rating > 5) {
            $error_message = "Rating must be between 1 and 5";
        } else {
            try {
                if ($user_rating) {
                    // Update existing rating
                    $update_query = "UPDATE property_ratings SET rating = ?, comment = ? WHERE user_id = ? AND property_id = ?";
                    $update_stmt = $db->prepare($update_query);
                    $update_stmt->execute([$rating, $comment, $_SESSION['user_id'], $property_id]);
                    $success_message = "Rating updated successfully!";
                } else {
                    // Add new rating
                    $insert_query = "INSERT INTO property_ratings (user_id, property_id, rating, comment) VALUES (?, ?, ?, ?)";
                    $insert_stmt = $db->prepare($insert_query);
                    $insert_stmt->execute([$_SESSION['user_id'], $property_id, $rating, $comment]);
                    $success_message = "Rating added successfully!";
                }
                
                // Refresh page to show updated ratings
                header("Location: property-details.php?id=$property_id");
                exit;
                
            } catch(Exception $e) {
                $error_message = "Error saving rating: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($property['title']); ?> - HomesHub</title>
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
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
            margin-bottom: 20px;
        }

        .back-link:hover {
            color: #764ba2;
        }

        .property-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .property-title {
            font-size: 2.5rem;
            color: #333;
            margin-bottom: 10px;
        }

        .property-meta {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
        }

        .property-price {
            font-size: 2rem;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 20px;
        }

        .property-images {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 15px;
            margin-bottom: 30px;
        }

        .main-image {
            border-radius: 10px;
            overflow: hidden;
            height: 400px;
        }

        .main-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .additional-images {
            display: grid;
            grid-template-rows: 1fr 1fr;
            gap: 15px;
        }

        .additional-image {
            border-radius: 10px;
            overflow: hidden;
        }

        .additional-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .property-content {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        .property-details {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .section-title {
            font-size: 1.5rem;
            color: #333;
            margin-bottom: 20px;
            border-bottom: 2px solid #e1e5e9;
            padding-bottom: 10px;
        }

        .property-description {
            margin-bottom: 30px;
            line-height: 1.8;
            color: #555;
        }

        .property-features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .sidebar {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .contact-card, .rating-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .contact-info {
            margin-bottom: 20px;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            color: #555;
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            transition: transform 0.2s;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #6c757d;
        }

        .rating-stars {
            display: flex;
            gap: 5px;
            margin-bottom: 15px;
        }

        .star {
            font-size: 1.5rem;
            color: #ddd;
            cursor: pointer;
            transition: color 0.2s;
        }

        .star.active {
            color: #ffc107;
        }

        .star:hover {
            color: #ffc107;
        }

        .rating-form textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            margin-bottom: 15px;
            resize: vertical;
        }

        .ratings-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-top: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .rating-item {
            border-bottom: 1px solid #e1e5e9;
            padding: 20px 0;
        }

        .rating-item:last-child {
            border-bottom: none;
        }

        .rating-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .rating-user {
            font-weight: 600;
            color: #333;
        }

        .rating-date {
            color: #666;
            font-size: 0.9rem;
        }

        .rating-comment {
            color: #555;
            line-height: 1.6;
        }

        .similar-properties {
            margin-top: 30px;
        }

        .similar-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .similar-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }

        .similar-card:hover {
            transform: translateY(-5px);
        }

        .similar-image {
            height: 200px;
            overflow: hidden;
        }

        .similar-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .similar-content {
            padding: 20px;
        }

        .similar-title {
            font-size: 1.2rem;
            color: #333;
            margin-bottom: 10px;
        }

        .similar-price {
            font-size: 1.3rem;
            font-weight: 700;
            color: #667eea;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        @media (max-width: 768px) {
            .property-images {
                grid-template-columns: 1fr;
            }
            
            .property-content {
                grid-template-columns: 1fr;
            }
            
            .property-title {
                font-size: 2rem;
            }
            
            .property-meta {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Properties
        </a>

        <?php if ($error_message): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>

        <div class="property-header">
            <h1 class="property-title"><?php echo htmlspecialchars($property['title']); ?></h1>
            
            <div class="property-meta">
                <div class="meta-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <span><?php echo htmlspecialchars($property['location_name']); ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-home"></i>
                    <span><?php echo htmlspecialchars($property['property_type']); ?></span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-user"></i>
                    <span><?php echo htmlspecialchars($property['owner_name']); ?></span>
                </div>
                <?php if ($property['average_rating']): ?>
                <div class="meta-item">
                    <i class="fas fa-star"></i>
                    <span><?php echo number_format($property['average_rating'], 1); ?> (<?php echo $property['ratings_count']; ?> reviews)</span>
                </div>
                <?php endif; ?>
            </div>

            <div class="property-price"><?php echo number_format($property['price']); ?> XAF</div>
        </div>

        <!-- Property Images -->
        <div class="property-images">
            <div class="main-image">
                <img src="<?php echo htmlspecialchars($property['image_url'] ?: 'assets/images/default-property.jpg'); ?>" alt="<?php echo htmlspecialchars($property['title']); ?>">
            </div>
            <?php if ($property['additional_images']): ?>
            <div class="additional-images">
                <?php 
                $additional_images = explode(',', $property['additional_images']);
                $count = 0;
                foreach ($additional_images as $image_url): 
                    if ($count >= 2) break;
                    $image_url = trim($image_url);
                    if (!empty($image_url)):
                ?>
                <div class="additional-image">
                    <img src="<?php echo htmlspecialchars($image_url); ?>" alt="Property Image">
                </div>
                <?php 
                    endif;
                    $count++;
                endforeach; 
                ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="property-content">
            <div class="property-details">
                <h2 class="section-title">Property Details</h2>
                
                <div class="property-description">
                    <?php echo nl2br(htmlspecialchars($property['description'])); ?>
                </div>

                <div class="property-features">
                    <?php if ($property['bedrooms']): ?>
                    <div class="feature-item">
                        <i class="fas fa-bed"></i>
                        <span><?php echo $property['bedrooms']; ?> Bedrooms</span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($property['bathrooms']): ?>
                    <div class="feature-item">
                        <i class="fas fa-bath"></i>
                        <span><?php echo $property['bathrooms']; ?> Bathrooms</span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($property['area_sqft']): ?>
                    <div class="feature-item">
                        <i class="fas fa-ruler-combined"></i>
                        <span><?php echo number_format($property['area_sqft']); ?> sqft</span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($property['features']): ?>
                    <?php foreach (explode(',', $property['features']) as $feature): ?>
                    <div class="feature-item">
                        <i class="fas fa-check"></i>
                        <span><?php echo htmlspecialchars(trim($feature)); ?></span>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="sidebar">
                <!-- Contact Information -->
                <div class="contact-card">
                    <h3 class="section-title">Contact Information</h3>
                    <div class="contact-info">
                        <div class="contact-item">
                            <i class="fas fa-user"></i>
                            <span><?php echo htmlspecialchars($property['owner_name']); ?></span>
                        </div>
                        <?php if ($property['owner_phone']): ?>
                        <div class="contact-item">
                            <i class="fas fa-phone"></i>
                            <span><?php echo htmlspecialchars($property['owner_phone']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ($property['owner_email']): ?>
                        <div class="contact-item">
                            <i class="fas fa-envelope"></i>
                            <span><?php echo htmlspecialchars($property['owner_email']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <a href="mailto:<?php echo htmlspecialchars($property['owner_email']); ?>" class="btn">
                        <i class="fas fa-envelope"></i> Contact Owner
                    </a>
                </div>

                <!-- Rating Section -->
                <?php if (isset($_SESSION['user_id'])): ?>
                <div class="rating-card">
                    <h3 class="section-title">Rate This Property</h3>
                    <form method="POST" class="rating-form">
                        <input type="hidden" name="action" value="rate">
                        <div class="rating-stars" id="ratingStars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star star" data-rating="<?php echo $i; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <input type="hidden" name="rating" id="selectedRating" value="<?php echo $user_rating ? $user_rating['rating'] : ''; ?>">
                        <textarea name="comment" placeholder="Share your experience (optional)" rows="4"><?php echo $user_rating ? htmlspecialchars($user_rating['comment']) : ''; ?></textarea>
                        <button type="submit" class="btn">
                            <?php echo $user_rating ? 'Update Rating' : 'Submit Rating'; ?>
                        </button>
                    </form>
                </div>
                <?php else: ?>
                <div class="rating-card">
                    <h3 class="section-title">Rate This Property</h3>
                    <p>Please <a href="#" onclick="showLoginModal()">login</a> to rate this property.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Ratings Section -->
        <?php if (!empty($ratings)): ?>
        <div class="ratings-section">
            <h2 class="section-title">Customer Reviews (<?php echo count($ratings); ?>)</h2>
            <?php foreach ($ratings as $rating): ?>
            <div class="rating-item">
                <div class="rating-header">
                    <div class="rating-user"><?php echo htmlspecialchars($rating['user_name']); ?></div>
                    <div class="rating-date"><?php echo date('M j, Y', strtotime($rating['created_at'])); ?></div>
                </div>
                <div class="rating-stars">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                    <i class="fas fa-star <?php echo $i <= $rating['rating'] ? 'active' : ''; ?>"></i>
                    <?php endfor; ?>
                </div>
                <?php if ($rating['comment']): ?>
                <div class="rating-comment"><?php echo nl2br(htmlspecialchars($rating['comment'])); ?></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Similar Properties -->
        <?php if (!empty($similar_properties)): ?>
        <div class="similar-properties">
            <h2 class="section-title">Similar Properties</h2>
            <div class="similar-grid">
                <?php foreach ($similar_properties as $similar): ?>
                <div class="similar-card">
                    <div class="similar-image">
                        <img src="<?php echo htmlspecialchars($similar['image_url'] ?: 'assets/images/default-property.jpg'); ?>" alt="<?php echo htmlspecialchars($similar['title']); ?>">
                    </div>
                    <div class="similar-content">
                        <h3 class="similar-title"><?php echo htmlspecialchars($similar['title']); ?></h3>
                        <div class="similar-price"><?php echo number_format($similar['price']); ?> XAF</div>
                        <a href="property-details.php?id=<?php echo $similar['id']; ?>" class="btn btn-secondary" style="margin-top: 10px; display: block;">
                            View Details
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Star rating functionality
        const stars = document.querySelectorAll('.star');
        const selectedRatingInput = document.getElementById('selectedRating');
        
        stars.forEach(star => {
            star.addEventListener('click', function() {
                const rating = this.dataset.rating;
                selectedRatingInput.value = rating;
                
                // Update star display
                stars.forEach((s, index) => {
                    if (index < rating) {
                        s.classList.add('active');
                    } else {
                        s.classList.remove('active');
                    }
                });
            });
            
            star.addEventListener('mouseenter', function() {
                const rating = this.dataset.rating;
                stars.forEach((s, index) => {
                    if (index < rating) {
                        s.classList.add('active');
                    } else {
                        s.classList.remove('active');
                    }
                });
            });
        });
        
        // Reset stars on mouse leave
        document.getElementById('ratingStars').addEventListener('mouseleave', function() {
            const currentRating = selectedRatingInput.value;
            stars.forEach((s, index) => {
                if (index < currentRating) {
                    s.classList.add('active');
                } else {
                    s.classList.remove('active');
                }
            });
        });
        
        // Initialize stars if user has already rated
        if (selectedRatingInput.value) {
            stars.forEach((s, index) => {
                if (index < selectedRatingInput.value) {
                    s.classList.add('active');
                }
            });
        }
        
        function showLoginModal() {
            // This would trigger the login modal from index.php
            if (typeof showLoginModal === 'function') {
                showLoginModal();
            } else {
                alert('Please login to rate properties');
            }
        }
    </script>
</body>
</html>
