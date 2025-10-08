<?php
require_once 'config/config.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$token = $_GET['token'] ?? '';
$product_id = intval($_GET['product'] ?? 0);
$order_id = intval($_GET['order'] ?? 0);

// Validate download request
if ($token) {
    // Download by token
    $stmt = $pdo->prepare("
        SELECT d.*, p.title, p.file_path, o.payment_status
        FROM downloads d
        JOIN products p ON d.product_id = p.id
        JOIN orders o ON d.order_id = o.id
        WHERE d.download_token = ? AND d.user_id = ? AND d.expires_at > NOW()
    ");
    $stmt->execute([$token, $_SESSION['user_id']]);
    $download = $stmt->fetch();
} elseif ($product_id && $order_id) {
    // Download by product and order
    $stmt = $pdo->prepare("
        SELECT d.*, p.title, p.file_path, o.payment_status
        FROM downloads d
        JOIN products p ON d.product_id = p.id
        JOIN orders o ON d.order_id = o.id
        WHERE d.product_id = ? AND d.order_id = ? AND d.user_id = ? AND d.expires_at > NOW()
    ");
    $stmt->execute([$product_id, $order_id, $_SESSION['user_id']]);
    $download = $stmt->fetch();
} else {
    redirect('dashboard.php');
}

if (!$download) {
    $error = 'Download not found or expired';
} elseif ($download['payment_status'] !== 'completed') {
    $error = 'Payment not completed for this order';
} elseif (!file_exists(PRODUCTS_PATH . $download['file_path'])) {
    $error = 'Product file not found';
} else {
    // Update download count
    $stmt = $pdo->prepare("UPDATE downloads SET download_count = download_count + 1 WHERE id = ?");
    $stmt->execute([$download['id']]);
    
    // Update product download count
    $stmt = $pdo->prepare("UPDATE products SET downloads_count = downloads_count + 1 WHERE id = ?");
    $stmt->execute([$download['product_id']]);
    
    // Serve file for download
    $file_path = PRODUCTS_PATH . $download['file_path'];
    $file_name = basename($download['file_path']);
    
    // Set headers for file download
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $file_name . '"');
    header('Content-Length: ' . filesize($file_path));
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    
    // Output file
    readfile($file_path);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Download Error - <?php echo SITE_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container mt-5 pt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="text-center">
                    <i class="fas fa-exclamation-triangle fa-5x text-warning mb-4"></i>
                    <h2>Download Error</h2>
                    <p class="lead"><?php echo $error; ?></p>
                    <div class="mt-4">
                        <a href="dashboard.php" class="btn btn-primary me-2">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                        <a href="orders.php" class="btn btn-outline-secondary">
                            <i class="fas fa-list me-1"></i>My Orders
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
