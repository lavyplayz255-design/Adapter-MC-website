<?php
require_once '../config/config.php';

// Redirect to admin login if not logged in as admin
if (!isAdmin()) {
    redirect('admin/login.php');
}

$admin = getCurrentAdmin();
$success = '';
$error = '';
$product_id = (int)($_GET['id'] ?? 0);

if ($product_id <= 0) {
    redirect('admin/products.php');
}

// Get product data
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    redirect('admin/products.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title']);
    $description = sanitizeInput($_POST['description']);
    $short_description = sanitizeInput($_POST['short_description']);
    $price = (float)$_POST['price'];
    $category_id = (int)$_POST['category_id'];
    $status = $_POST['status'];
    $tags = sanitizeInput($_POST['tags']);
    $demo_url = sanitizeInput($_POST['demo_url']);
    
    if (empty($title) || empty($description) || $price <= 0 || $category_id <= 0) {
        $error = 'Please fill in all required fields';
    } else {
        try {
            // Handle file uploads
            $screenshots = json_decode($product['screenshots'], true) ?: [];
            $product_files = json_decode($product['product_files'], true) ?: [];
            
            // Handle new screenshot uploads
            if (!empty($_FILES['screenshots']['name'][0])) {
                $upload_dir = '../uploads/screenshots/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                foreach ($_FILES['screenshots']['name'] as $key => $filename) {
                    if ($_FILES['screenshots']['error'][$key] === UPLOAD_ERR_OK) {
                        $file_extension = pathinfo($filename, PATHINFO_EXTENSION);
                        $new_filename = uniqid() . '.' . $file_extension;
                        $upload_path = $upload_dir . $new_filename;
                        
                        if (move_uploaded_file($_FILES['screenshots']['tmp_name'][$key], $upload_path)) {
                            $screenshots[] = 'uploads/screenshots/' . $new_filename;
                        }
                    }
                }
            }
            
            // Handle new product file uploads
            if (!empty($_FILES['product_files']['name'][0])) {
                $upload_dir = '../uploads/products/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                foreach ($_FILES['product_files']['name'] as $key => $filename) {
                    if ($_FILES['product_files']['error'][$key] === UPLOAD_ERR_OK) {
                        $file_extension = pathinfo($filename, PATHINFO_EXTENSION);
                        $new_filename = uniqid() . '.' . $file_extension;
                        $upload_path = $upload_dir . $new_filename;
                        
                        if (move_uploaded_file($_FILES['product_files']['tmp_name'][$key], $upload_path)) {
                            $product_files[] = [
                                'filename' => $filename,
                                'path' => 'uploads/products/' . $new_filename,
                                'size' => $_FILES['product_files']['size'][$key]
                            ];
                        }
                    }
                }
            }
            
            // Update product in database
            $stmt = $pdo->prepare("
                UPDATE products SET 
                    title = ?, description = ?, short_description = ?, price = ?, 
                    category_id = ?, screenshots = ?, product_files = ?, 
                    status = ?, tags = ?, demo_url = ?, updated_at = NOW()
                WHERE id = ?
            ");
            
            $stmt->execute([
                $title,
                $description,
                $short_description,
                $price,
                $category_id,
                json_encode($screenshots),
                json_encode($product_files),
                $status,
                $tags,
                $demo_url,
                $product_id
            ]);
            
            $success = 'Product updated successfully!';
            
            // Refresh product data
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();
            
        } catch (PDOException $e) {
            $error = 'Failed to update product: ' . $e->getMessage();
        }
    }
}

// Get categories
$stmt = $pdo->prepare("SELECT * FROM categories ORDER BY name");
$stmt->execute();
$categories = $stmt->fetchAll();

// Decode JSON fields
$screenshots = json_decode($product['screenshots'], true) ?: [];
$product_files = json_decode($product['product_files'], true) ?: [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - <?php echo SITE_NAME; ?> Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <!-- Admin Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-cog me-2"></i><?php echo SITE_NAME; ?> Admin
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="products.php">
                            <i class="fas fa-box me-1"></i>Products
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="orders.php">
                            <i class="fas fa-shopping-bag me-1"></i>Orders
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">
                            <i class="fas fa-users me-1"></i>Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="settings.php">
                            <i class="fas fa-cogs me-1"></i>Settings
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php" target="_blank">
                            <i class="fas fa-external-link-alt me-1"></i>View Site
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i><?php echo $admin['name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-edit me-2"></i>Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Edit Product Content -->
    <div class="container-fluid" style="margin-top: 76px;">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Edit Product: <?php echo htmlspecialchars($product['title']); ?></h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="products.php" class="btn btn-outline-secondary me-2">
                            <i class="fas fa-arrow-left me-1"></i>Back to Products
                        </a>
                        <a href="../product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-info" target="_blank">
                            <i class="fas fa-eye me-1"></i>View Product
                        </a>
                    </div>
                </div>

                <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Edit Product Form -->
                <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <div class="row">
                        <!-- Basic Information -->
                        <div class="col-lg-8">
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Basic Information</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label for="title" class="form-label">Product Title *</label>
                                        <input type="text" class="form-control" id="title" name="title" 
                                               value="<?php echo htmlspecialchars($product['title']); ?>" required>
                                        <div class="invalid-feedback">Please enter a product title.</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="short_description" class="form-label">Short Description</label>
                                        <textarea class="form-control" id="short_description" name="short_description" 
                                                  rows="2" placeholder="Brief description for product cards..."><?php echo htmlspecialchars($product['short_description']); ?></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Full Description *</label>
                                        <textarea class="form-control" id="description" name="description" 
                                                  rows="8" required placeholder="Detailed product description..."><?php echo htmlspecialchars($product['description']); ?></textarea>
                                        <div class="invalid-feedback">Please enter a product description.</div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="price" class="form-label">Price (Rs.) *</label>
                                            <input type="number" class="form-control" id="price" name="price" 
                                                   value="<?php echo $product['price']; ?>" step="0.01" min="0" required>
                                            <div class="invalid-feedback">Please enter a valid price.</div>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="category_id" class="form-label">Category *</label>
                                            <select class="form-select" id="category_id" name="category_id" required>
                                                <option value="">Select Category</option>
                                                <?php foreach ($categories as $category): ?>
                                                <option value="<?php echo $category['id']; ?>" 
                                                        <?php echo $product['category_id'] == $category['id'] ? 'selected' : ''; ?>>
                                                    <?php echo $category['name']; ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="invalid-feedback">Please select a category.</div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="tags" class="form-label">Tags</label>
                                        <input type="text" class="form-control" id="tags" name="tags" 
                                               value="<?php echo htmlspecialchars($product['tags']); ?>" 
                                               placeholder="wordpress, theme, responsive (comma separated)">
                                        <div class="form-text">Separate tags with commas</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="demo_url" class="form-label">Demo URL</label>
                                        <input type="url" class="form-control" id="demo_url" name="demo_url" 
                                               value="<?php echo htmlspecialchars($product['demo_url']); ?>" 
                                               placeholder="https://demo.example.com">
                                    </div>
                                </div>
                            </div>

                            <!-- Current Files -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Current Files</h5>
                                </div>
                                <div class="card-body">
                                    <!-- Current Screenshots -->
                                    <div class="mb-4">
                                        <h6>Screenshots</h6>
                                        <?php if (!empty($screenshots)): ?>
                                        <div class="row">
                                            <?php foreach ($screenshots as $index => $screenshot): ?>
                                            <div class="col-md-3 mb-2">
                                                <div class="position-relative">
                                                    <img src="../<?php echo $screenshot; ?>" class="img-fluid rounded" alt="Screenshot">
                                                    <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0" 
                                                            onclick="removeScreenshot(<?php echo $index; ?>)">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php else: ?>
                                        <p class="text-muted">No screenshots uploaded</p>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Current Product Files -->
                                    <div class="mb-3">
                                        <h6>Product Files</h6>
                                        <?php if (!empty($product_files)): ?>
                                        <div class="list-group">
                                            <?php foreach ($product_files as $index => $file): ?>
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <div>
                                                    <i class="fas fa-file me-2"></i>
                                                    <strong><?php echo htmlspecialchars($file['filename']); ?></strong>
                                                    <br><small class="text-muted"><?php echo isset($file['size']) ? number_format($file['size'] / 1024 / 1024, 2) . ' MB' : 'Unknown size'; ?></small>
                                                </div>
                                                <button type="button" class="btn btn-outline-danger btn-sm" 
                                                        onclick="removeProductFile(<?php echo $index; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php else: ?>
                                        <p class="text-muted">No product files uploaded</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Add New Files -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Add New Files</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label for="screenshots" class="form-label">Add Screenshots</label>
                                        <input type="file" class="form-control" id="screenshots" name="screenshots[]" 
                                               multiple accept="image/*">
                                        <div class="form-text">Upload additional product screenshots (JPG, PNG, GIF).</div>
                                        <div id="screenshot-preview" class="mt-2"></div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="product_files" class="form-label">Add Product Files</label>
                                        <input type="file" class="form-control" id="product_files" name="product_files[]" 
                                               multiple>
                                        <div class="form-text">Upload additional product files (ZIP, PDF, etc.).</div>
                                        <div id="files-preview" class="mt-2"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Sidebar -->
                        <div class="col-lg-4">
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Product Settings</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label for="status" class="form-label">Status</label>
                                        <select class="form-select" id="status" name="status">
                                            <option value="draft" <?php echo $product['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option>
                                            <option value="active" <?php echo $product['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                            <option value="inactive" <?php echo $product['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Product Stats</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row text-center">
                                        <div class="col-6 mb-2">
                                            <strong><?php echo $product['downloads_count']; ?></strong>
                                            <br><small class="text-muted">Downloads</small>
                                        </div>
                                        <div class="col-6 mb-2">
                                            <strong><?php echo $product['views_count']; ?></strong>
                                            <br><small class="text-muted">Views</small>
                                        </div>
                                    </div>
                                    <hr>
                                    <small class="text-muted">
                                        Created: <?php echo date('M j, Y', strtotime($product['created_at'])); ?>
                                        <?php if ($product['updated_at']): ?>
                                        <br>Updated: <?php echo date('M j, Y', strtotime($product['updated_at'])); ?>
                                        <?php endif; ?>
                                    </small>
                                </div>
                            </div>

                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Actions</h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Update Product
                                        </button>
                                        <a href="../product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-info" target="_blank">
                                            <i class="fas fa-eye me-2"></i>View Product
                                        </a>
                                        <button type="button" class="btn btn-outline-danger" onclick="deleteProduct()">
                                            <i class="fas fa-trash me-2"></i>Delete Product
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Form validation
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                var validation = Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();

        // File preview functionality
        document.getElementById('screenshots').addEventListener('change', function() {
            previewFiles(this, 'screenshot-preview', true);
        });

        document.getElementById('product_files').addEventListener('change', function() {
            previewFiles(this, 'files-preview', false);
        });

        function previewFiles(input, previewId, isImage) {
            const preview = document.getElementById(previewId);
            preview.innerHTML = '';

            if (input.files) {
                Array.from(input.files).forEach(file => {
                    const div = document.createElement('div');
                    div.className = 'border rounded p-2 mb-2 d-flex align-items-center';
                    
                    if (isImage && file.type.startsWith('image/')) {
                        const img = document.createElement('img');
                        img.src = URL.createObjectURL(file);
                        img.style.width = '50px';
                        img.style.height = '50px';
                        img.style.objectFit = 'cover';
                        img.className = 'rounded me-2';
                        div.appendChild(img);
                    } else {
                        const icon = document.createElement('i');
                        icon.className = 'fas fa-file fa-2x text-muted me-2';
                        div.appendChild(icon);
                    }
                    
                    const info = document.createElement('div');
                    info.innerHTML = `
                        <strong>${file.name}</strong><br>
                        <small class="text-muted">${(file.size / 1024 / 1024).toFixed(2)} MB</small>
                    `;
                    div.appendChild(info);
                    
                    preview.appendChild(div);
                });
            }
        }

        async function removeScreenshot(index) {
            if (!confirm('Are you sure you want to remove this screenshot?')) {
                return;
            }

            try {
                const response = await fetch('../api/remove-file.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        product_id: <?php echo $product['id']; ?>,
                        type: 'screenshot',
                        index: index
                    })
                });

                const result = await response.json();

                if (result.success) {
                    // Reload the page to show updated screenshots
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                console.error('Error removing screenshot:', error);
                alert('An error occurred while removing the screenshot');
            }
        }

        async function removeProductFile(index) {
            if (!confirm('Are you sure you want to remove this file?')) {
                return;
            }

            try {
                const response = await fetch('../api/remove-file.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        product_id: <?php echo $product['id']; ?>,
                        type: 'product_file',
                        index: index
                    })
                });

                const result = await response.json();

                if (result.success) {
                    // Reload the page to show updated files
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                console.error('Error removing file:', error);
                alert('An error occurred while removing the file');
            }
        }

        function deleteProduct() {
            if (confirm('Are you sure you want to delete this product? This action cannot be undone.')) {
                window.location.href = `products.php?delete=<?php echo $product['id']; ?>`;
            }
        }
    </script>
</body>
</html>
