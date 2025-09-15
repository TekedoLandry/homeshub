<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../config/database.php';

class Auth {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // User registration
    public function register($name, $email, $password, $role, $phone = null, $address = null) {
        try {
            // Check if user already exists
            $check_query = "SELECT id FROM users WHERE email = ?";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->execute([$email]);
            
            if ($check_stmt->rowCount() > 0) {
                return ["success" => false, "message" => "User with this email already exists"];
            }
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new user
            $query = "INSERT INTO users (name, email, password, role, phone, address) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$name, $email, $hashed_password, $role, $phone, $address]);
            
            $user_id = $this->conn->lastInsertId();
            
            // Create notification for new user
            $this->createNotification($user_id, "Welcome to HomesHub!", "Thank you for joining HomesHub. Start exploring properties or list your own!", "success");
            
            return [
                "success" => true,
                "message" => "Registration successful",
                "user_id" => $user_id
            ];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Registration failed: " . $e->getMessage()];
        }
    }
    
    // User login
    public function login($email, $password) {
        try {
            $query = "SELECT id, name, email, password, role, phone, address, subscription_status, subscription_expires, is_verified FROM users WHERE email = ? AND status = 'active'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (password_verify($password, $user['password'])) {
                    // Remove password from response
                    unset($user['password']);
                    
                    // Start session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['role'];
                    
                    return [
                        "success" => true,
                        "message" => "Login successful",
                        "user" => $user
                    ];
                } else {
                    return ["success" => false, "message" => "Invalid password"];
                }
            } else {
                return ["success" => false, "message" => "User not found or account suspended"];
            }
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Login failed: " . $e->getMessage()];
        }
    }
    
    // User logout
    public function logout() {
        session_destroy();
        return ["success" => true, "message" => "Logout successful"];
    }
    
    // Get current user
    public function getCurrentUser() {
        if (!isset($_SESSION['user_id'])) {
            return ["success" => false, "message" => "Not logged in"];
        }
        
        return $this->getUserById($_SESSION['user_id']);
    }
    
    // Get user by ID
    public function getUserById($user_id) {
        try {
            $query = "SELECT id, name, email, role, phone, address, subscription_status, subscription_expires, is_verified, created_at FROM users WHERE id = ? AND status = 'active'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$user_id]);
            
            if ($stmt->rowCount() > 0) {
                return [
                    "success" => true,
                    "user" => $stmt->fetch(PDO::FETCH_ASSOC)
                ];
            } else {
                return ["success" => false, "message" => "User not found"];
            }
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Update user profile
    public function updateProfile($user_id, $name, $phone, $address) {
        try {
            $query = "UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$name, $phone, $address, $user_id]);
            
            return ["success" => true, "message" => "Profile updated successfully"];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Update failed: " . $e->getMessage()];
        }
    }
    
    // Change password
    public function changePassword($user_id, $current_password, $new_password) {
        try {
            // Verify current password
            $query = "SELECT password FROM users WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$user_id]);
            
            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (password_verify($current_password, $user['password'])) {
                    // Hash new password
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    
                    // Update password
                    $update_query = "UPDATE users SET password = ? WHERE id = ?";
                    $update_stmt = $this->conn->prepare($update_query);
                    $update_stmt->execute([$hashed_password, $user_id]);
                    
                    return ["success" => true, "message" => "Password changed successfully"];
                } else {
                    return ["success" => false, "message" => "Current password is incorrect"];
                }
            } else {
                return ["success" => false, "message" => "User not found"];
            }
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Password change failed: " . $e->getMessage()];
        }
    }
    
    // Get user statistics
    public function getUserStats($user_id) {
        try {
            $stats = [];
            
            // Get property count
            $property_query = "SELECT COUNT(*) as count FROM properties WHERE owner_id = ?";
            $property_stmt = $this->conn->prepare($property_query);
            $property_stmt->execute([$user_id]);
            $stats['properties'] = $property_stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Get favorites count
            $favorites_query = "SELECT COUNT(*) as count FROM property_favorites WHERE user_id = ?";
            $favorites_stmt = $this->conn->prepare($favorites_query);
            $favorites_stmt->execute([$user_id]);
            $stats['favorites'] = $favorites_stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            // Get unread notifications count
            $notifications_query = "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0";
            $notifications_stmt = $this->conn->prepare($notifications_query);
            $notifications_stmt->execute([$user_id]);
            $stats['unread_notifications'] = $notifications_stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            return ["success" => true, "stats" => $stats];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Create notification
    private function createNotification($user_id, $title, $message, $type = 'info') {
        try {
            $query = "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$user_id, $title, $message, $type]);
        } catch(Exception $e) {
            // Silently fail notification creation
        }
    }
}

// Handle API requests
$auth = new Auth($db);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch($method) {
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        switch($action) {
            case 'register':
                $result = $auth->register(
                    $data['name'] ?? '',
                    $data['email'] ?? '',
                    $data['password'] ?? '',
                    $data['role'] ?? 'customer',
                    $data['phone'] ?? null,
                    $data['address'] ?? null
                );
                echo json_encode($result);
                break;
                
            case 'login':
                $result = $auth->login($data['email'] ?? '', $data['password'] ?? '');
                echo json_encode($result);
                break;
                
            case 'logout':
                $result = $auth->logout();
                echo json_encode($result);
                break;
                
            case 'update_profile':
                if (!isset($_SESSION['user_id'])) {
                    echo json_encode(["success" => false, "message" => "Not logged in"]);
                    break;
                }
                $result = $auth->updateProfile(
                    $_SESSION['user_id'],
                    $data['name'] ?? '',
                    $data['phone'] ?? '',
                    $data['address'] ?? ''
                );
                echo json_encode($result);
                break;
                
            case 'change_password':
                if (!isset($_SESSION['user_id'])) {
                    echo json_encode(["success" => false, "message" => "Not logged in"]);
                    break;
                }
                $result = $auth->changePassword(
                    $_SESSION['user_id'],
                    $data['current_password'] ?? '',
                    $data['new_password'] ?? ''
                );
                echo json_encode($result);
                break;
                
            default:
                echo json_encode(["success" => false, "message" => "Invalid action"]);
        }
        break;
        
    case 'GET':
        switch($action) {
            case 'current_user':
                $result = $auth->getCurrentUser();
                echo json_encode($result);
                break;
                
            case 'user_stats':
                if (!isset($_SESSION['user_id'])) {
                    echo json_encode(["success" => false, "message" => "Not logged in"]);
                    break;
                }
                $result = $auth->getUserStats($_SESSION['user_id']);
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