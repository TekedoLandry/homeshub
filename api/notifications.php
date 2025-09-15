<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../config/database.php';

class Notifications {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Create notification
    public function createNotification($data) {
        try {
            $query = "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                $data['user_id'],
                $data['title'],
                $data['message'],
                $data['type'] ?? 'info'
            ]);
            
            return ["success" => true, "message" => "Notification created successfully"];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Notification creation failed: " . $e->getMessage()];
        }
    }
    
    // Send notification to all users
    public function sendNotificationToAll($data) {
        try {
            // Get all active users
            $users_query = "SELECT id FROM users WHERE status = 'active'";
            $users_stmt = $this->conn->prepare($users_query);
            $users_stmt->execute();
            $users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $success_count = 0;
            foreach ($users as $user) {
                $query = "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)";
                $stmt = $this->conn->prepare($query);
                $stmt->execute([
                    $user['id'],
                    $data['title'],
                    $data['message'],
                    $data['type'] ?? 'info'
                ]);
                $success_count++;
            }
            
            return ["success" => true, "message" => "Notification sent to {$success_count} users"];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Notification sending failed: " . $e->getMessage()];
        }
    }
    
    // Get user notifications
    public function getUserNotifications($user_id = null) {
        try {
            if (!$user_id && !isset($_SESSION['user_id'])) {
                return ["success" => false, "message" => "Not logged in"];
            }
            
            $owner_id = $user_id ?: $_SESSION['user_id'];
            
            $query = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$owner_id]);
            
            return ["success" => true, "notifications" => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Get all notifications (admin only)
    public function getAllNotifications() {
        try {
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
                return ["success" => false, "message" => "Unauthorized"];
            }
            
            $query = "SELECT n.*, u.name as user_name, u.email as user_email 
                      FROM notifications n 
                      LEFT JOIN users u ON n.user_id = u.id 
                      ORDER BY n.created_at DESC LIMIT 100";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return ["success" => true, "notifications" => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Mark notification as read
    public function markAsRead($notification_id) {
        try {
            if (!isset($_SESSION['user_id'])) {
                return ["success" => false, "message" => "Not logged in"];
            }
            
            $user_id = $_SESSION['user_id'];
            
            $query = "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$notification_id, $user_id]);
            
            if ($stmt->rowCount() > 0) {
                return ["success" => true, "message" => "Notification marked as read"];
            } else {
                return ["success" => false, "message" => "Notification not found or not authorized"];
            }
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Mark all notifications as read
    public function markAllAsRead() {
        try {
            if (!isset($_SESSION['user_id'])) {
                return ["success" => false, "message" => "Not logged in"];
            }
            
            $user_id = $_SESSION['user_id'];
            
            $query = "UPDATE notifications SET is_read = 1 WHERE user_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$user_id]);
            
            return ["success" => true, "message" => "All notifications marked as read"];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Delete notification
    public function deleteNotification($notification_id) {
        try {
            if (!isset($_SESSION['user_id'])) {
                return ["success" => false, "message" => "Not logged in"];
            }
            
            $user_id = $_SESSION['user_id'];
            
            $query = "DELETE FROM notifications WHERE id = ? AND user_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$notification_id, $user_id]);
            
            if ($stmt->rowCount() > 0) {
                return ["success" => true, "message" => "Notification deleted successfully"];
            } else {
                return ["success" => false, "message" => "Notification not found or not authorized"];
            }
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Get unread notification count
    public function getUnreadCount($user_id = null) {
        try {
            if (!$user_id && !isset($_SESSION['user_id'])) {
                return ["success" => false, "message" => "Not logged in"];
            }
            
            $owner_id = $user_id ?: $_SESSION['user_id'];
            
            $query = "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$owner_id]);
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return ["success" => true, "count" => $result['count']];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
}

// Handle API requests
$notifications = new Notifications($db);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch($method) {
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        switch($action) {
            case 'create':
                $result = $notifications->createNotification($data);
                echo json_encode($result);
                break;
                
            case 'send_notification':
                if ($data['user_id'] === 'all') {
                    $result = $notifications->sendNotificationToAll($data);
                } else {
                    $result = $notifications->createNotification($data);
                }
                echo json_encode($result);
                break;
                
            case 'mark_read':
                $result = $notifications->markAsRead($data['notification_id'] ?? 0);
                echo json_encode($result);
                break;
                
            case 'mark_all_read':
                $result = $notifications->markAllAsRead();
                echo json_encode($result);
                break;
                
            case 'delete':
                $result = $notifications->deleteNotification($data['notification_id'] ?? 0);
                echo json_encode($result);
                break;
                
            default:
                echo json_encode(["success" => false, "message" => "Invalid action"]);
        }
        break;
        
    case 'GET':
        switch($action) {
            case 'user_notifications':
                $user_id = $_GET['user_id'] ?? null;
                $result = $notifications->getUserNotifications($user_id);
                echo json_encode($result);
                break;
                
            case 'get_all_notifications':
                $result = $notifications->getAllNotifications();
                echo json_encode($result);
                break;
                
            case 'unread_count':
                $user_id = $_GET['user_id'] ?? null;
                $result = $notifications->getUnreadCount($user_id);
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
