<?php
session_start();

// Check if user is logged in and has permission to create properties
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$user_role = $_SESSION['user_role'] ?? '';
$allowed_roles = ['admin', 'property_owner'];

if (!in_array($user_role, $allowed_roles)) {
    header('Location: index.php');
    exit;
}

require_once 'config/database.php';

// Get property types and locations for the form
try {
    $db = $database->getConnection();
    
    // Get property types
    $types_query = "SELECT * FROM property_types ORDER BY name";
    $types_stmt = $db->prepare($types_query);
    $types_stmt->execute();
    $property_types = $types_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get locations
    $locations_query = "SELECT * FROM locations ORDER BY name";
    $locations_stmt = $db->prepare($locations_query);
    $locations_stmt->execute();
    $locations = $locations_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(Exception $e) {
    $error_message = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Property - HomesHub</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .header p {
            opacity: 0.9;
            font-size: 1.1rem;
        }

        .form-container {
            padding: 40px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }

        .features-group {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 10px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .feature-item input[type="checkbox"] {
            width: auto;
            margin: 0;
        }

        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
            margin-right: 15px;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .form-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
            padding-top: 30px;
            border-top: 1px solid #e1e5e9;
        }

        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .loading {
            display: none;
            text-align: center;
            padding: 20px;
        }

        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #667eea;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            animation: spin 1s linear infinite;
            margin: 0 auto 10px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Image Upload Styles */
        .image-upload-container {
            position: relative;
            border: 2px dashed #e1e5e9;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            transition: border-color 0.3s;
            background: #f8f9fa;
        }

        .image-upload-container:hover {
            border-color: #667eea;
        }

        .image-upload-container input[type="file"] {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .upload-placeholder {
            pointer-events: none;
        }

        .upload-placeholder i {
            font-size: 3rem;
            color: #667eea;
            margin-bottom: 10px;
        }

        .upload-placeholder p {
            font-size: 1.1rem;
            color: #333;
            margin-bottom: 5px;
        }

        .upload-placeholder small {
            color: #666;
        }

        .image-preview {
            position: relative;
            display: inline-block;
            max-width: 200px;
        }

        .image-preview img {
            width: 100%;
            height: auto;
            border-radius: 8px;
            border: 2px solid #e1e5e9;
        }

        .remove-image {
            position: absolute;
            top: -10px;
            right: -10px;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .multiple-images-preview {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .multiple-images-preview .image-preview {
            max-width: 150px;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
                gap: 15px;
            }
            
            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-plus-circle"></i> Add New Property</h1>
            <p>Create a new property listing for your portfolio</p>
        </div>

        <div class="form-container">
            <?php if (isset($error_message)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <div id="message"></div>

            <form id="propertyForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="title">Property Title *</label>
                        <input type="text" id="title" name="title" required>
                    </div>
                    <div class="form-group">
                        <label for="price">Price (XAF) *</label>
                        <input type="number" id="price" name="price" min="0" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea id="description" name="description" required placeholder="Describe your property in detail..."></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="property_type_id">Property Type *</label>
                        <select id="property_type_id" name="property_type_id" required>
                            <option value="">Select Property Type</option>
                            <?php foreach ($property_types as $type): ?>
                                <option value="<?php echo $type['id']; ?>"><?php echo htmlspecialchars($type['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="location_id">Location *</label>
                        <select id="location_id" name="location_id" required>
                            <option value="">Select Location</option>
                            <?php foreach ($locations as $location): ?>
                                <option value="<?php echo $location['id']; ?>"><?php echo htmlspecialchars($location['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="bedrooms">Bedrooms</label>
                        <input type="number" id="bedrooms" name="bedrooms" min="0" max="20">
                    </div>
                    <div class="form-group">
                        <label for="bathrooms">Bathrooms</label>
                        <input type="number" id="bathrooms" name="bathrooms" min="0" max="20" step="0.5">
                    </div>
                </div>

                <div class="form-group">
                    <label for="area_sqft">Area (sq ft)</label>
                    <input type="number" id="area_sqft" name="area_sqft" min="0">
                </div>

                <div class="form-group">
                    <label for="badge">Property Badge</label>
                    <select id="badge" name="badge">
                        <option value="For Sale">For Sale</option>
                        <option value="For Rent">For Rent</option>
                        <option value="Featured">Featured</option>
                        <option value="New">New</option>
                        <option value="Hot Deal">Hot Deal</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Features</label>
                    <div class="features-group">
                        <div class="feature-item">
                            <input type="checkbox" id="feature_parking" name="features[]" value="Parking">
                            <label for="feature_parking">Parking</label>
                        </div>
                        <div class="feature-item">
                            <input type="checkbox" id="feature_garden" name="features[]" value="Garden">
                            <label for="feature_garden">Garden</label>
                        </div>
                        <div class="feature-item">
                            <input type="checkbox" id="feature_pool" name="features[]" value="Swimming Pool">
                            <label for="feature_pool">Swimming Pool</label>
                        </div>
                        <div class="feature-item">
                            <input type="checkbox" id="feature_gym" name="features[]" value="Gym">
                            <label for="feature_gym">Gym</label>
                        </div>
                        <div class="feature-item">
                            <input type="checkbox" id="feature_security" name="features[]" value="Security">
                            <label for="feature_security">Security</label>
                        </div>
                        <div class="feature-item">
                            <input type="checkbox" id="feature_aircon" name="features[]" value="Air Conditioning">
                            <label for="feature_aircon">Air Conditioning</label>
                        </div>
                        <div class="feature-item">
                            <input type="checkbox" id="feature_wifi" name="features[]" value="WiFi">
                            <label for="feature_wifi">WiFi</label>
                        </div>
                        <div class="feature-item">
                            <input type="checkbox" id="feature_furnished" name="features[]" value="Furnished">
                            <label for="feature_furnished">Furnished</label>
                        </div>
                    </div>
                </div>

                        <div class="form-group">
            <label for="main_image">Main Image</label>
            <div class="image-upload-container">
                <input type="file" id="main_image" name="main_image" accept="image/*" onchange="previewImage(this, 'main_image_preview')">
                <div class="upload-placeholder" id="main_image_placeholder">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p>Click to upload main image</p>
                    <small>Supports: JPG, PNG, GIF (Max 5MB)</small>
                </div>
                <div class="image-preview" id="main_image_preview" style="display: none;">
                    <img src="" alt="Preview">
                    <button type="button" class="remove-image" onclick="removeImage('main_image', 'main_image_preview')">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <small>Or provide a URL: <input type="url" id="image_url" name="image_url" placeholder="https://example.com/image.jpg" style="margin-top: 10px; width: 100%;"></small>
        </div>
        
        <div class="form-group">
            <label for="additional_images">Additional Images</label>
            <div class="image-upload-container">
                <input type="file" id="additional_images" name="additional_images[]" accept="image/*" multiple onchange="previewMultipleImages(this, 'additional_images_preview')">
                <div class="upload-placeholder" id="additional_images_placeholder">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p>Click to upload additional images</p>
                    <small>Supports: JPG, PNG, GIF (Max 5MB each, up to 5 images)</small>
                </div>
                <div class="multiple-images-preview" id="additional_images_preview" style="display: none;"></div>
            </div>
            <small>Or provide URLs (comma-separated): <textarea id="additional_images_urls" name="additional_images_urls" placeholder="https://example.com/image1.jpg, https://example.com/image2.jpg" style="margin-top: 10px; width: 100%; height: 60px;"></textarea></small>
        </div>

                <div class="form-actions">
                    <div>
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Home
                        </a>
                        <?php if ($user_role === 'admin'): ?>
                            <a href="admin/dashboard.php" class="btn btn-secondary">
                                <i class="fas fa-tachometer-alt"></i> Admin Dashboard
                            </a>
                        <?php endif; ?>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Create Property
                    </button>
                </div>
            </form>

            <div class="loading" id="loading">
                <div class="spinner"></div>
                <p>Creating property...</p>
            </div>
        </div>
    </div>

    <script>
        // Image preview functions
        function previewImage(input, previewId) {
            const file = input.files[0];
            const preview = document.getElementById(previewId);
            const placeholder = document.getElementById(input.id + '_placeholder');
            
            if (file) {
                // Validate file size (5MB)
                if (file.size > 5 * 1024 * 1024) {
                    alert('File size must be less than 5MB');
                    input.value = '';
                    return;
                }
                
                // Validate file type
                if (!file.type.startsWith('image/')) {
                    alert('Please select an image file');
                    input.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.querySelector('img').src = e.target.result;
                    preview.style.display = 'block';
                    placeholder.style.display = 'none';
                };
                reader.readAsDataURL(file);
            }
        }
        
        function previewMultipleImages(input, previewId) {
            const files = input.files;
            const preview = document.getElementById(previewId);
            const placeholder = document.getElementById(input.id + '_placeholder');
            
            if (files.length > 0) {
                preview.innerHTML = '';
                preview.style.display = 'block';
                placeholder.style.display = 'none';
                
                // Limit to 5 images
                const maxFiles = Math.min(files.length, 5);
                
                for (let i = 0; i < maxFiles; i++) {
                    const file = files[i];
                    
                    // Validate file size and type
                    if (file.size > 5 * 1024 * 1024) {
                        alert(`File ${file.name} is too large. Must be less than 5MB.`);
                        continue;
                    }
                    
                    if (!file.type.startsWith('image/')) {
                        alert(`File ${file.name} is not an image.`);
                        continue;
                    }
                    
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const imageDiv = document.createElement('div');
                        imageDiv.className = 'image-preview';
                        imageDiv.innerHTML = `
                            <img src="${e.target.result}" alt="Preview">
                            <button type="button" class="remove-image" onclick="removeMultipleImage(this)">
                                <i class="fas fa-times"></i>
                            </button>
                        `;
                        preview.appendChild(imageDiv);
                    };
                    reader.readAsDataURL(file);
                }
            }
        }
        
        function removeImage(inputId, previewId) {
            document.getElementById(inputId).value = '';
            document.getElementById(previewId).style.display = 'none';
            document.getElementById(inputId + '_placeholder').style.display = 'block';
        }
        
        function removeMultipleImage(button) {
            button.parentElement.remove();
            const preview = document.getElementById('additional_images_preview');
            if (preview.children.length === 0) {
                preview.style.display = 'none';
                document.getElementById('additional_images_placeholder').style.display = 'block';
            }
        }
        
        document.getElementById('propertyForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Show loading
            document.getElementById('loading').style.display = 'block';
            document.querySelector('.btn-primary').disabled = true;
            
            try {
                const formData = new FormData(this);
                const data = {};
                
                // Handle file uploads first
                const mainImageFile = document.getElementById('main_image').files[0];
                const additionalImageFiles = document.getElementById('additional_images').files;
                
                // Upload main image if selected
                if (mainImageFile) {
                    const uploadFormData = new FormData();
                    uploadFormData.append('main_image', mainImageFile);
                    
                    const uploadResponse = await fetch('api/upload.php', {
                        method: 'POST',
                        body: uploadFormData
                    });
                    
                    const uploadResult = await uploadResponse.json();
                    if (uploadResult.success) {
                        data.image_url = uploadResult.files.main_image;
                    } else {
                        throw new Error('Failed to upload main image: ' + uploadResult.message);
                    }
                } else if (formData.get('image_url')) {
                    data.image_url = formData.get('image_url');
                }
                
                // Upload additional images if selected
                if (additionalImageFiles.length > 0) {
                    const uploadFormData = new FormData();
                    for (let i = 0; i < additionalImageFiles.length; i++) {
                        uploadFormData.append('additional_images[]', additionalImageFiles[i]);
                    }
                    
                    const uploadResponse = await fetch('api/upload.php', {
                        method: 'POST',
                        body: uploadFormData
                    });
                    
                    const uploadResult = await uploadResponse.json();
                    if (uploadResult.success) {
                        data.additional_images = uploadResult.files.additional_images.join(', ');
                    } else {
                        throw new Error('Failed to upload additional images: ' + uploadResult.message);
                    }
                } else if (formData.get('additional_images_urls')) {
                    data.additional_images = formData.get('additional_images_urls');
                }
                
                // Convert FormData to object for other fields
                for (let [key, value] of formData.entries()) {
                    if (key === 'features[]') {
                        if (!data.features) data.features = [];
                        data.features.push(value);
                    } else if (!['main_image', 'additional_images[]', 'image_url', 'additional_images_urls'].includes(key)) {
                        data[key] = value;
                    }
                }
                
                // Convert features array to string
                if (data.features) {
                    data.features = data.features.join(', ');
                }
                
                // Send property creation request
                const response = await fetch('api/properties.php?action=create', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                document.getElementById('loading').style.display = 'none';
                document.querySelector('.btn-primary').disabled = false;
                
                if (result.success) {
                    showMessage('Property created successfully! ' + (result.status === 'pending' ? 'It is pending approval.' : ''), 'success');
                    document.getElementById('propertyForm').reset();
                    
                    // Redirect after 2 seconds
                    setTimeout(() => {
                        window.location.href = 'index.php';
                    }, 2000);
                } else {
                    showMessage('Error: ' + result.message, 'error');
                }
                
            } catch (error) {
                document.getElementById('loading').style.display = 'none';
                document.querySelector('.btn-primary').disabled = false;
                showMessage('Error: ' + error.message, 'error');
            }
        });
        
        function showMessage(message, type) {
            const messageDiv = document.getElementById('message');
            messageDiv.innerHTML = `<div class="alert alert-${type}"><i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}"></i> ${message}</div>`;
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                messageDiv.innerHTML = '';
            }, 5000);
        }
    </script>
</body>
</html>
