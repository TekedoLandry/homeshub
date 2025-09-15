<?php
/**
 * Search Results Page
 * Displays properties matching the search query
 */

session_start();
require_once '../config/database.php';

$query = trim($_GET['q'] ?? '');
$location = trim($_GET['location'] ?? '');
$property_type = trim($_GET['property_type'] ?? '');
$min_price = (float)($_GET['min_price'] ?? 0);
$max_price = (float)($_GET['max_price'] ?? 0);

$database = new Database();
$db = $database->getConnection();

$sql = "SELECT p.*, pt.name as property_type_name, l.name as location_name FROM properties p
        LEFT JOIN property_types pt ON p.property_type_id = pt.id
        LEFT JOIN locations l ON p.location_id = l.id
        WHERE p.status = 'approved'";

$params = [];
$types = '';

if (!empty($query)) {
    $sql .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $search = "%$query%";
    $params[] = $search;
    $params[] = $search;
    $types .= 'ss';
}

if (!empty($location)) {
    $sql .= " AND l.name LIKE ?";
    $params[] = "%$location%";
    $types .= 's';
}

if (!empty($property_type)) {
    $sql .= " AND pt.name = ?";
    $params[] = $property_type;
    $types .= 's';
}

if ($min_price > 0) {
    $sql .= " AND p.price >= ?";
    $params[] = $min_price;
    $types .= 'd';
}

if ($max_price > 0) {
    $sql .= " AND p.price <= ?";
    $params[] = $max_price;
    $types .= 'd';
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $db->prepare($sql);
if (!empty($params)) {
    $stmt->execute($params);
} else {
    $stmt->execute();
}
$properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - HomesHub</title>
    <style>
        /* Internal CSS */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f8f9fa; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        h2 { text-align: center; margin-bottom: 20px; }
        .property { background: white; border: 1px solid #ddd; margin-bottom: 20px; border-radius: 8px; overflow: hidden; display: flex; }
        .property img { width: 200px; height: 150px; object-fit: cover; }
        .property-details { padding: 15px; flex: 1; }
        .property h3 { margin-bottom: 10px; }
        .property p { margin-bottom: 5px; }
        .btn { padding: 8px 16px; background: #007bff; color: white; text-decoration: none; border-radius: 4px; }
        .btn:hover { background: #0056b3; }
        .no-results { text-align: center; padding: 50px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Search Results</h2>
        <?php if (!empty($properties)): ?>
            <?php foreach ($properties as $property): ?>
                <div class="property">
                    <img src="<?php echo $property['image_url'] ?: 'https://via.placeholder.com/200x150'; ?>" alt="Property">
                    <div class="property-details">
                        <h3><?php echo htmlspecialchars($property['title']); ?></h3>
                        <p><?php echo htmlspecialchars(substr($property['description'], 0, 100)); ?>...</p>
                        <p><strong>Location:</strong> <?php echo htmlspecialchars($property['location_name'] ?: $property['location']); ?></p>
                        <p><strong>Type:</strong> <?php echo htmlspecialchars($property['property_type_name'] ?: $property['property_type']); ?></p>
                        <p><strong>Price:</strong> <?php echo number_format($property['price']); ?> XAF</p>
                        <a href="property_details.php?id=<?php echo $property['id']; ?>" class="btn">View Details</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-results">
                <h3>No properties found matching your search.</h3>
                <p>Try adjusting your search criteria.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>