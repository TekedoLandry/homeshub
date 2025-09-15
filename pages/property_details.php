<?php
/**
 * Property Details Page
 * Shows property details, allows favorite, rate, contact
 */

session_start();
require_once '../includes/config.php';
require_once '../models/Property.php';
require_once '../models/Favorite.php';
require_once '../models/Rating.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    redirect('../index.php');
}

$conn = getDBConnection();
$propertyModel = new Property($conn);
$property = $propertyModel->findById($id);
if (!$property) {
    redirect('../index.php');
}

$favoriteModel = new Favorite($conn);
$ratingModel = new Rating($conn);
$isFavorite = isLoggedIn() ? $favoriteModel->isFavorite($_SESSION['user_id'], $id) : false;
$averageRating = $ratingModel->getAverage($id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($property['title']); ?> - HomesHub</title>
    <style>
        /* Internal CSS */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f8f9fa; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .images { display: flex; flex-wrap: wrap; gap: 10px; }
        .image { width: 200px; height: 150px; object-fit: cover; border-radius: 4px; }
        .details { margin-top: 20px; }
        .actions { margin-top: 20px; }
        .btn { padding: 10px 20px; margin-right: 10px; text-decoration: none; border-radius: 4px; color: white; }
        .btn-favorite { background: #ffc107; color: black; }
        .btn-rate { background: #28a745; }
        .btn-contact { background: #007bff; }
    </style>
</head>
<body>
    <div class="container">
        <h1><?php echo htmlspecialchars($property['title']); ?></h1>
        <div class="images">
            <?php if (!empty($property['images'])): ?>
                <?php foreach ($property['images'] as $image): ?>
                    <img src="<?php echo $image; ?>" alt="Property" class="image">
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="details">
            <p><strong>Description:</strong> <?php echo htmlspecialchars($property['description']); ?></p>
            <p><strong>Price:</strong> <?php echo formatCurrency($property['price']); ?></p>
            <p><strong>Location:</strong> <?php echo htmlspecialchars($property['location']); ?></p>
            <p><strong>Rating:</strong> <?php echo number_format($averageRating['avg_rating'] ?? 0, 1); ?> (<?php echo $averageRating['total_ratings'] ?? 0; ?> reviews)</p>
        </div>
        <?php if (isLoggedIn()): ?>
            <div class="actions">
                <a href="toggle_favorite.php?id=<?php echo $id; ?>" class="btn btn-favorite"><?php echo $isFavorite ? 'Remove Favorite' : 'Add to Favorites'; ?></a>
                <a href="rate_property.php?id=<?php echo $id; ?>" class="btn btn-rate">Rate Property</a>
                <a href="contact_owner.php?id=<?php echo $id; ?>" class="btn btn-contact">Contact Owner</a>
            </div>
        <?php else: ?>
            <p><a href="login.php">Login</a> to favorite, rate, or contact.</p>
        <?php endif; ?>
    </div>
</body>
</html>