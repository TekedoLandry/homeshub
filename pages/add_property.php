<?php
/**
 * Add Property Page
 * Form to add a new property
 */

session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Fetch property types
$types_query = "SELECT id, name FROM property_types ORDER BY name";
$types_stmt = $db->prepare($types_query);
$types_stmt->execute();
$property_types = $types_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch locations
$locations_query = "SELECT id, name FROM locations ORDER BY name";
$locations_stmt = $db->prepare($locations_query);
$locations_stmt->execute();
$locations = $locations_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Property - HomesHub</title>
    <style>
        /* Internal CSS for responsive design */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f8f9fa; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        button { width: 100%; padding: 10px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #0056b3; }
        /* Responsive */
        @media (max-width: 480px) { .container { padding: 15px; } }
    </style>
</head>
<body>
    <div class="container">
        <h2>Add New Property</h2>
        <form action="add_property_process.php" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="title">Title</label>
                <input type="text" id="title" name="title" required>
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="4" required></textarea>
            </div>
            <div class="form-group">
                <label for="price">Price (XAF)</label>
                <input type="number" id="price" name="price" required>
            </div>
            <div class="form-group">
                <label for="location">Location</label>
                <input type="text" id="location" name="location" required>
            </div>
            <div class="form-group">
                <label for="bedrooms">Bedrooms</label>
                <input type="number" id="bedrooms" name="bedrooms">
            </div>
            <div class="form-group">
                <label for="bathrooms">Bathrooms</label>
                <input type="number" id="bathrooms" name="bathrooms">
            </div>
            <div class="form-group">
                <label for="area">Area (sqm)</label>
                <input type="number" step="0.01" id="area" name="area">
            </div>
            <div class="form-group">
                <label for="property_type_id">Property Type</label>
                <select id="property_type_id" name="property_type_id" required>
                    <option value="">Select Property Type</option>
                    <?php foreach ($property_types as $type): ?>
                        <option value="<?php echo $type['id']; ?>"><?php echo htmlspecialchars($type['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="location_id">Location</label>
                <select id="location_id" name="location_id" required>
                    <option value="">Select Location</option>
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?php echo $loc['id']; ?>"><?php echo htmlspecialchars($loc['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="images">Images</label>
                <input type="file" id="images" name="images[]" multiple accept="image/*">
            </div>
            <button type="submit">Add Property</button>
        </form>
    </div>
</body>
</html>