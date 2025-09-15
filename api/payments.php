<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../config/database.php';

class Payments {
    private $conn;
    private $orange_money_phone = '+237 657079181';
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Create payment
    public function createPayment($data) {
        try {
            if (!isset($_SESSION['user_id'])) {
                return ["success" => false, "message" => "Not logged in"];
            }
            
            $user_id = $_SESSION['user_id'];
            $payment_id = 'PAY_' . time() . '_' . $user_id;
            
            $query = "INSERT INTO payments (payment_id, user_id, property_id, amount, payment_type, plan_type, orange_money_phone, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                $payment_id,
                $user_id,
                $data['property_id'] ?? null,
                $data['amount'],
                $data['payment_type'],
                $data['plan_type'] ?? null,
                $data['orange_money_phone'] ?? $this->orange_money_phone
            ]);
            
            $payment_record_id = $this->conn->lastInsertId();
            
            // Generate Orange Money payment URL
            $payment_url = $this->generateOrangeMoneyUrl($payment_id, $data['amount'], $data['orange_money_phone'] ?? $this->orange_money_phone);
            
            return [
                "success" => true,
                "message" => "Payment created successfully",
                "payment_id" => $payment_id,
                "payment_url" => $payment_url,
                "amount" => $data['amount']
            ];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Payment creation failed: " . $e->getMessage()];
        }
    }
    
    // Process Orange Money payment
    public function processOrangeMoneyPayment($payment_id, $transaction_id, $status) {
        try {
            // Update payment record
            $update_query = "UPDATE payments SET status = ?, transaction_id = ? WHERE payment_id = ?";
            $update_stmt = $this->conn->prepare($update_query);
            $update_stmt->execute([$status, $transaction_id, $payment_id]);
            
            if ($status === 'completed') {
                // Get payment details
                $payment_query = "SELECT * FROM payments WHERE payment_id = ?";
                $payment_stmt = $this->conn->prepare($payment_query);
                $payment_stmt->execute([$payment_id]);
                $payment = $payment_stmt->fetch(PDO::FETCH_ASSOC);
                
                // Process based on payment type
                switch ($payment['payment_type']) {
                    case 'listing':
                        $this->processListingPayment($payment);
                        break;
                    case 'subscription':
                        $this->processSubscriptionPayment($payment);
                        break;
                    case 'contact':
                        $this->processContactPayment($payment);
                        break;
                    case 'featured':
                        $this->processFeaturedPayment($payment);
                        break;
                }
                
                // Create notification
                $this->createNotification($payment['user_id'], "Payment Successful", "Your payment of {$payment['amount']} XAF has been processed successfully.", "success");
            }
            
            return ["success" => true, "message" => "Payment processed successfully"];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Payment processing failed: " . $e->getMessage()];
        }
    }
    
    // Process listing payment
    private function processListingPayment($payment) {
        if ($payment['property_id']) {
            $update_query = "UPDATE properties SET payment_status = 'paid', status = 'approved' WHERE id = ?";
            $update_stmt = $this->conn->prepare($update_query);
            $update_stmt->execute([$payment['property_id']]);
        }
    }
    
    // Process subscription payment
    private function processSubscriptionPayment($payment) {
        $user_id = $payment['user_id'];
        $plan_type = $payment['plan_type'];
        
        // Calculate subscription end date
        $start_date = date('Y-m-d H:i:s');
        $end_date = date('Y-m-d H:i:s', strtotime('+1 month'));
        
        // Update user subscription
        $user_update_query = "UPDATE users SET subscription_status = ?, subscription_expires = ? WHERE id = ?";
        $user_update_stmt = $this->conn->prepare($user_update_query);
        $user_update_stmt->execute([$plan_type, $end_date, $user_id]);
        
        // Create subscription record
        $subscription_query = "INSERT INTO user_subscriptions (user_id, subscription_type, amount, start_date, end_date, payment_id) VALUES (?, ?, ?, ?, ?, ?)";
        $subscription_stmt = $this->conn->prepare($subscription_query);
        $subscription_stmt->execute([$user_id, $plan_type, $payment['amount'], $start_date, $end_date, $payment['id']]);
    }
    
    // Process contact payment
    private function processContactPayment($payment) {
        if ($payment['property_id']) {
            // Update contact request payment status
            $update_query = "UPDATE contact_requests SET payment_status = 'paid', payment_id = ? WHERE property_id = ? AND requester_id = ?";
            $update_stmt = $this->conn->prepare($update_query);
            $update_stmt->execute([$payment['id'], $payment['property_id'], $payment['user_id']]);
        }
    }
    
    // Process featured payment
    private function processFeaturedPayment($payment) {
        if ($payment['property_id']) {
            $update_query = "UPDATE properties SET is_featured = 1, payment_status = 'paid' WHERE id = ?";
            $update_stmt = $this->conn->prepare($update_query);
            $update_stmt->execute([$payment['property_id']]);
        }
    }
    
    // Get user payment history
    public function getUserPayments($user_id = null) {
        try {
            if (!$user_id && !isset($_SESSION['user_id'])) {
                return ["success" => false, "message" => "Not logged in"];
            }
            
            $owner_id = $user_id ?: $_SESSION['user_id'];
            
            $query = "SELECT p.*, prop.title as property_title FROM payments p
                      LEFT JOIN properties prop ON p.property_id = prop.id
                      WHERE p.user_id = ?
                      ORDER BY p.payment_date DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$owner_id]);
            
            return ["success" => true, "payments" => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Get all payments (admin only)
    public function getAllPayments() {
        try {
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
                return ["success" => false, "message" => "Unauthorized"];
            }
            
            $query = "SELECT p.*, u.name as user_name, u.email as user_email, prop.title as property_title 
                      FROM payments p
                      LEFT JOIN users u ON p.user_id = u.id
                      LEFT JOIN properties prop ON p.property_id = prop.id
                      ORDER BY p.payment_date DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return ["success" => true, "payments" => $stmt->fetchAll(PDO::FETCH_ASSOC)];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Get subscription details
    public function getUserSubscription($user_id = null) {
        try {
            if (!$user_id && !isset($_SESSION['user_id'])) {
                return ["success" => false, "message" => "Not logged in"];
            }
            
            $owner_id = $user_id ?: $_SESSION['user_id'];
            
            $query = "SELECT us.*, p.amount, p.payment_date FROM user_subscriptions us
                      LEFT JOIN payments p ON us.payment_id = p.id
                      WHERE us.user_id = ? AND us.status = 'active'
                      ORDER BY us.created_at DESC LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$owner_id]);
            
            if ($stmt->rowCount() > 0) {
                return ["success" => true, "subscription" => $stmt->fetch(PDO::FETCH_ASSOC)];
            } else {
                return ["success" => true, "subscription" => null];
            }
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Get payment plans
    public function getPaymentPlans() {
        try {
            $plans = [
                'standard' => [
                    'name' => 'Standard Listing',
                    'price' => 2000,
                    'currency' => 'XAF',
                    'description' => 'Basic visibility for your property',
                    'features' => [
                        'Property listing on platform',
                        'Basic search visibility',
                        'Contact form access',
                        '30-day listing duration'
                    ]
                ],
                'featured' => [
                    'name' => 'Featured Listing',
                    'price' => 10000,
                    'currency' => 'XAF',
                    'description' => 'Premium visibility with verified tag',
                    'features' => [
                        'Top of search results',
                        'Verified property badge',
                        'Priority customer support',
                        'Enhanced property details',
                        'Social media promotion'
                    ]
                ],
                'bronze' => [
                    'name' => 'Bronze Professional',
                    'price' => 15000,
                    'currency' => 'XAF',
                    'description' => 'For frequent users and small agencies',
                    'features' => [
                        '10 property listings',
                        'Contact information unlocked',
                        'Basic analytics',
                        'Email support',
                        'Property management tools'
                    ]
                ],
                'gold' => [
                    'name' => 'Gold Professional',
                    'price' => 30000,
                    'currency' => 'XAF',
                    'description' => 'For large agencies and professionals',
                    'features' => [
                        'Unlimited property listings',
                        'Premium profile badge',
                        'Advanced analytics dashboard',
                        'Priority customer support',
                        'API access',
                        'Custom branding options'
                    ]
                ]
            ];
            
            return ["success" => true, "plans" => $plans];
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Generate Orange Money payment URL
    private function generateOrangeMoneyUrl($payment_id, $amount, $phone) {
        // Simulated payment URL for testing
        // In production, this would integrate with actual Orange Money API
        $base_url = "payment-simulator.html";
        $params = http_build_query([
            'payment_id' => $payment_id,
            'amount' => $amount,
            'phone' => $phone,
            'return_url' => urlencode("payment-success.html?payment_id=" . $payment_id),
            'cancel_url' => urlencode("payment-cancel.html?payment_id=" . $payment_id)
        ]);
        
        return $base_url . "?" . $params;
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
    
    // Verify payment status
    public function verifyPayment($payment_id) {
        try {
            $query = "SELECT * FROM payments WHERE payment_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$payment_id]);
            
            if ($stmt->rowCount() > 0) {
                return ["success" => true, "payment" => $stmt->fetch(PDO::FETCH_ASSOC)];
            } else {
                return ["success" => false, "message" => "Payment not found"];
            }
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
    
    // Cancel payment
    public function cancelPayment($payment_id) {
        try {
            if (!isset($_SESSION['user_id'])) {
                return ["success" => false, "message" => "Not logged in"];
            }
            
            $user_id = $_SESSION['user_id'];
            
            $query = "UPDATE payments SET status = 'cancelled' WHERE payment_id = ? AND user_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$payment_id, $user_id]);
            
            if ($stmt->rowCount() > 0) {
                return ["success" => true, "message" => "Payment cancelled successfully"];
            } else {
                return ["success" => false, "message" => "Payment not found or not authorized"];
            }
            
        } catch(Exception $e) {
            return ["success" => false, "message" => "Error: " . $e->getMessage()];
        }
    }
}

// Handle API requests
$payments = new Payments($db);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch($method) {
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        switch($action) {
            case 'create':
                $result = $payments->createPayment($data);
                echo json_encode($result);
                break;
                
            case 'process_orange_money':
                $result = $payments->processOrangeMoneyPayment(
                    $data['payment_id'] ?? '',
                    $data['transaction_id'] ?? '',
                    $data['status'] ?? 'pending'
                );
                echo json_encode($result);
                break;
                
            case 'cancel':
                $result = $payments->cancelPayment($data['payment_id'] ?? '');
                echo json_encode($result);
                break;
                
            default:
                echo json_encode(["success" => false, "message" => "Invalid action"]);
        }
        break;
        
    case 'GET':
        switch($action) {
            case 'user_payments':
                $user_id = $_GET['user_id'] ?? null;
                $result = $payments->getUserPayments($user_id);
                echo json_encode($result);
                break;
                
            case 'get_all_payments':
                $result = $payments->getAllPayments();
                echo json_encode($result);
                break;
                
            case 'user_subscription':
                $user_id = $_GET['user_id'] ?? null;
                $result = $payments->getUserSubscription($user_id);
                echo json_encode($result);
                break;
                
            case 'plans':
                $result = $payments->getPaymentPlans();
                echo json_encode($result);
                break;
                
            case 'verify':
                $payment_id = $_GET['payment_id'] ?? '';
                $result = $payments->verifyPayment($payment_id);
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