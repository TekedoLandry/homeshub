<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../config/database.php';

class Properties {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Create new property
    public function createProperty($data) {
        try {
            if (!isset($_SESSION['user_id'])) {
                return ["success" => false, "message" => "Not logged in"];
            }
            
            $owner_id = $_SESSION['user_id'];
            
            // Check user role and permissions
            $user_query = "SELECT role, subscription_status, subscription_expires FROM users WHERE id = ?";
            $user_stmt = $this->conn->prepare($user_query);
            $user_stmt->execute([$owner_id]);
            $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
            
            // Allow property owners and admins to create properties
            $can_list = false;
            if ($user['role'] === 'admin' || $user['role'] === 'property_owner') {
                $can_list = true;
            } elseif ($user['subscription_status'] === 'gold') {
                $can_list = true;
            } elseif ($user['subscription_status'] === 'bronze') {
                // Check property count for bronze users
                $count_query = "SELECT COUNT(*) as count FROM properties WHERE owner_id = ?";
                $count_stmt = $this->conn->prepare($count_query);
                $count_stmt->execute([$owner_id]);
                $count = $count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                $can_list = $count < 10;
            }
            
            if (!$can_list) {
                return ["success" => false, "message" => "You need a subscription to list properties. Bronze plan allows 10 listings, Gold plan allows unlimited."];
            }
            
            // Set status based on user role
            $status = $user['role'] === 'admin' ? 'approved' : 'pending';
            $payment_status = $user['role'] === 'admin' ? 'paid' : 'pending';
            
            $query = "INSERT INTO properties (title, description, location, price, property_type_id, location_id, owner_id, bedrooms, bathrooms, area_sqft, features, image_url, additional_images, badge, status, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                $data['title'],
                $data['description'],
                $data['location'],
                $data['price'],
                $data['property_type_id'],
                $data['location_id'],
                $owner_id,
                $data['bedrooms'] ?? null,
                $data['bathrooms'] ?? null,
                $data['area_sqft'] ?? null,
                $data['features'] ?? null,
                $data['image_url'] ?? null,
                $data['additional_images'] ?? null,
                $data['badge'] ?? 'For Sale',
                $status,
                $payment_status
            ]);
            
            $property_id = $this->conn->lastInsertId();
            
            // Add amenities if provided
            if (isset($data['amenities']) && is_array($data['amenities'])) {
                foreach ($data['amenities'] as $amenity_id) {
                    $amenity_query = "INSERT INTO property_amenities (property_id, amenity_id) VALUES (?, ?)";
                    $amenity_stmt = $this->conn->prepare($amenity_query);
                    $amenity_stmt->execute([$property_id, $amenity_id]);
                }
            }
            
            return [
                "success" => true,
                "message" => "Property created successfully" . ($status === 'pending' ? " and is pending approval" : ""),
                "property_id" => $property_id,
                "status" => $status
            ];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Property creation failed: " . $e->getMessage()];
        }
    }
    
    // Get properties with filters
    public function getProperties($filters = []) {
        try {
            $where_conditions = ["p.status = 'approved'"];
            $params = [];
            
            if (isset($filters['keyword']) && !empty($filters['keyword'])) {
                $where_conditions[] = "(p.title LIKE ? OR p.description LIKE ? OR p.location LIKE ?)";
                $keyword = '%' . $filters['keyword'] . '%';
                $params[] = $keyword;
                $params[] = $keyword;
                $params[] = $keyword;
            }
            
            if (isset($filters['property_type_id']) && !empty($filters['property_type_id'])) {
                $where_conditions[] = "p.property_type_id = ?";
                $params[] = $filters['property_type_id'];
            }
            
            if (isset($filters['location_id']) && !empty($filters['location_id'])) {
                $where_conditions[] = "p.location_id = ?";
                $params[] = $filters['location_id'];
            }
            
            if (isset($filters['min_price']) && !empty($filters['min_price'])) {
                $where_conditions[] = "p.price >= ?";
                $params[] = $filters['min_price'];
            }
            
            if (isset($filters['max_price']) && !empty($filters['max_price'])) {
                $where_conditions[] = "p.price <= ?";
                $params[] = $filters['max_price'];
            }
            
            if (isset($filters['bedrooms']) && !empty($filters['bedrooms'])) {
                $where_conditions[] = "p.bedrooms >= ?";
                $params[] = $filters['bedrooms'];
            }
            
            if (isset($filters['bathrooms']) && !empty($filters['bathrooms'])) {
                $where_conditions[] = "p.bathrooms >= ?";
                $params[] = $filters['bathrooms'];
            }
            
            $where_clause = implode(' AND ', $where_conditions);
            
            $query = "SELECT p.*, u.name as owner_name, pt.name as property_type, l.name as location_name,
                             (SELECT COUNT(*) FROM property_favorites WHERE property_id = p.id) as favorites_count,
                             (SELECT AVG(rating) FROM property_ratings WHERE property_id = p.id) as average_rating
                      FROM properties p
                      LEFT JOIN users u ON p.owner_id = u.id
                      LEFT JOIN property_types pt ON p.property_type_id = pt.id
                      LEFT JOIN locations l ON p.location_id = l.id
                      WHERE $where_clause
                      ORDER BY p.is_featured DESC, p.created_at DESC";
            
            if (isset($filters['limit'])) {
                $query .= " LIMIT " . (int)$filters['limit'];
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute($params);
            
            $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Add favorite status for logged in users
            if (isset($_SESSION['user_id'])) {
                foreach ($properties as &$property) {
                    $favorite_query = "SELECT id FROM property_favorites WHERE user_id = ? AND property_id = ?";
                    $favorite_stmt = $this->conn->prepare($favorite_query);
                    $favorite_stmt->execute([$_SESSION['user_id'], $property['id']]);
                    $property['is_favorite'] = $favorite_stmt->rowCount() > 0;
                }
            }
            
            return ["success" => true, "properties" => $properties];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Get property by ID
    public function getPropertyById($property_id) {
        try {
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
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$property_id]);
            
            if ($stmt->rowCount() > 0) {
                $property = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Get amenities
                $amenities_query = "SELECT a.* FROM amenities a
                                   JOIN property_amenities pa ON a.id = pa.amenity_id
                                   WHERE pa.property_id = ?";
                $amenities_stmt = $this->conn->prepare($amenities_query);
                $amenities_stmt->execute([$property_id]);
                $property['amenities'] = $amenities_stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Get ratings
                $ratings_query = "SELECT pr.*, u.name as user_name FROM property_ratings pr
                                 LEFT JOIN users u ON pr.user_id = u.id
                                 WHERE pr.property_id = ?
                                 ORDER BY pr.created_at DESC LIMIT 10";
                $ratings_stmt = $this->conn->prepare($ratings_query);
                $ratings_stmt->execute([$property_id]);
                $property['ratings'] = $ratings_stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Check if user has favorited this property
                if (isset($_SESSION['user_id'])) {
                    $favorite_query = "SELECT id FROM property_favorites WHERE user_id = ? AND property_id = ?";
                    $favorite_stmt = $this->conn->prepare($favorite_query);
                    $favorite_stmt->execute([$_SESSION['user_id'], $property_id]);
                    $property['is_favorite'] = $favorite_stmt->rowCount() > 0;
                }
                
                // Increment view count
                $this->incrementViewCount($property_id);
                
                return ["success" => true, "property" => $property];
            } else {
                return ["success" => false, "message" => "Property not found"];
            }
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Toggle favorite
    public function toggleFavorite($property_id) {
        try {
            if (!isset($_SESSION['user_id'])) {
                return ["success" => false, "message" => "Not logged in"];
            }
            
            $user_id = $_SESSION['user_id'];
            
            // Check if already favorited
            $check_query = "SELECT id FROM property_favorites WHERE user_id = ? AND property_id = ?";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->execute([$user_id, $property_id]);
            
            if ($check_stmt->rowCount() > 0) {
                // Remove from favorites
                $delete_query = "DELETE FROM property_favorites WHERE user_id = ? AND property_id = ?";
                $delete_stmt = $this->conn->prepare($delete_query);
                $delete_stmt->execute([$user_id, $property_id]);
                
                return ["success" => true, "message" => "Removed from favorites", "is_favorite" => false];
            } else {
                // Add to favorites
                $insert_query = "INSERT INTO property_favorites (user_id, property_id) VALUES (?, ?)";
                $insert_stmt = $this->conn->prepare($insert_query);
                $insert_stmt->execute([$user_id, $property_id]);
                
                return ["success" => true, "message" => "Added to favorites", "is_favorite" => true];
            }
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Rate property
    public function rateProperty($property_id, $rating, $comment = null) {
        try {
            if (!isset($_SESSION['user_id'])) {
                return ["success" => false, "message" => "Not logged in"];
            }
            
            if ($rating < 1 || $rating > 5) {
                return ["success" => false, "message" => "Rating must be between 1 and 5"];
            }
            
            $user_id = $_SESSION['user_id'];
            
            // Check if already rated
            $check_query = "SELECT id FROM property_ratings WHERE user_id = ? AND property_id = ?";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->execute([$user_id, $property_id]);
            
            if ($check_stmt->rowCount() > 0) {
                // Update existing rating
                $update_query = "UPDATE property_ratings SET rating = ?, comment = ? WHERE user_id = ? AND property_id = ?";
                $update_stmt = $this->conn->prepare($update_query);
                $update_stmt->execute([$rating, $comment, $user_id, $property_id]);
                
                return ["success" => true, "message" => "Rating updated successfully"];
            } else {
                // Add new rating
                $insert_query = "INSERT INTO property_ratings (user_id, property_id, rating, comment) VALUES (?, ?, ?, ?)";
                $insert_stmt = $this->conn->prepare($insert_query);
                $insert_stmt->execute([$user_id, $property_id, $rating, $comment]);
                
                return ["success" => true, "message" => "Rating added successfully"];
            }
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Request contact
    public function requestContact($property_id, $message, $contact_phone = null, $contact_email = null) {
        try {
            if (!isset($_SESSION['user_id'])) {
                return ["success" => false, "message" => "Not logged in"];
            }
            
            $requester_id = $_SESSION['user_id'];
            
            // Get property owner
            $property_query = "SELECT owner_id FROM properties WHERE id = ? AND status = 'approved'";
            $property_stmt = $this->conn->prepare($property_query);
            $property_stmt->execute([$property_id]);
            
            if ($property_stmt->rowCount() == 0) {
                return ["success" => false, "message" => "Property not found"];
            }
            
            $property = $property_stmt->fetch(PDO::FETCH_ASSOC);
            $owner_id = $property['owner_id'];
            
            // Check if already requested
            $check_query = "SELECT id FROM contact_requests WHERE requester_id = ? AND property_id = ?";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->execute([$requester_id, $property_id]);
            
            if ($check_stmt->rowCount() > 0) {
                return ["success" => false, "message" => "Contact request already sent"];
            }
            
            // Create contact request
            $insert_query = "INSERT INTO contact_requests (requester_id, property_id, owner_id, message, contact_phone, contact_email) VALUES (?, ?, ?, ?, ?, ?)";
            $insert_stmt = $this->conn->prepare($insert_query);
            $insert_stmt->execute([$requester_id, $property_id, $owner_id, $message, $contact_phone, $contact_email]);
            
            return ["success" => true, "message" => "Contact request sent successfully. Payment required to unlock contact information."];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Get user's properties
    public function getUserProperties($user_id = null) {
        try {
            if (!$user_id && !isset($_SESSION['user_id'])) {
                return ["success" => false, "message" => "Not logged in"];
            }
            
            $owner_id = $user_id ?: $_SESSION['user_id'];
            
            $query = "SELECT p.*, pt.name as property_type, l.name as location_name,
                             (SELECT COUNT(*) FROM property_favorites WHERE property_id = p.id) as favorites_count,
                             (SELECT COUNT(*) FROM property_ratings WHERE property_id = p.id) as ratings_count
                      FROM properties p
                      LEFT JOIN property_types pt ON p.property_type_id = pt.id
                      LEFT JOIN locations l ON p.location_id = l.id
                      WHERE p.owner_id = ?
                      ORDER BY p.created_at DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$owner_id]);
            
            return ["success" => true, "properties" => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Update property status
    public function updatePropertyStatus($property_id, $status) {
        try {
            if (!isset($_SESSION['user_id'])) {
                return ["success" => false, "message" => "Not logged in"];
            }
            
            $user_id = $_SESSION['user_id'];
            
            // Check if user owns the property or is admin
            $check_query = "SELECT id FROM properties WHERE id = ? AND (owner_id = ? OR ? IN (SELECT id FROM users WHERE role = 'admin'))";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->execute([$property_id, $user_id, $user_id]);
            
            if ($check_stmt->rowCount() == 0) {
                return ["success" => false, "message" => "Not authorized"];
            }
            
            $update_query = "UPDATE properties SET status = ? WHERE id = ?";
            $update_stmt = $this->conn->prepare($update_query);
            $update_stmt->execute([$status, $property_id]);
            
            return ["success" => true, "message" => "Property status updated successfully"];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Get similar properties
    public function getSimilarProperties($property_id, $limit = 4) {
        try {
            // Get current property details
            $property_query = "SELECT property_type_id, location_id, price FROM properties WHERE id = ?";
            $property_stmt = $this->conn->prepare($property_query);
            $property_stmt->execute([$property_id]);
            
            if ($property_stmt->rowCount() == 0) {
                return ["success" => false, "message" => "Property not found"];
            }
            
            $property = $property_stmt->fetch(PDO::FETCH_ASSOC);
            
            // Find similar properties
            $query = "SELECT p.*, u.name as owner_name, pt.name as property_type, l.name as location_name
                      FROM properties p
                      LEFT JOIN users u ON p.owner_id = u.id
                      LEFT JOIN property_types pt ON p.property_type_id = pt.id
                      LEFT JOIN locations l ON p.location_id = l.id
                      WHERE p.status = 'approved' AND p.id != ?
                      AND (p.property_type_id = ? OR p.location_id = ? OR ABS(p.price - ?) <= ?)
                      ORDER BY p.created_at DESC LIMIT ?";
            
            $price_range = $property['price'] * 0.3; // 30% price range
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$property_id, $property['property_type_id'], $property['location_id'], $property['price'], $price_range, $limit]);
            
            return ["success" => true, "properties" => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Increment view count
    private function incrementViewCount($property_id) {
        try {
            $query = "UPDATE properties SET views_count = views_count + 1 WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$property_id]);
        } catch(Exception $e) {
            // Silently fail view count increment
        }
    }
}

// Handle API requests
$properties = new Properties($db);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch($method) {
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        switch($action) {
            case 'create':
                $result = $properties->createProperty($data);
                echo json_encode($result);
                break;
                
            case 'toggle_favorite':
                $result = $properties->toggleFavorite($data['property_id'] ?? 0);
                echo json_encode($result);
                break;
                
            case 'rate':
                $result = $properties->rateProperty(
                    $data['property_id'] ?? 0,
                    $data['rating'] ?? 0,
                    $data['comment'] ?? null
                );
                echo json_encode($result);
                break;
                
            case 'request_contact':
                $result = $properties->requestContact(
                    $data['property_id'] ?? 0,
                    $data['message'] ?? '',
                    $data['contact_phone'] ?? null,
                    $data['contact_email'] ?? null
                );
                echo json_encode($result);
                break;
                
            case 'update_status':
                $result = $properties->updatePropertyStatus(
                    $data['property_id'] ?? 0,
                    $data['status'] ?? ''
                );
                echo json_encode($result);
                break;
                
            default:
                echo json_encode(["success" => false, "message" => "Invalid action"]);
        }
        break;
        
    case 'GET':
        switch($action) {
            case 'list':
                $filters = $_GET;
                unset($filters['action']);
                $result = $properties->getProperties($filters);
                echo json_encode($result);
                break;
                
            case 'get':
                $property_id = $_GET['id'] ?? 0;
                $result = $properties->getPropertyById($property_id);
                echo json_encode($result);
                break;
                
            case 'user_properties':
                $user_id = $_GET['user_id'] ?? null;
                $result = $properties->getUserProperties($user_id);
                echo json_encode($result);
                break;
                
            case 'similar':
                $property_id = $_GET['property_id'] ?? 0;
                $limit = $_GET['limit'] ?? 4;
                $result = $properties->getSimilarProperties($property_id, $limit);
                echo json_encode($result);
                break;
                
            default:
                echo json_encode(["success" => false, "message" => "Invalid action"]);
        }
        break;
        
    default:
        echo json_encode(["success" => false, "message" => "Method not allowed"]);
}
?> 