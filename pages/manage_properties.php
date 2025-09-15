<?php
/**
 * Manage Properties Page
 * Allows owners to view, edit, delete, mark unavailable their properties
 */

session_start();
require_once '../includes/config.php';
require_once '../models/Property.php';

requireLogin();
if (!hasRole('owner')) {
    redirect('dashboard.php');
}

$conn = getDBConnection();
$propertyModel = new Property($conn);
$properties = $propertyModel->getByUser($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Properties - HomesHub</title>
    <style>
        /* Internal CSS */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f8f9fa; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; margin-bottom: 20px; }
        .property { border: 1px solid #ddd; padding: 15px; margin-bottom: 10px; border-radius: 4px; }
        .actions { margin-top: 10px; }
        .btn { padding: 5px 10px; margin-right: 5px; text-decoration: none; border-radius: 4px; color: white; }
        .btn-edit { background: #28a745; }
        .btn-delete { background: #dc3545; }
        .btn-toggle { background: #ffc107; color: black; }
        .btn-add { background: #007bff; display: inline-block; padding: 10px 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Manage My Properties</h2>
        <a href="add_property.php" class="btn btn-add">Add New Property</a>
        <?php if (!empty($properties)): ?>
            <?php foreach ($properties as $property): ?>
                <div class="property">
                    <h3><?php echo htmlspecialchars($property['title']); ?></h3>
                    <p><?php echo htmlspecialchars($property['description']); ?></p>
                    <p>Price: <?php echo formatCurrency($property['price']); ?> | Status: <?php echo $property['status']; ?></p>
                    <div class="actions">
                        <a href="edit_property.php?id=<?php echo $property['id']; ?>" class="btn btn-edit">Edit</a>
                        <a href="delete_property.php?id=<?php echo $property['id']; ?>" class="btn btn-delete" onclick="return confirm('Delete this property?')">Delete</a>
                        <a href="toggle_status.php?id=<?php echo $property['id']; ?>" class="btn btn-toggle">Mark <?php echo $property['status'] === 'available' ? 'Unavailable' : 'Available'; ?></a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No properties found. <a href="add_property.php">Add one</a></p>
        <?php endif; ?>
    </div>
</body>
</html>