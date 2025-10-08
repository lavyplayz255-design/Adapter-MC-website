<?php
require_once '../config/config.php';

// Redirect to admin login if not logged in as admin
if (!isAdmin()) {
    redirect('admin/login.php');
}

$admin = getCurrentAdmin();
$order_id = (int)($_GET['id'] ?? 0);

if ($order_id <= 0) {
    redirect('admin/orders.php');
}

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, u.name as user_name, u.email as user_email, u.phone as user_phone
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.id = ?
");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    redirect('admin/orders.php');
}

// Get order items
$stmt = $pdo->prepare("
    SELECT oi.*, p.title as product_title, p.screenshots
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll();

$success = '';
$error = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_status') {
        $new_status = $_POST['new_status'];
        try {
            $stmt = $pdo->prepare("UPDATE orders SET payment_status = ? WHERE id = ?");
            $stmt->execute([$new_status, $order_id]);
            $success = 'Order status updated successfully';
            
            // Refresh order data
            $stmt = $pdo->prepare("
                SELECT o.*, u.name as user_name, u.email as user_email, u.phone as user_phone
                FROM orders o
                JOIN users u ON o.user_id = u.id
                WHERE o.id = ?
            ");
            $stmt->execute([$order_id]);
            $order = $stmt->fetch();
        } catch (PDOException $e) {
            $error = 'Failed to update order status';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo $order['order_number']; ?> - <?php echo SITE_NAME; ?> Admin</title>
    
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
                        <a class="nav-link" href="products.php">
                            <i class="fas fa-box me-1"></i>Products
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="categories.php">
                            <i class="fas fa-tags me-1"></i>Categories
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="orders.php">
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

    <!-- Order Details Content -->
    <div class="container-fluid" style="margin-top: 76px;">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Order Details: #<?php echo $order['order_number']; ?></h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="orders.php" class="btn btn-outline-secondary me-2">
                            <i class="fas fa-arrow-left me-1"></i>Back to Orders
                        </a>
                        <button type="button" class="btn btn-outline-primary" onclick="window.print()">
                            <i class="fas fa-print me-1"></i>Print
                        </button>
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

                <div class="row">
                    <!-- Order Information -->
                    <div class="col-lg-8">
                        <!-- Order Summary -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Order Summary</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Order Number:</strong> <?php echo $order['order_number']; ?></p>
                                        <p><strong>Order Date:</strong> <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></p>
                                        <p><strong>Minecraft Username:</strong> 
                                            <span class="badge bg-primary">
                                                <i class="fas fa-cube me-1"></i><?php echo $order['minecraft_username']; ?>
                                            </span>
                                        </p>
                                        <p><strong>Payment Method:</strong> <?php echo ucfirst($order['payment_method']); ?></p>
                                        <p><strong>Transaction ID:</strong> <?php echo $order['transaction_id'] ?: 'N/A'; ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Payment Status:</strong> 
                                            <span class="badge bg-<?php 
                                                echo $order['payment_status'] === 'completed' ? 'success' : 
                                                    ($order['payment_status'] === 'pending' ? 'warning' : 
                                                    ($order['payment_status'] === 'failed' ? 'danger' : 'secondary')); 
                                            ?>">
                                                <?php echo ucfirst($order['payment_status']); ?>
                                            </span>
                                        </p>
                                        <p><strong>Order Status:</strong> 
                                            <span class="badge bg-info"><?php echo ucfirst($order['status']); ?></span>
                                        </p>
                                        <p><strong>Subtotal:</strong> <?php echo formatPrice($order['subtotal']); ?></p>
                                        <p><strong>Total Amount:</strong> <strong><?php echo formatPrice($order['total_amount']); ?></strong></p>
                                        <?php if ($order['payment_screenshot']): ?>
                                        <p><strong>Payment Screenshot:</strong></p>
                                        <div class="mt-2">
                                            <img src="../<?php echo $order['payment_screenshot']; ?>" class="img-thumbnail" style="max-width: 300px; cursor: pointer;" 
                                                 onclick="showScreenshotModal('<?php echo $order['payment_screenshot']; ?>')" alt="Payment Screenshot">
                                            <br><small class="text-muted">Click to view full size</small>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Customer Information -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Customer Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Name:</strong> <?php echo $order['user_name']; ?></p>
                                        <p><strong>Email:</strong> <?php echo $order['user_email']; ?></p>
                                        <?php if ($order['user_phone']): ?>
                                        <p><strong>Phone:</strong> <?php echo $order['user_phone']; ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6">
                                        <a href="users.php?search=<?php echo urlencode($order['user_email']); ?>" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-user me-1"></i>View Customer Profile
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Order Items -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Order Items (<?php echo count($order_items); ?>)</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th>Price</th>
                                                <th>Quantity</th>
                                                <th>Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($order_items as $item): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <?php 
                                                        $screenshots = json_decode($item['screenshots'], true);
                                                        $image = $screenshots[0] ?? '../assets/images/placeholder.jpg';
                                                        ?>
                                                        <img src="../<?php echo $image; ?>" class="me-2 rounded" 
                                                             style="width: 50px; height: 50px; object-fit: cover;" 
                                                             alt="<?php echo $item['product_title']; ?>">
                                                        <div>
                                                            <strong><?php echo $item['product_title']; ?></strong>
                                                            <br><small class="text-muted">Product ID: <?php echo $item['product_id']; ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo formatPrice($item['price']); ?></td>
                                                <td><?php echo $item['quantity']; ?></td>
                                                <td><strong><?php echo formatPrice($item['price'] * $item['quantity']); ?></strong></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <th colspan="3" class="text-end">Subtotal:</th>
                                                <th><?php echo formatPrice($order['subtotal']); ?></th>
                                            </tr>
                                            <?php if ($order['tax_amount'] > 0): ?>
                                            <tr>
                                                <th colspan="3" class="text-end">Tax:</th>
                                                <th><?php echo formatPrice($order['tax_amount']); ?></th>
                                            </tr>
                                            <?php endif; ?>
                                            <?php if ($order['discount_amount'] > 0): ?>
                                            <tr>
                                                <th colspan="3" class="text-end">Discount:</th>
                                                <th class="text-success">-<?php echo formatPrice($order['discount_amount']); ?></th>
                                            </tr>
                                            <?php endif; ?>
                                            <tr class="table-primary">
                                                <th colspan="3" class="text-end">Total:</th>
                                                <th><?php echo formatPrice($order['total_amount']); ?></th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar -->
                    <div class="col-lg-4">
                        <!-- Quick Actions -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" class="mb-3">
                                    <input type="hidden" name="action" value="update_status">
                                    <label for="new_status" class="form-label">Update Payment Status</label>
                                    <div class="input-group">
                                        <select class="form-select" id="new_status" name="new_status">
                                            <option value="pending" <?php echo $order['payment_status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="completed" <?php echo $order['payment_status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                            <option value="failed" <?php echo $order['payment_status'] === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                            <option value="refunded" <?php echo $order['payment_status'] === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                                        </select>
                                        <button type="submit" class="btn btn-primary">Update</button>
                                    </div>
                                </form>
                                
                                <div class="d-grid gap-2">
                                    <button type="button" class="btn btn-outline-info" onclick="sendEmail()">
                                        <i class="fas fa-envelope me-2"></i>Send Email
                                    </button>
                                    <button type="button" class="btn btn-outline-warning" onclick="addNote()">
                                        <i class="fas fa-sticky-note me-2"></i>Add Note
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Order Timeline -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Order Timeline</h5>
                            </div>
                            <div class="card-body">
                                <div class="timeline">
                                    <div class="timeline-item">
                                        <div class="timeline-marker bg-success"></div>
                                        <div class="timeline-content">
                                            <h6>Order Created</h6>
                                            <small class="text-muted"><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></small>
                                        </div>
                                    </div>
                                    
                                    <?php if ($order['payment_status'] === 'completed'): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-marker bg-primary"></div>
                                        <div class="timeline-content">
                                            <h6>Payment Completed</h6>
                                            <small class="text-muted">Payment processed successfully</small>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($order['updated_at'] && $order['updated_at'] !== $order['created_at']): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-marker bg-info"></div>
                                        <div class="timeline-content">
                                            <h6>Last Updated</h6>
                                            <small class="text-muted"><?php echo date('M j, Y g:i A', strtotime($order['updated_at'])); ?></small>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Screenshot Modal -->
    <div class="modal fade" id="screenshotModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Payment Screenshot</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="modalScreenshot" src="" class="img-fluid" alt="Payment Screenshot">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <a id="downloadScreenshot" href="" download class="btn btn-primary">
                        <i class="fas fa-download me-2"></i>Download
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function sendEmail() {
            alert('Send email functionality coming soon!');
        }
        
        function addNote() {
            alert('Add note functionality coming soon!');
        }
        
        function showScreenshotModal(imagePath) {
            document.getElementById('modalScreenshot').src = '../' + imagePath;
            document.getElementById('downloadScreenshot').href = '../' + imagePath;
            const modal = new bootstrap.Modal(document.getElementById('screenshotModal'));
            modal.show();
        }
    </script>

    <style>
        .timeline {
            position: relative;
            padding-left: 30px;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #dee2e6;
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 20px;
        }
        
        .timeline-marker {
            position: absolute;
            left: -22px;
            top: 0;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            border: 2px solid #fff;
            box-shadow: 0 0 0 2px #dee2e6;
        }
        
        .timeline-content h6 {
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        @media print {
            .navbar, .btn-toolbar, .card-header .btn, .timeline {
                display: none !important;
            }
        }
    </style>
</body>
</html>
