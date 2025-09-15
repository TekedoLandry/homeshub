<?php
/**
 * Rate Property Page
 * Allows customers to rate properties
 */

session_start();
require_once '../includes/config.php';
require_once '../models/Rating.php';

requireLogin();

$id = $_GET['id'] ?? null;
if (!$id || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('property_details.php?id=' . $id);
}

$rating = (int)$_POST['rating'];
$comment = sanitizeInput($_POST['comment']);

$conn = getDBConnection();
$ratingModel = new Rating($conn);
$ratingModel->rate($_SESSION['user_id'], $id, $rating, $comment);

$_SESSION['success'] = 'Rating submitted';
redirect('property_details.php?id=' . $id);
?>