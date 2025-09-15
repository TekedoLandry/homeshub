<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

// Check if user has permission to upload files
$user_role = $_SESSION['user_role'] ?? '';
$allowed_roles = ['admin', 'property_owner'];

if (!in_array($user_role, $allowed_roles)) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Permission denied"]);
    exit;
}

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Create uploads directory if it doesn't exist
        $upload_dir = '../uploads/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $uploaded_files = [];
        $errors = [];
        
        // Handle single file upload
        if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['main_image'];
            $result = processUploadedFile($file, $upload_dir);
            if ($result['success']) {
                $uploaded_files['main_image'] = $result['url'];
            } else {
                $errors[] = $result['message'];
            }
        }
        
        // Handle multiple files upload
        if (isset($_FILES['additional_images'])) {
            $files = $_FILES['additional_images'];
            $additional_images = [];
            
            // Handle multiple files
            for ($i = 0; $i < count($files['name']); $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    $file = [
                        'name' => $files['name'][$i],
                        'type' => $files['type'][$i],
                        'tmp_name' => $files['tmp_name'][$i],
                        'error' => $files['error'][$i],
                        'size' => $files['size'][$i]
                    ];
                    
                    $result = processUploadedFile($file, $upload_dir);
                    if ($result['success']) {
                        $additional_images[] = $result['url'];
                    } else {
                        $errors[] = $result['message'];
                    }
                }
            }
            
            if (!empty($additional_images)) {
                $uploaded_files['additional_images'] = $additional_images;
            }
        }
        
        if (!empty($uploaded_files)) {
            echo json_encode([
                "success" => true,
                "message" => "Files uploaded successfully",
                "files" => $uploaded_files
            ]);
        } else {
            echo json_encode([
                "success" => false,
                "message" => "No files were uploaded successfully",
                "errors" => $errors
            ]);
        }
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Upload failed: " . $e->getMessage()
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Method not allowed"]);
}

function processUploadedFile($file, $upload_dir) {
    // Validate file size (5MB max)
    $max_size = 5 * 1024 * 1024;
    if ($file['size'] > $max_size) {
        return ["success" => false, "message" => "File size exceeds 5MB limit"];
    }
    
    // Validate file type
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    if (!in_array($file['type'], $allowed_types)) {
        return ["success" => false, "message" => "Invalid file type. Only JPG, PNG, and GIF are allowed"];
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return [
            "success" => true,
            "url" => 'uploads/' . $filename,
            "filename" => $filename
        ];
    } else {
        return ["success" => false, "message" => "Failed to save file"];
    }
}
?>
