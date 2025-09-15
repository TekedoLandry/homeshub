<?php
/**
 * Contact Owner Page
 * Sends notification to property owner
 */

session_start();
require_once '../includes/config.php';
require_once '../models/Property.php';

requireLogin();

$id = $_GET['id'] ?? null;
$property = null;
if ($id) {
    $conn = getDBConnection();
    $propertyModel = new Property($conn);
    $property = $propertyModel->findById($id);
}

if (!$property) {
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = sanitizeInput($_POST['message']);
    // Send notification to owner
    $conn = getDBConnection();
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, 'info')");
    $stmt->bind_param("is", $property['user_id'], $message);
    $stmt->execute();
    $_SESSION['success'] = 'Message sent to owner';
    redirect('property_details.php?id=' . $id);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Owner - HomesHub</title>
    <style>
        /* Internal CSS */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f8f9fa; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; margin-bottom: 20px; }
        textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        .btn { display: block; width: 100%; padding: 10px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Contact Owner for <?php echo htmlspecialchars($property['title']); ?></h2>
        <form method="POST">
            <textarea name="message" rows="5" placeholder="Your message..." required></textarea>
            <button type="submit" class="btn">Send Message</button>
        </form>
    </div>
</body>
</html>