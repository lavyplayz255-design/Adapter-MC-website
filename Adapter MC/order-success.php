<?php
require_once 'config/config.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$order_number = $_GET['order'] ?? '';
if (!$order_number) {
    redirect('dashboard.php');
}

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, COUNT(oi.id) as item_count
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.order_number = ? AND o.user_id = ?
    GROUP BY o.id
");
$stmt->execute([$order_number, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    redirect('dashboard.php');
}

// Get order items
$stmt = $pdo->prepare("
    SELECT oi.*, p.title, p.screenshots, p.file_path
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt->execute([$order['id']]);
$order_items = $stmt->fetchAll();

// Create download tokens for completed orders
if ($order['payment_status'] === 'completed') {
    foreach ($order_items as $item) {
        // Check if download token already exists
        $stmt = $pdo->prepare("SELECT id FROM downloads WHERE user_id = ? AND product_id = ? AND order_id = ?");
        $stmt->execute([$_SESSION['user_id'], $item['product_id'], $order['id']]);
        
        if (!$stmt->fetch()) {
            // Create download token
            $token = generateToken();
            $expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));
            
            $stmt = $pdo->prepare("
                INSERT INTO downloads (user_id, product_id, order_id, download_token, expires_at)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$_SESSION['user_id'], $item['product_id'], $order['id'], $token, $expires_at]);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="<?php echo SITE_URL; ?>">
                <i class="fas fa-cube me-2"></i><?php echo SITE_NAME; ?>
            </a>
            
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                </a>
            </div>
        </div>
    </nav>

    <!-- Success Content -->
    <section class="py-5" style="margin-top: 76px;">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <!-- Success Message -->
                    <div class="text-center mb-5">
                        <div class="success-icon mb-4">
                            <i class="fas fa-check-circle fa-5x text-success"></i>
                        </div>
                        <h1 class="display-5 fw-bold text-success mb-3">Order Placed Successfully!</h1>
                        <p class="lead text-muted">
                            Thank you for your purchase. Your order has been received and is being processed.
                        </p>
                    </div>

                    <!-- Order Details Card -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0">
                                <i class="fas fa-receipt me-2"></i>Order Details
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <strong>Order Number:</strong><br>
                                    <span class="text-primary"><?php echo $order['order_number']; ?></span>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>Order Date:</strong><br>
                                    <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>Minecraft Username:</strong><br>
                                    <span class="badge bg-primary">
                                        <i class="fas fa-cube me-1"></i><?php echo $order['minecraft_username']; ?>
                                    </span>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>Payment Method:</strong><br>
                                    <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <strong>Payment Status:</strong><br>
                                    <span class="badge bg-<?php echo $order['payment_status'] === 'completed' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($order['payment_status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Order Items -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-box me-2"></i>Order Items (<?php echo $order['item_count']; ?>)
                            </h5>
                        </div>
                        <div class="card-body p-0">
                            <?php foreach ($order_items as $item): ?>
                            <?php 
                            $screenshots = json_decode($item['screenshots'], true);
                            $image = $screenshots[0] ?? 'assets/images/placeholder.jpg';
                            ?>
                            <div class="border-bottom p-3">
                                <div class="row align-items-center">
                                    <div class="col-md-2">
                                        <img src="<?php echo $image; ?>" class="img-fluid rounded" alt="<?php echo $item['title']; ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="mb-1"><?php echo $item['title']; ?></h6>
                                        <small class="text-muted">Quantity: <?php echo $item['quantity']; ?></small>
                                    </div>
                                    <div class="col-md-2">
                                        <span class="fw-bold">Rs. <?php echo number_format($item['price'], 2); ?></span>
                                    </div>
                                    <div class="col-md-2">
                                        <?php if ($order['payment_status'] === 'completed'): ?>
                                        <a href="download.php?product=<?php echo $item['product_id']; ?>&order=<?php echo $order['id']; ?>" 
                                           class="btn btn-success btn-sm">
                                            <i class="fas fa-download me-1"></i>Download
                                        </a>
                                        <?php else: ?>
                                        <span class="text-muted small">Available after payment</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Order Summary -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-calculator me-2"></i>Order Summary
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 offset-md-6">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Subtotal:</span>
                                        <span>Rs. <?php echo number_format($order['subtotal'], 2); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Tax:</span>
                                        <span>Rs. <?php echo number_format($order['tax_amount'], 2); ?></span>
                                    </div>
                                    <?php if ($order['discount_amount'] > 0): ?>
                                    <div class="d-flex justify-content-between mb-2 text-success">
                                        <span>Discount:</span>
                                        <span>-Rs. <?php echo number_format($order['discount_amount'], 2); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    <hr>
                                    <div class="d-flex justify-content-between">
                                        <strong>Total:</strong>
                                        <strong class="text-primary">Rs. <?php echo number_format($order['total_amount'], 2); ?></strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Next Steps -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0">
                                <i class="fas fa-info-circle me-2"></i>What's Next?
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if ($order['payment_status'] === 'completed'): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                <strong>Payment Confirmed!</strong> Your digital products are ready for download.
                            </div>
                            <ul class="list-unstyled">
                                <li class="mb-2">
                                    <i class="fas fa-download text-success me-2"></i>
                                    Download your products using the links above
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-envelope text-info me-2"></i>
                                    Check your email for order confirmation and download links
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-clock text-warning me-2"></i>
                                    Download links are valid for 30 days
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-headset text-primary me-2"></i>
                                    Need help? <a href="contact.php">Contact our support team</a>
                                </li>
                            </ul>
                            <?php else: ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-clock me-2"></i>
                                <strong>Payment Pending!</strong> Your order is waiting for payment confirmation.
                            </div>
                            <ul class="list-unstyled">
                                <li class="mb-2">
                                    <i class="fas fa-credit-card text-warning me-2"></i>
                                    Complete your payment using <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?>
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-envelope text-info me-2"></i>
                                    You'll receive download links once payment is confirmed
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-headset text-primary me-2"></i>
                                    Having payment issues? <a href="contact.php">Contact support</a>
                                </li>
                            </ul>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="text-center">
                        <div class="btn-group" role="group">
                            <a href="dashboard.php" class="btn btn-primary">
                                <i class="fas fa-tachometer-alt me-2"></i>Go to Dashboard
                            </a>
                            <a href="orders.php" class="btn btn-outline-primary">
                                <i class="fas fa-list me-2"></i>View All Orders
                            </a>
                            <a href="products.php" class="btn btn-outline-secondary">
                                <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <style>
        .success-icon {
            animation: successPulse 2s ease-in-out infinite;
        }
        
        @keyframes successPulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .card {
            border: none;
            border-radius: 15px;
        }
        
        .card-header {
            border-radius: 15px 15px 0 0 !important;
        }
    </style>
</body>
</html>
