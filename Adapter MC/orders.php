<?php
require_once 'config/config.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get total orders count
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_orders = $stmt->fetch()['total'];
$total_pages = ceil($total_orders / $per_page);

// Get orders
$stmt = $pdo->prepare("
    SELECT o.*, COUNT(oi.id) as item_count
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.user_id = ?
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT {$per_page} OFFSET {$offset}
");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - <?php echo SITE_NAME; ?></title>
    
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
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">Products</a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i><?php echo getCurrentUser()['name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                            <li><a class="dropdown-item active" href="orders.php"><i class="fas fa-box me-2"></i>My Orders</a></li>
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-edit me-2"></i>Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Orders Content -->
    <section class="py-5" style="margin-top: 76px;">
        <div class="container">
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>">Home</a></li>
                    <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item active">My Orders</li>
                </ol>
            </nav>

            <div class="row">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1 class="display-6 fw-bold">
                            <i class="fas fa-box me-3"></i>My Orders
                            <span class="badge bg-primary ms-2"><?php echo $total_orders; ?></span>
                        </h1>
                        <a href="products.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Shop More
                        </a>
                    </div>
                </div>
            </div>

            <?php if (empty($orders)): ?>
            <!-- No Orders -->
            <div class="row">
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-box-open fa-5x text-muted mb-4"></i>
                        <h3>No orders yet</h3>
                        <p class="text-muted mb-4">You haven't placed any orders yet. Start shopping to see your orders here.</p>
                        <a href="products.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-shopping-bag me-2"></i>Start Shopping
                        </a>
                    </div>
                </div>
            </div>
            <?php else: ?>

            <!-- Orders List -->
            <div class="row">
                <div class="col-12">
                    <?php foreach ($orders as $order): ?>
                    <div class="card mb-4 shadow-sm">
                        <div class="card-header bg-light">
                            <div class="row align-items-center">
                                <div class="col-md-3">
                                    <h6 class="mb-0">Order #<?php echo $order['order_number']; ?></h6>
                                    <small class="text-muted"><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></small>
                                    <br><span class="badge bg-primary mt-1">
                                        <i class="fas fa-cube me-1"></i><?php echo $order['minecraft_username']; ?>
                                    </span>
                                </div>
                                <div class="col-md-2">
                                    <span class="badge bg-<?php echo $order['payment_status'] === 'completed' ? 'success' : ($order['payment_status'] === 'pending' ? 'warning' : 'danger'); ?>">
                                        <?php echo ucfirst($order['payment_status']); ?>
                                    </span>
                                </div>
                                <div class="col-md-2">
                                    <span class="badge bg-<?php echo $order['status'] === 'completed' ? 'success' : ($order['status'] === 'processing' ? 'info' : 'secondary'); ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </div>
                                <div class="col-md-2">
                                    <strong>Rs. <?php echo number_format($order['total_amount'], 2); ?></strong>
                                </div>
                                <div class="col-md-3 text-end">
                                    <div class="btn-group" role="group">
                                        <a href="order-details.php?id=<?php echo $order['id']; ?>" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-eye me-1"></i>View
                                        </a>
                                        <?php if ($order['payment_status'] === 'completed'): ?>
                                        <a href="downloads.php?order=<?php echo $order['id']; ?>" class="btn btn-outline-success btn-sm">
                                            <i class="fas fa-download me-1"></i>Download
                                        </a>
                                        <?php endif; ?>
                                        <button class="btn btn-outline-secondary btn-sm" onclick="reorder(<?php echo $order['id']; ?>)">
                                            <i class="fas fa-redo me-1"></i>Reorder
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-8">
                                    <p class="mb-1"><strong>Items:</strong> <?php echo $order['item_count']; ?> product(s)</p>
                                    <p class="mb-1"><strong>Payment Method:</strong> <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></p>
                                    <?php if ($order['transaction_id']): ?>
                                    <p class="mb-0"><strong>Transaction ID:</strong> <?php echo $order['transaction_id']; ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-4">
                                    <div class="order-summary">
                                        <div class="d-flex justify-content-between">
                                            <span>Subtotal:</span>
                                            <span>Rs. <?php echo number_format($order['subtotal'], 2); ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span>Tax:</span>
                                            <span>Rs. <?php echo number_format($order['tax_amount'], 2); ?></span>
                                        </div>
                                        <?php if ($order['discount_amount'] > 0): ?>
                                        <div class="d-flex justify-content-between text-success">
                                            <span>Discount:</span>
                                            <span>-Rs. <?php echo number_format($order['discount_amount'], 2); ?></span>
                                        </div>
                                        <?php endif; ?>
                                        <hr class="my-2">
                                        <div class="d-flex justify-content-between fw-bold">
                                            <span>Total:</span>
                                            <span>Rs. <?php echo number_format($order['total_amount'], 2); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <nav aria-label="Orders pagination" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Mobile Bottom Navigation -->
    <div class="mobile-bottom-nav d-lg-none">
        <div class="container-fluid">
            <div class="row text-center">
                <div class="col-3">
                    <a href="<?php echo SITE_URL; ?>" class="nav-link">
                        <i class="fas fa-home"></i>
                        <small>Home</small>
                    </a>
                </div>
                <div class="col-3">
                    <a href="products.php" class="nav-link">
                        <i class="fas fa-th-large"></i>
                        <small>Products</small>
                    </a>
                </div>
                <div class="col-3">
                    <a href="contact.php" class="nav-link">
                        <i class="fas fa-envelope"></i>
                        <small>Contact</small>
                    </a>
                </div>
                <div class="col-3">
                    <a href="dashboard.php" class="nav-link active">
                        <i class="fas fa-user"></i>
                        <small>Profile</small>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js"></script>
    
    <script>
        function reorder(orderId) {
            if (confirm('Add all items from this order to your cart?')) {
                fetch('api/reorder.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        order_id: orderId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        AdapterMC.showNotification('Items added to cart!', 'success');
                        AdapterMC.updateCartCount(data.cart_count);
                    } else {
                        AdapterMC.showNotification(data.message || 'Error adding items to cart', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    AdapterMC.showNotification('Error processing request', 'error');
                });
            }
        }
    </script>

    <style>
        .order-summary {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
            font-size: 0.9rem;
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
