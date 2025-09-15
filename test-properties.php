<?php
require_once 'config/database.php';

echo "<h1>Properties Test Page</h1>";

try {
    $db = $database->getConnection();
    
    // Test featured properties query
    echo "<h2>Featured Properties Query</h2>";
    $featured_query = "SELECT p.*, u.name as owner_name, pt.name as property_type 
                       FROM properties p 
                       LEFT JOIN users u ON p.owner_id = u.id 
                       LEFT JOIN property_types pt ON p.property_type_id = pt.id 
                       WHERE p.status = 'approved' AND (p.is_premium = 1 OR p.is_featured = 1) 
                       ORDER BY p.created_at DESC LIMIT 6";
    $featured_stmt = $db->prepare($featured_query);
    $featured_stmt->execute();
    $featured_properties = $featured_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Found " . count($featured_properties) . " featured properties:</p>";
    foreach ($featured_properties as $property) {
        echo "<div style='border: 1px solid #ccc; margin: 10px; padding: 10px;'>";
        echo "<h3>{$property['title']}</h3>";
        echo "<p><strong>Location:</strong> {$property['location']}</p>";
        echo "<p><strong>Price:</strong> " . number_format($property['price']) . " XAF</p>";
        echo "<p><strong>Type:</strong> " . ($property['property_type'] ?: 'Property') . "</p>";
        echo "<p><strong>Owner:</strong> " . ($property['owner_name'] ?: 'Unknown') . "</p>";
        echo "<p><strong>Premium:</strong> " . ($property['is_premium'] ? 'Yes' : 'No') . "</p>";
        echo "<p><strong>Featured:</strong> " . ($property['is_featured'] ? 'Yes' : 'No') . "</p>";
        echo "</div>";
    }
    
    // Test recent properties query
    echo "<h2>Recent Properties Query</h2>";
    $recent_query = "SELECT p.*, u.name as owner_name, pt.name as property_type 
                     FROM properties p 
                     LEFT JOIN users u ON p.owner_id = u.id 
                     LEFT JOIN property_types pt ON p.property_type_id = pt.id 
                     WHERE p.status = 'approved' 
                     ORDER BY p.created_at DESC LIMIT 8";
    $recent_stmt = $db->prepare($recent_query);
    $recent_stmt->execute();
    $recent_properties = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Found " . count($recent_properties) . " recent properties:</p>";
    foreach ($recent_properties as $property) {
        echo "<div style='border: 1px solid #ccc; margin: 10px; padding: 10px;'>";
        echo "<h3>{$property['title']}</h3>";
        echo "<p><strong>Location:</strong> {$property['location']}</p>";
        echo "<p><strong>Price:</strong> " . number_format($property['price']) . " XAF</p>";
        echo "<p><strong>Type:</strong> " . ($property['property_type'] ?: 'Property') . "</p>";
        echo "<p><strong>Owner:</strong> " . ($property['owner_name'] ?: 'Unknown') . "</p>";
        echo "</div>";
    }
    
    echo "<h2>Database Tables Check</h2>";
    
    // Check property_types table
    $types_query = "SELECT * FROM property_types";
    $types_stmt = $db->prepare($types_query);
    $types_stmt->execute();
    $types = $types_stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<p><strong>Property Types:</strong> " . count($types) . " found</p>";
    foreach ($types as $type) {
        echo "<span style='margin-right: 10px;'>{$type['name']}</span>";
    }
    
    echo "<br><br>";
    
    // Check locations table
    $locations_query = "SELECT * FROM locations";
    $locations_stmt = $db->prepare($locations_query);
    $locations_stmt->execute();
    $locations = $locations_stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<p><strong>Locations:</strong> " . count($locations) . " found</p>";
    foreach ($locations as $location) {
        echo "<span style='margin-right: 10px;'>{$location['name']}</span>";
    }
    
    echo "<br><br>";
    echo "<p><a href='index.php'>Go to Homepage</a></p>";
    
} catch(Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
