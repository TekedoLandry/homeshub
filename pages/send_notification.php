<?php
/**
 * Send Notification Page
 * Admin can send notifications to users
 */

session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

$user_query = "SELECT role FROM users WHERE id = ?";
$user_stmt = $db->prepare($user_query);
$user_stmt->execute([$_SESSION['user_id']]);
$user = $user_stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || $user['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recipient_type = $_POST['recipient_type'] ?? 'single';
    $recipient_id = $_POST['recipient_id'] ?? null;
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $type = $_POST['type'] ?? 'info';

    if (empty($title) || empty($content)) {
        $message = 'Title and message are required.';
    } else {
        try {
            if ($recipient_type === 'all') {
                // Send to all active users
                $users_query = "SELECT id FROM users WHERE status = 'active'";
                $users_stmt = $db->prepare($users_query);
                $users_stmt->execute();
                $users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($users as $u) {
                    $insert_query = "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)";
                    $insert_stmt = $db->prepare($insert_query);
                    $insert_stmt->execute([$u['id'], $title, $content, $type]);
                }
                $message = 'Notification sent to all users successfully!';
            } else {
                // Send to single user
                if (!$recipient_id) {
                    $message = 'Please select a recipient.';
                } else {
                    $insert_query = "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)";
                    $insert_stmt = $db->prepare($insert_query);
                    $insert_stmt->execute([$recipient_id, $title, $content, $type]);
                    $message = 'Notification sent successfully!';
                }
            }
        } catch(Exception $e) {
            $message = 'Failed to send notification: ' . $e->getMessage();
        }
    }
}

// Get all users for recipient selection
$users_query = "SELECT id, name, email FROM users WHERE status = 'active' ORDER BY name";
$users_stmt = $db->prepare($users_query);
$users_stmt->execute();
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Notification - HomesHub</title>
    <style>
        /* Internal CSS */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f8f9fa; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        button { width: 100%; padding: 10px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #0056b3; }
        .message { padding: 10px; margin-bottom: 15px; border-radius: 4px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Send Notification</h2>
        <?php if ($message): ?>
            <div class="message success"><?php echo $message; ?></div>
        <?php endif; ?>
        <form action="send_notification.php" method="POST">
            <div class="form-group">
                <label for="recipient_type">Send to</label>
                <select id="recipient_type" name="recipient_type" onchange="toggleRecipient()">
                    <option value="single">Single User</option>
                    <option value="all">All Users</option>
                </select>
            </div>
            <div class="form-group" id="recipient_group">
                <label for="recipient_id">Recipient</label>
                <select id="recipient_id" name="recipient_id">
                    <option value="">Select User</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['name'] . ' (' . $u['email'] . ')'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="title">Title</label>
                <input type="text" id="title" name="title" required>
            </div>
            <div class="form-group">
                <label for="content">Message</label>
                <textarea id="content" name="content" rows="4" required></textarea>
            </div>
            <div class="form-group">
                <label for="type">Type</label>
                <select id="type" name="type">
                    <option value="info">Info</option>
                    <option value="warning">Warning</option>
                    <option value="success">Success</option>
                    <option value="error">Error</option>
                </select>
            </div>
            <button type="submit">Send Notification</button>
        </form>
        <a href="dashboard.php" style="display: block; text-align: center; margin-top: 20px;">Back to Dashboard</a>
    </div>

    <script>
        // Toggle recipient field
        function toggleRecipient() {
            const type = document.getElementById('recipient_type').value;
            const group = document.getElementById('recipient_group');
            if (type === 'all') {
                group.style.display = 'none';
            } else {
                group.style.display = 'block';
            }
        }

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const type = document.getElementById('recipient_type').value;
            const recipient = document.getElementById('recipient_id').value;
            const title = document.getElementById('title').value.trim();
            const content = document.getElementById('content').value.trim();

            if (!title || !content) {
                alert('Please fill in all required fields');
                e.preventDefault();
                return;
            }

            if (type === 'single' && !recipient) {
                alert('Please select a recipient');
                e.preventDefault();
                return;
            }
        });

        // Initialize
        toggleRecipient();
    </script>
</body>
</html>