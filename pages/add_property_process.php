<?php
/**
 * Add Property Process
 * Handles property creation
 */

session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $location = trim($_POST['location'] ?? '');
    $property_type_id = (int)($_POST['property_type_id'] ?? 1);
    $location_id = (int)($_POST['location_id'] ?? 1);
    $bedrooms = (int)($_POST['bedrooms'] ?? 0);
    $bathrooms = (int)($_POST['bathrooms'] ?? 0);
    $area = (float)($_POST['area'] ?? 0);

    if (empty($title) || empty($description) || $price <= 0 || empty($location)) {
        $_SESSION['error'] = 'Please fill in all required fields';
        header('Location: add_property.php');
        exit;
    }

    // Check user role
    $user_query = "SELECT role FROM users WHERE id = ?";
    $user_stmt = $db->prepare($user_query);
    $user_stmt->execute([$_SESSION['user_id']]);
    $user = $user_stmt->fetch(PDO::FETCH_ASSOC);

    $status = ($user['role'] === 'admin') ? 'approved' : 'pending';

    $query = "INSERT INTO properties (title, description, location, price, property_type_id, location_id, owner_id, bedrooms, bathrooms, area_sqft, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $db->prepare($query);
    $result = $stmt->execute([$title, $description, $location, $price, $property_type_id, $location_id, $_SESSION['user_id'], $bedrooms, $bathrooms, $area, $status]);

    if ($result) {
        $_SESSION['success'] = 'Property added successfully!';
        header('Location: manage_properties.php');
    } else {
        $_SESSION['error'] = 'Failed to add property';
        header('Location: add_property.php');
    }
} else {
    header('Location: add_property.php');
}
?>