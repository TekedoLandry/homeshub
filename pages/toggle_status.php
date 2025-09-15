<?php
/**
 * Toggle Property Status
 * Marks property as available or unavailable
 */

require_once '../includes/config.php';
require_once '../controllers/PropertyController.php';

requireLogin();
if (!hasRole('owner')) {
    redirect('dashboard.php');
}

if (isset($_GET['id'])) {
    $controller = new PropertyController(getDBConnection());
    $property = $controller->propertyModel->findById($_GET['id']);
    if ($property && $property['user_id'] == $_SESSION['user_id']) {
        $new_status = $property['status'] === 'available' ? 'unavailable' : 'available';
        $controller->propertyModel->update($_GET['id'], ['status' => $new_status]);
        $_SESSION['success'] = 'Property status updated';
    }
}
redirect('manage_properties.php');
?>